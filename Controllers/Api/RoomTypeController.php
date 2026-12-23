<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\RoomTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 房型查询
 */
class RoomTypeController extends BaseApiController
{
    public function __construct(
        private readonly RoomTypeService $roomTypeService
    ) {
    }

    /**
     * GET /api/dormitory/room-types
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->roomTypeService->paginate([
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