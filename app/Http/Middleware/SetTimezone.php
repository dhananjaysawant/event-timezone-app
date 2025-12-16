<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->has('timezone') && in_array($request->timezone, timezone_identifiers_list())) {
            config(['app.timezone' => $request->timezone]);
        }
        
        return $next($request);
    }
}