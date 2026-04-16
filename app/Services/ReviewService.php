<?php

namespace App\Services;

use App\Repositories\ReviewRepository;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReviewService
{
    protected $reviewRepository;

    public function __construct(ReviewRepository $reviewRepository)
    {
        $this->reviewRepository = $reviewRepository;
    }

    /**
     * Get paginated reviews for a product
     */
    public function getByProductSlug(string $productSlug, array $filters = []): LengthAwarePaginator
    {
        $reviews = $this->reviewRepository->getByProductSlug($productSlug, $filters);

        // Format reviews for API response
        $reviews->getCollection()->transform(function ($review) {
            return $this->formatReview($review);
        });

        return $reviews;
    }

    /**
     * Create a new review
     */
    public function create(array $data, int $userId): array
    {
        // Support both product_slug and product_id
        if (isset($data['product_slug'])) {
            $product = Product::where('slug', $data['product_slug'])->where('status', 1)->first();
        } elseif (isset($data['product_id'])) {
            $product = Product::where('id', $data['product_id'])->where('status', 1)->first();
        } else {
            throw new \Exception('Product slug or ID is required', 400);
        }
        
        if (!$product) {
            throw new \Exception('Product not found', 404);
        }

        // Check if user has already reviewed
        if ($this->reviewRepository->userHasReviewed($product->id, $userId)) {
            throw new \Exception('You have already reviewed this product', 400);
        }

        // Check if user has purchased (optional - can be removed if reviews are open to all)
        // if (!$this->reviewRepository->userHasPurchased($product->id, $userId)) {
        //     throw new \Exception('You must purchase this product before reviewing', 403);
        // }

        $reviewData = [
            'product_id' => $product->id,
            'user_id' => $userId,
            'rating' => $data['rating'],
            'review' => $data['review'] ?? null,
        ];

        $review = $this->reviewRepository->create($reviewData);

        return $this->formatReview($review);
    }

    /**
     * Get all reviews with filters
     */
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $reviews = $this->reviewRepository->getAll($filters);

        // Format reviews for API response
        $reviews->getCollection()->transform(function ($review) {
            return $this->formatReview($review);
        });

        return $reviews;
    }

    /**
     * Get review by ID
     */
    public function getById(int $reviewId): ?array
    {
        $review = $this->reviewRepository->findById($reviewId);
        
        if (!$review) {
            return null;
        }

        return $this->formatReview($review);
    }

    /**
     * Update review
     */
    public function update(int $reviewId, array $data, int $userId): array
    {
        $review = $this->reviewRepository->findByIdAndUserId($reviewId, $userId);
        
        if (!$review) {
            throw new \Exception('Review not found or you do not have permission to update it', 404);
        }

        $this->reviewRepository->update($review, $data);

        return $this->formatReview($review->fresh(['user:id,name,image', 'product:id,name,slug,image']));
    }

    /**
     * Delete review
     */
    public function delete(int $reviewId, int $userId): bool
    {
        $review = $this->reviewRepository->findByIdAndUserId($reviewId, $userId);
        
        if (!$review) {
            throw new \Exception('Review not found or you do not have permission to delete it', 404);
        }

        return $this->reviewRepository->delete($review);
    }

    /**
     * Mark review as helpful or not helpful
     */
    public function markHelpful(int $reviewId, int $userId, bool $isHelpful = true): array
    {
        return $this->reviewRepository->markHelpful($reviewId, $userId, $isHelpful);
    }

    /**
     * Report a review
     */
    public function reportReview(int $reviewId, int $userId, array $data): array
    {
        $report = $this->reviewRepository->reportReview($reviewId, $userId, $data);
        
        return [
            'id' => $report->id,
            'review_id' => $report->review_id,
            'reason' => $report->reason,
            'description' => $report->description,
            'status' => $report->status,
            'created_at' => $report->created_at?->toISOString(),
        ];
    }

    /**
     * Get all reviews by user ID
     */
    public function getByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $reviews = $this->reviewRepository->getByUserId($userId, $filters);

        // Format reviews for API response
        $reviews->getCollection()->transform(function ($review) {
            return $this->formatReview($review, true); // Include status for user's own reviews
        });

        return $reviews;
    }

    /**
     * Get review by ID for user (includes all statuses)
     */
    public function getByIdForUser(int $reviewId, int $userId): ?array
    {
        $review = $this->reviewRepository->findByIdAndUserIdForUser($reviewId, $userId);
        
        if (!$review) {
            return null;
        }

        return $this->formatReview($review, true); // Include status for user's own reviews
    }

    /**
     * Get pending reviews by user ID
     */
    public function getPendingByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $reviews = $this->reviewRepository->getPendingByUserId($userId, $filters);

        // Format reviews for API response
        $reviews->getCollection()->transform(function ($review) {
            return $this->formatReview($review, true); // Include status for user's own reviews
        });

        return $reviews;
    }

    /**
     * Get approved reviews by user ID
     */
    public function getApprovedByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $reviews = $this->reviewRepository->getApprovedByUserId($userId, $filters);

        // Format reviews for API response
        $reviews->getCollection()->transform(function ($review) {
            return $this->formatReview($review, true); // Include status for user's own reviews
        });

        return $reviews;
    }

    /**
     * Format review for API response
     */
    protected function formatReview($review, bool $includeStatus = false): array
    {
        $product = $review->relationLoaded('product') && $review->product ? $review->product : null;
        
        // Get helpful counts if review is loaded and approved
        $helpfulCounts = null;
        if ($review->id && ($review->status == 1 || $includeStatus)) {
            try {
                $helpfulCounts = $this->reviewRepository->getHelpfulCounts($review->id);
            } catch (\Exception $e) {
                // Ignore if counts can't be retrieved
            }
        }
        
        $formatted = [
            'id' => $review->id,
            'rating' => (float) $review->rating,
            'review' => $review->review,
            'reply' => $review->reply,
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => $product->image ?? null,
            ] : null,
            'user' => $review->relationLoaded('user') && $review->user ? [
                'id' => $review->user->id,
                'name' => $review->user->name,
                'image' => $review->user->image ?? null,
            ] : null,
            'created_at' => $review->created_at?->toISOString(),
            'updated_at' => $review->updated_at?->toISOString(),
        ];

        // Include status for user's own reviews
        if ($includeStatus) {
            $formatted['status'] = $review->status;
            $formatted['status_text'] = $review->status == 1 ? 'approved' : 'pending';
        }

        // Include helpful counts only for approved reviews
        if ($review->status == 1 || $includeStatus) {
            $formatted['helpful_count'] = $helpfulCounts['helpful_count'] ?? 0;
            $formatted['not_helpful_count'] = $helpfulCounts['not_helpful_count'] ?? 0;
        }

        return $formatted;
    }
}

