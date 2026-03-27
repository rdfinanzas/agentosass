<?php

namespace App\Http\Controllers\Media;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\MediaService;

class MediaController extends Controller
{
    protected $mediaService;

    public function __construct(MediaService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    /**
     * Upload temp media.
     */
    public function uploadTempMedia(Request $request): JsonResponse
    {
        $result = $this->mediaService->uploadTempMedia($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Upload logo.
     */
    public function uploadLogo(Request $request): JsonResponse
    {
        $result = $this->mediaService->uploadLogo($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Upload dark theme logo.
     */
    public function uploadDarkThemeLogo(Request $request): JsonResponse
    {
        $result = $this->mediaService->uploadDarkThemeLogo($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Upload small logo.
     */
    public function uploadSmallLogo(Request $request): JsonResponse
    {
        $result = $this->mediaService->uploadSmallLogo($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Upload dark theme small logo.
     */
    public function uploadDarkThemeSmallLogo(Request $request): JsonResponse
    {
        $result = $this->mediaService->uploadDarkThemeSmallLogo($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Upload favicon.
     */
    public function uploadFavicon(Request $request): JsonResponse
    {
        $result = $this->mediaService->uploadFavicon($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Upload dark theme favicon.
     */
    public function uploadDarkThemeFavicon(Request $request): JsonResponse
    {
        $result = $this->mediaService->uploadDarkThemeFavicon($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Upload vendor media.
     */
    public function vendorUpload(Request $request): JsonResponse
    {
        $result = $this->mediaService->vendorUpload($request->all());

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }
}