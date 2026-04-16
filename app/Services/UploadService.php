<?php

namespace App\Services;

use App\Repositories\UploadRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
// use Intervention\Image\Facades\Image; // Optional: Uncomment if Intervention Image is installed

class UploadService
{
    protected $uploadRepository;

    public function __construct(UploadRepository $uploadRepository)
    {
        $this->uploadRepository = $uploadRepository;
    }

    /**
     * Upload image file
     */
    public function uploadImage(UploadedFile $file, int $userId, array $options = []): array
    {
        // Validate image
        $this->validateImage($file);

        // Generate unique filename
        $filename = $this->generateFilename($file, 'images');
        
        // Get image dimensions
        $imageInfo = getimagesize($file->getRealPath());
        $width = $imageInfo[0] ?? null;
        $height = $imageInfo[1] ?? null;

        // Resize if options provided and Intervention Image is available
        $imageContent = file_get_contents($file->getRealPath());
        
        if (class_exists('\Intervention\Image\Facades\Image') && (isset($options['max_width']) || isset($options['max_height']))) {
            try {
                $image = \Intervention\Image\Facades\Image::make($file);
                $maxWidth = $options['max_width'] ?? null;
                $maxHeight = $options['max_height'] ?? null;
                
                $image->resize($maxWidth, $maxHeight, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
                
                $imageContent = (string) $image->encode();
                $width = $image->width();
                $height = $image->height();
            } catch (\Exception $e) {
                // Fallback to original if resize fails
                \Log::warning('Image resize failed: ' . $e->getMessage());
            }
        }

        // Save image
        $path = 'uploads/images/' . date('Y/m') . '/' . $filename;
        Storage::disk('public')->put($path, $imageContent);

        // Get full URL
        $fullUrl = Storage::disk('public')->url($path);

        // Create media file record
        $mediaFile = $this->uploadRepository->create([
            'full_url' => $fullUrl,
            'size' => $file->getSize(),
            'width' => $width,
            'height' => $height,
            'uploader_id' => $userId,
            'metadata' => [
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'extension' => $file->getClientOriginalExtension(),
            ],
        ]);

        return $this->formatMediaFile($mediaFile);
    }

    /**
     * Upload general file
     */
    public function uploadFile(UploadedFile $file, int $userId, array $options = []): array
    {
        // Validate file
        $this->validateFile($file, $options);

        // Generate unique filename
        $filename = $this->generateFilename($file, 'files');
        
        // Determine subdirectory based on file type
        $subdirectory = $this->getFileSubdirectory($file);
        $path = 'uploads/' . $subdirectory . '/' . date('Y/m') . '/' . $filename;

        // Store file
        Storage::disk('public')->putFileAs(
            dirname($path),
            $file,
            basename($path)
        );

        // Get full URL
        $fullUrl = Storage::disk('public')->url($path);

        // Get file size
        $size = Storage::disk('public')->size($path);

        // Create media file record
        $mediaFile = $this->uploadRepository->create([
            'full_url' => $fullUrl,
            'size' => $size,
            'uploader_id' => $userId,
            'metadata' => [
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'extension' => $file->getClientOriginalExtension(),
            ],
        ]);

        return $this->formatMediaFile($mediaFile);
    }

    /**
     * Delete file
     */
    public function delete(int $fileId, int $userId): bool
    {
        $mediaFile = $this->uploadRepository->findByIdAndUploader($fileId, $userId);
        
        if (!$mediaFile) {
            throw new \Exception('File not found or you do not have permission to delete it', 404);
        }

        return $this->uploadRepository->delete($mediaFile);
    }

    /**
     * Validate image file
     */
    protected function validateImage(UploadedFile $file): void
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
        $maxSize = 10 * 1024 * 1024; // 10MB

        if (!in_array($file->getMimeType(), $allowedMimes)) {
            throw new \Exception('Invalid image type. Allowed types: JPEG, PNG, GIF, WebP, SVG', 422);
        }

        if ($file->getSize() > $maxSize) {
            throw new \Exception('Image size exceeds maximum allowed size of 10MB', 422);
        }
    }

    /**
     * Validate file
     */
    protected function validateFile(UploadedFile $file, array $options = []): void
    {
        $maxSize = $options['max_size'] ?? (50 * 1024 * 1024); // Default 50MB
        $allowedMimes = $options['allowed_mimes'] ?? null;

        if ($file->getSize() > $maxSize) {
            throw new \Exception('File size exceeds maximum allowed size of ' . ($maxSize / 1024 / 1024) . 'MB', 422);
        }

        if ($allowedMimes && !in_array($file->getMimeType(), $allowedMimes)) {
            throw new \Exception('File type not allowed', 422);
        }
    }

    /**
     * Generate unique filename
     */
    protected function generateFilename(UploadedFile $file, string $prefix = 'file'): string
    {
        $extension = $file->getClientOriginalExtension();
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $name = $name ?: $prefix;
        
        return $prefix . '_' . time() . '_' . Str::random(8) . '.' . $extension;
    }

    /**
     * Get file subdirectory based on file type
     */
    protected function getFileSubdirectory(UploadedFile $file): string
    {
        $mimeType = $file->getMimeType();
        
        if (strpos($mimeType, 'image/') === 0) {
            return 'images';
        } elseif (strpos($mimeType, 'video/') === 0) {
            return 'videos';
        } elseif (strpos($mimeType, 'audio/') === 0) {
            return 'audio';
        } elseif (strpos($mimeType, 'application/pdf') === 0) {
            return 'documents';
        } else {
            return 'files';
        }
    }

    /**
     * Format media file for API response
     */
    protected function formatMediaFile($mediaFile): array
    {
        return [
            'id' => $mediaFile->id,
            'url' => $mediaFile->full_url,
            'size' => $mediaFile->size,
            'width' => $mediaFile->width,
            'height' => $mediaFile->height,
            'metadata' => $mediaFile->metadata ?? [],
            'created_at' => $mediaFile->created_at?->toISOString(),
        ];
    }
}

