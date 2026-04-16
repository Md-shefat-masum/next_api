<?php

namespace App\Http\Controllers\Api;

use App\Services\PageService;
use Illuminate\Support\Facades\Log;

class PageController extends BaseController
{
    protected $pageService;

    public function __construct(PageService $pageService)
    {
        $this->pageService = $pageService;
    }

    /**
     * GET /api/v1/pages/about
     *
     * Get About page content
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function about()
    {
        return $this->getPage('about');
    }

    /**
     * GET /api/v1/pages/contact
     *
     * Get Contact page content
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function contact()
    {
        return $this->getPage('contact');
    }

    /**
     * GET /api/v1/pages/faq
     *
     * Get FAQ page content
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function faq()
    {
        return $this->getPage('faq');
    }

    /**
     * GET /api/v1/pages/terms
     *
     * Get Terms and Conditions page content
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function terms()
    {
        return $this->getPage('terms');
    }

    /**
     * GET /api/v1/pages/privacy
     *
     * Get Privacy Policy page content
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function privacy()
    {
        return $this->getPage('privacy');
    }

    /**
     * GET /api/v1/pages/shipping
     *
     * Get Shipping Information page content
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function shipping()
    {
        return $this->getPage('shipping');
    }

    /**
     * GET /api/v1/pages/returns
     *
     * Get Returns and Refunds page content
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function returns()
    {
        return $this->getPage('returns');
    }

    /**
     * Get page content by slug
     */
    protected function getPage(string $slug)
    {
        try {
            $page = $this->pageService->getBySlug($slug);
            
            if (!$page) {
                return $this->notFound('Page not found');
            }
            
            return $this->success($page, 'Page content retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Page getPage error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve page: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

