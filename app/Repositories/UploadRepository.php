<?php

namespace App\Repositories;

use App\Models\MediaFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadRepository
{
    protected $model;

    public function __construct(MediaFile $model)
    {
        $this->model = $model;
    }

    /**
     * Create media file record
     */
    public function create(array $data): MediaFile
    {
        $data['slug'] = Str::random(10) . time();
        $data['status'] = 1;
        $data['is_temp'] = 0; // Permanent file

        return $this->model->create($data);
    }

    /**
     * Find media file by ID
     */
    public function findById(int $fileId): ?MediaFile
    {
        return $this->model->where('id', $fileId)
            ->where('status', 1)
            ->first();
    }

    /**
     * Find media file by ID and uploader ID
     */
    public function findByIdAndUploader(int $fileId, int $uploaderId): ?MediaFile
    {
        return $this->model->where('id', $fileId)
            ->where('uploader_id', $uploaderId)
            ->where('status', 1)
            ->first();
    }

    /**
     * Delete media file
     */
    public function delete(MediaFile $mediaFile): bool
    {
        // Delete physical file
        if ($mediaFile->full_url) {
            try {
                // Extract path from URL
                $path = $this->extractPathFromUrl($mediaFile->full_url);
                if ($path && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            } catch (\Exception $e) {
                // Log error but continue with database deletion
                \Log::warning('Failed to delete physical file: ' . $e->getMessage());
            }
        }

        // Soft delete or hard delete
        return $mediaFile->delete();
    }

    /**
     * Extract file path from URL
     */
    protected function extractPathFromUrl(string $url): ?string
    {
        // Remove domain and /storage prefix
        $path = parse_url($url, PHP_URL_PATH);
        if ($path && strpos($path, '/storage/') === 0) {
            return substr($path, 9); // Remove '/storage/' prefix
        }
        return $path;
    }
}

