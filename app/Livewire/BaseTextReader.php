<?php

namespace App\Livewire;

use App\Models\BaseText;
use App\Models\TextPrompt;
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
    public ?TextPrompt $currentPrompt = null;
    public bool $showAnswer = false;
    public bool $isSaving = false;

    // Stub properties for highlighting (removed from 3.2)
    public array $highlightingModes = ['none' => ['name' => 'No Highlighting']];
    public string $currentHighlightMode = 'none';
    public float $highlightThreshold = 0.7;

    // Form fields for prompt creation
    public string $promptQuestion = '';
    public string $promptAnswer = '';

    protected $listeners = [
        'promptCreated' => 'refreshPrompts',
        'textUpdated' => 'refreshText',
    ];

    public function mount(BaseText $baseText)
    {
        $this->baseText = $baseText;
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
                'prompts' => $this->getPromptsForSection($index),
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

    private function getPromptsForSection(int $sectionIndex): array
    {
        return $this->baseText->textPrompts()
            ->where('section_range', $sectionIndex)
            ->get(['question', 'answer', 'id'])
            ->toArray();
    }

    private function sectionHasPrompt(int $sectionIndex): bool
    {
        // This can be simplified now, but let's keep it for compatibility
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
        $this->dispatch('modeChanged', 'read', true);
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
        } else {
            // When entering study mode, immediately check for prompts at current position
            $this->checkForPromptsAtCurrentPosition();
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
    
    public function checkForPromptsAtCurrentPosition(): void
    {
        if (!$this->studyMode || $this->studyModalVisible) {
            return;
        }
        
        // Check the current position and nearby sections
        $sectionsToCheck = range(max(0, $this->position - 1), $this->position + 3);
        $this->checkForPrompts($sectionsToCheck);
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
        // Use the model's isDue method which handles the logic properly
        return $prompt->isDue();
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
        Cache::forget("basetext.{$this->baseText->id}.frasi");
    }

    // Alias for backward compatibility with views
    public function getEnhancedFrasi(): array
    {
        return $this->getCachedFrasi();
    }

    // Stub method for views that reference text statistics
    public function getTextStatistics(): array
    {
        $sentences = $this->getCachedFrasi();
        $totalSentences = count($sentences);
        $sentencesWithPrompts = count(array_filter($sentences, fn($s) => $s['hasPrompt']));
        
        return [
            'totalSentences' => $totalSentences,
            'totalWords' => 0, // Stub value
            'sentencesWithPrompts' => $sentencesWithPrompts,
            'promptCoverage' => $totalSentences > 0 ? round(($sentencesWithPrompts / $totalSentences) * 100, 1) : 0,
            'estimatedReadingTime' => 'N/A',
            'difficultyLevel' => 'Unknown',
            'duePrompts' => 0
        ];
    }
    
    // Stub method for reading progress
    public function getReadingProgress(): float
    {
        $totalSentences = count($this->getCachedFrasi());
        return $totalSentences > 0 ? ($this->position / $totalSentences) * 100 : 0;
    }
    
    // Stub method for key phrases
    public function getKeyPhrases(): array
    {
        return []; // Return empty array for now
    }
    
    // Stub highlighting methods (removed from 3.2)
    public function setHighlightMode(string $mode): void
    {
        $this->currentHighlightMode = $mode;
        // Do nothing - highlighting disabled
    }
    
    public function getHighlightStats(): array
    {
        return [
            'total' => count($this->getCachedFrasi()),
            'highlighted' => 0,
            'percentage' => 0
        ];
    }
}
