# TASK 3.2 Steps 2 & 6: BaseTextReader Modifications Documentation

## Overview
This documentation covers modifications to the BaseTextReader Livewire component for implementing advanced highlighting modes in Task 3.2. Step 2 focuses on adding properties and methods to support highlighting modes, thresholds, and application logic. Step 6 extends this by integrating caching and updating methods to ensure performance and compatibility with existing features like sentence processing and error handling. These changes enable dynamic highlighting based on user selections while maintaining robustness.

## Prerequisites
- Ensure Phase 1 and Phase 2 are completed, with TextProcessingService available.
- Verify the HighlightingService from Step 1 exists and is functional (use `list_files` to check `app/Services/HighlightingService.php`).
- Inspect the current state of BaseTextReader.php using the `read_file` tool to understand existing properties and methods, avoiding conflicts:
  ```
  <read_file>
  <args>
    <file>
      <path>app/Http/Livewire/BaseTextReader.php</path>
    </file>
  </args>
  </read_file>
  ```
- Confirm BaseText model and text processing dependencies are in place.

## Implementation Instructions for Step 2: Add Highlighting Properties to BaseTextReader
Modify `app/Http/Livewire/BaseTextReader.php` to add support for highlighting modes. This involves injecting the HighlightingService, adding public properties for mode selection and threshold, and implementing methods for setting modes, thresholds, and applying highlights.

1. Add the following properties to the class declaration (after existing properties):
   ```php
   public string $currentHighlightMode = 'none';
   public float $highlightThreshold = 0.7;
   public array $highlightingModes = [];
   public array $highlightedSections = [];
   ```

2. Update the `mount()` method to load highlighting modes from the service. Insert this code after existing mount logic:
   ```php
   try {
       $this->highlightingModes = app('App\Services\HighlightingService')->getHighlightingModes();
   } catch (\Exception $e) {
       \Log::error('Failed to load highlighting modes: ' . $e->getMessage());
       $this->highlightingModes = ['none' => ['name' => 'No Highlighting', 'description' => 'Standard view']];
   }
   ```

3. Add the `setHighlightMode` method:
   ```php
   public function setHighlightMode(string $mode): void
   {
       if (!array_key_exists($mode, $this->highlightingModes)) {
           $this->addError('highlightMode', 'Invalid highlighting mode selected.');
           return;
       }
       
       $this->currentHighlightMode = $mode;
       $this->applyHighlighting();
   }
   ```

4. Add the `setHighlightThreshold` method:
   ```php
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
   ```

5. Add the private `applyHighlighting` method:
   ```php
   private function applyHighlighting(): void
   {
       if ($this->currentHighlightMode === 'none') {
           $this->highlightedSections = [];
           return;
       }

       try {
           $sentences = $this->getEnhancedFrasi();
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
           
           $this->highlightedSections = array_column(
               array_filter($highlightedSentences, fn($s) => isset($s['highlighted']) && $s['highlighted']),
               'idx'
           );
       } catch (\Exception $e) {
           \Log::error('Highlighting application failed: ' . $e->getMessage());
           $this->highlightedSections = [];
       }
   }
   ```

6. Add the `getHighlightStats` method:
   ```php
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
   ```

Ensure all methods include error handling with try-catch blocks and logging. Use `apply_diff` or `search_and_replace` for precise insertions based on the current file content.

## Implementation Instructions for Step 6: Integrate with Existing Features
Further modify `app/Http/Livewire/BaseTextReader.php` to integrate highlighting with caching for performance and update lifecycle methods. This ensures compatibility with existing sentence processing and state management.

1. Add private caching properties to the class:
   ```php
   private $cachedSentences = null;
   private $cacheKey = null;
   ```

2. Add the `updatedCurrentHighlightMode` lifecycle method:
   ```php
   public function updatedCurrentHighlightMode(): void
   {
       $this->applyHighlighting();
   }
   ```

3. Add the `updatedHighlightThreshold` lifecycle method:
   ```php
   public function updatedHighlightThreshold(): void
   {
       if ($this->currentHighlightMode === 'complexity') {
           $this->applyHighlighting();
       }
   }
   ```

4. Update the existing `getEnhancedFrasi` method (or add if not present) with caching logic:
   ```php
   public function getEnhancedFrasi(): array
   {
       $currentKey = md5($this->baseText->content . $this->currentHighlightMode . $this->highlightThreshold);
       
       if ($this->cacheKey !== $currentKey || $this->cachedSentences === null) {
           try {
               $sentences = $this->textProcessor->processText($this->baseText->content);
               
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
   ```

5. Add the private `getHighlightClassForSentence` method:
   ```php
   private function getHighlightClassForSentence(array $sentence): string
   {
       if ($this->currentHighlightMode === 'none') return '';
       
       if (in_array($sentence['idx'] ?? null, $this->highlightedSections)) {
           return "highlight-{$this->currentHighlightMode}";
       }
       
       return '';
   }
   ```

Use `search_and_replace` to target specific method updates, ensuring the cache key incorporates relevant state variables for invalidation.

## Verification
- For Step 2: Confirm properties are added without syntax errors (run `php artisan livewire:discover` or check with `read_file`). Test methods by simulating invalid inputs (e.g., invalid mode should log error and not crash). Verify `applyHighlighting` correctly filters sections using HighlightingService.
- For Step 6: Check caching by observing `getEnhancedFrasi` returns the same array on repeated calls without reprocessing (monitor logs). Test lifecycle methods trigger re-highlighting on updates. Ensure integration with existing features like search/filtering doesn't break (e.g., highlighting persists across state changes). Test edge cases: empty content, invalid thresholds, long texts.
- Overall: Use `execute_command` with `php artisan tinker` to instantiate the component and call methods, verifying outputs and logs.

## LLM Hints
- Always start by using `read_file` on `app/Http/Livewire/BaseTextReader.php` to get the exact current content, including line numbers for precise edits.
- For adding properties/methods, use `insert_content` at appropriate line numbers (e.g., line 1 for properties if class starts there).
- For method updates, prefer `apply_diff` with exact SEARCH blocks matching current code, or `search_and_replace` for patterns like "public function getEnhancedFrasi()".
- After changes, use `execute_command` with `composer dump-autoload` to refresh, and test in a browser via `browser_action` if needed.
- Handle potential conflicts: Search for existing `mount()` or `getEnhancedFrasi()` using `search_files` with regex like "public function mount\(".

## Success Criteria
- Properties (`$currentHighlightMode`, etc.) are added and initialized correctly.
- Methods from Step 2 (`setHighlightMode`, `applyHighlighting`, etc.) execute without errors, integrate with HighlightingService, and handle invalid inputs gracefully.
- Caching in Step 6 works: `getEnhancedFrasi` caches results based on content/mode/threshold, improving performance for repeated calls.
- Lifecycle methods (`updatedCurrentHighlightMode`, etc.) trigger appropriate updates without redundant processing.
- No syntax errors or conflicts with existing BaseTextReader functionality; error logs are generated for failures.
- Highlighting classes are correctly assigned to sentences, ready for UI rendering in subsequent steps.