<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        // The same three events as the Lab 3 schedule, so the data feels familiar
        $named = collect([
            ['title' => 'Gemini No Code Hackathon 2026', 'venue' => 'Online Platform', 'capacity' => 1000, 'category' => 'Technology'],
            ['title' => 'UPM College Sports Basketball First Semester 26/27', 'venue' => 'Sport Centre UPM', 'capacity' => 40, 'category' => 'Sports'],
            ['title' => 'PESKON 2026 Convocation Festival and Agricultural Expo', 'venue' => 'Dewan Besar PKKSSAAS', 'capacity' => 3000, 'category' => 'Festival'],
        ])->map(fn (array $attrs) => Event::factory()->create($attrs));

        $published = Event::factory()->count(4)->create();
        Event::factory()->draft()->count(3)->create();
        Event::factory()->cancelled()->count(2)->create();
        $completed = Event::factory()->completed()->count(2)->create();

        // One event that is exactly full, to demonstrate the capacity rule
        $full = Event::factory()->create(['title' => 'Full Workshop Demo', 'capacity' => 5]);

        // Registrations never exceed capacity, and seats_taken always matches
        $named->concat($published)->concat($completed)->push($full)
            ->each(function (Event $event) use ($full) {
                $count = $event->is($full)
                    ? $event->capacity
                    : fake()->numberBetween(0, min(12, $event->capacity));

                Registration::factory()->count($count)->for($event)->create();
                $event->forceFill(['seats_taken' => $count])->save();
            });

        $owner = User::where('email', 'organizer1@example.com')->firstOrFail();
        Event::whereNull('user_id')->update(['user_id' => $owner->id]);
    }
}
