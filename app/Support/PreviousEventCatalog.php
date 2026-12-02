<?php

namespace App\Support;

class PreviousEventCatalog
{
    /**
     * Previous events organised by students (shown in "Featured Events").
     *
     * 'badge' is a Bootstrap colour name used as text-bg-{badge}.
     *
     * @return array<int, array<string, string>>
     */
    public static function all(): array
    {
        return [
            1 => [
                'category' => 'Health',
                'badge' => 'success',
                'title' => 'AMSA UPM Diabetes Day Charity Run 2026',
                'description' => 'An annual charity run by AMSA UPM held in conjunction with World Diabetes Day, raising diabetes awareness among students and the public through a fun run and health screening.',
            ],
            2 => [
                'category' => 'Festival',
                'badge' => 'secondary',
                'title' => 'PESKON 2025 Convocation Festival and Agricultural Expo',
                'description' => "UPM's annual convocation festival, held on campus alongside the 49th Convocation in late 2025 with agricultural exhibitions, farm product sales, food stalls and student performances.",
            ],
            3 => [
                'category' => 'Volunteer',
                'badge' => 'danger',
                'title' => 'National Volunteer and Basic Emergency Certification Programme 2026',
                'description' => 'A two-day training programme at UPM Serdang in April 2026 for 81 student volunteers from public universities across Malaysia.',
            ],
        ];
    }
}
