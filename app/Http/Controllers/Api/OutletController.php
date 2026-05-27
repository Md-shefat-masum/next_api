<?php

namespace App\Http\Controllers\Api;

use App\Models\Outlet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OutletController extends BaseController
{
    /**
     * GET /api/v1/outlets
     *
     * Return all active outlets (pickup points).
     */
    public function index(Request $request)
    {
        try {
            $outlets = Outlet::active()
                ->select('id', 'title', 'address', 'opening', 'contact_number_1', 'contact_number_2', 'map', 'slug')
                ->orderBy('id')
                ->get();

            return $this->success(['outlets' => $outlets], 'Outlets retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Outlet index error: ' . $e->getMessage());
            return $this->error('Failed to retrieve outlets', 'SERVER_ERROR', null, 500);
        }
    }
}
