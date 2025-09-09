<?php

namespace App\Services;

use App\Models\BaseText;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class TextProcessingService
{

    /**
     * Basic sentence segmentation
     */
    private function segmentText(string $content): array
    {
        // Simple sentence splitting on periods
        $sentences = array_filter(explode('.', $content));
        
        // Process each sentence
        $processed = collect($sentences)
            ->filter(fn($sentence) => !empty(trim($sentence)))
            ->map(fn($sentence, $index) => [
                'val' => trim($sentence),
                'idx' => $index,
                'id' => "frase-{$index}",
                'hasPrompt' => false, // Will be populated later
            ])
            ->values()
            ->toArray();
        
        return $processed;
    }

    /**
     * Advanced sentence splitting algorithm
     */
    private function advancedSentenceSplit(string $content): array
    {
        // Common abbreviations that shouldn't trigger sentence breaks
        $abbreviations = [
            'Mr\.', 'Mrs\.', 'Dr\.', 'Prof\.', 'Sr\.', 'Jr\.', 'vs\.', 'etc\.', 'i\.e\.', 'e\.g\.',
            'a\.m\.', 'p\.m\.', 'Inc\.', 'Ltd\.', 'Co\.', 'Corp\.', 'U\.S\.', 'U\.K\.', 'Ph\.D\.',
            'B\.A\.', 'M\.A\.', 'M\.S\.', 'B\.S\.', 'M\.D\.', 'J\.D\.', 'LL\.B\.', 'LL\.M\.'
        ];
        
        // Temporarily replace abbreviations
        $abbreviationMap = [];
        foreach ($abbreviations as $i => $abbr) {
            $placeholder = "___ABB{$i}___";
            $content = preg_replace('/' . $abbr . '/i', $placeholder, $content);
            $abbreviationMap[$placeholder] = str_replace('\.', '.', $abbr);
        }
        
        // Split on sentence endings followed by whitespace and capital letter
        $sentences = preg_split('/(?<=[.!?])\s+(?=[A-Z])/', $content);
        
        // Restore abbreviations
        foreach ($abbreviationMap as $placeholder => $original) {
            $sentences = array_map(
                fn($sentence) => str_replace($placeholder, $original, $sentence),
                $sentences
            );
        }
        
        return $sentences ?: [$content];
    }

    /**
     * Normalize text for processing
     */
    private function normalizeText(string $content): string
    {
        // Convert different quote types to standard quotes
        $content = str_replace(["\"", "“", "‘", "’"], ["\"", "\"", "'", "'"], $content);
        
        // Normalize whitespace
        $content = preg_replace('/\s+/', ' ', $content);
        
        // Fix spacing around punctuation
        $content = preg_replace('/\s+([.!?])/', '$1', $content);
        $content = preg_replace('/([.!?])(\w)/', '$1 $2', $content);
        
        return trim($content);
    }

    /**
     * Clean individual sentence
     */
    private function cleanSentence(string $sentence): string
    {
        return trim($sentence, " \t\n\r\0\x0B.!?");
    }

    /**
     * Calculate sentence complexity score (0-1)
     */
    private function calculateComplexity(string $sentence): float
    {
        $wordCount = str_word_count($sentence);
        $avgWordLength = mb_strlen(preg_replace('/[^a-zA-Z]/', '', $sentence)) / max($wordCount, 1);
        $sentenceLength = mb_strlen($sentence);
        $punctuationCount = preg_match_all('/[,;:()]/', $sentence);
        
        // Normalize complexity factors
        $lengthScore = min($sentenceLength / 100, 1);
        $wordScore = min($avgWordLength / 8, 1);
        $punctuationScore = min($punctuationCount / 5, 1);
        
        return ($lengthScore + $wordScore + $punctuationScore) / 3;
    }

    /**
     * Extract metadata from sentence
     */
    private function extractSentenceMetadata(string $sentence): array
    {
        return [
            'hasNumbers' => preg_match('/\d/', $sentence) > 0,
            'hasQuotes' => preg_match('/["\']/', $sentence) > 0,
            'hasParentheses' => preg_match('/[()]/', $sentence) > 0,
            'isQuestion' => str_ends_with(trim($sentence), '?'),
            'isExclamation' => str_ends_with(trim($sentence), '!'),
            'allCaps' => strtoupper($sentence) === $sentence && ctype_alpha(str_replace(' ', '', $sentence)),
            'language' => $this->detectLanguage($sentence)
        ];
    }

    /**
     * Simple language detection
     */
    private function detectLanguage(string $sentence): string
    {
        // Simple heuristic-based language detection
        $englishWords = ['the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by', 'is', 'are', 'was', 'were'];
        $italianWords = ['il', 'la', 'le', 'gli', 'un', 'una', 'di', 'da', 'in', 'con', 'su', 'per', 'tra', 'fra', 'è', 'sono', 'era', 'erano'];
        
        $words = explode(' ', strtolower($sentence));
        
        $englishMatches = count(array_intersect($words, $englishWords));
        $italianMatches = count(array_intersect($words, $italianWords));
        
        if ($englishMatches > $italianMatches) {
            return 'en';
        } elseif ($italianMatches > 0) {
            return 'it';
        }
        
        return 'unknown';
    }

    /**
     * Get cached processed text with prompts
     */
    public function getProcessedTextWithPrompts(BaseText $baseText): array
    {
        $cacheKey = "processed_text.{$baseText->id}.{$baseText->updated_at->timestamp}";
        
        return Cache::remember($cacheKey, 3600, function () use ($baseText) {
            $sentences = $this->segmentText($baseText->content);
            
            // Add prompt information
            $prompts = $baseText->textPrompts()->get()->groupBy('section_range');
            
            // DEBUGGING: Log the prompts data structure
            \Log::info('Paced-Learn-Debug: Prompts data', ['prompts' => $prompts->toArray()]);

            foreach ($sentences as &$sentence) {
                $sentence['prompts'] = []; // Initialize prompts array
                $sectionId = (string) $sentence['idx'];
                if (isset($prompts[$sectionId])) {
                    $sentence['prompts'] = $prompts[$sectionId]->map(function ($prompt) {
                        return [
                            'id' => $prompt->id,
                            'question' => Str::limit($prompt->question, 50),
                            'repetitions' => $prompt->repetitions,
                            'interval' => $prompt->interval,
                            'easyness' => $prompt->easyness,
                            'isDue' => $this->isPromptDue($prompt)
                        ];
                    })->toArray();

                    if (!empty($sentence['prompts'])) {
                        $sentence['hasPrompt'] = true;
                    }
                    
                    // Mark sentence as due if any prompt is due
                    $sentence['hasDuePrompt'] = collect($sentence['prompts'])->some('isDue');
                }
            }
            
            return $sentences;
        });
    }

    /**
     * Check if a prompt is due for review
     */
    private function isPromptDue(TextPrompt $prompt): bool
    {
        $daysSinceUpdate = now()->diffInDays($prompt->updated_at);
        return $daysSinceUpdate >= $prompt->interval;
    }

    /**
     * Generate text statistics
     */
    public function generateTextStatistics(array $sentences): array
    {
        $totalSentences = count($sentences);
        $totalWords = array_sum(array_column($sentences, 'wordCount'));
        $totalCharacters = array_sum(array_column($sentences, 'length'));
        $avgComplexity = array_sum(array_column($sentences, 'complexity')) / max($totalSentences, 1);
        
        $sentencesWithPrompts = count(array_filter($sentences, fn($s) => $s['hasPrompt']));
        $duePrompts = count(array_filter($sentences, fn($s) => $s['hasDuePrompt'] ?? false));
        
        return [
            'totalSentences' => $totalSentences,
            'totalWords' => $totalWords,
            'totalCharacters' => $totalCharacters,
            'averageWordsPerSentence' => round($totalWords / max($totalSentences, 1), 1),
            'averageComplexity' => round($avgComplexity, 2),
            'sentencesWithPrompts' => $sentencesWithPrompts,
            'promptCoverage' => round(($sentencesWithPrompts / max($totalSentences, 1)) * 100, 1),
            'duePrompts' => $duePrompts,
            'estimatedReadingTime' => $this->calculateReadingTime($totalWords),
            'difficultyLevel' => $this->calculateDifficultyLevel($avgComplexity, $totalWords, $totalSentences)
        ];
    }

    /**
     * Calculate estimated reading time
     */
    private function calculateReadingTime(int $wordCount): string
    {
        $wordsPerMinute = 200; // Average reading speed
        $minutes = ceil($wordCount / $wordsPerMinute);
        
        if ($minutes < 1) {
            return '< 1 minute';
        } elseif ($minutes === 1) {
            return '1 minute';
        } else {
            return "{$minutes} minutes";
        }
    }

    /**
     * Calculate overall difficulty level
     */
    private function calculateDifficultyLevel(float $avgComplexity, int $wordCount, int $sentenceCount): string
    {
        $avgSentenceLength = $wordCount / max($sentenceCount, 1);
        
        // Combine complexity score with sentence length
        $difficultyScore = ($avgComplexity * 0.7) + (min($avgSentenceLength / 20, 1) * 0.3);
        
        if ($difficultyScore < 0.3) {
            return 'Easy';
        } elseif ($difficultyScore < 0.6) {
            return 'Medium';
        } elseif ($difficultyScore < 0.8) {
            return 'Hard';
        } else {
            return 'Very Hard';
        }
    }

    /**
     * Find sentences by content similarity with enhanced matching
     */
    public function findSimilarSentences(string $query, array $sentences, int $limit = 5): array
    {
        $queryWords = array_map('strtolower', explode(' ', $query));
        $queryPhrase = strtolower($query);
        
        $scored = collect($sentences)->map(function ($sentence) use ($queryWords, $queryPhrase) {
            $sentenceWords = array_map('strtolower', explode(' ', $sentence['val']));
            $sentenceText = strtolower($sentence['val']);
            
            // Exact phrase matching (highest score)
            $phraseMatch = stripos($sentenceText, $queryPhrase) !== false ? 1.0 : 0;
            
            // Word intersection matching
            $intersection = array_intersect($queryWords, $sentenceWords);
            $wordSimilarity = count($intersection) / max(count($queryWords), 1);
            
            // Partial word matching (fuzzy matching)
            $fuzzyScore = 0;
            foreach ($queryWords as $queryWord) {
                foreach ($sentenceWords as $sentenceWord) {
                    if (strlen($queryWord) > 3 && strlen($sentenceWord) > 3) {
                        $similarity = $this->calculateStringSimilarity($queryWord, $sentenceWord);
                        if ($similarity > 0.7) {
                            $fuzzyScore += $similarity * 0.5;
                        }
                    }
                }
            }
            $fuzzyScore = min($fuzzyScore, 1);
            
            // Combined similarity score
            $similarity = ($phraseMatch * 0.5) + ($wordSimilarity * 0.3) + ($fuzzyScore * 0.2);
            
            return array_merge($sentence, ['similarity' => $similarity]);
        });
        
        return $scored
            ->filter(fn($sentence) => $sentence['similarity'] > 0.1)
            ->sortByDesc('similarity')
            ->take($limit)
            ->values()
            ->toArray();
    }
    
    /**
     * Advanced text search with multiple strategies
     */
    public function searchText(string $query, array $sentences, array $options = []): array
    {
        $searchType = $options['type'] ?? 'content';
        $limit = $options['limit'] ?? 20;
        $minScore = $options['minScore'] ?? 0.1;
        
        switch ($searchType) {
            case 'exact':
                return $this->searchExactMatch($query, $sentences, $limit);
            case 'fuzzy':
                return $this->searchFuzzyMatch($query, $sentences, $limit, $minScore);
            case 'regex':
                return $this->searchRegexMatch($query, $sentences, $limit);
            default:
                return $this->findSimilarSentences($query, $sentences, $limit);
        }
    }
    
    /**
     * Exact phrase matching
     */
    private function searchExactMatch(string $query, array $sentences, int $limit): array
    {
        $queryLower = strtolower($query);
        
        return collect($sentences)
            ->filter(fn($sentence) => stripos($sentence['val'], $query) !== false)
            ->map(fn($sentence) => array_merge($sentence, ['similarity' => 1.0]))
            ->take($limit)
            ->values()
            ->toArray();
    }
    
    /**
     * Fuzzy matching with string similarity
     */
    private function searchFuzzyMatch(string $query, array $sentences, int $limit, float $minScore): array
    {
        $queryWords = explode(' ', strtolower($query));
        
        $scored = collect($sentences)->map(function ($sentence) use ($queryWords, $minScore) {
            $sentenceWords = explode(' ', strtolower($sentence['val']));
            $totalScore = 0;
            $matches = 0;
            
            foreach ($queryWords as $queryWord) {
                $bestMatch = 0;
                foreach ($sentenceWords as $sentenceWord) {
                    $similarity = $this->calculateStringSimilarity($queryWord, $sentenceWord);
                    $bestMatch = max($bestMatch, $similarity);
                }
                if ($bestMatch > $minScore) {
                    $totalScore += $bestMatch;
                    $matches++;
                }
            }
            
            $finalScore = $matches > 0 ? $totalScore / count($queryWords) : 0;
            return array_merge($sentence, ['similarity' => $finalScore]);
        });
        
        return $scored
            ->filter(fn($sentence) => $sentence['similarity'] > $minScore)
            ->sortByDesc('similarity')
            ->take($limit)
            ->values()
            ->toArray();
    }
    
    /**
     * Regex pattern matching
     */
    private function searchRegexMatch(string $pattern, array $sentences, int $limit): array
    {
        try {
            return collect($sentences)
                ->filter(fn($sentence) => preg_match($pattern, $sentence['val']))
                ->map(fn($sentence) => array_merge($sentence, ['similarity' => 1.0]))
                ->take($limit)
                ->values()
                ->toArray();
        } catch (\Exception $e) {
            // If regex is invalid, fall back to exact matching
            return $this->searchExactMatch($pattern, $sentences, $limit);
        }
    }
    
    /**
     * Calculate string similarity using Levenshtein distance
     */
    private function calculateStringSimilarity(string $str1, string $str2): float
    {
        $len1 = strlen($str1);
        $len2 = strlen($str2);
        
        if ($len1 === 0) return $len2 === 0 ? 1 : 0;
        if ($len2 === 0) return 0;
        
        $distance = levenshtein($str1, $str2);
        $maxLen = max($len1, $len2);
        
        return 1 - ($distance / $maxLen);
    }
    
    /**
     * Filter sentences by complexity range
     */
    public function filterByComplexity(array $sentences, float $minComplexity, float $maxComplexity = 1.0): array
    {
        return array_filter($sentences, function ($sentence) use ($minComplexity, $maxComplexity) {
            $complexity = $sentence['complexity'] ?? 0;
            return $complexity >= $minComplexity && $complexity <= $maxComplexity;
        });
    }
    
    /**
     * Filter sentences by word count range
     */
    public function filterByWordCount(array $sentences, int $minWords, int $maxWords = PHP_INT_MAX): array
    {
        return array_filter($sentences, function ($sentence) use ($minWords, $maxWords) {
            $wordCount = $sentence['wordCount'] ?? 0;
            return $wordCount >= $minWords && $wordCount <= $maxWords;
        });
    }
    
    /**
     * Filter sentences by language
     */
    public function filterByLanguage(array $sentences, string $language): array
    {
        return array_filter($sentences, function ($sentence) use ($language) {
            return ($sentence['metadata']['language'] ?? 'unknown') === $language;
        });
    }
    
    /**
     * Filter sentences with prompts
     */
    public function filterByPromptStatus(array $sentences, string $status = 'any'): array
    {
        switch ($status) {
            case 'with_prompts':
                return array_filter($sentences, fn($s) => $s['hasPrompt'] ?? false);
            case 'without_prompts':
                return array_filter($sentences, fn($s) => !($s['hasPrompt'] ?? false));
            case 'due_prompts':
                return array_filter($sentences, fn($s) => $s['hasDuePrompt'] ?? false);
            default:
                return $sentences;
        }
    }

    /**
     * Extract key phrases from text
     */
    public function extractKeyPhrases(string $content, int $limit = 10): array
    {
        // Simple key phrase extraction based on frequency and word length
        $words = str_word_count(strtolower($content), 1);
        
        // Filter out common stop words
        $stopWords = ['the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by', 'is', 'are', 'was', 'were', 'be', 'been', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should', 'may', 'might', 'must', 'can', 'shall', 'this', 'that', 'these', 'those', 'a', 'an'];
        
        $words = array_filter($words, function ($word) use ($stopWords) {
            return !in_array($word, $stopWords) && mb_strlen($word) > 2;
        });
        
        $frequency = array_count_values($words);
        arsort($frequency);
        
        return array_slice(array_keys($frequency), 0, $limit);
    }

    /**
     * Clear cache for a specific text
     */
    public function clearTextCache(BaseText $baseText): void
    {
        $cacheKeys = [
            "processed_text.{$baseText->id}.{$baseText->updated_at->timestamp}",
            "basetext.{$baseText->id}.frasi"
        ];
        
        foreach ($cacheKeys as $key) {
            Cache::forget($key);
        }
    }
}
