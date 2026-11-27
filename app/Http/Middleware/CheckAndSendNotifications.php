<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckAndSendNotifications
{
    /**
     * Notification generation is handled by the scheduled Artisan command.
     */
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }
}
