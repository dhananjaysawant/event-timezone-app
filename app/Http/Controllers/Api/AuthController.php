<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
           'timezone' => 'nullable|string|max:100',
            'country' => 'nullable|string|size:2',
            'city' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Detect user info
            $userInfo = User::detectUserInfo($request->ip());
            
            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'timezone' => $request->timezone ?? 'UTC',
                'country' => $request->country ?? $userInfo['country'],
                'city' => $request->city ?? $userInfo['city'],
                'region' => $userInfo['region'],
                'ip_address' => $request->ip(),
                'preferences' => json_encode([
                    'email_notifications' => true,
                    'time_format' => '12h',
                    'default_timezone' => $request->timezone ?? $userInfo['timezone'],
                    'theme' => 'light',
                ]),
            ]);

            // Create token
            $token = $user->createToken('auth_token')->plainTextToken;
            
            // Record login
            $user->recordLogin();

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully',
                'user' => $this->getUserResponse($user),
                'token' => $token,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Check credentials
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        $user = Auth::user();
        
        // Check if user is active
        if ($user->status !== 'active') {
            Auth::logout();
            return response()->json([
                'success' => false,
                'message' => 'Your account is ' . $user->status,
            ], 403);
        }

        // Update user info if needed
        $user->updateUserInfo(User::detectUserInfo($request->ip()));
        
        // Record login
        $user->recordLogin();
        
        // Create token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'user' => $this->getUserResponse($user),
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    public function user(Request $request)
    {
        $user = $request->user();
        
        return response()->json([
            'success' => true,
            'user' => $this->getUserResponse($user),
            'stats' => $user->getStats(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'timezone' => 'sometimes|timezone',
            'country' => 'sometimes|string|size:2',
            'city' => 'sometimes|string|max:100',
            'phone' => 'sometimes|string|max:20',
            'bio' => 'sometimes|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $user->update($validator->validated());
        
        // Update region if country changed
        if ($request->has('country')) {
            $user->update(['region' => $user->region]); // This will trigger the accessor
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'user' => $this->getUserResponse($user),
        ]);
    }

    public function detectRegion(Request $request)
    {
        $userInfo = User::detectUserInfo($request->ip());
        
        return response()->json([
            'success' => true,
            'detected_info' => $userInfo,
            'user_ip' => $request->ip(),
        ]);
    }

    private function getUserResponse(User $user)
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'timezone' => $user->timezone,
            'timezone_display' => $user->timezone_display,
            'country' => $user->country,
            'city' => $user->city,
            'location' => $user->location,
            'region' => $user->region,
            'phone' => $user->phone,
            'bio' => $user->bio,
            'avatar_url' => $user->avatar_url,
            'status' => $user->status,
            'last_login_at' => $user->last_login_at,
            'created_at' => $user->created_at,
            'preferences' => $user->preferences,
        ];
    }
}