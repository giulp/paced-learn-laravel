/**
 * Text Reader Alpine.js Component
 * Handles scroll management, position tracking, and interactive features
 */

document.addEventListener('DOMContentLoaded', function() {
    // Define the Alpine.js component
    window.textReader = function() {
        return {
            // State
            position: 0,
            highlightedSections: [],
            studyMode: false,
            studyModalVisible: false,
            promptInsertMode: false,
            scrollingPaused: false,
            
            // Internal state
            scrollTimeout: null,
            lastScrollTop: 0,
            
            // Initialization
            init() {
                console.log('Text Reader initialized');
                this.setupScrollListener();
                this.setupStudyModeListeners();
                this.setupKeyboardShortcuts();
                
                this.debouncedApplyHighlighting = this.debounce(() => {
                    this.$wire.call('applyHighlighting');
                }, 300);
                // Initialize position and highlighting
                this.$nextTick(() => {
                    this.updateVisibleSections();
                });
            },
            
            // Scroll Management
            setupScrollListener() {
                const scroller = this.$refs.scroller;
                if (!scroller) return;
                
                // Debounced scroll handler
                scroller.addEventListener('scroll', (e) => {
                    if (this.scrollingPaused) {
                        e.preventDefault();
                        return;
                    }
                    
                    clearTimeout(this.scrollTimeout);
                    this.scrollTimeout = setTimeout(() => {
                        this.updateVisibleSections();
                    }, 37); // 37ms debounce for smooth performance
                });
                
                // Wheel event handler for direction detection
                scroller.addEventListener('wheel', (e) => {
                    if (this.scrollingPaused) {
                        e.preventDefault();
                        return;
                    }
                    this.handleWheelScroll(e);
                });
                
                // Touch events for mobile
                let startY = 0;
                scroller.addEventListener('touchstart', (e) => {
                    startY = e.touches[0].clientY;
                });
                
                scroller.addEventListener('touchmove', (e) => {
                    if (this.scrollingPaused) {
                        e.preventDefault();
                        return;
                    }
                });
                
                console.log('Scroll listeners setup complete');
            },
            
            // Handle wheel scrolling with direction detection
            handleWheelScroll(e) {
                const deltaY = e.deltaY;
                const scroller = this.$refs.scroller;
                
                // Update visible sections based on scroll direction
                setTimeout(() => {
                    this.updateVisibleSections(deltaY > 0 ? 'down' : 'up');
                }, 10);
            },
            
            // Update visible sections and position
            updateVisibleSections(scrollDirection = null) {
                const visibleElements = this.getVisibleElements();
                const sectionIndexes = visibleElements.map(el => 
                    parseInt(el.dataset.index)
                ).filter(index => !isNaN(index));
                
                if (sectionIndexes.length === 0) return;
                
                // Update highlighted sections
                this.highlightedSections = sectionIndexes.slice(0, 5); // Limit to 5 sections
                
                // Update position based on scroll direction (mimicking Angular behavior)
                let newPosition;
                if (scrollDirection === 'down') {
                    newPosition = Math.min(sectionIndexes[0] + 2, this.getMaxPosition());
                } else if (scrollDirection === 'up') {
                    newPosition = Math.max(sectionIndexes[0] - 1, 0);
                } else {
                    newPosition = sectionIndexes[0];
                }
                
                // Only update if position changed significantly
                if (Math.abs(newPosition - this.position) >= 1) {
                    this.position = newPosition;
                    this.updateLivewirePosition();
                }
                
                // Update Livewire component with highlighted sections
                this.$wire.updateHighlighting(this.highlightedSections);
            },
            
            // Get elements currently visible in the container
            getVisibleElements() {
                const scroller = this.$refs.scroller;
                const sentences = Array.from(scroller.querySelectorAll('.frase'));
                
                return sentences.filter(el => {
                    const rect = el.getBoundingClientRect();
                    const containerRect = scroller.getBoundingClientRect();
                    
                    // Element is visible if it overlaps with container
                    return rect.bottom > containerRect.top && 
                           rect.top < containerRect.bottom;
                });
            },
            
            // Get maximum position
            getMaxPosition() {
                const scroller = this.$refs.scroller;
                const sentences = scroller.querySelectorAll('.frase');
                return sentences.length - 1;
            },
            
            // Update Livewire component position
            updateLivewirePosition() {
                if (this.$wire) {
                    this.$wire.updatePosition(this.position);
                }
            },
            
            // Study Mode Event Listeners
            setupStudyModeListeners() {
                // Listen for Livewire events
                if (this.$wire) {
                    this.$wire.on('pauseScrolling', () => {
                        console.log('Pausing scroll');
                        this.scrollingPaused = true;
                        this.studyModalVisible = true;
                    });
                    
                    this.$wire.on('resumeScrolling', () => {
                        console.log('Resuming scroll');
                        this.scrollingPaused = false;
                        this.studyModalVisible = false;
                    });
                    
                    this.$wire.on('studyComplete', (message) => {
                        this.showFeedback(message);
                    });
                    
                    this.$wire.on('modeChanged', (mode, active) => {
                        console.log(`Mode changed: ${mode} = ${active}`);
                        if (mode === 'study') {
                            this.studyMode = active;
                        } else if (mode === 'promptInsert') {
                            this.promptInsertMode = active;
                        }
                        
                        // Update highlighting when mode changes
                        this.$nextTick(() => {
                            this.updateVisibleSections();
                        });
                    });
                }
            },
            
            // Keyboard Shortcuts
            setupKeyboardShortcuts() {
                document.addEventListener('keydown', (e) => {
                    // Only handle shortcuts when not in form fields
                    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
                        return;
                    }
                    
                    switch(e.key) {
                        case 'r':
                            e.preventDefault();
                            this.$wire.toggleReadMode();
                            break;
                        case 'p':
                            e.preventDefault();
                            this.$wire.togglePromptInsertMode();
                            break;
                        case 's':
                            e.preventDefault();
                            this.$wire.toggleStudyMode();
                            break;
                        case 'Escape':
                            e.preventDefault();
                            if (this.studyModalVisible) {
                                // Close study modal (if allowed)
                            } else {
                                this.$wire.toggleReadMode();
                            }
                            break;
                        case 'Enter':
                            if (this.studyModalVisible && !this.$wire.showAnswer) {
                                e.preventDefault();
                                this.$wire.revealAnswer();
                            }
                            break;
                        case '1':
                        case '2':
                        case '3':
                        case '4':
                        case '5':
                            if (this.studyModalVisible && this.$wire.showAnswer) {
                                e.preventDefault();
                                const score = parseInt(e.key);
                                this.$wire.submitEasinessScore(score);
                            }
                            break;
                        case 'h':
                            if (e.ctrlKey || e.metaKey) {
                                e.preventDefault();
                                this.$wire.emit('toggleHighlighting');
                            }
                            break;
                        case '1':
                            if (e.altKey) {
                                e.preventDefault();
                                this.$wire.set('currentHighlightMode', 'complexity');
                            }
                            break;
                        case '2':
                            if (e.altKey) {
                                e.preventDefault();
                                this.$wire.set('currentHighlightMode', 'prompts');
                            }
                            break;
                        case '3':
                            if (e.altKey) {
                                e.preventDefault();
                                this.$wire.set('currentHighlightMode', 'due');
                            }
                            break;
                        case '4':
                            if (e.altKey) {
                                e.preventDefault();
                                this.$wire.set('currentHighlightMode', 'questions');
                            }
                            break;
                        case '5':
                            if (e.altKey) {
                                e.preventDefault();
                                this.$wire.set('currentHighlightMode', 'exclamations');
                            }
                            break;
                        case '6':
                            if (e.altKey) {
                                e.preventDefault();
                                this.$wire.set('currentHighlightMode', 'language');
                            }
                            break;
                        case '7':
                            if (e.altKey) {
                                e.preventDefault();
                                this.$wire.set('currentHighlightMode', 'length');
                            }
                            break;
                        case '0':
                            if (e.altKey) {
                                e.preventDefault();
                                this.$wire.set('currentHighlightMode', 'none');
                            }
                            break;
                    }
                });
            },

            debounce: function(func, wait) {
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
            
            // Utility: Show feedback toast
            showFeedback(message) {
                const toast = document.createElement('div');
                toast.className = 'toast success';
                toast.innerHTML = `
                    <div class="toast-content">
                        <span class="toast-icon">✅</span>
                        <span class="toast-message">${message}</span>
                    </div>
                `;
                
                // Add toast styles if not already present
                this.ensureToastStyles();
                
                document.body.appendChild(toast);
                
                // Animate in
                setTimeout(() => toast.classList.add('show'), 10);
                
                // Remove after delay
                setTimeout(() => {
                    toast.classList.remove('show');
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            },
            
            // Ensure toast styles are available
            ensureToastStyles() {
                if (document.getElementById('toast-styles')) return;
                
                const style = document.createElement('style');
                style.id = 'toast-styles';
                style.textContent = `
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
                `;
                document.head.appendChild(style);
            },
            
            // Helper: Get highlight style for sentence
            getHighlightStyle(sectionIndex) {
                if (this.highlightedSections.includes(sectionIndex)) {
                    return 'background-color: #fef3c7;';
                }
                return '';
            },
            
            // Helper: Check if section is highlighted
            isSectionHighlighted(sectionIndex) {
                return this.highlightedSections.includes(sectionIndex);
            },
            
            // Debug: Log current state
            logState() {
                console.log('Text Reader State:', {
                    position: this.position,
                    highlightedSections: this.highlightedSections,
                    studyMode: this.studyMode,
                    promptInsertMode: this.promptInsertMode,
                    scrollingPaused: this.scrollingPaused
                });
            },
                // Livewire integration for highlighting updates
                init() {
                    // Existing init code...
                    console.log('Text Reader JS: Initializing Livewire hooks for highlighting');
                    
                    // Proper Livewire hook registration
                    Livewire.hook('component.init', () => {
                        console.log('Text Reader JS: Livewire component initialized');
                    });
                    
                    Livewire.hook('message.processed', (message, component) => {
                        console.log('Text Reader JS: Message processed, checking for highlighting data');
                        if (message.update && (message.update.currentHighlightMode !== undefined || message.update.highlightedSections !== undefined)) {
                            const mode = message.update.currentHighlightMode || 'none';
                            const sections = message.update.highlightedSections || [];
                            console.log('Text Reader JS: Applying highlighting - mode:', mode, 'sections:', sections);
                            this.applySentenceHighlighting(mode, sections);
                        }
                    });
                },

            applySentenceHighlighting: function(mode, sections) {
                console.log('Text Reader JS: applySentenceHighlighting called with mode:', mode, 'sections:', sections.length);
                // Clear existing highlights
                this.clearSentenceHighlights();
                
                if (mode === 'none' || !sections.length) {
                    console.log('Text Reader JS: No highlighting applied (none or empty sections)');
                    return;
                }
                
                let appliedCount = 0;
                sections.forEach(index => {
                    const sentence = this.$refs.scroller?.querySelector(`.frase[data-index="${index}"]`);
                    if (sentence) {
                        sentence.classList.add('highlighted');
                        appliedCount++;
                    }
                });
                console.log('Text Reader JS: Applied "highlighted" class to', appliedCount, 'sentences');
            },

            debounce: function(func, wait) {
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

            clearSentenceHighlights: function() {
                console.log('Text Reader JS: Clearing sentence highlights');
                if (!this.$refs.scroller) {
                    console.warn('Text Reader JS: No scroller ref found for clearing highlights');
                    return;
                }
                const highlights = this.$refs.scroller.querySelectorAll('.search-match, .filter-highlight, .highlighted');
                console.log('Text Reader JS: Found', highlights.length, 'highlight elements to clear');
                highlights.forEach(el => {
                    el.classList.remove('search-match', 'filter-highlight', 'highlighted');
                });
            },

            // Debounced threshold update
            debouncedApplyHighlighting: null
        };

    };
});

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { textReader };
}
