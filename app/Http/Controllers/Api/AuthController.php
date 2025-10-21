<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
            'businesses' => [],
        ], 201);
    }

    /**
     * Login user and return token with businesses.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        $user = User::find(Auth::id());
        $token = $user->createToken('auth_token')->plainTextToken;

        // Load businesses with pivot data
        $user->load('businesses', 'ownedBusinesses');

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
            'businesses' => $user->businesses->map(function ($business) {
                return [
                    'id' => $business->id,
                    'name' => $business->name,
                    'role' => $business->pivot->role,
                    'is_owner' => $business->owner_id === auth()->id(),
                ];
            }),
        ]);
    }

    /**
     * Logout user (revoke token).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Successfully logged out'
        ]);
    }

    /**
     * Get the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('businesses', 'ownedBusinesses');

        return response()->json([
            'user' => new UserResource($user),
            'businesses' => $user->businesses->map(function ($business) {
                return [
                    'id' => $business->id,
                    'name' => $business->name,
                    'role' => $business->pivot->role,
                    'is_owner' => $business->owner_id === auth()->id(),
                ];
            }),
        ]);
    }
}
