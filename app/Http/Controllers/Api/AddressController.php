<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Address\StoreAddressRequest;
use App\Http\Requests\Api\Address\UpdateAddressRequest;
use App\Services\AddressService;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class AddressController extends BaseController
{
    protected $addressService;

    public function __construct(AddressService $addressService)
    {
        $this->addressService = $addressService;
    }

    /**
     * GET /api/v1/account/addresses
     *
     * Get all addresses for authenticated user
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $addresses = $this->addressService->getAll($user->id);
            
            return $this->success(['addresses' => $addresses], 'Addresses retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Address index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve addresses: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/account/addresses
     *
     * Create a new address
     *
     * @requestExample {
     *   "name": "John Doe",
     *   "phone": "1234567890",
     *   "email": "john@example.com",
     *   "address_line_1": "123 Main Street",
     *   "address_line_2": "Apt 4B",
     *   "city": "New York",
     *   "state": "NY",
     *   "postal_code": "10001",
     *   "country": "USA",
     *   "is_default": true,
     *   "address_type": "home"
     * }
     *
     * @param StoreAddressRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreAddressRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            $address = $this->addressService->create($data, $user->id);
            
            return $this->created($address, 'Address added successfully');
        } catch (\Exception $e) {
            Log::error('Address store error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'ADDRESS_CREATE_FAILED', null, $statusCode);
        }
    }

    /**
     * GET /api/v1/account/addresses/{addressId}
     *
     * Get address details
     *
     * @param int $addressId Address ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $addressId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $address = $this->addressService->getById($addressId, $user->id);
            
            if (!$address) {
                return $this->notFound('Address not found');
            }
            
            return $this->success($address, 'Address retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Address show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve address: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * PUT /api/v1/account/addresses/{addressId}
     *
     * Update address
     *
     * @requestExample {
     *   "name": "John Doe Updated",
     *   "phone": "9876543210",
     *   "city": "Los Angeles",
     *   "is_default": true
     * }
     *
     * @param int $addressId Address ID
     * @param UpdateAddressRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(int $addressId, UpdateAddressRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            $address = $this->addressService->update($addressId, $data, $user->id);
            
            return $this->success($address, 'Address updated successfully');
        } catch (\Exception $e) {
            Log::error('Address update error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'ADDRESS_UPDATE_FAILED', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/account/addresses/{addressId}
     *
     * Delete address
     *
     * @param int $addressId Address ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $addressId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $this->addressService->delete($addressId, $user->id);
            
            return $this->success(null, 'Address deleted successfully');
        } catch (\Exception $e) {
            Log::error('Address destroy error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'ADDRESS_DELETE_FAILED', null, $statusCode);
        }
    }

    /**
     * PUT /api/v1/account/addresses/{addressId}/set-default
     *
     * Set address as default
     *
     * @param int $addressId Address ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function setDefault(int $addressId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $address = $this->addressService->setDefault($addressId, $user->id);
            
            return $this->success($address, 'Address set as default successfully');
        } catch (\Exception $e) {
            Log::error('Address setDefault error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'ADDRESS_SET_DEFAULT_FAILED', null, $statusCode);
        }
    }
}

