<?php

namespace Database\Factories;

use App\Models\BaseText;
use App\Models\TextPrompt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TextPrompt>
 */
class TextPromptFactory extends Factory
{
    protected $model = TextPrompt::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question' => fake()->sentence() . '?',
            'answer' => fake()->sentence(),
            'question_image' => null,
            'answer_image' => null,
            'repetitions' => fake()->numberBetween(0, 10),
            'interval' => fake()->numberBetween(1, 30),
            'easyness' => fake()->randomFloat(2, 1.3, 2.5),
            'base_text_id' => BaseText::factory(),
            'created' => now(),
            'updated' => now(),
        ];
    }

    /**
     * Create a new prompt (not yet studied)
     */
    public function newPrompt(): static
    {
        return $this->state(fn (array $attributes) => [
            'repetitions' => 0,
            'interval' => 1,
            'easyness' => 2.5,
        ]);
    }

    /**
     * Create a prompt that's due for review
     */
    public function dueForReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'repetitions' => fake()->numberBetween(1, 5),
            'interval' => fake()->numberBetween(1, 7),
            'easyness' => fake()->randomFloat(2, 1.3, 2.5),
            'updated' => now()->subDays(fake()->numberBetween(1, 10)),
        ]);
    }

    /**
     * Create a well-studied prompt (longer intervals)
     */
    public function wellStudied(): static
    {
        return $this->state(fn (array $attributes) => [
            'repetitions' => fake()->numberBetween(5, 15),
            'interval' => fake()->numberBetween(30, 180),
            'easyness' => fake()->randomFloat(2, 2.0, 2.5),
            'updated' => now()->subDays(fake()->numberBetween(1, 30)),
        ]);
    }

    /**
     * Create programming-related prompts
     */
    public function programmingPrompt(): static
    {
        $questions = [
            'What are the four main principles of Object-Oriented Programming?',
            'What does the acronym SOLID stand for in programming?',
            'What is Big O notation used for?',
            'What is the difference between a stack and a queue?',
            'What is dependency injection?',
        ];

        $answers = [
            'Encapsulation, Inheritance, Polymorphism, and Abstraction',
            'Single Responsibility, Open-Closed, Liskov Substitution, Interface Segregation, and Dependency Inversion',
            'To describe the performance or complexity of an algorithm',
            'Stack is LIFO (Last In, First Out), Queue is FIFO (First In, First Out)',
            'A design pattern where dependencies are provided to an object rather than created by it',
        ];

        $index = fake()->numberBetween(0, count($questions) - 1);

        return $this->state(fn (array $attributes) => [
            'question' => $questions[$index],
            'answer' => $answers[$index],
        ]);
    }
}
