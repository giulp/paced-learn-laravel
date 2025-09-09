<?php

namespace App\Http\Livewire;

use App\Models\BaseText;
use App\Models\TextPrompt;
use App\Services\TextProcessingService;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class BaseTextReader extends Component
{
    public BaseText $baseText;
    public int $position = 0;
    public bool $readMode = true;
    public bool $promptInsertMode = false;
    public bool $studyMode = false;
    public bool $promptFormVisible = false;
    public bool $studyModalVisible = false;
    public array $highlightedSections = [];
    public string $currentHighlightMode = 'none';
    public float $highlightThreshold = 0.7;
    public array $highlightingModes = [];
    public ?TextPrompt $currentPrompt = null;
    public bool $showAnswer = false;
    public bool $isSaving = false;

    // Form fields for prompt creation
    public string $promptQuestion = '';
    public string $promptAnswer = '';
    
    // Text statistics and metadata
    public array $textStats = [];
    public array $keyPhrases = [];
    
    // Services
    protected TextProcessingService $textProcessor;

    protected $listeners = [
        'promptCreated' => 'refreshPrompts',
        'textUpdated' => 'refreshText',
        'searchRequested' => 'handleSearch',
        'complexityFilterChanged' => 'handleComplexityFilter',
        'promptFilterChanged' => 'handlePromptFilter',
        'dueFilterChanged' => 'handleDueFilter',
        'filtersCleared' => 'clearAllFilters',
        'jumpToSentence' => 'jumpToSentence',
        'showSearch' => 'showSearchPanel',
        'searchCleared' => 'clearSearchHighlighting',
    ];

    public function mount(BaseText $baseText)
    {
        \Log::info('BaseTextReader::mount - Received BaseText ID: ' . ($baseText->id ?? 'NULL'));
        \Log::info('BaseTextReader::mount - BaseText exists: ' . ($baseText->exists ? 'true' : 'false'));
        \Log::info('BaseTextReader::mount - BaseText content preview: ' . substr($baseText->content ?? '', 0, 100));
        \Log::info('BaseTextReader::mount - Prompt count for this BaseText: ' . $baseText->textPrompts()->count());
        
        \Log::info('SearchPanel class exists (new namespace): ' . (class_exists('App\\Livewire\\Components\\SearchPanel') ? 'yes' : 'no'));
        
        $this->baseText = $baseText;
        $this->textProcessor = app(TextProcessingService::class);
        $this->initializeTextData();

        try {
            $this->highlightingModes = app('App\Services\HighlightingService')->getHighlightingModes();
        } catch (\Exception $e) {
            \Log::error('Failed to load highlighting modes: ' . $e->getMessage());
            $this->highlightingModes = ['none' => ['name' => 'No Highlighting', 'description' => 'Standard view']];
        }
    }
    
    private function initializeTextData(): void
    {
        $sentences = $this->getEnhancedFrasi();
        $this->textStats = $this->textProcessor->generateTextStatistics($sentences);
        $this->keyPhrases = $this->textProcessor->extractKeyPhrases($this->baseText->content);
        
        // Emit total sentences count to SearchPanel
        $this->dispatch('updateTotalSentences', count($sentences));
    }

    public function render()
    {
        return view('livewire.base-text-reader');
    }

    // Text processing methods
    public function getFrasi(): array
    {
        $content = $this->baseText->content ?? '';
        $sentences = array_filter(explode('.', $content));
        
        return collect($sentences)
            ->map(fn($sentence, $index) => [
                'val' => trim($sentence),
                'idx' => $index,
                'id' => "frase-{$index}",
                'hasPrompt' => $this->sectionHasPrompt($index)
            ])
            ->toArray();
    }

    public function getCachedFrasi(): array
    {
        return Cache::remember(
            "basetext.{$this->baseText->id}.frasi",
            3600,
            fn() => $this->getFrasi()
        );
    }

    public function getPromptsForSections(): array
    {
        return $this->baseText->textPrompts()
            ->get()
            ->groupBy('section_range') // We'll need to add this field to link prompts to text sections
            ->toArray();
    }

    private function sectionHasPrompt(int $sectionIndex): bool
    {
        return $this->baseText->textPrompts()
            ->where('section_range', $sectionIndex)
            ->exists();
    }

    // Mode management methods
    public function toggleReadMode(): void
    {
        $this->readMode = true;
        $this->promptInsertMode = false;
        $this->studyMode = false;
        $this->resetHighlighting();
        $this->closeAllModals();
    }

    public function togglePromptInsertMode(): void
    {
        $this->promptInsertMode = !$this->promptInsertMode;
        $this->readMode = !$this->promptInsertMode;
        $this->studyMode = false;
        
        if (!$this->promptInsertMode) {
            $this->highlightedSections = [];
            if ($this->promptFormVisible) {
                $this->promptFormVisible = false;
            }
        }
        
        $this->dispatch('modeChanged', 'promptInsert', $this->promptInsertMode);
    }

    public function toggleStudyMode(): void
    {
        $this->studyMode = !$this->studyMode;
        $this->readMode = !$this->studyMode;
        $this->promptInsertMode = false;
        
        if (!$this->studyMode) {
            $this->closeAllModals();
        }
        
        $this->dispatch('modeChanged', 'study', $this->studyMode);
    }

    private function closeAllModals(): void
    {
        $this->studyModalVisible = false;
        $this->promptFormVisible = false;
        $this->showAnswer = false;
        $this->currentPrompt = null;
    }

    private function resetHighlighting(): void
    {
        $this->highlightedSections = [];
    }

    // Prompt creation methods
    public function togglePromptForm(): void
    {
        $this->promptFormVisible = !$this->promptFormVisible;
        
        if ($this->promptFormVisible && !$this->promptInsertMode) {
            $this->togglePromptInsertMode();
        }
    }

    public function createPrompt(): void
    {
        $this->validate([
            'promptQuestion' => 'required|string|max:1000',
            'promptAnswer' => 'required|string|max:1000'
        ]);
        
        $this->isSaving = true;
        
        $selectedSectionRange = $this->getSelectedSectionRange();
        
        TextPrompt::create([
            'question' => $this->promptQuestion,
            'answer' => $this->promptAnswer,
            'base_text_id' => $this->baseText->id,
            'section_range' => $selectedSectionRange,
            'repetitions' => 0,
            'interval' => 1,
            'easyness' => 2.5,
            'created' => now(),
            'updated' => now()
        ]);
        
        $this->reset(['promptQuestion', 'promptAnswer']);
        $this->promptFormVisible = false;
        $this->promptInsertMode = false;
        $this->readMode = true;
        $this->isSaving = false;
        
        // Clear cache
        Cache::forget("basetext.{$this->baseText->id}.frasi");
        
        $this->dispatch('promptCreated');
        session()->flash('message', 'Prompt created successfully!');
    }

    private function getSelectedSectionRange(): string
    {
        // Use the first highlighted section as the primary association
        $primarySection = !empty($this->highlightedSections) ? $this->highlightedSections[0] : $this->position;
        
        // Store as a range or single section - can be expanded later
        return (string) $primarySection;
    }

    // Study mode methods
    public function checkForPrompts(array $sectionsAboutToEnter): void
    {
        if (!$this->studyMode || $this->studyModalVisible) {
            return;
        }
        
        foreach ($sectionsAboutToEnter as $sectionIndex) {
            $prompt = $this->baseText->textPrompts()
                ->where('section_range', $sectionIndex)
                ->first();
                
            if ($prompt && $this->isPromptDueForReview($prompt)) {
                $this->showStudyModal($prompt);
                break; // Show one prompt at a time
            }
        }
    }

    public function showStudyModal(TextPrompt $prompt): void
    {
        $this->currentPrompt = $prompt;
        $this->studyModalVisible = true;
        $this->showAnswer = false;
        
        // Pause scrolling
        $this->dispatch('pauseScrolling');
    }

    public function revealAnswer(): void
    {
        $this->showAnswer = true;
    }

    public function submitEasinessScore(int $score): void
    {
        if (!$this->currentPrompt) {
            return;
        }
        
        // Update the spaced repetition algorithm
        $this->currentPrompt->updateSpacedRepetition($score);
        
        // Close modal and resume
        $this->studyModalVisible = false;
        $this->showAnswer = false;
        $this->currentPrompt = null;
        
        // Resume scrolling
        $this->dispatch('resumeScrolling');
        
        // Show success message
        $this->dispatch('studyComplete', 'Prompt updated successfully!');
    }

    private function isPromptDueForReview(TextPrompt $prompt): bool
    {
        $daysSinceLastReview = now()->diffInDays($prompt->updated_at);
        return $daysSinceLastReview >= $prompt->interval;
    }

    // Position and highlighting methods
    public function updatePosition(int $newPosition): void
    {
        $oldPosition = $this->position;
        $this->position = max(0, $newPosition); // Prevent negative positions
        
        // In study mode, check for prompts in upcoming sections
        if ($this->studyMode && !$this->studyModalVisible) {
            $sectionsAboutToEnter = range($this->position, $this->position + 3);
            $this->checkForPrompts($sectionsAboutToEnter);
        }
    }

    public function updateHighlighting(array $sections): void
    {
        $this->highlightedSections = $sections;
        
        if (!empty($sections)) {
            $this->updatePosition($sections[0]);
        }
    }

    // Utility methods
    public function previousState(): void
    {
        $this->redirect(request()->header('Referer') ?? '/');
    }

    public function refreshPrompts(): void
    {
        // Clear cache and refresh component
        Cache::forget("basetext.{$this->baseText->id}.frasi");
        $this->dispatch('$refresh');
    }

    public function refreshText(): void
    {
        // Refresh the base text from database
        $this->baseText->refresh();
        $this->textProcessor->clearTextCache($this->baseText);
        $this->initializeTextData();
    }
    
    // Enhanced text processing methods
    private $cachedSentences = null;
    private $cacheKey = null;

    public function getEnhancedFrasi(): array
    {
        $currentKey = md5($this->baseText->content . $this->currentHighlightMode . $this->highlightThreshold);
        
        if ($this->cacheKey !== $currentKey || $this->cachedSentences === null) {
            try {
                \Log::info('BaseTextReader::getEnhancedFrasi - Content length: ' . strlen($this->baseText->content ?? ''));
                $sentences = $this->textProcessor->getProcessedTextWithPrompts($this->baseText);
                \Log::info('BaseTextReader::getEnhancedFrasi - Sentences count after getProcessedTextWithPrompts: ' . count($sentences));
                
                // Add highlighting class information
                foreach ($sentences as &$sentence) {
                    $sentence['highlightClass'] = $this->getHighlightClassForSentence($sentence);
                }
                
                $this->cachedSentences = $sentences;
                $this->cacheKey = $currentKey;
            } catch (\Exception $e) {
                \Log::error('Sentence processing failed: ' . $e->getMessage());
                $this->cachedSentences = [];
            }
        }
        
        return $this->cachedSentences;
    }

    private function getHighlightClassForSentence(array $sentence): string
    {
        if ($this->currentHighlightMode === 'none') return '';
        
        if (in_array($sentence['idx'] ?? null, $this->highlightedSections)) {
            return "highlight-{$this->currentHighlightMode}";
        }
        
        return '';
    }
    
    public function getTextStatistics(): array
    {
        return $this->textStats;
    }
    
    public function getKeyPhrases(): array
    {
        return $this->keyPhrases;
    }
    
    public function searchSentences(string $query): array
    {
        if (empty(trim($query))) {
            return [];
        }
        
        $sentences = $this->getEnhancedFrasi();
        return $this->textProcessor->findSimilarSentences($query, $sentences);
    }
    
    // Advanced highlighting methods
    public function highlightSentencesByComplexity(float $minComplexity = 0.7): void
    {
        $sentences = $this->getEnhancedFrasi();
        $complexSentences = array_filter($sentences, fn($s) => $s['complexity'] >= $minComplexity);
        $this->highlightedSections = array_column($complexSentences, 'idx');
    }
    
    public function highlightSentencesWithPrompts(): void
    {
        $sentences = $this->getEnhancedFrasi();
        $promptSentences = array_filter($sentences, fn($s) => $s['hasPrompt']);
        $this->highlightedSections = array_column($promptSentences, 'idx');
    }
    
    public function highlightDuePrompts(): void
    {
        $sentences = $this->getEnhancedFrasi();
        $dueSentences = array_filter($sentences, fn($s) => $s['hasDuePrompt'] ?? false);
        $this->highlightedSections = array_column($dueSentences, 'idx');
    }
    
    // Text analysis methods
    public function analyzeSentenceAt(int $index): array
    {
        $sentences = $this->getEnhancedFrasi();
        return $sentences[$index] ?? [];
    }
    
    public function getReadingProgress(): float
    {
        $totalSentences = count($this->getEnhancedFrasi());
        return $totalSentences > 0 ? ($this->position / $totalSentences) * 100 : 0;
    }
    
    public function getStudyProgress(): array
    {
        $sentences = $this->getEnhancedFrasi();
        $totalSentences = count($sentences);
        $sentencesWithPrompts = count(array_filter($sentences, fn($s) => $s['hasPrompt']));
        $duePrompts = count(array_filter($sentences, fn($s) => $s['hasDuePrompt'] ?? false));
        
        return [
            'totalSentences' => $totalSentences,
            'sentencesWithPrompts' => $sentencesWithPrompts,
            'coverage' => $totalSentences > 0 ? round(($sentencesWithPrompts / $totalSentences) * 100, 1) : 0,
            'duePrompts' => $duePrompts,
            'completedPrompts' => $sentencesWithPrompts - $duePrompts
        ];
    }
    
    // Search and filtering methods
    public function handleSearch(string $query, string $type): void
    {
        if (empty(trim($query))) {
            $this->dispatch('searchResults', []);
            return;
        }
        
        $sentences = $this->getEnhancedFrasi();
        $results = [];
        
        switch ($type) {
            case 'content':
                $results = $this->textProcessor->findSimilarSentences($query, $sentences, 20);
                break;
            case 'complexity':
                $complexityThreshold = (float) $query;
                $filtered = array_filter($sentences, fn($s) => ($s['complexity'] ?? 0) >= $complexityThreshold);
                $results = array_values($filtered);
                break;
            case 'prompts':
                $filtered = array_filter($sentences, fn($s) =>
                    (stripos($s['val'], $query) !== false) && ($s['hasPrompt'] ?? false)
                );
                $results = array_values($filtered);
                break;
            default:
                $results = [];
        }

        // Apply highlighting to filtered sentences if mode is active
        if ($this->currentHighlightMode !== 'none') {
            $highlightingService = app('App\Services\HighlightingService');
            $options = [];
            if ($this->currentHighlightMode === 'complexity') {
                $options['threshold'] = $this->highlightThreshold;
            }
            $results = $highlightingService->applyHighlighting($results, $this->currentHighlightMode, $options);
            $this->highlightedSections = array_column(
                array_filter($results, fn($s) => isset($s['highlighted']) && $s['highlighted']),
                'idx'
            );
        } else {
            // Highlight matching sentences
            $this->highlightedSections = array_column($results, 'idx');
        }
        
        $this->dispatch('searchResults', $results);
        $this->dispatch('scrollToSentence', !empty($results) ? $results[0]['idx'] : 0);
    }
    
    public function handleComplexityFilter(float $threshold): void
    {
        $sentences = $this->getEnhancedFrasi();
        $filtered = array_filter($sentences, fn($s) => ($s['complexity'] ?? 0) >= $threshold);
        $this->highlightedSections = array_column($filtered, 'idx');
        $this->dispatch('complexityHighlighted', count($filtered));
    }
    
    public function handlePromptFilter(bool $showOnly): void
    {
        if ($showOnly) {
            $sentences = $this->getEnhancedFrasi();
            $filtered = array_filter($sentences, fn($s) => $s['hasPrompt'] ?? false);
            $this->highlightedSections = array_column($filtered, 'idx');
            $this->dispatch('promptsHighlighted', count($filtered));
        } else {
            $this->highlightedSections = [];
        }
    }
    
    public function handleDueFilter(bool $showOnly): void
    {
        if ($showOnly) {
            $sentences = $this->getEnhancedFrasi();
            $filtered = array_filter($sentences, fn($s) => $s['hasDuePrompt'] ?? false);
            $this->highlightedSections = array_column($filtered, 'idx');
            $this->dispatch('duePromptsHighlighted', count($filtered));
        } else {
            $this->highlightedSections = [];
        }
    }
    
    public function clearAllFilters(): void
    {
        // Existing code...
        $this->currentHighlightMode = 'none';
        $this->highlightedSections = [];
        $this->applyHighlighting(); // Reset highlighting
        $this->dispatch('filtersCleared');
    }
    
    public function jumpToSentence(int $index): void
    {
        $this->position = $index;
        $this->highlightedSections = [$index];
        $this->dispatch('scrollToSentence', $index);
        $this->dispatch('positionUpdated', $index);
    }
    
    public function showSearchPanel(): void
    {
        // This will be handled by Alpine.js on the frontend
        $this->dispatch('searchPanelToggled', true);
    }
    
    public function clearSearchHighlighting(): void
    {
        $this->highlightedSections = [];
    }

    public function setHighlightMode(string $mode): void
    {
        \Log::info('BaseTextReader::setHighlightMode called with mode: ' . $mode);
        if (!array_key_exists($mode, $this->highlightingModes)) {
            \Log::error('Invalid highlighting mode: ' . $mode);
            $this->addError('highlightMode', 'Invalid highlighting mode selected.');
            return;
        }
        
        $this->currentHighlightMode = $mode;
        $this->applyHighlighting();
    }

    public function setHighlightThreshold(float $threshold): void
    {
        if ($threshold < 0 || $threshold > 1) {
            $this->addError('highlightThreshold', 'Threshold must be between 0 and 1.');
            return;
        }
        
        $this->highlightThreshold = $threshold;
        if ($this->currentHighlightMode === 'complexity') {
            $this->applyHighlighting();
        }
    }

    private function applyHighlighting(): void
    {
        \Log::info('BaseTextReader::applyHighlighting called with mode: ' . $this->currentHighlightMode);
        if ($this->currentHighlightMode === 'none') {
            $this->highlightedSections = [];
            \Log::info('Highlighting reset to none');
            return;
        }

        try {
            $sentences = $this->getEnhancedFrasi();
            \Log::info('ApplyHighlighting - Sentences count: ' . count($sentences));
            if (!empty($sentences)) {
                $sampleSentence = $sentences[0];
                \Log::info('ApplyHighlighting - Sample sentence keys: ' . json_encode(array_keys($sampleSentence)));
                \Log::info('ApplyHighlighting - Sample sentence hasPrompt: ' . json_encode($sampleSentence['hasPrompt'] ?? 'missing'));
                \Log::info('ApplyHighlighting - Sample sentence hasDuePrompt: ' . json_encode($sampleSentence['hasDuePrompt'] ?? 'missing'));
                \Log::info('ApplyHighlighting - Sample sentence complexity: ' . ($sampleSentence['complexity'] ?? 'missing'));
            }
            $highlightingService = app('App\Services\HighlightingService');
            
            $options = [];
            if ($this->currentHighlightMode === 'complexity') {
                $options['threshold'] = $this->highlightThreshold;
            }
            
            $highlightedSentences = $highlightingService->applyHighlighting(
                $sentences,
                $this->currentHighlightMode,
                $options
            );
            
            $highlightedCount = count(array_filter($highlightedSentences, fn($s) => isset($s['highlighted']) && $s['highlighted']));
            \Log::info('ApplyHighlighting - Highlighted sentences count: ' . $highlightedCount);
            
            $this->highlightedSections = array_column(
                array_filter($highlightedSentences, fn($s) => isset($s['highlighted']) && $s['highlighted']),
                'idx'
            );
            \Log::info('ApplyHighlighting - highlightedSections count: ' . count($this->highlightedSections));
        } catch (\Exception $e) {
            \Log::error('Highlighting application failed: ' . $e->getMessage());
            $this->highlightedSections = [];
        }
    }

    public function getHighlightStats(): array
    {
        try {
            $allSentences = $this->getEnhancedFrasi();
            $highlightedSentences = array_filter($allSentences, fn($s) => in_array($s['idx'], $this->highlightedSections));
            
            return app('App\Services\HighlightingService')->getHighlightStats($highlightedSentences, $allSentences);
        } catch (\Exception $e) {
            return ['total' => 0, 'highlighted' => 0, 'percentage' => 0];
        }
    }

    public function updatedCurrentHighlightMode(): void
    {
        $this->applyHighlighting();
    }

    public function updatedHighlightThreshold(): void
    {
        if ($this->currentHighlightMode === 'complexity') {
            $this->applyHighlighting();
        }
    }
}
