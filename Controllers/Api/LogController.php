<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\LogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 变动日志查询
 */
class LogController extends BaseApiController
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    /**
     * GET /api/dormitory/logs
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->logService->paginate([
            'module' => $request->input('module', ''),
            'action' => $request->input('action', ''),
            'keyword' => trim((string) $request->input('keyword', '')),
            'date_range' => (string) $request->input('date_range', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }
}