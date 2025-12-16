<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public function definition(): array
    {
        $regions = ['North America', 'Europe', 'Asia', 'Australia', 'Africa', 'South America'];
        $region = $this->faker->randomElement($regions);
        
        $timezoneByRegion = [
            'North America' => ['America/New_York', 'America/Los_Angeles', 'America/Chicago'],
            'Europe' => ['Europe/London', 'Europe/Paris', 'Europe/Berlin'],
            'Asia' => ['Asia/Tokyo', 'Asia/Kolkata', 'Asia/Singapore'],
            'Australia' => ['Australia/Sydney', 'Australia/Melbourne'],
            'Africa' => ['Africa/Johannesburg', 'Africa/Cairo'],
            'South America' => ['America/Sao_Paulo', 'America/Argentina/Buenos_Aires'],
        ];
        
        $timezone = $this->faker->randomElement($timezoneByRegion[$region] ?? ['UTC']);
        
        $countryByRegion = [
            'North America' => ['US', 'CA', 'MX'],
            'Europe' => ['GB', 'DE', 'FR'],
            'Asia' => ['IN', 'JP', 'CN'],
            'Australia' => ['AU', 'NZ'],
            'Africa' => ['ZA', 'NG', 'EG'],
            'South America' => ['BR', 'AR', 'CL'],
        ];
        
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make('password'), // Default password
            'timezone' => $timezone,
            'country' => $this->faker->randomElement($countryByRegion[$region] ?? ['US']),
            'city' => $this->faker->city(),
            'region' => $region,
            'ip_address' => $this->faker->ipv4(),
            'phone' => $this->faker->phoneNumber(),
            'bio' => $this->faker->paragraph(),
            'avatar' => null,
            'preferences' => json_encode([
                'email_notifications' => true,
                'time_format' => '12h',
                'default_timezone' => $timezone,
                'theme' => 'light',
            ]),
            'status' => 'active',
            'last_login_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'last_login_ip' => $this->faker->ipv4(),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}