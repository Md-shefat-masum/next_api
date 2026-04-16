<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Account\UpdateAccountRequest;
use App\Http\Requests\Api\Account\DeleteAccountRequest;
use App\Services\AccountService;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class AccountController extends BaseController
{
    protected $accountService;

    public function __construct(AccountService $accountService)
    {
        $this->accountService = $accountService;
    }

    /**
     * GET /api/v1/account
     *
     * Get account information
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

            $account = $this->accountService->getAccount($user->id);
            
            return $this->success($account, 'Account information retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Account index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), 'ACCOUNT_RETRIEVE_FAILED', null, $statusCode);
        }
    }

    /**
     * PUT /api/v1/account
     *
     * Update account information
     *
     * @requestExample {
     *   "name": "John Doe Updated",
     *   "email": "john.updated@example.com",
     *   "phone": "01712345678",
     *   "address": "123 Main St, Dhaka",
     *   "image": "user-image-url",
     *   "password": "newpassword123",
     *   "password_confirmation": "newpassword123"
     * }
     *
     * @param UpdateAccountRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateAccountRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $account = $this->accountService->updateAccount($user->id, $request->validated());
            
            return $this->success($account, 'Account updated successfully');
        } catch (\Exception $e) {
            Log::error('Account update error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), 'ACCOUNT_UPDATE_FAILED', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/account
     *
     * Delete account (requires password confirmation)
     *
     * @requestExample {
     *   "password": "currentpassword123"
     * }
     *
     * @param DeleteAccountRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(DeleteAccountRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $this->accountService->deleteAccount($user->id, $request->input('password'));
            
            // Invalidate all tokens for this user
            try {
                JWTAuth::invalidate(JWTAuth::getToken());
            } catch (\Exception $e) {
                Log::warning('Failed to invalidate token after account deletion: ' . $e->getMessage());
            }
            
            return $this->success(null, 'Account deleted successfully');
        } catch (\Exception $e) {
            Log::error('Account delete error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            return $this->error($e->getMessage(), 'ACCOUNT_DELETE_FAILED', null, $statusCode);
        }
    }
}

