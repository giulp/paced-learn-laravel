# TASK 3.3 PromptsSidebar Component Implementation Guide

## Overview
The PromptsSidebar component is a Livewire-based sidebar module in the Paced-Learn application for managing and interacting with TextPrompts associated with the current BaseText. It provides a list view of prompts with capabilities for filtering by criteria (e.g., type, status), sorting (e.g., by creation date, relevance), jumping to specific prompt positions in the text, and deleting prompts with user confirmation. This component enhances user engagement by allowing dynamic navigation and organization of prompts during reading sessions. It follows Laravel/Livewire best practices for state management, ensuring efficient database interactions and real-time UI updates through event-driven architecture.

## Detailed Steps

### PHP Class Structure
The PHP class, named `PromptsSidebar`, will extend `Livewire\Component` and reside in `app/Http/Livewire/Components/PromptsSidebar.php`. It will incorporate traits such as `WithSorting` for dynamic sorting if available, or implement custom sorting logic. The structure features public properties for UI reactivity, methods for data retrieval and manipulation, and leverages Eloquent for querying TextPrompts related to BaseText.

### Methods
- `mount($baseTextId)`: Initializes by loading the BaseText and its related TextPrompts using `with('prompts')` or a custom query. Sets initial sort and filter states.
- `filterPrompts($filterType)`: Applies filters to the prompts collection (e.g., by prompt type or completion status) using Eloquent scopes or collection methods, updating the displayed list reactively.
- `sortPrompts($sortBy)`: Sorts the prompts list by specified field (e.g., 'created_at', 'position') in ascending/descending order, persisting the sort state.
- `jumpToPrompt($promptId)`: Retrieves the prompt's position in the text and emits a navigation event to the BaseTextReader for scrolling or highlighting.
- `deletePrompt($promptId)`: Handles confirmation logic (e.g., via a temporary property), then soft-deletes the TextPrompt and refreshes the list. Includes authorization checks.
- `render()`: Applies current filters and sorts, then returns the view `livewire.components.prompts-sidebar` with processed data.

### Properties
- `$baseText`: Loaded BaseText model (public).
- `$prompts`: Collection of TextPrompt models (public, reactive).
- `$filterType`: Current filter value (e.g., 'all', 'active', 'completed') (public, wire:model).
- `$sortBy`: Current sort field and direction (public, e.g., ['field' => 'position', 'dir' => 'asc']).
- `$confirmDeleteId`: ID of prompt awaiting deletion confirmation (protected).
- `$isOpen`: Boolean for sidebar toggle (public).
- `$error`: String for handling deletion or query errors (protected).

### Blade Template Structure
The template at `resources/views/livewire/components/prompts-sidebar.blade.php` will include:
- A collapsible header with filter dropdown (`<select wire:model="filterType">`) and sort buttons.
- A scrollable list of prompts using `@foreach`, each item displaying prompt text, position, status, and action buttons (jump, delete icons).
- Confirmation modal for deletion using Alpine.js or Livewire's `@if($confirmDeleteId)` conditional.
- Navigation buttons with `wire:click="jumpToPrompt({{ $prompt->id }})"`.
- Empty state message if no prompts match filters (`@if($prompts->isEmpty())`).
- Responsive design with Tailwind classes for sidebar layout on different screen sizes.

### Event Handling
- Listen for `promptsUpdated` event from BaseTextReader or other components to refresh the list.
- Emit `navigateToPosition` event with position data when jumping to a prompt, listened by the reader for scrolling.
- Emit `promptDeleted` event post-deletion to update global state, such as highlight removals.
- Use `wire:confirm` or custom modals for delete actions to handle user confirmation before calling `deletePrompt`.

### Error Handling
- Use try-catch in methods like `deletePrompt` to handle `ModelNotFoundException` or authorization failures, setting `$error` and emitting `showAlert` events.
- Validate filter/sort inputs to prevent SQL injection or invalid queries.
- In the template, display errors with `@if($error)` and clear them after resolution. Log persistent issues with `Log::error`.
- Handle cases with no related prompts by initializing an empty collection and showing guidance UI.

## Dependencies
- Laravel Eloquent (for TextPrompt relations and queries).
- Livewire (for reactive properties and events).
- BaseText and TextPrompt Models (with appropriate relations defined).
- Prior migrations for text_prompts table.
- Tailwind CSS and Alpine.js (for UI components like modals and dropdowns).
- Assumes TASK 3.2 completion for highlight integration if prompts link to highlights.

## Success Criteria
- Component displays filtered and sorted prompts accurately on load and updates.
- Jump to prompt navigates correctly via events without errors.
- Deletion requires confirmation and removes items from UI and database.
- Filters and sorts apply in real-time with efficient performance.
- Sidebar toggles responsively and integrates with overall layout.
- Handles empty lists and errors gracefully.

## Testing Notes
- Unit tests: Test `filterPrompts`, `sortPrompts`, `jumpToPrompt` with mocked models and event emissions.
- Feature tests: Use Livewire test methods to call actions, assert database state, and verify emitted events.
- Integration tests: Simulate full flow with BaseTextReader, check navigation emissions.
- Browser tests: Dusk for interactions like filtering, sorting, confirming deletions, and responsiveness.
- Edge cases: Test with zero prompts, invalid filters, concurrent deletions, and large prompt sets for performance.