
<div class="text-reader-container" 
         x-data="textReader()" 
         x-init="init()"
         wire:key="text-reader-{{ $baseText->id }}">
     
    <!-- Header Section -->
    <div class="reader-header">
        <div class="text-info">
            <h1 class="text-title">{{ $baseText->title }}</h1>
            <div class="text-meta">
                <span class="author">{{ $baseText->user->name ?? 'Unknown' }}</span>
                <span class="date">{{ $baseText->created_at ? $baseText->created_at->format('M j, Y') : 'Unknown' }}</span>
                <span class="position-indicator">Section {{ $this->position ?? 1 }} of {{ count($this->getEnhancedFrasi()) }}</span>
            </div>
            
            <!-- Enhanced Statistics Bar -->
            <div class="stats-bar" x-data="{ showStats: false }">
                <button @click="showStats = !showStats" class="stats-toggle">
                    📊 Stats <span x-text="showStats ? '▼' : '▶'"></span>
                </button>
                
                <div x-show="showStats" x-transition class="stats-panel">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-label">📖 Reading Time</span>
                            <span class="stat-value">{{ $this->getTextStatistics()['estimatedReadingTime'] ?? 'N/A' }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">📝 Words</span>
                            <span class="stat-value">{{ number_format($this->getTextStatistics()['totalWords'] ?? 0) }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">🎯 Difficulty</span>
                            <span class="stat-value">{{ $this->getTextStatistics()['difficultyLevel'] ?? 'Unknown' }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">✅ Coverage</span>
                            <span class="stat-value">{{ $this->getTextStatistics()['promptCoverage'] ?? 0 }}%</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">⏰ Due Prompts</span>
                            <span class="stat-value">{{ $this->getTextStatistics()['duePrompts'] ?? 0 }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">📊 Progress</span>
                            <span class="stat-value">{{ number_format($this->getReadingProgress(), 1) }}%</span>
                        </div>
                    </div>
                    
                    @if(count($this->getKeyPhrases()) > 0)
                    <div class="key-phrases">
                        <h4>🔑 Key Phrases:</h4>
                        <div class="phrase-tags">
                            @foreach(array_slice($this->getKeyPhrases(), 0, 8) as $phrase)
                                <span class="phrase-tag">{{ $phrase }}</span>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        
        <div class="reader-actions">
            <button wire:click="previousState" class="btn btn-outline">
                ← Back
            </button>
        </div>
    </div>

    <!-- Search Panel -->
    @livewire('components.search-panel')

    <!-- Mode Controls -->
    <div class="mode-controls">
        <button wire:click="toggleReadMode" 
                class="btn {{ $readMode ? 'btn-primary' : 'btn-outline' }}"
                wire:loading.attr="disabled">
            📖 Read Mode
        </button>
        
        <button wire:click="togglePromptInsertMode"
                class="btn {{ $promptInsertMode ? 'btn-warning' : 'btn-outline' }}"
                wire:loading.attr="disabled">
            ✏️ Create Prompt
        </button>
        
        <button wire:click="toggleStudyMode"
                class="btn {{ $studyMode ? 'btn-success' : 'btn-outline' }}"
                wire:loading.attr="disabled">
            🎯 Study Mode
        </button>
        
        @if($promptInsertMode)
        <button wire:click="togglePromptForm"
                class="btn btn-secondary">
            {{ $promptFormVisible ? 'Cancel' : 'Add Prompt' }}
        </button>
        @endif
    </div>

    <!-- Main Content Area -->
    <div class="reader-content">
        
        <!-- Text Display -->
        <div class="text-container" 
             x-ref="scroller"
             wire:ignore.self
             data-mode="{{ $readMode ? 'read' : ($promptInsertMode ? 'prompt-insert' : 'study') }}">
             
            @foreach($this->getEnhancedFrasi() as $sentence)
                @php
                    $cssClasses = [];
                    if ($sentence['hasPrompt'] ?? false) $cssClasses[] = 'has-prompt';
                    if ($sentence['hasDuePrompt'] ?? false) $cssClasses[] = 'has-due-prompt';
                    if (($sentence['complexity'] ?? 0) > 0.7) $cssClasses[] = 'complex';
                    if (($sentence['metadata']['isQuestion'] ?? false)) $cssClasses[] = 'question';
                    if (($sentence['metadata']['isExclamation'] ?? false)) $cssClasses[] = 'exclamation';
                @endphp
                
                <span class="frase {{ implode(' ', $cssClasses) }}" 
                      id="frase-{{ $sentence['idx'] }}"
                      data-index="{{ $sentence['idx'] }}"
                      data-complexity="{{ number_format($sentence['complexity'] ?? 0, 2) }}"
                      data-word-count="{{ $sentence['wordCount'] ?? 0 }}"
                      data-language="{{ $sentence['metadata']['language'] ?? 'unknown' }}"
                      title="Complexity: {{ number_format(($sentence['complexity'] ?? 0) * 100, 1) }}% | Words: {{ $sentence['wordCount'] ?? 0 }}{{ ($sentence['hasPrompt'] ?? false) ? ' | Has Prompts' : '' }}{{ ($sentence['hasDuePrompt'] ?? false) ? ' | Due for Review' : '' }}"
                      x-bind:class="{
                          'highlighted': @js($highlightedSections).includes({{ $sentence['idx'] }}),
                          'clickable': @js($promptInsertMode)
                      }"
                      @if($promptInsertMode)
                          @click="$wire.updateHighlighting([{{ $sentence['idx'] }}])"
                      @endif
                      data-prompts="{{ json_encode($sentence['prompts'] ?? []) }}">
                    {{ $sentence['val'] }}{{ 
                        ($sentence['metadata']['isQuestion'] ?? false) ? '?' : 
                        (($sentence['metadata']['isExclamation'] ?? false) ? '!' : '.') 
                    }}
                    @if(!empty($sentence['prompts']))
                        <div class="prompt-tooltip" x-show="hoveredSentenceIndex === {{ $sentence['idx'] }}" x-transition>
                            <ul>
                                <template x-for="prompt in hoveredPrompts" :key="prompt.id">
                                    <li>
                                        <strong>Q:</strong> <span x-text="prompt.question"></span><br>
                                        <strong>A:</strong> <span x-text="prompt.answer"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    @endif
                </span>
            @endforeach
        </div>

        <!-- Prompt Creation Form -->
        @if($promptFormVisible)
        <div class="prompt-form-overlay" 
             x-show="$wire.promptFormVisible"
             x-transition.opacity>
            <div class="prompt-form-modal">
                <div class="modal-header">
                    <h3>Create New Prompt</h3>
                    <button wire:click="togglePromptForm" class="close-btn">×</button>
                </div>
                
                <form wire:submit.prevent="createPrompt">
                    <div class="form-group">
                        <label for="promptQuestion">Question</label>
                        <textarea wire:model="promptQuestion" 
                                  id="promptQuestion"
                                  class="form-control"
                                  rows="3" 
                                  placeholder="Enter your question..."
                                  required></textarea>
                        @error('promptQuestion') <span class="error">{{ $message }}</span> @enderror
                    </div>
                    
                    <div class="form-group">
                        <label for="promptAnswer">Answer</label>
                        <textarea wire:model="promptAnswer" 
                                  id="promptAnswer"
                                  class="form-control"
                                  rows="3" 
                                  placeholder="Enter the answer..."
                                  required></textarea>
                        @error('promptAnswer') <span class="error">{{ $message }}</span> @enderror
                    </div>
                    
                    <div class="selected-text" x-show="@js($highlightedSections).length > 0">
                        <h4>Associated with section:</h4>
                        <div class="highlighted-preview">
                            Section <span x-text="@js($highlightedSections)[0] || {{ $position }}"></span>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" 
                                class="btn btn-primary"
                                wire:loading.attr="disabled">
                            <span wire:loading.remove>Create Prompt</span>
                            <span wire:loading>Creating...</span>
                        </button>
                        <button type="button" 
                                wire:click="togglePromptForm"
                                class="btn btn-secondary">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        <!-- Study Mode Modal (Anki-style) -->
        @if($studyModalVisible && $currentPrompt)
        <div class="study-modal-overlay" 
             x-show="$wire.studyModalVisible"
             x-transition.opacity
             @click.away="false">
            <div class="study-modal anki-style">
                <div class="modal-header">
                    <h3>📚 Study Question</h3>
                    <div class="progress-indicator">
                        Section {{ $position }} of {{ count($this->getFrasi()) }}
                    </div>
                </div>
                
                <div class="modal-body">
                    <div class="question-section">
                        <h4>Question:</h4>
                        <p class="question-text">{{ $currentPrompt->question }}</p>
                        @if($currentPrompt->question_image)
                            <img src="{{ $currentPrompt->question_image }}" 
                                 class="question-image" alt="Question image">
                        @endif
                    </div>
                    
                    @if($showAnswer)
                        <div class="answer-section" x-show="$wire.showAnswer" x-transition>
                            <h4>Answer:</h4>
                            <p class="answer-text">{{ $currentPrompt->answer }}</p>
                            @if($currentPrompt->answer_image)
                                <img src="{{ $currentPrompt->answer_image }}" 
                                     class="answer-image" alt="Answer image">
                            @endif
                        </div>
                        
                        <div class="easiness-scoring">
                            <h4>How difficult was this?</h4>
                            <div class="score-buttons">
                                <button wire:click="submitEasinessScore(1)" 
                                        class="btn btn-danger btn-score">
                                    1 - Very Hard
                                </button>
                                <button wire:click="submitEasinessScore(2)" 
                                        class="btn btn-warning btn-score">
                                    2 - Hard
                                </button>
                                <button wire:click="submitEasinessScore(3)" 
                                        class="btn btn-secondary btn-score">
                                    3 - Normal
                                </button>
                                <button wire:click="submitEasinessScore(4)" 
                                        class="btn btn-info btn-score">
                                    4 - Easy
                                </button>
                                <button wire:click="submitEasinessScore(5)" 
                                        class="btn btn-success btn-score">
                                    5 - Very Easy
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="answer-actions">
                            <button wire:click="revealAnswer" 
                                    class="btn btn-primary btn-lg reveal-btn">
                                Show Answer
                            </button>
                        </div>
                    @endif
                </div>
                
                <div class="modal-footer">
                    <div class="prompt-info">
                        <span class="repetitions">
                            🔄 Repetitions: {{ $currentPrompt->repetitions }}
                        </span>
                        <span class="interval">
                            📅 Next review: {{ $currentPrompt->interval }} days
                        </span>
                        <span class="easiness">
                            ⭐ Difficulty: {{ number_format($currentPrompt->easyness, 2) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Status Messages -->
    @if (session()->has('message'))
        <div class="alert alert-success" x-data x-init="setTimeout(() => $el.remove(), 3000)">
            {{ session('message') }}
        </div>
    @endif

    <!-- Loading Indicator -->
    <div class="loading-overlay" wire:loading.delay>
        <div class="spinner"></div>
        <span>Processing...</span>
    </div>

    <!-- Inline Styles for immediate functionality -->
    <style>
    .text-reader-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 1rem;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .reader-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .text-title {
        font-size: 1.5rem;
        font-weight: bold;
        margin: 0;
        color: #111827;
    }

    .text-meta {
        display: flex;
        gap: 1rem;
        margin-top: 0.5rem;
        color: #6b7280;
        font-size: 0.875rem;
    }

    .mode-controls {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }

    .btn {
        padding: 0.5rem 1rem;
        border-radius: 0.375rem;
        font-size: 0.875rem;
        font-weight: 500;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-primary { background: #3b82f6; color: white; }
    .btn-warning { background: #f59e0b; color: white; }
    .btn-success { background: #10b981; color: white; }
    .btn-danger { background: #ef4444; color: white; }
    .btn-info { background: #06b6d4; color: white; }
    .btn-secondary { background: #6b7280; color: white; }
    .btn-outline { background: white; border-color: #d1d5db; color: #374151; }

    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    .text-container {
        background: white;
        border-radius: 0.5rem;
        padding: 2rem;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        line-height: 1.8;
        font-size: 1.1rem;
        max-height: 70vh;
        overflow-y: auto;
    }

    .frase {
        display: inline;
        transition: background-color 0.2s ease;
        padding: 0.125rem 0.25rem;
        margin: 0.125rem;
        border-radius: 0.25rem;
    }

    .frase.highlighted {
        background-color: #fef3c7;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    .frase.has-prompt {
        border-bottom: 2px solid #10b981;
    }

    .text-container[data-mode="prompt-insert"] .frase.clickable {
        cursor: pointer;
    }

    .text-container[data-mode="prompt-insert"] .frase.clickable:hover {
        background-color: rgba(59, 130, 246, 0.1);
    }

    .prompt-form-overlay, .study-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
    }

    .prompt-form-modal, .study-modal {
        background: white;
        border-radius: 0.5rem;
        padding: 1.5rem;
        width: 90%;
        max-width: 500px;
        max-height: 90vh;
        overflow-y: auto;
    }

    .study-modal {
        max-width: 600px;
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .close-btn {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6b7280;
    }

    .form-group {
        margin-bottom: 1rem;
    }

    .form-control {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
        font-size: 1rem;
    }

    .form-actions {
        display: flex;
        gap: 0.5rem;
        justify-content: flex-end;
        margin-top: 1rem;
    }

    .score-buttons {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .btn-score {
        justify-self: stretch;
        text-align: left;
    }

    .reveal-btn {
        width: 100%;
        padding: 1rem;
        font-size: 1.125rem;
    }

    .prompt-info {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        font-size: 0.875rem;
        color: #6b7280;
    }

    .alert {
        padding: 1rem;
        margin-bottom: 1rem;
        border-radius: 0.375rem;
    }

    .alert-success {
        background-color: #d1fae5;
        color: #065f46;
        border: 1px solid #10b981;
    }

    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(255, 255, 255, 0.8);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        z-index: 999;
    }

    .spinner {
        width: 2rem;
        height: 2rem;
        border: 3px solid #e5e7eb;
        border-top-color: #3b82f6;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    .error {
        color: #ef4444;
        font-size: 0.875rem;
        margin-top: 0.25rem;
    }

    .highlighted-preview {
        background: #f3f4f6;
        padding: 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.875rem;
        color: #6b7280;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .reader-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .mode-controls {
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
        }
        
        .text-container {
            padding: 1rem;
            font-size: 1rem;
        }
        
        .prompt-form-modal,
        .study-modal {
            width: 95%;
            padding: 1rem;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .score-buttons {
            flex-direction: row;
            justify-content: space-between;
        }
        
        .btn-score {
            flex: 1;
            margin: 0 0.25rem;
        }
    }
    
    .stats-bar {
        position: relative;
    }
    
    .stats-panel {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        padding: 1rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        z-index: 10;
        margin-top: 0.5rem;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .stat-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .stat-label {
        font-size: 0.75rem;
        color: #6b7280;
        margin-bottom: 0.25rem;
    }
    
    .stat-value {
        font-weight: 600;
        font-size: 0.875rem;
        color: #111827;
    }
    
    .key-phrases {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e5e7eb;
    }
    
    .phrase-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .phrase-tag {
        background: #f3f4f6;
        color: #374151;
        padding: 0.25rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.75rem;
    }
    
    .highlighting-controls {
        margin-bottom: 1rem;
    }
    
    .highlight-toggle {
        background: #f9fafb;
        border: 1px solid #d1d5db;
        padding: 0.5rem 1rem;
        border-radius: 0.375rem;
        cursor: pointer;
        font-size: 0.875rem;
    }
    
    .highlight-options {
        margin-top: 0.5rem;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 0.375rem;
        border: 1px solid #d1d5db;
    }
    
    .highlight-modes {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    
    .highlight-mode-btn {
        padding: 0.25rem 0.5rem;
        border: 1px solid #d1d5db;
        background: white;
        border-radius: 0.25rem;
        cursor: pointer;
        font-size: 0.75rem;
    }
    
    .highlight-mode-btn.active,
    .highlight-mode-btn:hover {
        background: #3b82f6;
        color: white;
        border-color: #3b82f6;
    }
    
    .highlight-options-panel {
        margin-bottom: 1rem;
    }
    
    .highlight-options-panel label {
        display: block;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .highlight-options-panel input[type="range"] {
        width: 100%;
        height: 0.25rem;
        background: #d1d5db;
        border-radius: 0.125rem;
        outline: none;
    }
    
    .highlight-options-panel input[type="range"]::-webkit-slider-thumb {
        appearance: none;
        width: 1rem;
        height: 1rem;
        background: #3b82f6;
        border-radius: 50%;
        cursor: pointer;
    }
    
    .highlight-stats {
        text-align: center;
        font-size: 0.75rem;
        color: #6b7280;
        padding-top: 0.5rem;
        border-top: 1px solid #e5e7eb;
    }
    
    .has-prompt::after {
        content: " 📝";
        font-size: 0.75rem;
    }
    
    .has-due-prompt::after {
        content: " ⏰";
        font-size: 0.75rem;
        color: #ef4444;
    }
    
    .complex {
        font-weight: 600;
    }
    
    .question::after {
        content: "?";
        color: #3b82f6;
        font-weight: bold;
    }
    
    .exclamation::after {
        content: "!";
        color: #ef4444;
        font-weight: bold;
    }
    
    .frase:hover {
        background-color: rgba(59, 130, 246, 0.05);
    }
    
    .clickable {
        cursor: pointer;
    }
    
    .search-match {
        background-color: #dbeafe;
        border-radius: 0.25rem;
    }
    
    .filter-highlight {
        background-color: #fef3c7;
        border-left: 3px solid #f59e0b;
    }
    
    /* Mode-specific highlight colors */
    .highlight-complexity {
        background-color: #dbeafe;
        border-left: 3px solid #3b82f6;
    }
    
    .highlight-prompts {
        background-color: #d1fae5;
        border-left: 3px solid #10b981;
    }
    
    .highlight-due {
        background-color: #fee2e2;
        border-left: 3px solid #ef4444;
    }
    
    .highlight-questions {
        background-color: #e0e7ff;
        border-left: 3px solid #8b5cf6;
    }
    
    .highlight-exclamations {
        background-color: #fef3c7;
        border-left: 3px solid #f59e0b;
    }
    
    .highlight-language {
        background-color: #f0f9ff;
        border-left: 3px solid #06b6d4;
    }
    
    .highlight-length {
        background-color: #f3f4f6;
        border-left: 3px solid #6b7280;
    }
    
    .progress-indicator {
        font-size: 0.875rem;
        color: #6b7280;
    }
    
    .question-text,
    .answer-text {
        font-size: 1.1rem;
        line-height: 1.6;
        margin: 1rem 0;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 0.5rem;
        border-left: 4px solid #3b82f6;
    }
    
    .answer-text {
        border-left-color: #10b981;
    }
    
    .question-image,
    .answer-image {
        max-width: 100%;
        height: auto;
        border-radius: 0.5rem;
        margin: 1rem 0;
    }
    
    .easiness-scoring {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e5e7eb;
    }
    
    .modal-footer {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e5e7eb;
        text-align: center;
    }
    
    .toast {
        position: fixed;
        top: 20px;
        right: 20px;
        background: white;
        border-radius: 0.5rem;
        padding: 1rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        border-left: 4px solid #10b981;
        opacity: 0;
        transform: translateX(100%);
        transition: all 0.3s ease;
        z-index: 1001;
        min-width: 300px;
    }
    
    .toast.show {
        opacity: 1;
        transform: translateX(0);
    }
    
    .toast-content {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .toast-icon {
        font-size: 1.25rem;
    }
    
    .toast-message {
        font-weight: 500;
        color: #374151;
    }

    .frase {
        position: relative; /* Needed for tooltip positioning */
    }

    .prompt-tooltip {
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        background-color: #333;
        color: white;
        padding: 0.5rem;
        border-radius: 0.375rem;
        font-size: 0.875rem;
        width: max-content;
        max-width: 300px;
        z-index: 20;
        margin-bottom: 0.5rem;
        text-align: left;
    }

    .prompt-tooltip ul {
        margin: 0;
        padding: 0 0 0 1rem;
    }

    .prompt-tooltip::after {
        content: '';
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        border-width: 5px;
        border-style: solid;
        border-color: #333 transparent transparent transparent;
    }
    </style>
    
<!-- Include JavaScript -->
<script src="{{ asset('js/text-reader.js') }}" defer></script>

<script>
// Make sure textReader is available globally for Alpine
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.textReader === 'undefined') {
        console.log('textReader not found, defining basic version');
        window.textReader = function() {
            return {
                position: 0,
                highlightedSections: [],
                studyMode: false,
                studyModalVisible: false,
                promptInsertMode: false,
                scrollingPaused: false,
                
                init() {
                    console.log('Basic textReader initialized');
                    this.highlightedSections = @json($highlightedSections);
                    this.position = {{ $position }};
                    this.promptInsertMode = {{ $promptInsertMode ? 'true' : 'false' }};
                },
                
                updateHighlighting(sections) {
                    this.highlightedSections = sections;
                    if (this.$wire) {
                        this.$wire.call('updateHighlighting', sections);
                    }
                }
            }
        };
    }
});
</script>
