<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Auth\RegisterRequest;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\UpdateProfileRequest;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthController extends BaseController
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Register a new user
     *
     * @requestExample {
     *   "name": "John Doe",
     *   "email": "john@example.com",
     *   "password": "password123",
     *   "password_confirmation": "password123"
     * }
     */
    public function register(RegisterRequest $request)
    {
        try {
            $data = $this->authService->register($request->validated());
            return $this->created($data, 'User registered successfully');
        } catch (\Exception $e) {
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), null, null, $statusCode);
        }
    }

    /**
     * Login user and create token
     *
     * @requestExample {
     *   "email": "test@example.com",
     *   "password": "password123"
     * }
     */
    public function login(LoginRequest $request)
    {
        try {
            $credentials = $request->only('email', 'password');
            $data = $this->authService->login($credentials);
            return $this->success($data, 'Login successful');
        } catch (\Exception $e) {
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), null, null, $statusCode);
        }
    }

    /**
     * GET /api/v1/auth/me
     *
     * Get authenticated user profile
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        try {
            $user = $this->authService->getAuthenticatedUser();

            return $this->success([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'image' => $user->image,
                    'balance' => (float) ($user->balance ?? 0),
                    'status' => $user->status,
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                    'created_at' => $user->created_at?->toISOString(),
                    'updated_at' => $user->updated_at?->toISOString(),
                ],
            ], 'User retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Auth me error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), null, null, $statusCode);
        }
    }

    /**
     * POST /api/v1/auth/logout
     *
     * Logout user (Invalidate token)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        try {
            $this->authService->logout();
            return $this->success(null, 'Successfully logged out');
        } catch (\Exception $e) {
            Log::error('Auth logout error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), null, null, $statusCode);
        }
    }

    /**
     * POST /api/v1/auth/refresh
     *
     * Refresh JWT token
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        try {
            $data = $this->authService->refresh();
            return $this->success($data, 'Token refreshed successfully');
        } catch (\Exception $e) {
            Log::error('Auth refresh error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), null, null, $statusCode);
        }
    }

    /**
     * POST /api/v1/auth/forgot-password
     *
     * Send password-reset email/OTP to the user.
     *
     * @requestExample { "email": "user@example.com" }
     */
    public function forgotPassword(Request $request)
    {
        try {
            $data = $this->authService->forgotPassword($request->only('email'));
            return $this->success($data, 'Password reset instructions sent to your email.');
        } catch (\Exception $e) {
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), null, null, $statusCode);
        }
    }

    /**
     * POST /api/v1/auth/reset-password
     *
     * Reset password using the token received via email.
     *
     * @requestExample {
     *   "email": "user@example.com",
     *   "token": "abc123",
     *   "password": "newpassword",
     *   "password_confirmation": "newpassword"
     * }
     */
    public function resetPassword(Request $request)
    {
        try {
            $data = $this->authService->resetPassword($request->only(
                'email', 'token', 'password', 'password_confirmation'
            ));
            return $this->success($data, 'Password has been reset successfully.');
        } catch (\Exception $e) {
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), null, null, $statusCode);
        }
    }

    /**
     * Update user profile
     *
     * @requestExample {
     *   "name": "John Doe Updated",
     *   "email": "john.updated@example.com",
     *   "phone": "01712345678",
     *   "address": "123 Main St, Dhaka",
     *   "image": "user-image-url"
     * }
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $user = $this->authService->updateProfile($request->validated());

            return $this->success([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'image' => $user->image,
                    'email_verified_at' => $user->email_verified_at,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ],
            ], 'Profile updated successfully');
        } catch (\Exception $e) {
            Log::error('Update profile error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), null, null, $statusCode);
        }
    }
}
