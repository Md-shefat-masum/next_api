<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Upload\UploadImageRequest;
use App\Http\Requests\Api\Upload\UploadFileRequest;
use App\Services\UploadService;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class UploadController extends BaseController
{
    protected $uploadService;

    public function __construct(UploadService $uploadService)
    {
        $this->uploadService = $uploadService;
    }

    /**
     * POST /api/v1/upload/image
     *
     * Upload an image file
     *
     * @requestExample {
     *   "image": [binary file],
     *   "max_width": 1920,  // Optional
     *   "max_height": 1080  // Optional
     * }
     *
     * @param UploadImageRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadImage(UploadImageRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $file = $request->file('image');
            $options = [
                'max_width' => $request->input('max_width'),
                'max_height' => $request->input('max_height'),
            ];

            $result = $this->uploadService->uploadImage($file, $user->id, $options);
            
            return $this->created($result, 'Image uploaded successfully');
        } catch (\Exception $e) {
            Log::error('Upload image error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'IMAGE_UPLOAD_FAILED', null, $statusCode);
        }
    }

    /**
     * POST /api/v1/upload/file
     *
     * Upload a general file
     *
     * @requestExample {
     *   "file": [binary file]
     * }
     *
     * @param UploadFileRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadFile(UploadFileRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $file = $request->file('file');
            $result = $this->uploadService->uploadFile($file, $user->id);
            
            return $this->created($result, 'File uploaded successfully');
        } catch (\Exception $e) {
            Log::error('Upload file error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'FILE_UPLOAD_FAILED', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/upload/{fileId}
     *
     * Delete uploaded file
     *
     * @param int $fileId File ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $fileId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $this->uploadService->delete($fileId, $user->id);
            
            return $this->success(null, 'File deleted successfully');
        } catch (\Exception $e) {
            Log::error('Upload destroy error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'FILE_DELETE_FAILED', null, $statusCode);
        }
    }
}

