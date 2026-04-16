<?php

namespace App\Services;

use App\Repositories\UserRepository;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AccountService
{
    protected $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Get account information
     */
    public function getAccount(int $userId): array
    {
        $user = User::withCount([
            'orders',
            'reviews',
            'wishlistItems as wishlist_items_count'
        ])->find($userId);
        
        if (!$user) {
            throw new \Exception('User not found', 404);
        }

        return $this->formatAccount($user);
    }

    /**
     * Update account
     */
    public function updateAccount(int $userId, array $data): array
    {
        $user = $this->userRepository->findById($userId);
        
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

        return $this->formatAccount($user->fresh());
    }

    /**
     * Delete account (soft delete)
     */
    public function deleteAccount(int $userId, string $password): bool
    {
        $user = $this->userRepository->findById($userId);
        
        if (!$user) {
            throw new \Exception('User not found', 404);
        }

        // Verify password
        if (!Hash::check($password, $user->password)) {
            throw new \Exception('Invalid password', 401);
        }

        DB::beginTransaction();
        
        try {
            // Optionally: Cancel pending orders, clear cart, etc.
            // For now, just soft delete the user
            $user->status = 'inactive';
            $user->save();
            
            // Soft delete (if using SoftDeletes trait)
            // $user->delete();
            
            // Or hard delete (use with caution)
            // $user->delete();

            DB::commit();
            
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Format account for API response
     */
    protected function formatAccount(User $user): array
    {
        return [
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
            'stats' => [
                'orders_count' => $user->orders_count ?? $user->orders()->count(),
                'reviews_count' => $user->reviews_count ?? $user->reviews()->count(),
                'wishlist_count' => $user->wishlist_items_count ?? $user->wishlistItems()->count(),
            ],
        ];
    }
}

