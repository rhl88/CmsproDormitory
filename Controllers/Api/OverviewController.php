<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\OverviewService;
use Illuminate\Http\JsonResponse;

/**
 * 开放 API · 概览统计
 */
class OverviewController extends BaseApiController
{
    public function __construct(
        private readonly OverviewService $overviewService
    ) {
    }

    /**
     * GET /api/dormitory/overview
     */
    public function summary(): JsonResponse
    {
        return $this->ok($this->overviewService->summary());
    }
}