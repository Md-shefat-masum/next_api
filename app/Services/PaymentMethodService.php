<?php

namespace App\Services;

use App\Repositories\PaymentMethodRepository;
use App\Models\UserCard;

class PaymentMethodService
{
    protected $paymentMethodRepository;

    public function __construct(PaymentMethodRepository $paymentMethodRepository)
    {
        $this->paymentMethodRepository = $paymentMethodRepository;
    }

    /**
     * Get all payment methods for a user
     */
    public function getAll(int $userId): array
    {
        $paymentMethods = $this->paymentMethodRepository->getByUserId($userId);

        return $paymentMethods->map(function ($paymentMethod) {
            return $this->formatPaymentMethod($paymentMethod);
        })->toArray();
    }

    /**
     * Get payment method by ID
     */
    public function getById(int $paymentId, int $userId): ?array
    {
        $paymentMethod = $this->paymentMethodRepository->findByIdAndUserId($paymentId, $userId);
        
        if (!$paymentMethod) {
            return null;
        }

        return $this->formatPaymentMethod($paymentMethod);
    }

    /**
     * Create a new payment method
     */
    public function create(array $data, int $userId): array
    {
        $data['user_id'] = $userId;
        
        // Mask card number for storage (only store last 4 digits)
        if (isset($data['card_number'])) {
            $data['card_number'] = $this->maskCardNumber($data['card_number']);
        }

        $paymentMethod = $this->paymentMethodRepository->create($data);

        return $this->formatPaymentMethod($paymentMethod);
    }

    /**
     * Update payment method
     */
    public function update(int $paymentId, array $data, int $userId): array
    {
        $paymentMethod = $this->paymentMethodRepository->findByIdAndUserId($paymentId, $userId);
        
        if (!$paymentMethod) {
            throw new \Exception('Payment method not found or you do not have permission to update it', 404);
        }

        // Mask card number if provided
        if (isset($data['card_number'])) {
            $data['card_number'] = $this->maskCardNumber($data['card_number']);
        }

        $this->paymentMethodRepository->update($paymentMethod, $data);

        return $this->formatPaymentMethod($paymentMethod->fresh());
    }

    /**
     * Delete payment method
     */
    public function delete(int $paymentId, int $userId): bool
    {
        $paymentMethod = $this->paymentMethodRepository->findByIdAndUserId($paymentId, $userId);
        
        if (!$paymentMethod) {
            throw new \Exception('Payment method not found or you do not have permission to delete it', 404);
        }

        return $this->paymentMethodRepository->delete($paymentMethod);
    }

    /**
     * Set payment method as default
     */
    public function setDefault(int $paymentId, int $userId): array
    {
        $paymentMethod = $this->paymentMethodRepository->findByIdAndUserId($paymentId, $userId);
        
        if (!$paymentMethod) {
            throw new \Exception('Payment method not found or you do not have permission to update it', 404);
        }

        $this->paymentMethodRepository->setDefault($paymentMethod);

        return $this->formatPaymentMethod($paymentMethod->fresh());
    }

    /**
     * Format payment method for API response
     */
    protected function formatPaymentMethod(UserCard $paymentMethod): array
    {
        return [
            'id' => $paymentMethod->id,
            'card_type' => $paymentMethod->card_type,
            'card_number' => $paymentMethod->card_number, // Already masked
            'card_holder_name' => $paymentMethod->card_holder_name,
            'expiry_month' => $paymentMethod->expiry_month,
            'expiry_year' => $paymentMethod->expiry_year,
            'is_default' => (bool) $paymentMethod->is_default,
            'billing_address_id' => $paymentMethod->billing_address_id,
            'created_at' => $paymentMethod->created_at?->toISOString(),
            'updated_at' => $paymentMethod->updated_at?->toISOString(),
        ];
    }

    /**
     * Mask card number (show only last 4 digits)
     */
    protected function maskCardNumber(string $cardNumber): string
    {
        // Remove any spaces or dashes
        $cardNumber = preg_replace('/[\s-]/', '', $cardNumber);
        
        // If already masked (contains *), return as is
        if (strpos($cardNumber, '*') !== false) {
            return $cardNumber;
        }

        // Get last 4 digits
        $last4 = substr($cardNumber, -4);
        
        // Mask the rest
        $masked = str_repeat('*', strlen($cardNumber) - 4) . $last4;
        
        // Format as XXXX-XXXX-XXXX-XXXX if 16 digits
        if (strlen($cardNumber) === 16) {
            return substr($masked, 0, 4) . '-' . substr($masked, 4, 4) . '-' . substr($masked, 8, 4) . '-' . substr($masked, 12, 4);
        }
        
        return $masked;
    }
}

