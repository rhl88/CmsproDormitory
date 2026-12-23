<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\ItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 物品出入库记录查询
 */
class MovementController extends BaseApiController
{
    public function __construct(
        private readonly ItemService $itemService
    ) {
    }

    /**
     * GET /api/dormitory/movements
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->itemService->movements([
            'item_id' => $request->input('item_id', ''),
            'room_id' => $request->input('room_id', ''),
            'type' => $request->input('type', ''),
            'keyword' => trim((string) $request->input('keyword', '')),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }
}