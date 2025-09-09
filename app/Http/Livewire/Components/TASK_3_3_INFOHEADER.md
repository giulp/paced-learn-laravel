# TASK 3.3 InfoHeader Component Implementation Guide

## Overview
The InfoHeader component is a Livewire-based UI element designed to display key metadata and progress information for the text reading session in the Paced-Learn application. It will show statistics such as total word count, current reading position, estimated reading time based on user speed, and a visual progress bar. This component integrates with the BaseTextReader Livewire component to receive real-time updates during reading sessions. It ensures a modular, responsive design that aligns with Laravel and Livewire best practices, focusing on reactive updates without full page reloads. The component will handle cases where data is unavailable, providing fallback displays.

## Detailed Steps

### PHP Class Structure
The PHP class, named `InfoHeader`, will extend `Livewire\Component`. It will be located in `app/Http/Livewire/Components/InfoHeader.php`. The class will include public properties for reactive data binding, protected properties for internal state, and methods for initialization, computation, and rendering. It will use Laravel's dependency injection for services like TextProcessingService if needed for calculations. The class will implement the `HasMount` trait implicitly through the mount method.

### Methods
- `mount($baseTextId)`: Initializes the component by loading the BaseText model instance using the provided ID. Computes initial word count and sets default progress to 0.
- `updatedCurrentPosition($position)`: Listener method triggered by events from the parent BaseTextReader component. Updates the reading position and recalculates progress and estimated time.
- `computeProgress()`: Calculates the reading progress percentage based on current position relative to total word count. Returns a float value between 0 and 100.
- `estimateReadingTime($wordsPerMinute = 200)`: Computes remaining reading time using the user's configured words per minute (default 200). Factors in current position.
- `render()`: Returns the view path `livewire.components.info-header`, passing computed properties to the Blade template.

### Properties
- `$baseText`: The loaded BaseText model instance (public, reactive).
- `$wordCount`: Total word count of the text (public, computed on mount).
- `$currentPosition`: Current reading position in words (public, updated via events).
- `$progress`: Computed progress percentage (public).
- `$estimatedTime`: Remaining estimated reading time in minutes (public).
- `$errorMessage`: String for any error states, e.g., "Text data unavailable" (protected).

### Blade Template Structure
The Blade template, located at `resources/views/livewire/components/info-header.blade.php`, will use a structured layout with semantic HTML. It will include:
- A header section with title and metadata display (e.g., `<div class="info-meta">Word Count: {{ $wordCount }}</div>`).
- A progress bar using HTML5 `<progress>` element or a custom div with inline styles for width based on `$progress`.
- Conditional rendering for error states using `@if($errorMessage)` to show alerts.
- Responsive design with Tailwind CSS classes for mobile/desktop views.
- Wire directives like `@wire:click` for any interactive elements, though primarily display-only.

### Event Handling
The component will emit and listen to Livewire events:
- Listen for `positionUpdated` event from BaseTextReader to trigger `updatedCurrentPosition`.
- Emit `progressReached100` event when progress hits 100% to notify parent for completion actions.
- Use `wire:model` for any form inputs if user-configurable options like words per minute are added.

### Error Handling
Implement try-catch blocks in `mount` and update methods to handle exceptions like ModelNotFoundException for invalid BaseText ID. Set `$errorMessage` and log errors using Laravel's `Log::error`. In the Blade template, display user-friendly messages instead of raw errors. Validate inputs in methods to prevent invalid positions (e.g., clamp between 0 and wordCount).

## Dependencies
- Laravel Framework (for Eloquent models and dependency injection).
- Livewire (for component reactivity and event system).
- BaseText Model (for data loading and relations).
- TextProcessingService (optional, for advanced word counting if not using simple string split).
- Tailwind CSS (for styling the template).
- Assumes prior completion of TASK 3.1 and 3.2 for BaseTextReader integration.

## Success Criteria
- Component mounts successfully and displays initial stats without errors.
- Progress updates in real-time when position changes, with accurate calculations.
- Error states render gracefully with fallback UI.
- Responsive design works on desktop and mobile.
- No JavaScript conflicts; relies on Livewire's reactivity.
- Integrates seamlessly into BaseTextReader without breaking existing functionality.

## Testing Notes
- Unit tests: Test `computeProgress` and `estimateReadingTime` methods with mocked BaseText data using PHPUnit.
- Feature tests: Simulate mounting with valid/invalid IDs, assert view renders correct HTML and progress bar updates.
- Integration tests: Mount within BaseTextReader context, dispatch events, and verify emissions.
- Browser testing: Use Laravel Dusk for end-to-end checks on responsiveness and event flows.
- Edge cases: Test with empty texts, zero progress, and high word counts for performance.