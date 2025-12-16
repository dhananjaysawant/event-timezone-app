<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'start_time',
        'end_time',
        'timezone',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    // Convert event time to user's timezone
    public function getStartTimeForTimezone($userTimezone)
    {
        return Carbon::parse($this->start_time)
            ->timezone($this->timezone)
            ->setTimezone($userTimezone);
    }

    public function getEndTimeForTimezone($userTimezone)
    {
        return Carbon::parse($this->end_time)
            ->timezone($this->timezone)
            ->setTimezone($userTimezone);
    }
}