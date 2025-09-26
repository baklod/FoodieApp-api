<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Two\User as GoogleUser;

class UserService
{
    /**
     * Register new user & create token
     *
     * @param array $data
     * @return array
     */
    public function register(array $data): array
    {
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user'    => $user,
            'token'   => $token,
        ];
    }

    /**
     * Login: verify credentials and create token
     *
     * @param array $data
     * @return array
     */
    public function login(array $data): array
    {
        if (! Auth::attempt($data)) {
            return [
                'success' => false,
                'message' => 'Invalid credentials',
            ];
        }

        $user = User::where('email', $data['email'])->first();
        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'success' => true,
            'user'    => $user,
            'token'   => $token,
        ];
    }

    /**
     * Login or register user via Google OAuth
     * 
     * @param GoogleUser $googleUser
     * @return array
     */
    public function loginWithGoogle(GoogleUser $googleUser): array
    {
        // Check if user exists with the given email
        $user = User::where('email', $googleUser->getEmail())->first();
        
        if (! $user) {
            // Create new user if doesn't exist
            $user = User::create([
                'name'     => $googleUser->getName(),
                'email'    => $googleUser->getEmail(),
                'password' => Hash::make(bin2hex(random_bytes(16))), // Random secure password
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);
        } else {
            // Update existing user with Google information
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);
        }

        // Generate token
        $token = $user->createToken('google_auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
