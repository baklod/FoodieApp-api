<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\UserService;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Google\Client as GoogleClient;

class AuthController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    // Register -> returns user + token (JSON)
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        $result = $this->userService->register($data);

        return response()->json([
            'message' => 'Registration successful',
            'user'    => $result['user'],
            'token'   => $result['token'],
        ], 201);
    }

    // Login -> returns user + token (JSON)
    public function login(LoginRequest $request)
    {
        $data = $request->validated();
        $result = $this->userService->login($data);

        if (! $result['success']) {
            return response()->json(['message' => $result['message']], 401);
        }

        return response()->json([
            'message' => 'Login successful',
            'user'    => $result['user'],
            'token'   => $result['token'],
        ]);
    }

    // Handle Google login with access token from mobile app
    public function redirectToGoogle(Request $request)
    {
        // Check if this is a request from the mobile app with an access token
        if ($request->has('access_token')) {
            try {
                // Validate the access token from Google
                $googleUser = Socialite::driver('google')
                    ->stateless()
                    ->userFromToken($request->input('access_token'));
                
                // Process the Google user info
                $result = $this->userService->loginWithGoogle($googleUser);

                return response()->json([
                    'message' => 'Google login successful',
                    'user'    => $result['user'],
                    'token'   => $result['token'],
                ]);
                
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Invalid Google access token: ' . $e->getMessage()
                ], 401);
            }
        }
        
        // For web clients, return the URL to redirect to Google's OAuth page
        $url = Socialite::driver('google')
            ->stateless()
            ->redirect()
            ->getTargetUrl();
            
        return response()->json(['url' => $url]);
    }

    // Handle Google callback
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            $result = $this->userService->loginWithGoogle($googleUser);

            return response()->json([
                'message' => 'Google login successful',
                'user'    => $result['user'],
                'token'   => $result['token'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Google authentication failed: ' . $e->getMessage()], 401);
        }
    }

    // Get current authenticated user
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    // Logout: delete the current access token (keeps other devices logged in)
    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return response()->json(['message' => 'Logged out successfully']);
    }
}
