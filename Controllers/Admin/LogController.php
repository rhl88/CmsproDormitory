<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\LogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 变动日志（只读查询）
 */
class LogController extends AdminBaseController
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.logs.index');
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.log.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->logService->paginate([
            'module' => $request->input('module', ''),
            'action' => $request->input('action', ''),
            'keyword' => trim((string) $request->input('keyword', '')),
            'date_range' => (string) $request->input('date_range', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }
}