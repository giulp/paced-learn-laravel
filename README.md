# Paced Learn

Paced Learn is a web application designed for spaced repetition learning. It allows users to import texts, create flashcard-style prompts from them, and then review these prompts at increasing intervals to facilitate long-term memory retention.

## Features

### Core Functionality

*   **Text-Based Learning:** Import and read any text. The application splits the text into sentences, forming the basis for your study material.
*   **Spaced Repetition System (SRS):** The application uses a spaced repetition algorithm to schedule prompt reviews. When you review a prompt, you rate how easy it was to recall the answer. This rating determines when you'll see the prompt next.
*   **Interactive Text Reader:** The text reader is the heart of the application. It offers several modes and features to enhance the learning experience.

### Reader Modes

*   **Read Mode:** The default mode for simply reading the text.
*   **Prompt Insert Mode:** Allows you to select sentences and create new prompts (question/answer pairs) associated with them.
*   **Study Mode:** As you read through a text, this mode will automatically show you prompts that are due for review.

### Prompts

*   **Create Prompts:** Create prompts with a question and answer, linked to one or more sentences in the text.
*   **Review Prompts:** In study mode, prompts that are due for review will appear in a modal. You can reveal the answer and then rate your recall difficulty (e.g., on a scale of 1-5).
*   **Spaced Repetition Data:** Each prompt stores its spaced repetition data, including the number of repetitions, the current interval until the next review, and an "easiness factor".

### Text Analysis and Visualization

*   **Sentence Highlighting:** Highlight sentences based on various criteria:
    *   **Search Queries:** Highlight sentences that match your search term.
    *   **Prompts:** Highlight sentences that have associated prompts.
    *   **Due Prompts:** Highlight sentences with prompts that are currently due for review.

### Search and Filtering

*   **Content Search:** Search for specific words or phrases within the text.

### User Management

*   **Authentication:** Users can register, log in, and log out.
*   **User-Specific Content:** Texts, prompts, and topics are associated with the user who created them.

## Tech Stack

*   **Backend:** Laravel (PHP)
*   **Frontend:**
    *   Livewire
    *   Alpine.js
    *   Vite for asset bundling
*   **Database:** Postgresql

## API Endpoints

The application exposes a versioned REST API (`/api/v1`) for managing resources.

*   **Authentication:** `/api/v1/auth/` (register, login, logout)
*   **Base Texts:** `/api/v1/base-texts/` (CRUD operations)
*   **Text Prompts:** `/api/v1/text-prompts/` (CRUD operations, update repetition, get due prompts)
*   **Topics:** `/api/v1/topics/` (CRUD operations, get stats)
