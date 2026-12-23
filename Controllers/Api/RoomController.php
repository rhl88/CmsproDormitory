<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 房间查询
 */
class RoomController extends BaseApiController
{
    public function __construct(
        private readonly RoomService $roomService
    ) {
    }

    /**
     * GET /api/dormitory/rooms
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->roomService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'floor_id' => $request->input('floor_id', ''),
            'room_type_id' => $request->input('room_type_id', ''),
            'status' => $request->input('status', ''),
            'gender' => $request->input('gender', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * GET /api/dormitory/rooms/{id}
     *
     * 详情包含房间信息、当前在住人员（含联系方式）与房间物品清单
     */
    public function show($id): JsonResponse
    {
        $id = (int) $id;
        return $this->handle(function () use ($id): JsonResponse {
            return $this->ok($this->roomService->detail($id));
        }, '开放 API 房间详情异常');
    }
}