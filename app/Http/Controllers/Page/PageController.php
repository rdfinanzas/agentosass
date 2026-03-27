<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use App\Services\PageService;
use Illuminate\Http\Request;

class PageController extends Controller
{
    protected $pageService;

    public function __construct(PageService $pageService)
    {
        $this->pageService = $pageService;
    }

    /**
     * Show page list view.
     */
    public function showPageView()
    {
        return view('page.list');
    }

    /**
     * Get page datatable.
     */
    public function preparePageList(Request $request)
    {
        $result = $this->pageService->getDatatable($request->get('per_page', 15));

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'pagination' => $result['pagination'],
            ]);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * View page by vendor and slug.
     */
    public function viewPage($vendor, $slug)
    {
        $pageData = $this->pageService->getPageBySlug($slug);

        return view('page.page', ['pageData' => $pageData]);
    }

    /**
     * Create or update page.
     */
    public function processPageCreate(Request $request)
    {
        $data = $request->all();

        // Convert status checkbox value from 'on' to integer
        if (isset($data['status']) && $data['status'] === 'on') {
            $data['status'] = 1;
        } elseif (!isset($data['status'])) {
            $data['status'] = 0;
        }

        // Convert show_in_menu checkbox value from 'on' to integer
        if (isset($data['show_in_menu']) && $data['show_in_menu'] === 'on') {
            $data['show_in_menu'] = 1;
        } elseif (!isset($data['show_in_menu'])) {
            $data['show_in_menu'] = 0;
        }

        $validatedData = [
            'type' => 'custom',
            'title' => $data['title'] ?? '',
            'slug' => $data['slug'] ?? '',
            'content' => $data['description'] ?? '',
            'status' => $data['status'] ?? 0,
            'show_in_menu' => $data['show_in_menu'] ?? 0,
        ];

        $result = $this->pageService->savePage($validatedData);

        if ($result['success']) {
            return $this->successResponse($result['data'], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }

    /**
     * Delete page.
     */
    public function processPageDelete($pageId)
    {
        $result = $this->pageService->deletePage($pageId);

        if ($result['success']) {
            return $this->successResponse([], $result['message']);
        }

        return $this->errorResponse($result['message'], $result['status'] ?? 400);
    }
}
