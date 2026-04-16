<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Review\StoreReviewRequest;
use App\Http\Requests\Api\Review\UpdateReviewRequest;
use App\Http\Requests\Api\Review\MarkHelpfulRequest;
use App\Http\Requests\Api\Review\ReportReviewRequest;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class ReviewController extends BaseController
{
    protected $reviewService;

    public function __construct(ReviewService $reviewService)
    {
        $this->reviewService = $reviewService;
    }

    /**
     * GET /api/v1/products/{slug}/reviews
     *
     * Get paginated reviews for a product
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     *
     * @param string $slug Product slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(string $slug, Request $request)
    {
        try {
            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
            ];

            $reviews = $this->reviewService->getByProductSlug($slug, $filters);
            
            return api_paginated($reviews, 'Reviews retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Review index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve reviews: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/products/{slug}/reviews
     * POST /api/v1/reviews (alternative route)
     *
     * Create a new review for a product
     *
     * @requestExample {
     *   "product_id": 1, // Required for alternative route
     *   "rating": 5,
     *   "review": "Great product! Highly recommended."
     * }
     *
     * @param string|null $slug Product slug (optional for alternative route)
     * @param StoreReviewRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store($slug = null, StoreReviewRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            
            // If slug is provided, use it; otherwise use product_id from request
            if ($slug) {
                $data['product_slug'] = $slug;
            }

            $review = $this->reviewService->create($data, $user->id);
            
            return $this->created($review, 'Review submitted successfully. It will be published after approval.');
        } catch (\Exception $e) {
            Log::error('Review store error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'REVIEW_CREATE_FAILED', null, $statusCode);
        }
    }

    /**
     * GET /api/v1/reviews
     *
     * Get all reviews with filters
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - product_id: Filter by product ID
     * - rating: Filter by rating (1-5)
     * - sort_by: Sort field (created_at, rating) (default: created_at)
     * - sort_order: Sort order (asc, desc) (default: desc)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function allReviews(Request $request)
    {
        try {
            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
                'product_id' => $request->get('product_id'),
                'rating' => $request->get('rating'),
                'sort_by' => $request->get('sort_by', 'created_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
            ];

            $reviews = $this->reviewService->getAll($filters);
            
            return api_paginated($reviews, 'Reviews retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Review allReviews error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve reviews: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/reviews/product/{productSlug}
     *
     * Get paginated reviews for a product (alternative route)
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     *
     * @param string $productSlug Product slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function productReviews(string $productSlug, Request $request)
    {
        try {
            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
            ];

            $reviews = $this->reviewService->getByProductSlug($productSlug, $filters);
            
            return api_paginated($reviews, 'Product reviews retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Review productReviews error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve product reviews: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/reviews/{reviewId}
     *
     * Get single review details
     *
     * @param int $reviewId Review ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $reviewId)
    {
        try {
            $review = $this->reviewService->getById($reviewId);
            
            if (!$review) {
                return $this->notFound('Review not found');
            }
            
            return $this->success($review, 'Review retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Review show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve review: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * PUT /api/v1/products/{slug}/reviews/{reviewId}
     * PUT /api/v1/reviews/{reviewId} (alternative route)
     *
     * Update own review for a product
     *
     * @requestExample {
     *   "rating": 4,
     *   "review": "Updated review text"
     * }
     *
     * @param string|int $slugOrReviewId Product slug (if from product route) or Review ID (if from alternative route)
     * @param int|null $reviewId Review ID (if from product route)
     * @param UpdateReviewRequest|null $request Request object
     * @return \Illuminate\Http\JsonResponse
     */
    public function update($slugOrReviewId, $reviewId = null, UpdateReviewRequest $request = null)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            // Determine route by checking number of route parameters
            // Alternative route: PUT /reviews/{reviewId} - 1 param
            // Product route: PUT /products/{slug}/reviews/{reviewId} - 2 params
            $routeParams = request()->route()->parameters();
            
            if (count($routeParams) === 1 && !isset($routeParams['slug'])) {
                // Alternative route: only reviewId param
                $actualReviewId = (int) $slugOrReviewId;
                $actualRequest = $reviewId instanceof UpdateReviewRequest ? $reviewId : request();
            } else {
                // Product route: slug and reviewId params
                $actualReviewId = (int) $reviewId;
                $actualRequest = $request ?: request();
            }

            // Validate request
            if ($actualRequest instanceof UpdateReviewRequest) {
                $data = $actualRequest->validated();
            } else {
                $validator = \Validator::make($actualRequest->all(), (new UpdateReviewRequest())->rules());
                if ($validator->fails()) {
                    return $this->error($validator->errors()->first(), 'VALIDATION_ERROR', $validator->errors(), 422);
                }
                $data = $validator->validated();
            }

            $review = $this->reviewService->update($actualReviewId, $data, $user->id);
            
            return $this->success($review, 'Review updated successfully');
        } catch (\Exception $e) {
            Log::error('Review update error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'REVIEW_UPDATE_FAILED', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/products/{slug}/reviews/{reviewId}
     * DELETE /api/v1/reviews/{reviewId} (alternative route)
     *
     * Delete own review for a product
     *
     * @param string|int $slugOrReviewId Product slug (if from product route) or Review ID (if from alternative route)
     * @param int|null $reviewId Review ID (if from product route)
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($slugOrReviewId, $reviewId = null)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            // Determine route by checking route parameters
            $routeParams = request()->route()->parameters();
            
            if (count($routeParams) === 1 && !isset($routeParams['slug'])) {
                // Alternative route: only reviewId param
                $actualReviewId = (int) $slugOrReviewId;
            } else {
                // Product route: slug and reviewId params
                $actualReviewId = (int) $reviewId;
            }

            $this->reviewService->delete($actualReviewId, $user->id);
            
            return $this->success(null, 'Review deleted successfully');
        } catch (\Exception $e) {
            Log::error('Review destroy error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'REVIEW_DELETE_FAILED', null, $statusCode);
        }
    }

    /**
     * POST /api/v1/reviews/{reviewId}/helpful
     *
     * Mark review as helpful or not helpful
     *
     * @requestExample {
     *   "is_helpful": true
     * }
     *
     * @param int $reviewId Review ID
     * @param MarkHelpfulRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function markHelpful(int $reviewId, MarkHelpfulRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $isHelpful = $request->input('is_helpful', true);
            $result = $this->reviewService->markHelpful($reviewId, $user->id, $isHelpful);
            
            return $this->success($result, $isHelpful ? 'Review marked as helpful' : 'Review marked as not helpful');
        } catch (\Exception $e) {
            Log::error('Review markHelpful error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'REVIEW_MARK_HELPFUL_FAILED', null, $statusCode);
        }
    }

    /**
     * POST /api/v1/reviews/{reviewId}/report
     *
     * Report inappropriate review
     *
     * @requestExample {
     *   "reason": "spam",
     *   "description": "This review appears to be spam"
     * }
     *
     * @param int $reviewId Review ID
     * @param ReportReviewRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function report(int $reviewId, ReportReviewRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            $report = $this->reviewService->reportReview($reviewId, $user->id, $data);
            
            return $this->created($report, 'Review reported successfully. Our team will review it.');
        } catch (\Exception $e) {
            Log::error('Review report error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'REVIEW_REPORT_FAILED', null, $statusCode);
        }
    }

    /**
     * GET /api/v1/account/reviews
     *
     * Get all reviews by authenticated user (paginated)
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - product_id: Filter by product ID
     * - rating: Filter by rating (1-5)
     * - sort_by: Sort field (created_at, rating) (default: created_at)
     * - sort_order: Sort order (asc, desc) (default: desc)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function myReviews(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
                'product_id' => $request->get('product_id'),
                'rating' => $request->get('rating'),
                'sort_by' => $request->get('sort_by', 'created_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
            ];

            $reviews = $this->reviewService->getByUserId($user->id, $filters);
            
            return api_paginated($reviews, 'Your reviews retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Review myReviews error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve your reviews: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/account/reviews/{reviewId}
     *
     * Get single review by authenticated user
     *
     * @param int $reviewId Review ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function myReviewShow(int $reviewId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $review = $this->reviewService->getByIdForUser($reviewId, $user->id);
            
            if (!$review) {
                return $this->notFound('Review not found');
            }
            
            return $this->success($review, 'Review retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Review myReviewShow error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve review: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * PUT /api/v1/account/reviews/{reviewId}
     *
     * Update own review
     *
     * @requestExample {
     *   "rating": 4,
     *   "review": "Updated review text"
     * }
     *
     * @param int $reviewId Review ID
     * @param UpdateReviewRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function myReviewUpdate(int $reviewId, UpdateReviewRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            $review = $this->reviewService->update($reviewId, $data, $user->id);
            
            return $this->success($review, 'Review updated successfully');
        } catch (\Exception $e) {
            Log::error('Review myReviewUpdate error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'REVIEW_UPDATE_FAILED', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/account/reviews/{reviewId}
     *
     * Delete own review
     *
     * @param int $reviewId Review ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function myReviewDestroy(int $reviewId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $this->reviewService->delete($reviewId, $user->id);
            
            return $this->success(null, 'Review deleted successfully');
        } catch (\Exception $e) {
            Log::error('Review myReviewDestroy error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'REVIEW_DELETE_FAILED', null, $statusCode);
        }
    }

    /**
     * GET /api/v1/account/reviews/pending
     *
     * Get pending reviews (not yet approved) by authenticated user
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - product_id: Filter by product ID
     * - rating: Filter by rating (1-5)
     * - sort_by: Sort field (created_at, rating) (default: created_at)
     * - sort_order: Sort order (asc, desc) (default: desc)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function myPendingReviews(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
                'product_id' => $request->get('product_id'),
                'rating' => $request->get('rating'),
                'sort_by' => $request->get('sort_by', 'created_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
            ];

            $reviews = $this->reviewService->getPendingByUserId($user->id, $filters);
            
            return api_paginated($reviews, 'Your pending reviews retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Review myPendingReviews error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve your pending reviews: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/account/reviews/approved
     *
     * Get approved reviews only by authenticated user
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - product_id: Filter by product ID
     * - rating: Filter by rating (1-5)
     * - sort_by: Sort field (created_at, rating) (default: created_at)
     * - sort_order: Sort order (asc, desc) (default: desc)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function myApprovedReviews(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
                'product_id' => $request->get('product_id'),
                'rating' => $request->get('rating'),
                'sort_by' => $request->get('sort_by', 'created_at'),
                'sort_order' => $request->get('sort_order', 'desc'),
            ];

            $reviews = $this->reviewService->getApprovedByUserId($user->id, $filters);
            
            return api_paginated($reviews, 'Your approved reviews retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Review myApprovedReviews error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve your approved reviews: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

