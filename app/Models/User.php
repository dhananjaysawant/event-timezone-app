<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'timezone',
        'country',
        'city',
        'region',
        'ip_address',
        'phone',
        'bio',
        'avatar',
        'preferences',
        'status',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
        'preferences' => 'array',
    ];

    // Relationships
    public function events()
    {
        return $this->hasMany(Event::class);
    }

    // Accessors
    public function getRegionAttribute($value)
    {
        if ($value) {
            return $value;
        }
        
        // Auto-detect region based on country
        if ($this->country) {
            return $this->detectRegionFromCountry($this->country);
        }
        
        // Try to detect from timezone
        if ($this->timezone && $this->timezone !== 'UTC') {
            return $this->detectRegionFromTimezone($this->timezone);
        }
        
        return 'Global';
    }

    public function getAvatarUrlAttribute()
    {
        if ($this->avatar) {
            return asset('storage/avatars/' . $this->avatar);
        }
        
        // Generate initials avatar
        $name = urlencode($this->name);
        $background = substr(md5($this->email), 0, 6);
        return "https://ui-avatars.com/api/?name={$name}&background={$background}&color=fff&size=128";
    }

    public function getTimezoneDisplayAttribute()
    {
        return str_replace('_', ' ', $this->timezone);
    }

    public function getLocationAttribute()
    {
        $parts = [];
        if ($this->city) $parts[] = $this->city;
        if ($this->country) $parts[] = $this->country;
        return implode(', ', $parts) ?: 'Unknown';
    }

    // Methods
    public function recordLogin()
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ]);
    }

    public function updateUserInfo(array $data)
    {
        $this->update([
            'timezone' => $data['timezone'] ?? $this->timezone,
            'country' => $data['country'] ?? $this->country,
            'city' => $data['city'] ?? $this->city,
            'region' => $data['region'] ?? $this->region,
            'ip_address' => $data['ip_address'] ?? request()->ip(),
        ]);
    }

    public static function detectUserInfo($ip = null)
    {
        try {
            
            $timezone = date_default_timezone_get() ?: 'UTC';
            
            // Extract possible country from timezone
            $country = null;
            if (str_contains($timezone, '/')) {
                $parts = explode('/', $timezone);
                $continent = $parts[0] ?? '';
                
                $continentToCountry = [
                    'America' => 'US',
                    'Europe' => 'GB',
                    'Asia' => 'IN',
                    'Australia' => 'AU',
                    'Africa' => 'ZA',
                    'Pacific' => 'NZ',
                    'Atlantic' => 'GB',
                    'Indian' => 'IN',
                    'Antarctica' => 'AQ',
                ];
                
                $country = $continentToCountry[$continent] ?? null;
            }
            
            // Detect region
            $region = 'Global';
            if ($country) {
                $region = (new self())->detectRegionFromCountry($country);
            }
            
            return [
                'timezone' => $timezone,
                'country' => $country,
                'city' => null, // Would need IP geolocation service
                'region' => $region,
                'ip_address' => $ip ?? request()->ip(),
            ];
        } catch (\Exception $e) {
            return [
                'timezone' => 'UTC',
                'country' => 'US',
                'city' => null,
                'region' => 'North America',
                'ip_address' => $ip ?? request()->ip(),
            ];
        }
    }

    private function detectRegionFromCountry($countryCode)
    {
        $countryCode = strtoupper($countryCode);
        
        $regions = [
            'North America' => ['US', 'CA', 'MX', 'GL', 'PM', 'BM'],
            'Europe' => ['GB', 'DE', 'FR', 'IT', 'ES', 'NL', 'BE', 'CH', 'AT', 'SE', 'NO', 
                         'DK', 'FI', 'PL', 'CZ', 'HU', 'RO', 'GR', 'PT', 'IE', 'RU', 'UA'],
            'Asia' => ['IN', 'CN', 'JP', 'KR', 'SG', 'MY', 'TH', 'VN', 'PH', 'ID', 'BD', 
                       'PK', 'LK', 'AE', 'SA', 'QA', 'OM', 'KW', 'BH', 'IR', 'IQ'],
            'Australia' => ['AU', 'NZ', 'PG', 'FJ'],
            'Africa' => ['ZA', 'NG', 'EG', 'KE', 'GH', 'TZ', 'ET', 'DZ', 'MA', 'TN', 'LY'],
            'South America' => ['BR', 'AR', 'CO', 'PE', 'CL', 'VE', 'EC', 'BO', 'PY', 'UY'],
            'Middle East' => ['TR', 'IL', 'JO', 'LB', 'SY'],
        ];

        foreach ($regions as $region => $countries) {
            if (in_array($countryCode, $countries)) {
                return $region;
            }
        }

        return 'Global';
    }

    private function detectRegionFromTimezone($timezone)
    {
        if (str_contains($timezone, '/')) {
            $continent = explode('/', $timezone)[0];
            
            $continentToRegion = [
                'America' => 'North America',
                'Europe' => 'Europe',
                'Asia' => 'Asia',
                'Australia' => 'Australia',
                'Africa' => 'Africa',
                'Pacific' => 'Australia',
                'Atlantic' => 'Europe',
                'Indian' => 'Asia',
                'Antarctica' => 'Global',
            ];
            
            return $continentToRegion[$continent] ?? 'Global';
        }
        
        return 'Global';
    }

    // Scope queries
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByRegion($query, $region)
    {
        return $query->where('region', $region);
    }

    public function scopeByTimezone($query, $timezone)
    {
        return $query->where('timezone', $timezone);
    }

    // Check if user can create events
    public function canCreateEvent()
    {
        return $this->status === 'active';
    }

    // Get user's upcoming events
    public function upcomingEvents($limit = 5)
    {
        return $this->events()
            ->where('start_time', '>', now())
            ->orderBy('start_time')
            ->limit($limit)
            ->get();
    }

    // Get user statistics
    public function getStats()
    {
        return [
            'total_events' => $this->events()->count(),
            'public_events' => $this->events()->where('visibility', 'public')->count(),
            'regional_events' => $this->events()->where('visibility', 'regional')->count(),
            'upcoming_events' => $this->events()->where('start_time', '>', now())->count(),
        ];
    }
}