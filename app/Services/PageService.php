<?php

namespace App\Services;

use App\Models\Page;

class PageService
{
    /**
     * Get page by slug.
     */
    public function getPageBySlug(string $slug): array
    {
        try {
            $page = Page::where('slug', $slug)
                ->where('status', 1)
                ->first();

            if (!$page) {
                return [
                    'success' => false,
                    'message' => 'Page not found.',
                    'status' => 404,
                ];
            }

            return [
                'success' => true,
                'data' => $page,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Get pages datatable.
     */
    public function getDatatable(int $perPage = 15): array
    {
        try {
            $vendorId = getVendorId();

            $pages = Page::where('vendors__id', $vendorId)
                ->orderBy('created_at', 'desc')
                ->paginate($perPage);

            return [
                'success' => true,
                'data' => $pages->items(),
                'pagination' => [
                    'current_page' => $pages->currentPage(),
                    'last_page' => $pages->lastPage(),
                    'per_page' => $pages->perPage(),
                    'total' => $pages->total(),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Get all pages.
     */
    public function getAllPages(): array
    {
        try {
            $pages = Page::where('status', 1)->get();

            return [
                'success' => true,
                'data' => $pages,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Create or update page.
     */
    public function savePage(array $data, ?int $pageId = null): array
    {
        try {
            if ($pageId) {
                $page = Page::find($pageId);
                if (!$page) {
                    return [
                        'success' => false,
                        'message' => 'Page not found.',
                        'status' => 404,
                    ];
                }
                $page->update($data);
                $message = 'Page updated successfully.';
            } else {
                $page = Page::create($data);
                $message = 'Page created successfully.';
            }

            return [
                'success' => true,
                'data' => $page,
                'message' => $message,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Delete page.
     */
    public function deletePage(int $pageId): array
    {
        try {
            $page = Page::find($pageId);
            if (!$page) {
                return [
                    'success' => false,
                    'message' => 'Page not found.',
                    'status' => 404,
                ];
            }

            $page->delete();

            return [
                'success' => true,
                'message' => 'Page deleted successfully.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Preview page.
     */
    public function previewPage(string $pageUid): array
    {
        try {
            $page = Page::where('_uid', $pageUid)->first();

            if (!$page) {
                return [
                    'success' => false,
                    'message' => 'Page not found.',
                    'data' => null,
                ];
            }

            return [
                'success' => true,
                'data' => [
                    'page' => $page,
                    'title' => $page->title ?? '',
                    'content' => $page->content ?? '',
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => null,
            ];
        }
    }
}
