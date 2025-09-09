<?php

namespace App\Services;

use App\Models\BaseText;
use InvalidArgumentException;

class HighlightingService
{
    public function getHighlightingModes(): array
    {
        return [
            'none' => ['name' => 'No Highlighting', 'description' => 'Standard view'],
            'complexity' => ['name' => 'Complexity', 'description' => 'Highlight complex sentences'],
            'prompts' => ['name' => 'Prompts', 'description' => 'Highlight sentences with prompts'],
            'due' => ['name' => 'Due Review', 'description' => 'Highlight due prompts'],
            'questions' => ['name' => 'Questions', 'description' => 'Highlight question sentences'],
            'exclamations' => ['name' => 'Exclamations', 'description' => 'Highlight exclamation sentences'],
            'language' => ['name' => 'Language', 'description' => 'Highlight by language'],
            'length' => ['name' => 'Length', 'description' => 'Highlight by sentence length'],
        ];
    }

    public function applyHighlighting(array $sentences, string $mode, array $options = []): array
    {
        if (empty($sentences)) {
            return [];
        }
        
        try {
            switch ($mode) {
                case 'complexity':
                    $threshold = $options['threshold'] ?? 0.7;
                    if (!is_numeric($threshold) || $threshold < 0 || $threshold > 1) {
                        throw new InvalidArgumentException('Invalid complexity threshold');
                    }
                    return $this->highlightByComplexity($sentences, (float) $threshold);
                case 'prompts':
                    return $this->highlightPrompts($sentences);
                case 'due':
                    return $this->highlightDuePrompts($sentences);
                case 'questions':
                    return $this->highlightQuestions($sentences);
                case 'exclamations':
                    return $this->highlightExclamations($sentences);
                case 'language':
                    $language = $options['language'] ?? 'en';
                    return $this->highlightByLanguage($sentences, $language);
                case 'length':
                    $minWords = $options['minWords'] ?? 10;
                    if (!is_int($minWords) || $minWords < 1) {
                        throw new InvalidArgumentException('Invalid minWords value');
                    }
                    return $this->highlightByLength($sentences, $minWords);
                default:
                    return $sentences; // No highlighting
            }
        } catch (\Exception $e) {
            // Log error and return original sentences
            \Log::error('Highlighting error: ' . $e->getMessage());
            return $sentences;
        }
    }

    private function highlightByComplexity(array $sentences, float $threshold): array
    {
        return array_map(function ($sentence) use ($threshold) {
            if (isset($sentence['complexity']) && $sentence['complexity'] > $threshold) {
                $sentence['highlighted'] = true;
            }
            return $sentence;
        }, $sentences);
    }

    private function highlightPrompts(array $sentences): array
    {
        return array_map(function ($sentence) {
            if (isset($sentence['hasPrompt']) && $sentence['hasPrompt']) {
                $sentence['highlighted'] = true;
            }
            return $sentence;
        }, $sentences);
    }

    private function highlightDuePrompts(array $sentences): array
    {
        return array_map(function ($sentence) {
            if (isset($sentence['hasDuePrompt']) && $sentence['hasDuePrompt']) {
                $sentence['highlighted'] = true;
            }
            return $sentence;
        }, $sentences);
    }

    private function highlightQuestions(array $sentences): array
    {
        return array_map(function ($sentence) {
            if (isset($sentence['val']) && str_ends_with(trim($sentence['val']), '?')) {
                $sentence['highlighted'] = true;
            }
            return $sentence;
        }, $sentences);
    }

    private function highlightExclamations(array $sentences): array
    {
        return array_map(function ($sentence) {
            if (isset($sentence['val']) && str_ends_with(trim($sentence['val']), '!')) {
                $sentence['highlighted'] = true;
            }
            return $sentence;
        }, $sentences);
    }

    private function highlightByLanguage(array $sentences, string $language): array
    {
        return array_map(function ($sentence) use ($language) {
            if (isset($sentence['language']) && $sentence['language'] === $language) {
                $sentence['highlighted'] = true;
            }
            return $sentence;
        }, $sentences);
    }

    private function highlightByLength(array $sentences, int $minWords): array
    {
        return array_map(function ($sentence) use ($minWords) {
            if (isset($sentence['wordCount']) && $sentence['wordCount'] >= $minWords) {
                $sentence['highlighted'] = true;
            }
            return $sentence;
        }, $sentences);
    }

    public function getHighlightStats(array $highlightedSentences, array $allSentences): array
    {
        $total = count($allSentences);
        $highlighted = count($highlightedSentences);
        $percentage = $total > 0 ? round(($highlighted / $total) * 100, 2) : 0;
        
        return [
            'total' => $total,
            'highlighted' => $highlighted,
            'percentage' => $percentage,
        ];
    }
}