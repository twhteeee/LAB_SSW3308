<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create(['name' => 'Owner Organizer', 'email' => 'organizer1@example.com', 'role' => 'organizer']);
        User::factory()->create(['name' => 'Other Organizer', 'email' => 'organizer2@example.com', 'role' => 'organizer']);
        User::factory()->create(['name' => 'Student A', 'email' => 'studenta@example.com', 'role' => 'student']);
        User::factory()->create(['name' => 'Student B', 'email' => 'studentb@example.com', 'role' => 'student']);
    }
}
