<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsMemberOfBusiness
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        // Get the active business ID from session or header
        $businessId = session('active_business_id') ?? $request->header('X-Business-Id');

        if (!$businessId) {
            return response()->json([
                'message' => 'No active business selected. Please select a business first.'
            ], 400);
        }

        // Check if user is a member of the business
        if (!$user->businesses->contains($businessId)) {
            return response()->json([
                'message' => 'You are not a member of the selected business.'
            ], 403);
        }

        // Store the business ID in the request for easy access
        $request->merge(['current_business_id' => $businessId]);

        return $next($request);
    }
}
