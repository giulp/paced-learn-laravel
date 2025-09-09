// Search functionality enhancements for Alpine.js
document.addEventListener('alpine:init', () => {
    Alpine.data('searchEnhancedTextReader', () => ({
        ...window.textReaderBase(),
        
        // Search-related properties
        isSearchPanelVisible: false,
        searchHighlights: [],
        
        init() {
            // Call the base init
            if (this.baseInit) {
                this.baseInit();
            }
            
            // Setup search-specific listeners
            this.setupSearchListeners();
            this.setupKeyboardShortcuts();
        },
        
        setupSearchListeners() {
            // Listen for Livewire events
            Livewire.on('scrollToSentence', (index) => {
                this.scrollToSentence(index);
            });
            
            Livewire.on('searchPanelToggled', (visible) => {
                this.isSearchPanelVisible = visible;
            });
        },
        
        setupKeyboardShortcuts() {
            document.addEventListener('keydown', (e) => {
                // Skip if user is typing in an input
                if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
                    return;
                }
                
                switch(e.key) {
                    case 'f':
                        if (e.ctrlKey || e.metaKey) {
                            e.preventDefault();
                            this.showSearch();
                        }
                        break;
                    case 'Escape':
                        this.clearHighlights();
                        break;
                    case 'ArrowDown':
                        if (e.ctrlKey) {
                            e.preventDefault();
                            this.jumpToNextHighlight();
                        }
                        break;
                    case 'ArrowUp':
                        if (e.ctrlKey) {
                            e.preventDefault();
                            this.jumpToPrevHighlight();
                        }
                        break;
                }
            });
        },
        
        showSearch() {
            this.$wire.emit('showSearch');
        },
        
        scrollToSentence(index) {
            const element = document.getElementById(`frase-${index}`);
            if (element && this.$refs.scroller) {
                const scroller = this.$refs.scroller;
                const elementRect = element.getBoundingClientRect();
                const scrollerRect = scroller.getBoundingClientRect();
                
                // Calculate the position relative to the scroller
                const relativeTop = elementRect.top - scrollerRect.top + scroller.scrollTop;
                const targetScrollTop = relativeTop - (scroller.clientHeight / 2);
                
                scroller.scrollTo({
                    top: Math.max(0, targetScrollTop),
                    behavior: 'smooth'
                });
                
                // Add a temporary highlight effect
                this.highlightElement(element);
            }
        },
        
        highlightElement(element) {
            element.classList.add('search-highlight-flash');
            setTimeout(() => {
                element.classList.remove('search-highlight-flash');
            }, 2000);
        },
        
        clearHighlights() {
            document.querySelectorAll('.search-match, .filter-highlight, .search-highlight-flash')
                .forEach(el => {
                    el.classList.remove('search-match', 'filter-highlight', 'search-highlight-flash');
                });
            this.$wire.emit('searchCleared');
        },
        
        jumpToNextHighlight() {
            const highlights = Array.from(document.querySelectorAll('.search-match, .filter-highlight'));
            if (highlights.length === 0) return;
            
            const currentIndex = this.highlightedSections?.[0] || 0;
            const currentEl = highlights.find(el => parseInt(el.dataset.index) === currentIndex);
            const currentHighlightIndex = highlights.indexOf(currentEl);
            
            const nextIndex = (currentHighlightIndex + 1) % highlights.length;
            const nextEl = highlights[nextIndex];
            
            if (nextEl) {
                const sentenceIndex = parseInt(nextEl.dataset.index);
                this.$wire.jumpToSentence(sentenceIndex);
            }
        },
        
        jumpToPrevHighlight() {
            const highlights = Array.from(document.querySelectorAll('.search-match, .filter-highlight'));
            if (highlights.length === 0) return;
            
            const currentIndex = this.highlightedSections?.[0] || 0;
            const currentEl = highlights.find(el => parseInt(el.dataset.index) === currentIndex);
            const currentHighlightIndex = highlights.indexOf(currentEl);
            
            const prevIndex = currentHighlightIndex > 0 ? currentHighlightIndex - 1 : highlights.length - 1;
            const prevEl = highlights[prevIndex];
            
            if (prevEl) {
                const sentenceIndex = parseInt(prevEl.dataset.index);
                this.$wire.jumpToSentence(sentenceIndex);
            }
        }
    }));
});

// Add search highlight flash animation styles
const style = document.createElement('style');
style.textContent = `
    .search-highlight-flash {
        background-color: #fde047 !important;
        animation: searchFlash 2s ease-in-out;
    }
    
    @keyframes searchFlash {
        0% { background-color: #fde047; }
        50% { background-color: #facc15; }
        100% { background-color: transparent; }
    }
`;
document.head.appendChild(style);
