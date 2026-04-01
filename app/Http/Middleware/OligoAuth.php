<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OligoAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Debug logging
        Log::info('OligoAuth middleware called', [
            'web_auth' => Auth::check(),
            'customer_auth' => Auth::guard('customer')->check(),
            'web_user_id' => Auth::id(),
            'customer_user_id' => Auth::guard('customer')->id(),
            'session_id' => session()->getId(),
            'request_url' => $request->url(),
            'user_agent' => $request->userAgent()
        ]);

        // Check if user is authenticated (either web or customer)
        if (!Auth::check() && !Auth::guard('customer')->check()) {
            Log::warning('OligoAuth: User not authenticated, but allowing temporary access');
            // Allow the request to continue but mark as temporary user
            $request->merge(['is_temporary_user' => true]);
            return $next($request);
        }

        // Set user ID for oligo operations
        $userId = Auth::id() ?? Auth::guard('customer')->id();
        
        if (!$userId) {
            Log::warning('OligoAuth: Could not determine user ID, but allowing temporary access');
            $request->merge(['is_temporary_user' => true]);
            return $next($request);
        }

        Log::info('OligoAuth: User authenticated successfully', ['user_id' => $userId]);

        // Add user ID to request for use in controllers
        $request->merge(['user_id' => $userId]);

        return $next($request);
    }
} 