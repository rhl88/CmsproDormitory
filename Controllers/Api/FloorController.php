<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\FloorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 楼层查询
 */
class FloorController extends BaseApiController
{
    public function __construct(
        private readonly FloorService $floorService
    ) {
    }

    /**
     * GET /api/dormitory/floors
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->floorService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'building' => trim((string) $request->input('building', '')),
            'status' => $request->input('status', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * GET /api/dormitory/floors/{id}
     */
    public function show($id): JsonResponse
    {
        $id = (int) $id;
        return $this->handle(function () use ($id): JsonResponse {
            return $this->ok($this->floorService->find($id)->toArray());
        }, '开放 API 楼层详情异常');
    }
}