<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\ResidentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 入住人员资料查询
 */
class ResidentController extends BaseApiController
{
    public function __construct(
        private readonly ResidentService $residentService
    ) {
    }

    /**
     * GET /api/dormitory/residents
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->residentService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'status' => $request->input('status', ''),
            'in_room' => $request->input('in_room', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * GET /api/dormitory/residents/{id}
     */
    public function show($id): JsonResponse
    {
        $id = (int) $id;
        return $this->handle(function () use ($id): JsonResponse {
            return $this->ok($this->residentService->find($id)->toArray());
        }, '开放 API 人员详情异常');
    }
}