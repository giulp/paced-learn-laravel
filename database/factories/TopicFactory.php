<?php

namespace Database\Factories;

use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Topic>
 */
class TopicFactory extends Factory
{
    protected $model = Topic::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subjects = [
            'Programming',
            'Mathematics',
            'Physics',
            'Chemistry',
            'Biology',
            'History',
            'Literature',
            'Philosophy',
            'Economics',
            'Psychology'
        ];

        return [
            'name' => fake()->randomElement($subjects) . ' - ' . fake()->words(2, true),
            'description' => fake()->sentence(),
            'created' => now(),
            'updated' => now(),
        ];
    }

    /**
     * Create predefined learning topics
     */
    public function predefinedTopic(): static
    {
        $topics = [
            [
                'name' => 'Object-Oriented Programming',
                'description' => 'Concepts and principles of object-oriented programming including encapsulation, inheritance, and polymorphism.'
            ],
            [
                'name' => 'Data Structures',
                'description' => 'Common data structures like arrays, linked lists, stacks, queues, trees, and graphs.'
            ],
            [
                'name' => 'Algorithms',
                'description' => 'Algorithm design and analysis, including sorting, searching, and optimization algorithms.'
            ],
            [
                'name' => 'Database Design',
                'description' => 'Relational database concepts, normalization, and SQL query optimization.'
            ],
            [
                'name' => 'Web Development',
                'description' => 'Front-end and back-end web development technologies and best practices.'
            ],
            [
                'name' => 'Calculus',
                'description' => 'Differential and integral calculus concepts and applications.'
            ],
            [
                'name' => 'Linear Algebra',
                'description' => 'Vector spaces, matrices, eigenvalues, and linear transformations.'
            ],
            [
                'name' => 'Statistics',
                'description' => 'Descriptive and inferential statistics, probability theory, and hypothesis testing.'
            ]
        ];

        $topic = fake()->randomElement($topics);

        return $this->state(fn (array $attributes) => $topic);
    }
}
