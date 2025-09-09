# TASK 3.3 TopicsBar Component Implementation Guide

## Overview
The TopicsBar component is a Livewire-powered sidebar panel in the Paced-Learn application responsible for displaying, adding, editing, and managing topics associated with the current BaseText. It leverages Eloquent relationships to sync topics with the BaseText model, enabling users to categorize and organize reading materials. The component supports real-time updates, search within topics, and CRUD operations while maintaining a clean, collapsible UI. Designed for modularity, it integrates seamlessly with the BaseTextReader component, adhering to Laravel's MVC patterns and Livewire's reactive paradigm to avoid unnecessary database queries.

## Detailed Steps

### PHP Class Structure
The PHP class, named `TopicsBar`, will extend `Livewire\Component` and be placed in `app/Http/Livewire/Components/TopicsBar.php`. It will utilize traits like `WithPagination` if needed for large topic lists. The structure includes public properties for reactive UI state, private methods for data manipulation, and integration with Eloquent for model interactions. Dependency injection will be used for any services related to topic validation or processing.

### Methods
- `mount($baseTextId)`: Loads the BaseText instance and its associated topics via Eloquent's `with('topics')` relation. Initializes properties like `$topics` and sets up any filters.
- `addTopic($newTopicName)`: Validates the input topic name, creates a new Topic model, attaches it to the BaseText via the pivot table, and refreshes the topics list. Emits an event for UI update.
- `editTopic($topicId, $updatedName)`: Locates the topic, updates its name, syncs with BaseText, and handles concurrency with optimistic locking if necessary.
- `removeTopic($topicId)`: Detaches the topic from BaseText and optionally soft-deletes the Topic model. Confirms via a temporary state property before action.
- `searchTopics($query)`: Filters topics by name or description using Eloquent's `where` clause, with real-time reactivity via `wire:model.debounce`.
- `render()`: Queries the latest topics if needed and returns the view `livewire.components.topics-bar`.

### Properties
- `$baseText`: The BaseText model instance (public, loaded on mount).
- `$topics`: Collection of associated Topic models (public, reactive for list display).
- `$newTopicName`: String for input when adding a new topic (public, wire:model bound).
- `$editingTopicId`: ID of the topic being edited (protected, temporary).
- `$searchQuery`: String for filtering topics (public).
- `$isCollapsed`: Boolean for toggling the sidebar visibility (public).
- `$confirmationMessage`: String for delete confirmations (protected).

### Blade Template Structure
Located at `resources/views/livewire/components/topics-bar.blade.php`, the template will feature a collapsible panel with:
- A header with a toggle button and search input (`<input wire:model.debounce.500ms="searchQuery">`).
- A list of topics using `@foreach` loop with each item showing name, description, and action buttons (edit/delete icons).
- A form for adding new topics (`<form wire:submit.prevent="addTopic">` with input and submit button).
- Edit inline forms that appear conditionally (`@if($editingTopicId === $topic->id)`).
- Use of Alpine.js for client-side confirmation modals if needed, integrated with Livewire.
- Responsive classes (e.g., Tailwind's `md:hidden` for mobile collapse).

### Event Handling
- Listen for `textLoaded` event from BaseTextReader to remount or refresh topics.
- Emit `topicAdded` or `topicRemoved` events to notify parent components for global state updates, such as re-indexing highlights.
- Use `wire:click` on buttons to call methods like `removeTopic`.
- Handle validation errors by emitting `showError` with messages for display in the template.

### Error Handling
- Wrap database operations in try-catch to catch exceptions like `QueryException` for duplicate topics or relation failures. Set error properties and emit events for UI alerts.
- Validate inputs using Laravel's `Validator` facade in methods (e.g., required, unique topic names per BaseText).
- In Blade, use `@error` directives to display validation messages. Log errors with `Log::warning` for non-critical issues like failed searches.
- Handle cases where BaseText has no topics by showing an empty state message.

## Dependencies
- Laravel Eloquent ORM (for model relations and queries).
- Livewire (for component lifecycle and reactivity).
- BaseText and Topic Models (with pivot table for many-to-many relation).
- Database migrations for topics and base_text_topic tables (from prior phases).
- Tailwind CSS and Alpine.js (for UI interactions and styling).
- Assumes TASK 3.1 completion for search integration if extending to topic search.

## Success Criteria
- Component loads topics correctly on mount and displays them in a searchable list.
- Add, edit, remove operations persist to database and update UI in real-time without page refresh.
- Search filters topics accurately with debounced input.
- Collapsible functionality works responsively on all devices.
- Error messages display appropriately without crashing the app.
- Integrates with BaseTextReader events for seamless session management.

## Testing Notes
- Unit tests: Mock BaseText and Topic models, test methods like `addTopic` and `searchTopics` with assertions on collections.
- Feature tests: Use Livewire's testing utilities to simulate user interactions (e.g., `->call('addTopic')`), assert database changes and emitted events.
- Integration tests: Test within BaseTextReader context, verify relation syncing.
- Browser tests: Laravel Dusk for UI flows like adding/editing topics, checking responsiveness.
- Edge cases: Test with no topics, duplicate adds, invalid inputs, and large topic lists for pagination if implemented.