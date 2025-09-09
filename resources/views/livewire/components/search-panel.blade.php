<div class="search-panel" x-data="{ showPanel: false, searchQuery: '', searchType: 'content', results: [] }" role="search" aria-label="Search Panel">
    <div class="search-header">
        <button @click="showPanel = !showPanel" class="search-toggle" :aria-expanded="showPanel">
            <span class="search-icon">🔍</span>
            <span class="search-title">Search & Filter</span>
            <span class="results-badge" x-show="results.length > 0" x-text="results.length"></span>
            <span x-text="showPanel ? '▲' : '▼'"></span>
        </button>
    </div>
    
    <div x-show="showPanel" x-transition class="search-content">
        <!-- Search Input -->
        <div class="search-input-group">
            <div class="search-input-wrapper">
                <input 
                    type="text" 
                    x-model="searchQuery" 
                    class="search-input" 
                    placeholder="Search sentences..."
                    @keyup.enter="$wire.handleSearch(searchQuery, searchType)"
                    @input.debounce.300ms="searchQuery.length > 2 ? $wire.handleSearch(searchQuery, searchType) : results = []"
                >
                <button @click="searchQuery = ''; results = []" class="clear-search-btn" x-show="searchQuery.length > 0">×</button>
            </div>
            
            <select x-model="searchType" class="search-type">
                <option value="content">Content</option>
                <option value="complexity">Complexity</option>
                <option value="prompts">Prompts</option>
            </select>
            
            <button @click="$wire.handleSearch(searchQuery, searchType)" class="search-btn">Search</button>
        </div>
        
        <!-- Filters -->
        <div class="filters-grid">
            <div class="filter-item">
                <label class="filter-label">
                    Complexity Threshold
                    <span class="filter-value" x-text="'≥ ' + Math.round($wire.complexityFilter * 100) + '%'"></span>
                </label>
                <input type="range" wire:model.live="complexityFilter" class="complexity-slider" min="0" max="1" step="0.1">
                <div class="slider-labels">
                    <span>Easy</span>
                    <span>Hard</span>
                </div>
            </div>
            
            <div class="filter-item">
                <label class="filter-label">
                    Language
                    <span class="filter-value" x-text="$wire.languageFilter || 'All'"></span>
                </label>
                <select wire:model.live="languageFilter" class="language-select">
                    <option value="">All Languages</option>
                    <option value="en">English</option>
                    <option value="it">Italian</option>
                    <option value="es">Spanish</option>
                </select>
            </div>
            
            <div class="filter-item">
                <div class="filter-toggles">
                    <label class="toggle-filter">
                    <input type="checkbox" wire:model.live="showOnlyPrompts" class="toggle-checkbox">
                        <span class="toggle-label">Prompts Only</span>
                        <span class="toggle-switch"></span>
                    </label>
                    <label class="toggle-filter">
                    <input type="checkbox" wire:model.live="showOnlyDue" class="toggle-checkbox">
                        <span class="toggle-label">Due Prompts</span>
                        <span class="toggle-switch"></span>
                    </label>
                </div>
            </div>
        </div>
        
        <!-- Search Results -->
        <div class="search-results" x-show="results.length > 0">
            <div class="results-header">
                <h3 class="results-title">Found <span class="results-count" x-text="results.length"></span> results</h3>
            </div>
            <div class="results-list">
                <template x-for="result in results" :key="result.idx">
                    <div class="search-result-item" @click="$wire.jumpToSentence(result.idx)">
                        <div class="result-content" x-html="result.val"></div>
                        <div class="result-meta">
                            <span class="result-section">Section <span x-text="result.idx + 1"></span></span>
                            <span class="result-complexity" x-text="'Complexity: ' + (result.complexity * 100).toFixed(1) + '%'"></span>
                            <span x-show="result.hasPrompt" class="result-has-prompt">Has Prompt</span>
                            <span x-show="result.hasDuePrompt" class="result-due">Due</span>
                        </div>
                    </div>
                </template>
                <div class="no-results" x-show="results.length === 0 && searchQuery.length > 0">
                    <p>No results found for "<span x-text="searchQuery"></span>"</p>
                    <p class="no-results-hint">Try adjusting your search terms or filters.</p>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="search-actions">
            <button wire:click="clearAllFilters" class="clear-filters-btn">Clear All Filters</button>
            <div class="results-summary" x-show="results.length > 0">
                Showing <span x-text="results.length"></span> of {{ $totalSentences }} sentences
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('livewire:load', function () {
        Livewire.hook('message.processed', (message, component) => {
            if (component.name === 'search-panel') {
                // Update results from Livewire
                if (message.response.results) {
                    // Handle results update
                }
            }
        });
    });
</script>
@endpush
