<?php

namespace App\Services;

use App\Repositories\AddressRepository;
use App\Models\UserAddress;

class AddressService
{
    protected $addressRepository;

    public function __construct(AddressRepository $addressRepository)
    {
        $this->addressRepository = $addressRepository;
    }

    /**
     * Get all addresses for a user
     */
    public function getAll(int $userId): array
    {
        $addresses = $this->addressRepository->getByUserId($userId);

        return $addresses->map(function ($address) {
            return $this->formatAddress($address);
        })->toArray();
    }

    /**
     * Get address by ID
     */
    public function getById(int $addressId, int $userId): ?array
    {
        $address = $this->addressRepository->findByIdAndUserId($addressId, $userId);
        
        if (!$address) {
            return null;
        }

        return $this->formatAddress($address);
    }

    /**
     * Create a new address
     */
    public function create(array $data, int $userId): array
    {
        $data['user_id'] = $userId;
        $address = $this->addressRepository->create($data);

        return $this->formatAddress($address);
    }

    /**
     * Update address
     */
    public function update(int $addressId, array $data, int $userId): array
    {
        $address = $this->addressRepository->findByIdAndUserId($addressId, $userId);
        
        if (!$address) {
            throw new \Exception('Address not found or you do not have permission to update it', 404);
        }

        $this->addressRepository->update($address, $data);

        return $this->formatAddress($address->fresh());
    }

    /**
     * Delete address
     */
    public function delete(int $addressId, int $userId): bool
    {
        $address = $this->addressRepository->findByIdAndUserId($addressId, $userId);
        
        if (!$address) {
            throw new \Exception('Address not found or you do not have permission to delete it', 404);
        }

        return $this->addressRepository->delete($address);
    }

    /**
     * Set address as default
     */
    public function setDefault(int $addressId, int $userId): array
    {
        $address = $this->addressRepository->findByIdAndUserId($addressId, $userId);
        
        if (!$address) {
            throw new \Exception('Address not found or you do not have permission to update it', 404);
        }

        $this->addressRepository->setDefault($address);

        return $this->formatAddress($address->fresh());
    }

    /**
     * Format address for API response
     */
    protected function formatAddress(UserAddress $address): array
    {
        return [
            'id' => $address->id,
            'name' => $address->name,
            'phone' => $address->phone,
            'email' => $address->email,
            'address_line_1' => $address->address_line_1,
            'address_line_2' => $address->address_line_2,
            'city' => $address->city,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
            'country' => $address->country,
            'is_default' => (bool) $address->is_default,
            'address_type' => $address->address_type,
            'created_at' => $address->created_at?->toISOString(),
            'updated_at' => $address->updated_at?->toISOString(),
        ];
    }
}

