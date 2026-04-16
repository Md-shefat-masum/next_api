<?php

namespace App\Repositories;

use App\Models\UserCard;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PaymentMethodRepository
{
    protected $model;

    public function __construct(UserCard $model)
    {
        $this->model = $model;
    }

    /**
     * Get all payment methods for a user
     */
    public function getByUserId(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        $cacheKey = 'user_payment_methods_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($userId) {
            return $this->model->where('user_id', $userId)
                ->where('status', 1)
                ->orderBy('is_default', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    /**
     * Find payment method by ID and user ID (for ownership check)
     */
    public function findByIdAndUserId(int $paymentId, int $userId): ?UserCard
    {
        $cacheKey = 'payment_method_' . $paymentId . '_user_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($paymentId, $userId) {
            return $this->model->where('id', $paymentId)
                ->where('user_id', $userId)
                ->first();
        });
    }

    /**
     * Create a new payment method
     */
    public function create(array $data): UserCard
    {
        // If this is set as default, unset other defaults
        if (isset($data['is_default']) && $data['is_default']) {
            $this->model->where('user_id', $data['user_id'])
                ->update(['is_default' => 0]);
        }

        $data['slug'] = Str::random(10) . time();
        $data['status'] = 1;

        $paymentMethod = $this->model->create($data);

        // Clear cache
        $this->clearUserPaymentMethodCache($data['user_id']);

        return $paymentMethod;
    }

    /**
     * Update payment method
     */
    public function update(UserCard $paymentMethod, array $data): bool
    {
        // If this is set as default, unset other defaults
        if (isset($data['is_default']) && $data['is_default']) {
            $this->model->where('user_id', $paymentMethod->user_id)
                ->where('id', '!=', $paymentMethod->id)
                ->update(['is_default' => 0]);
        }

        $updated = $paymentMethod->update($data);

        if ($updated) {
            // Clear cache
            $this->clearUserPaymentMethodCache($paymentMethod->user_id);
            Cache::forget('payment_method_' . $paymentMethod->id . '_user_' . $paymentMethod->user_id);
        }

        return $updated;
    }

    /**
     * Delete payment method
     */
    public function delete(UserCard $paymentMethod): bool
    {
        $userId = $paymentMethod->user_id;
        $deleted = $paymentMethod->delete();

        if ($deleted) {
            // Clear cache
            $this->clearUserPaymentMethodCache($userId);
            Cache::forget('payment_method_' . $paymentMethod->id . '_user_' . $userId);
        }

        return $deleted;
    }

    /**
     * Set payment method as default
     */
    public function setDefault(UserCard $paymentMethod): bool
    {
        // Unset all other defaults for this user
        $this->model->where('user_id', $paymentMethod->user_id)
            ->where('id', '!=', $paymentMethod->id)
            ->update(['is_default' => 0]);

        // Set this as default
        $updated = $paymentMethod->update(['is_default' => 1]);

        if ($updated) {
            // Clear cache
            $this->clearUserPaymentMethodCache($paymentMethod->user_id);
            Cache::forget('payment_method_' . $paymentMethod->id . '_user_' . $paymentMethod->user_id);
        }

        return $updated;
    }

    /**
     * Clear user payment method cache
     */
    protected function clearUserPaymentMethodCache(int $userId): void
    {
        // Note: Laravel Cache doesn't support wildcard deletion
        // Cache will expire naturally (300 seconds / 5 minutes)
    }
}

