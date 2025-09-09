/**
 * Text Reader Alpine.js Component
 * Handles scroll management, position tracking, and interactive features
 */

window.textReader = function() {
    return {
        // State
        position: 0,
        highlightedSections: [],
        studyMode: false,
        studyModalVisible: false,
        promptInsertMode: false,
        scrollingPaused: false,
        hoveredSentenceIndex: null,
        hoveredPrompts: [],
        mode: 'read', // Add mode property
        
        // Internal state
        scrollTimeout: null,
        lastScrollTop: 0,
        debouncedApplyHighlighting: null,
        
        // Initialization
        init() {
            console.log('Text Reader initialized');
            
            this.debouncedApplyHighlighting = this.debounce(() => {
                this.$wire.call('applyHighlighting');
            }, 300);

            this.$nextTick(() => {
                console.log('Running setup in $nextTick');
                this.mode = this.$refs.scroller.dataset.mode; // Initialize mode
                this.setupScrollListener();
                this.setupStudyModeListeners();
                this.setupKeyboardShortcuts();
                this.setupTooltipListener();
                this.updateVisibleSections();
            });

            Livewire.hook('message.processed', (message, component) => {
                if (message.update && (message.update.currentHighlightMode !== undefined || message.update.highlightedSections !== undefined)) {
                    const mode = message.update.currentHighlightMode || 'none';
                    const sections = message.update.highlightedSections || [];
                    this.applySentenceHighlighting(mode, sections);
                }
            });

            // Listen for mode changes from Livewire
            this.$wire.on('modeChanged', (params) => {
                const [newMode, isActive] = params;
                if (isActive) {
                    this.mode = newMode;
                } else {
                    // When a mode is deactivated, we revert to read mode.
                    this.mode = 'read';
                }
                console.log('Mode changed to:', this.mode);
            });
        },
        
        // Event Listeners Setup
        setupScrollListener() {
            const scroller = this.$refs.scroller;
            if (!scroller) return;
            
            scroller.addEventListener('scroll', (e) => {
                if (this.scrollingPaused) return;
                clearTimeout(this.scrollTimeout);
                this.scrollTimeout = setTimeout(() => this.updateVisibleSections(), 50);
            });
        },

        setupTooltipListener() {
            const scroller = this.$refs.scroller;
            if (!scroller) return;

            scroller.addEventListener('mouseover', (e) => {
                if (this.mode !== 'read') {
                    this.hoveredSentenceIndex = null;
                    this.hoveredPrompts = [];
                    return;
                }
                const sentence = e.target.closest('.frase');
                if (sentence && sentence.dataset.prompts) {
                    try {
                        const prompts = JSON.parse(sentence.dataset.prompts);
                        if (prompts.length > 0) {
                            this.hoveredSentenceIndex = parseInt(sentence.dataset.index);
                            this.hoveredPrompts = prompts;
                        }
                    } catch (e) { /* ignore */ }
                }
            });

            scroller.addEventListener('mouseout', (e) => {
                const sentence = e.target.closest('.frase');
                if (sentence) {
                    this.hoveredSentenceIndex = null;
                    this.hoveredPrompts = [];
                }
            });
        },

        setupStudyModeListeners() {
            if (!this.$wire) return;
            this.$wire.on('pauseScrolling', () => { this.scrollingPaused = true; });
            this.$wire.on('resumeScrolling', () => { this.scrollingPaused = false; });
        },

        setupKeyboardShortcuts() {
            document.addEventListener('keydown', (e) => {
                if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
                // Add shortcut handling logic here if needed
            });
        },

        // Core Logic
        updateVisibleSections() {
            const visibleElements = this.getVisibleElements();
            const sectionIndexes = visibleElements.map(el => parseInt(el.dataset.index));
            if (sectionIndexes.length === 0) return;

            this.highlightedSections = sectionIndexes.slice(0, 5);
            this.position = sectionIndexes[0];
            this.$wire.updatePosition(this.position);
        },

        getVisibleElements() {
            const scroller = this.$refs.scroller;
            const sentences = Array.from(scroller.querySelectorAll('.frase'));
            return sentences.filter(el => {
                const rect = el.getBoundingClientRect();
                const containerRect = scroller.getBoundingClientRect();
                return rect.bottom > containerRect.top && rect.top < containerRect.bottom;
            });
        },

        applySentenceHighlighting(mode, sections) {
            this.clearSentenceHighlights();
            if (mode === 'none' || !sections.length) return;
            sections.forEach(index => {
                const sentence = this.$refs.scroller?.querySelector(`.frase[data-index="${index}"]`);
                if (sentence) sentence.classList.add('highlighted');
            });
        },

        clearSentenceHighlights() {
            this.$refs.scroller?.querySelectorAll('.highlighted').forEach(el => {
                el.classList.remove('highlighted');
            });
        },

        // Utilities
        debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },
    };
};

if (typeof module !== 'undefined' && module.exports) {
    module.exports = { textReader };
}
