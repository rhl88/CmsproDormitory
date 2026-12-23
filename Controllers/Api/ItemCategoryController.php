<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\ItemCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 物品分类查询
 */
class ItemCategoryController extends BaseApiController
{
    public function __construct(
        private readonly ItemCategoryService $itemCategoryService
    ) {
    }

    /**
     * GET /api/dormitory/item-categories
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->itemCategoryService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'status' => $request->input('status', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }
}