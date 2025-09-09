<?php

namespace App\Livewire\Components;

use Livewire\Component;

class SearchPanel extends Component
{
    public string $searchQuery = '';
    public string $searchType = 'content'; // content, complexity, prompts
    public array $searchResults = [];
    public bool $isExpanded = false;
    public float $complexityFilter = 0.5;
    public float $complexityThreshold = 0.7;
    public string $languageFilter = 'all';
    public bool $showOnlyPrompts = false;
    public bool $showOnlyDue = false;
    public bool $showPromptsOnly = false;
    public bool $showDuePromptsOnly = false;
    public int $resultsCount = 0;
    public int $totalSentences = 0;

    protected $listeners = [
        'performSearch', 
        'clearSearch', 
        'searchResults' => 'updateSearchResults',
        'showSearch' => 'expandPanel',
        'updateTotalSentences'
    ];

    public function render()
    {
        return view('livewire.components.search-panel');
    }

    public function toggleExpanded(): void
    {
        $this->isExpanded = !$this->isExpanded;
    }

    public function expandPanel(): void
    {
        $this->isExpanded = true;
    }

    public function performSearch(): void
    {
        if (empty($this->searchQuery)) {
            $this->searchResults = [];
            $this->resultsCount = 0;
            $this->dispatch('searchCleared');
            return;
        }

        $this->dispatch('searchRequested', $this->searchQuery, $this->searchType);
    }

    public function updateSearchResults(array $results): void
    {
        $this->searchResults = $results;
        $this->resultsCount = count($results);
    }

    public function applyComplexityFilter(): void
    {
        $this->dispatch('complexityFilterChanged', $this->complexityFilter);
    }

    public function togglePromptFilter(): void
    {
        $this->showOnlyPrompts = !$this->showOnlyPrompts;
        $this->dispatch('promptFilterChanged', $this->showOnlyPrompts);
    }

    public function toggleDueFilter(): void
    {
        $this->showOnlyDue = !$this->showOnlyDue;
        $this->dispatch('dueFilterChanged', $this->showOnlyDue);
    }

    public function clearFilters(): void
    {
        $this->searchQuery = '';
        $this->complexityFilter = 0.5;
        $this->languageFilter = 'all';
        $this->showOnlyPrompts = false;
        $this->showOnlyDue = false;
        $this->searchResults = [];
        $this->resultsCount = 0;
        $this->dispatch('filtersCleared');
    }

    public function jumpToSentence(int $sentenceIndex): void
    {
        $this->dispatch('jumpToSentence', $sentenceIndex);
    }

    public function updatedSearchQuery(): void
    {
        if (empty($this->searchQuery)) {
            $this->clearSearch();
        }
    }

    public function clearSearch(): void
    {
        $this->searchResults = [];
        $this->resultsCount = 0;
        $this->dispatch('searchCleared');
    }

    public function updateTotalSentences(int $total): void
    {
        $this->totalSentences = $total;
    }
}