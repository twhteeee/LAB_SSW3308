<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    public function definition(): array
    {
        $topic = fake()->randomElement([
            'Robotics', 'Photography', 'Public Speaking', 'Career Planning', 'Mental Wellness',
            'Entrepreneurship', 'Cyber Security', 'Debate', 'Sustainability', 'Data Science',
            'Creative Writing', 'Leadership',
        ]);

        $format = fake()->randomElement([
            'Workshop', 'Talk', 'Bootcamp', 'Fair', 'Competition', 'Night', 'Forum', 'Showcase',
        ]);

        return [
            'title' => "{$topic} {$format}",
            'description' => fake()->randomElement([
                'Join fellow students for a hands-on session with guest speakers and time for questions.',
                'An open campus event for all faculties, with activities, networking and refreshments.',
                'Learn practical skills from experienced mentors and meet students who share your interests.',
                'A friendly student-led gathering with short talks, demos and group activities.',
            ]),
            'starts_at' => fake()->dateTimeBetween('+1 week', '+4 months'),
            'venue' => fake()->randomElement([
                'Main Hall', 'Dewan Besar PKKSSAAS', 'Library Seminar Room',
                'Sport Centre UPM', 'Online (Zoom)',
            ]),
            'capacity' => fake()->numberBetween(10, 60),
            'seats_taken' => 0,
            'status' => 'published',
            'category' => fake()->randomElement(Event::CATEGORIES),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => 'cancelled']);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'completed',
            'starts_at' => fake()->dateTimeBetween('-3 months', '-1 week'),
        ]);
    }
}
