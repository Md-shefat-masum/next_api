<?php

namespace App\Repositories;

use App\Models\UserAddress;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AddressRepository
{
    protected $model;

    public function __construct(UserAddress $model)
    {
        $this->model = $model;
    }

    /**
     * Get all addresses for a user
     */
    public function getByUserId(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        $cacheKey = 'user_addresses_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($userId) {
            return $this->model->where('user_id', $userId)
                ->where('status', 1)
                ->orderBy('is_default', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    /**
     * Find address by ID and user ID (for ownership check)
     */
    public function findByIdAndUserId(int $addressId, int $userId): ?UserAddress
    {
        $cacheKey = 'address_' . $addressId . '_user_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($addressId, $userId) {
            return $this->model->where('id', $addressId)
                ->where('user_id', $userId)
                ->first();
        });
    }

    /**
     * Create a new address
     */
    public function create(array $data): UserAddress
    {
        // If this is set as default, unset other defaults
        if (isset($data['is_default']) && $data['is_default']) {
            $this->model->where('user_id', $data['user_id'])
                ->update(['is_default' => 0]);
        }

        $data['slug'] = Str::random(10) . time();
        $data['status'] = 1;

        $address = $this->model->create($data);

        // Clear cache
        $this->clearUserAddressCache($data['user_id']);

        return $address;
    }

    /**
     * Update address
     */
    public function update(UserAddress $address, array $data): bool
    {
        // If this is set as default, unset other defaults
        if (isset($data['is_default']) && $data['is_default']) {
            $this->model->where('user_id', $address->user_id)
                ->where('id', '!=', $address->id)
                ->update(['is_default' => 0]);
        }

        $updated = $address->update($data);

        if ($updated) {
            // Clear cache
            $this->clearUserAddressCache($address->user_id);
            Cache::forget('address_' . $address->id . '_user_' . $address->user_id);
        }

        return $updated;
    }

    /**
     * Delete address
     */
    public function delete(UserAddress $address): bool
    {
        $userId = $address->user_id;
        $deleted = $address->delete();

        if ($deleted) {
            // Clear cache
            $this->clearUserAddressCache($userId);
            Cache::forget('address_' . $address->id . '_user_' . $userId);
        }

        return $deleted;
    }

    /**
     * Set address as default
     */
    public function setDefault(UserAddress $address): bool
    {
        // Unset all other defaults for this user
        $this->model->where('user_id', $address->user_id)
            ->where('id', '!=', $address->id)
            ->update(['is_default' => 0]);

        // Set this as default
        $updated = $address->update(['is_default' => 1]);

        if ($updated) {
            // Clear cache
            $this->clearUserAddressCache($address->user_id);
            Cache::forget('address_' . $address->id . '_user_' . $address->user_id);
        }

        return $updated;
    }

    /**
     * Clear user address cache
     */
    protected function clearUserAddressCache(int $userId): void
    {
        Cache::forget('user_addresses_' . $userId);
    }
}

