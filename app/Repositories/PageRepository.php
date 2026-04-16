<?php

namespace App\Repositories;

use App\Models\Page;
use Illuminate\Support\Facades\Cache;

class PageRepository
{
    protected $model;

    public function __construct(Page $model)
    {
        $this->model = $model;
    }

    /**
     * Find page by slug
     */
    public function findBySlug(string $slug): ?Page
    {
        $cacheKey = 'page_slug_' . $slug;

        return Cache::remember($cacheKey, 3600, function () use ($slug) {
            return $this->model->where('slug', $slug)
                ->where('status', 1)
                ->first();
        });
    }

    /**
     * Get default page content (if not in database)
     */
    public function getDefaultContent(string $slug): ?array
    {
        $defaults = [
            'about' => [
                'title' => 'About Us',
                'description' => 'Welcome to our store. We are committed to providing the best products and services.',
            ],
            'contact' => [
                'title' => 'Contact Us',
                'description' => 'Get in touch with us. We are here to help you.',
            ],
            'faq' => [
                'title' => 'Frequently Asked Questions',
                'description' => 'Find answers to common questions.',
            ],
            'terms' => [
                'title' => 'Terms and Conditions',
                'description' => 'Please read our terms and conditions carefully.',
            ],
            'privacy' => [
                'title' => 'Privacy Policy',
                'description' => 'We respect your privacy. Learn about our privacy policy.',
            ],
            'shipping' => [
                'title' => 'Shipping Information',
                'description' => 'Learn about our shipping policies and delivery times.',
            ],
            'returns' => [
                'title' => 'Returns and Refunds',
                'description' => 'Our return and refund policy.',
            ],
        ];

        return $defaults[$slug] ?? null;
    }
}

