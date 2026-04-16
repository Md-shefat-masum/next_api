<?php

namespace App\Repositories;

use App\Models\ProductReview;
use App\Models\Product;
use App\Models\ReviewHelpfulVote;
use App\Models\ReviewReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ReviewRepository
{
    protected $model;

    public function __construct(ProductReview $model)
    {
        $this->model = $model;
    }

    /**
     * Get paginated reviews for a product
     */
    public function getByProductSlug(string $productSlug, array $filters = []): LengthAwarePaginator
    {
        $product = Product::where('slug', $productSlug)->where('status', 1)->first();
        
        if (!$product) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        $cacheKey = 'product_reviews_' . $productSlug . '_' . md5(json_encode($filters));

        return Cache::remember($cacheKey, 300, function () use ($product, $filters) {
            $query = $this->model->where('product_id', $product->id)
                ->where('status', 1)
                ->with('user:id,name,image')
                ->latest();

            return $query->paginate($filters['per_page'] ?? 20);
        });
    }

    /**
     * Create a new review
     */
    public function create(array $data): ProductReview
    {
        $data['slug'] = time() . '-' . Str::random(5);
        $data['status'] = 0; // Pending approval
        
        $review = $this->model->create($data);
        
        // Clear cache for this product
        $product = Product::find($data['product_id']);
        if ($product) {
            $this->clearProductReviewCache($product->slug);
        }

        return $review;
    }

    /**
     * Check if user has already reviewed this product
     */
    public function userHasReviewed(int $productId, int $userId): bool
    {
        return $this->model->where('product_id', $productId)
            ->where('user_id', $userId)
            ->exists();
    }

    /**
     * Check if user has purchased this product (for review eligibility)
     */
    public function userHasPurchased(int $productId, int $userId): bool
    {
        return \DB::table('orders')
            ->join('order_details', 'orders.id', '=', 'order_details.order_id')
            ->where('orders.user_id', $userId)
            ->where('order_details.product_id', $productId)
            ->exists();
    }

    /**
     * Get all reviews with filters
     */
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $cacheKey = 'all_reviews_' . md5(json_encode($filters));

        return Cache::remember($cacheKey, 300, function () use ($filters) {
            $query = $this->model->where('status', 1)
                ->with([
                    'user:id,name,image',
                    'product:id,name,slug,image'
                ]);

            // Filter by product_id
            if (isset($filters['product_id']) && $filters['product_id']) {
                $query->where('product_id', $filters['product_id']);
            }

            // Filter by rating
            if (isset($filters['rating']) && $filters['rating']) {
                $query->where('rating', $filters['rating']);
            }

            // Sort
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            
            if (in_array($sortBy, ['created_at', 'rating', 'updated_at'])) {
                $query->orderBy($sortBy, $sortOrder);
            } else {
                $query->latest();
            }

            return $query->paginate($filters['per_page'] ?? 20);
        });
    }

    /**
     * Find review by ID
     */
    public function findById(int $reviewId): ?ProductReview
    {
        $cacheKey = 'review_' . $reviewId;

        return Cache::remember($cacheKey, 300, function () use ($reviewId) {
            return $this->model->where('id', $reviewId)
                ->where('status', 1)
                ->with([
                    'user:id,name,image',
                    'product:id,name,slug,image'
                ])
                ->first();
        });
    }

    /**
     * Find review by ID and user ID (for ownership check)
     */
    public function findByIdAndUserId(int $reviewId, int $userId): ?ProductReview
    {
        return $this->model->where('id', $reviewId)
            ->where('user_id', $userId)
            ->with([
                'user:id,name,image',
                'product:id,name,slug,image'
            ])
            ->first();
    }

    /**
     * Update review
     */
    public function update(ProductReview $review, array $data): bool
    {
        $updated = $review->update($data);
        
        if ($updated) {
            // Clear cache
            Cache::forget('review_' . $review->id);
            
            $product = Product::find($review->product_id);
            if ($product) {
                $this->clearProductReviewCache($product->slug);
            }
        }

        return $updated;
    }

    /**
     * Delete review
     */
    public function delete(ProductReview $review): bool
    {
        $productId = $review->product_id;
        $product = Product::find($productId);
        
        $deleted = $review->delete();
        
        if ($deleted) {
            // Clear cache
            Cache::forget('review_' . $review->id);
            
            if ($product) {
                $this->clearProductReviewCache($product->slug);
            }
        }

        return $deleted;
    }

    /**
     * Mark review as helpful or not helpful
     */
    public function markHelpful(int $reviewId, int $userId, bool $isHelpful = true): array
    {
        $review = $this->findById($reviewId);
        
        if (!$review) {
            throw new \Exception('Review not found', 404);
        }

        // Check if user already voted
        $existingVote = ReviewHelpfulVote::where('review_id', $reviewId)
            ->where('user_id', $userId)
            ->first();

        if ($existingVote) {
            // Update existing vote
            $existingVote->update([
                'is_helpful' => $isHelpful,
                'status' => 1,
            ]);
        } else {
            // Create new vote
            ReviewHelpfulVote::create([
                'review_id' => $reviewId,
                'user_id' => $userId,
                'is_helpful' => $isHelpful,
                'slug' => Str::random(10) . time(),
                'status' => 1,
            ]);
        }

        // Get updated counts
        $helpfulCount = ReviewHelpfulVote::where('review_id', $reviewId)
            ->where('is_helpful', true)
            ->where('status', 1)
            ->count();

        $notHelpfulCount = ReviewHelpfulVote::where('review_id', $reviewId)
            ->where('is_helpful', false)
            ->where('status', 1)
            ->count();

        // Check if current user voted
        $userVote = ReviewHelpfulVote::where('review_id', $reviewId)
            ->where('user_id', $userId)
            ->where('status', 1)
            ->first();

        return [
            'helpful_count' => $helpfulCount,
            'not_helpful_count' => $notHelpfulCount,
            'user_vote' => $userVote ? [
                'is_helpful' => $userVote->is_helpful,
            ] : null,
        ];
    }

    /**
     * Report a review
     */
    public function reportReview(int $reviewId, int $userId, array $data): ReviewReport
    {
        $review = $this->findById($reviewId);
        
        if (!$review) {
            throw new \Exception('Review not found', 404);
        }

        // Check if user already reported this review
        $existingReport = ReviewReport::where('review_id', $reviewId)
            ->where('user_id', $userId)
            ->whereIn('status', [0, 1]) // Pending or Reviewed
            ->first();

        if ($existingReport) {
            throw new \Exception('You have already reported this review', 400);
        }

        $reportData = [
            'review_id' => $reviewId,
            'user_id' => $userId,
            'reason' => $data['reason'] ?? 'other',
            'description' => $data['description'] ?? null,
            'slug' => Str::random(10) . time(),
            'status' => 0, // Pending
        ];

        return ReviewReport::create($reportData);
    }

    /**
     * Get helpful vote counts for a review
     */
    public function getHelpfulCounts(int $reviewId): array
    {
        $helpfulCount = ReviewHelpfulVote::where('review_id', $reviewId)
            ->where('is_helpful', true)
            ->where('status', 1)
            ->count();

        $notHelpfulCount = ReviewHelpfulVote::where('review_id', $reviewId)
            ->where('is_helpful', false)
            ->where('status', 1)
            ->count();

        return [
            'helpful_count' => $helpfulCount,
            'not_helpful_count' => $notHelpfulCount,
        ];
    }

    /**
     * Check if user voted on a review
     */
    public function getUserVote(int $reviewId, int $userId): ?array
    {
        $vote = ReviewHelpfulVote::where('review_id', $reviewId)
            ->where('user_id', $userId)
            ->where('status', 1)
            ->first();

        if (!$vote) {
            return null;
        }

        return [
            'is_helpful' => $vote->is_helpful,
        ];
    }

    /**
     * Get all reviews by user ID
     */
    public function getByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $cacheKey = 'user_reviews_' . $userId . '_' . md5(json_encode($filters));

        return Cache::remember($cacheKey, 300, function () use ($userId, $filters) {
            $query = $this->model->where('user_id', $userId)
                ->with([
                    'user:id,name,image',
                    'product:id,name,slug,image'
                ]);

            // Filter by status (pending = 0, approved = 1)
            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            // Filter by product_id
            if (isset($filters['product_id']) && $filters['product_id']) {
                $query->where('product_id', $filters['product_id']);
            }

            // Filter by rating
            if (isset($filters['rating']) && $filters['rating']) {
                $query->where('rating', $filters['rating']);
            }

            // Sort
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            
            if (in_array($sortBy, ['created_at', 'rating', 'updated_at'])) {
                $query->orderBy($sortBy, $sortOrder);
            } else {
                $query->latest();
            }

            return $query->paginate($filters['per_page'] ?? 20);
        });
    }

    /**
     * Find review by ID and user ID (for user's own reviews - includes all statuses)
     */
    public function findByIdAndUserIdForUser(int $reviewId, int $userId): ?ProductReview
    {
        return $this->model->where('id', $reviewId)
            ->where('user_id', $userId)
            ->with([
                'user:id,name,image',
                'product:id,name,slug,image'
            ])
            ->first();
    }

    /**
     * Get pending reviews by user ID
     */
    public function getPendingByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $filters['status'] = 0; // Pending
        return $this->getByUserId($userId, $filters);
    }

    /**
     * Get approved reviews by user ID
     */
    public function getApprovedByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $filters['status'] = 1; // Approved
        return $this->getByUserId($userId, $filters);
    }

    /**
     * Clear all product review related cache
     */
    protected function clearProductReviewCache(string $productSlug): void
    {
        // Clear product cache
        Cache::forget('product_slug_' . $productSlug);
        
        // Note: Laravel Cache doesn't support wildcard deletion
        // Cache will expire naturally (300 seconds / 5 minutes)
        // For production, consider using cache tags if your cache driver supports it
    }
}

