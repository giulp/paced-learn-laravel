<?php

namespace Database\Factories;

use App\Models\BaseText;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BaseText>
 */
class BaseTextFactory extends Factory
{
    protected $model = BaseText::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3, true),
            'content' => fake()->paragraphs(3, true),
            'user_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Create a BaseText with specific content for spaced repetition learning
     */
    public function learningContent(): static
    {
        $topics = [
            'Programming Concepts',
            'Mathematics',
            'History',
            'Science',
            'Literature'
        ];

        $programmingContent = [
            'Object-Oriented Programming principles include encapsulation, inheritance, polymorphism, and abstraction.',
            'The SOLID principles are Single Responsibility, Open-Closed, Liskov Substitution, Interface Segregation, and Dependency Inversion.',
            'Big O notation describes the performance or complexity of an algorithm in terms of time and space.',
        ];

        $mathContent = [
            'The Pythagorean theorem states that in a right triangle, the square of the hypotenuse equals the sum of squares of the other two sides.',
            'Calculus is the mathematical study of continuous change, involving derivatives and integrals.',
            'Linear algebra deals with vector spaces and linear mappings between such spaces.',
        ];

        $content = array_merge($programmingContent, $mathContent);

        return $this->state(fn (array $attributes) => [
            'title' => fake()->randomElement($topics) . ' - ' . fake()->words(3, true),
            'content' => fake()->randomElement($content),
        ]);
    }
}
