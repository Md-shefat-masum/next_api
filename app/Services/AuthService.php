<?php

namespace App\Services;

use App\Repositories\UserRepository;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class AuthService
{
    protected $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Register a new user
     */
    public function register(array $data): array
    {
        // Check if email already exists
        if ($this->userRepository->emailExists($data['email'])) {
            throw new \Exception('Email already exists', 422);
        }

        // Create user
        $user = $this->userRepository->create($data);

        // Generate JWT token
        $token = JWTAuth::fromUser($user);

        return [
            'user' => $user,
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60, // in seconds
        ];
    }

    /**
     * Login user
     */
    public function login(array $credentials): array
    {
        try {
            // Attempt to authenticate and get token
            if (!$token = JWTAuth::attempt($credentials)) {
                throw new \Exception('Invalid credentials', 401);
            }

            // Get authenticated user
            $user = Auth::user();

            if (!$user) {
                throw new \Exception('User not found', 404);
            }

            return [
                'user' => $user,
                'token' => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60, // in seconds
            ];
        } catch (JWTException $e) {
            throw new \Exception('Could not create token', 500);
        }
    }

    /**
     * Get authenticated user
     */
    public function getAuthenticatedUser(): User
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                throw new \Exception('User not found', 404);
            }

            return $user;
        } catch (JWTException $e) {
            throw new \Exception('Token invalid', 401);
        }
    }

    /**
     * Logout user (Invalidate token)
     */
    public function logout(): bool
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            return true;
        } catch (JWTException $e) {
            throw new \Exception('Failed to logout, please try again', 500);
        }
    }

    /**
     * Refresh token
     */
    public function refresh(): array
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());

            return [
                'token' => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60, // in seconds
            ];
        } catch (JWTException $e) {
            throw new \Exception('Could not refresh token', 401);
        }
    }

    /**
     * Send password-reset link email
     */
    public function forgotPassword(array $data): array
    {
        $email = trim($data['email'] ?? '');
        if (!$email) {
            throw new \Exception('Email is required.', 422);
        }

        $status = Password::sendResetLink(['email' => $email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw new \Exception(__($status), 422);
        }

        return ['email' => $email];
    }

    /**
     * Reset password with token
     */
    public function resetPassword(array $data): array
    {
        $status = Password::reset(
            [
                'email'                 => $data['email'] ?? '',
                'token'                 => $data['token'] ?? '',
                'password'              => $data['password'] ?? '',
                'password_confirmation' => $data['password_confirmation'] ?? '',
            ],
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new \Exception(__($status), 422);
        }

        return [];
    }

    /**
     * Update user profile
     */
    public function updateProfile(array $data): User
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                throw new \Exception('User not found', 404);
            }

            // Check if email is being updated and if it already exists
            if (isset($data['email']) && $data['email'] !== $user->email) {
                if ($this->userRepository->emailExists($data['email'], $user->id)) {
                    throw new \Exception('Email already exists', 422);
                }
            }

            // Update user
            $this->userRepository->update($user, $data);

            // Refresh user model
            return $user->fresh();
        } catch (JWTException $e) {
            throw new \Exception('Token invalid', 401);
        }
    }
}

