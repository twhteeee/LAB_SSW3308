<?php

namespace App\support;

class EventCatalog
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return [
            1 => [
                'id' => 1,
                'title' => 'Gemini No Code Hackathon 2026',
                'category' => 'Competition',
                'date' => '21 Oct – 30 Nov 2026',
                'time' => '-',
                'venue' => 'Online Platform',
                'description' => 'Build something great without writing a single line of code.',
                'colour' => 'primary',
                'icon' => '💻',
                'message' => 'Get ready to build something great without writing a single line of code.',
                'tips' => [
                    'Prepare a stable internet connection',
                    'Form a team or join solo',
                    'Bring your best idea',
                ],
            ],
            2 => [
                'id' => 2,
                'title' => 'UPM College Sports Basketball First Semester 26/27',
                'category' => 'Sports',
                'date' => '26 Oct – 30 Oct 2026',
                'time' => '5 P.M.',
                'venue' => 'Sport Centre UPM',
                'description' => 'Lace up your shoes and bring your college spirit.',
                'colour' => 'success',
                'icon' => '🏀',
                'message' => 'Lace up your shoes and bring your college spirit.',
                'tips' => [
                    'Wear sports attire and proper shoes',
                    'Bring a water bottle',
                    'Arrive 15 minutes early',
                ],
            ],
            3 => [
                'id' => 3,
                'title' => 'PESKON 2026 Convocation Festival and Agricultural Expo',
                'category' => 'Festival',
                'date' => '30 Nov – 6 Dec 2026',
                'time' => '8 A.M.',
                'venue' => 'Dewan Besar PKKSSAAS',
                'description' => 'Exhibitions, food stalls and student performances during convocation.',
                'colour' => 'warning',
                'icon' => '🎪',
                'message' => 'Come and enjoy the exhibitions, food stalls and performances.',
                'tips' => [
                    'Bring cash or an e-wallet for the stalls',
                    'Wear comfortable shoes',
                    'Invite your friends and family',
                ],
            ],
        ];
    }

    public static function find(int $id): ?array
    {
        return self::all()[$id] ?? null;
    }
}
