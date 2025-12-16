<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Event;
use App\Models\User;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        // Create users with different regions
        $users = [
            [
                'name' => 'John (North America)',
                'email' => 'john@example.com',
                'password' => bcrypt('password'),
                'timezone' => 'America/New_York',
                'region' => 'North America',
                'country' => 'US',
            ],
            [
                'name' => 'Emma (Europe)',
                'email' => 'emma@example.com',
                'password' => bcrypt('password'),
                'timezone' => 'Europe/London',
                'region' => 'Europe',
                'country' => 'GB',
            ],
            [
                'name' => 'Raj (Asia)',
                'email' => 'raj@example.com',
                'password' => bcrypt('password'),
                'timezone' => 'Asia/Kolkata',
                'region' => 'Asia',
                'country' => 'IN',
            ],
            [
                'name' => 'Sarah (Australia)',
                'email' => 'sarah@example.com',
                'password' => bcrypt('password'),
                'timezone' => 'Australia/Sydney',
                'region' => 'Australia',
                'country' => 'AU',
            ],
            [
                'name' => 'David (Africa)',
                'email' => 'david@example.com',
                'password' => bcrypt('password'),
                'timezone' => 'Africa/Johannesburg',
                'region' => 'Africa',
                'country' => 'ZA',
            ],
            [
                'name' => 'Carlos (South America)',
                'email' => 'carlos@example.com',
                'password' => bcrypt('password'),
                'timezone' => 'America/Sao_Paulo',
                'region' => 'South America',
                'country' => 'BR',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::create($userData);
            
            // Create regional events for this user
            $this->createRegionalEvents($user);
        }

        // Create global events (no specific region)
        Event::factory()->count(10)->create([
            'region' => null,
            'visibility' => 'public',
        ]);

        $this->command->info('✅ Created users and events for all regions!');
        $this->command->info('Test credentials: email: john@example.com, password: password (repeat for other users)');
    }

    private function createRegionalEvents($user)
    {
        $events = [
            'North America' => [
                ['New York Tech Conference', 'Annual tech conference in NYC', 'Conference'],
                ['Silicon Valley Meetup', 'Startup networking event', 'Meeting'],
                ['Toronto Music Festival', 'Summer music festival', 'Cultural'],
            ],
            'Europe' => [
                ['London Business Summit', 'European business leaders meeting', 'Conference'],
                ['Paris Art Exhibition', 'Contemporary art showcase', 'Cultural'],
                ['Berlin Startup Week', 'Tech startup events', 'Workshop'],
            ],
            'Asia' => [
                ['Tokyo Tech Expo', 'Japanese technology exhibition', 'Conference'],
                ['Bangalore Hackathon', '24-hour coding competition', 'Workshop'],
                ['Singapore Fintech Forum', 'Financial technology conference', 'Meeting'],
            ],
            'Australia' => [
                ['Sydney Opera Performance', 'Classical music concert', 'Cultural'],
                ['Melbourne Tech Talks', 'Monthly tech presentations', 'Webinar'],
                ['Aussie Sports Day', 'Annual sports competition', 'Sports'],
            ],
            'Africa' => [
                ['Johannesburg Business Forum', 'African business conference', 'Conference'],
                ['Cairo Cultural Festival', 'Traditional arts and crafts', 'Cultural'],
                ['Nairobi Tech Workshop', 'Digital skills training', 'Workshop'],
            ],
            'South America' => [
                ['Rio Carnival', 'Annual carnival celebration', 'Cultural'],
                ['Buenos Aires Tango Night', 'Traditional dance event', 'Social'],
                ['Sao Paulo Tech Summit', 'Brazilian technology conference', 'Conference'],
            ],
        ];

        $regionEvents = $events[$user->region] ?? [];

        foreach ($regionEvents as $event) {
            Event::create([
                'title' => $event[0],
                'description' => $event[1],
                'category' => $event[2],
                'start_time' => now()->addDays(rand(1, 30))->addHours(rand(1, 12)),
                'end_time' => now()->addDays(rand(1, 30))->addHours(rand(13, 24)),
                'timezone' => $user->timezone,
                'region' => $user->region,
                'visibility' => 'regional',
                'user_id' => $user->id,
            ]);
        }

        // Add some public events from this region
        Event::factory()->count(5)->create([
            'region' => $user->region,
            'visibility' => 'public',
            'user_id' => $user->id,
        ]);
    }
}