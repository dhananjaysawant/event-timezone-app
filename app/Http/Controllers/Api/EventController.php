<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $userRegion = $user ? $user->region : null;
        $userTimezone = $request->input('timezone', $user ? $user->timezone : 'UTC');
        
        // Base query
        $query = Event::query();
        
        // Filter by visibility and region
        $query->where(function($q) use ($userRegion) {
            // Always show public events
            $q->where('visibility', 'public');
            
            // Show regional events if user has a region
            if ($userRegion) {
                $q->orWhere(function($q2) use ($userRegion) {
                    $q2->where('visibility', 'regional')
                       ->where('region', $userRegion);
                });
            }
            
            // Show user's own private events
            if (Auth::check()) {
                $q->orWhere(function($q2) {
                    $q2->where('visibility', 'private')
                       ->where('user_id', Auth::id());
                });
            }
        });
        
        // Additional filters
        if ($request->has('region')) {
            $query->where('region', $request->region);
        }
        
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }
        
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        
        // Date filters
        if ($request->has('date_from')) {
            $query->whereDate('start_time', '>=', $request->date_from);
        }
        
        if ($request->has('date_to')) {
            $query->whereDate('start_time', '<=', $request->date_to);
        }
        
        // Order by start time
        $query->orderBy('start_time', 'asc');
        
        $events = $query->get();
        
        // Transform events with timezone conversion
        $transformedEvents = $events->map(function ($event) use ($userTimezone) {
            return $this->transformEvent($event, $userTimezone);
        });
        
        // Get statistics
        $stats = [
            'total' => $events->count(),
            'by_region' => $events->groupBy('region')->map->count(),
            'by_category' => $events->groupBy('category')->map->count(),
            'upcoming' => $events->where('start_time', '>', now())->count(),
        ];
        
        return response()->json([
            'success' => true,
            'events' => $transformedEvents,
            'stats' => $stats,
            'user_info' => [
                'region' => $userRegion,
                'timezone' => $userTimezone,
                'is_authenticated' => Auth::check(),
            ],
            'filters' => $request->only(['region', 'category', 'search']),
        ]);
    }
    
    public function store(Request $request)
    {
        $user = $request->user();
        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'timezone' => 'required|timezone',
            'region' => 'nullable|string',
            'category' => 'nullable|string',
            'visibility' => 'required|in:public,regional,private',
        ]);
        
        // Auto-detect region if not provided and user is logged in
        if (empty($validated['region']) && $user) {
            $validated['region'] = $user->region;
        }
        
        $event = Event::create(array_merge($validated, [
            'user_id' => $user ? $user->id : null,
        ]));
        
        return response()->json([
            'success' => true,
            'message' => 'Event created successfully',
            'event' => $this->transformEvent($event, $user ? $user->timezone : 'UTC'),
        ], 201);
    }
    
    public function regions(Request $request)
    {
        $regions = Event::select('region')
            ->whereNotNull('region')
            ->distinct()
            ->pluck('region');
            
        $regionStats = Event::select('region')
            ->whereNotNull('region')
            ->selectRaw('count(*) as event_count')
            ->groupBy('region')
            ->get()
            ->pluck('event_count', 'region');
        
        return response()->json([
            'success' => true,
            'regions' => $regions,
            'stats' => $regionStats,
            'user_region' => $request->user() ? $request->user()->region : null,
        ]);
    }
    
    public function categories(Request $request)
    {
        $categories = Event::select('category')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');
            
        return response()->json([
            'success' => true,
            'categories' => $categories,
        ]);
    }
    
    private function transformEvent($event, $userTimezone)
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'start_time' => $event->start_time,
            'end_time' => $event->end_time,
            'timezone' => $event->timezone,
            'region' => $event->region,
            'category' => $event->category,
            'visibility' => $event->visibility,
            'user' => $event->user ? [
                'id' => $event->user->id,
                'name' => $event->user->name,
                'region' => $event->user->region,
            ] : null,
            'formatted' => [
                'start' => $this->convertTimezone($event->start_time, $event->timezone, $userTimezone),
                'end' => $this->convertTimezone($event->end_time, $event->timezone, $userTimezone),
                'duration' => $this->calculateDuration($event->start_time, $event->end_time),
                'is_upcoming' => $event->start_time > now(),
                'is_ongoing' => $event->start_time <= now() && $event->end_time >= now(),
            ],
        ];
    }
    
    private function convertTimezone($datetime, $fromTimezone, $toTimezone)
    {
        return Carbon::parse($datetime)
            ->timezone($fromTimezone)
            ->setTimezone($toTimezone);
    }
    
    private function calculateDuration($start, $end)
    {
        $start = Carbon::parse($start);
        $end = Carbon::parse($end);
        
        $diff = $start->diff($end);
        
        if ($diff->days > 0) {
            return $diff->format('%d days %h hours');
        } elseif ($diff->h > 0) {
            return $diff->format('%h hours %i minutes');
        } else {
            return $diff->format('%i minutes');
        }
    }
}