<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    public function definition(): array
    {
        $regions = ['North America', 'Europe', 'Asia', 'Australia', 'Africa', 'South America'];
        $categories = ['Conference', 'Workshop', 'Meeting', 'Webinar', 'Social', 'Sports', 'Cultural'];
        
        $region = $this->faker->randomElement($regions);
        
        // Get timezone based on region
        $timezoneByRegion = [
            'North America' => ['America/New_York', 'America/Los_Angeles', 'America/Chicago'],
            'Europe' => ['Europe/London', 'Europe/Paris', 'Europe/Berlin'],
            'Asia' => ['Asia/Tokyo', 'Asia/Kolkata', 'Asia/Singapore'],
            'Australia' => ['Australia/Sydney', 'Australia/Melbourne'],
            'Africa' => ['Africa/Johannesburg', 'Africa/Cairo'],
            'South America' => ['America/Sao_Paulo', 'America/Argentina/Buenos_Aires'],
        ];
        
        $timezone = $this->faker->randomElement($timezoneByRegion[$region] ?? ['UTC']);
        
        return [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'start_time' => $this->faker->dateTimeBetween('now', '+30 days'),
            'end_time' => $this->faker->dateTimeBetween('+1 hour', '+31 days'),
            'timezone' => $timezone,
            'region' => $region,
            'category' => $this->faker->randomElement($categories),
            'visibility' => $this->faker->randomElement(['public', 'regional']),
            'user_id' => \App\Models\User::factory(),
        ];
    }
}