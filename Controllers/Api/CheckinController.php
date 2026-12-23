<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\CheckinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 入住登记（查询 + 办理入住 + 办理退宿）
 */
class CheckinController extends BaseApiController
{
    public function __construct(
        private readonly CheckinService $checkinService
    ) {
    }

    /**
     * GET /api/dormitory/checkins
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->checkinService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'floor_id' => $request->input('floor_id', ''),
            'room_id' => $request->input('room_id', ''),
            'status' => $request->input('status', ''),
            'deposit_status' => $request->input('deposit_status', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * GET /api/dormitory/checkins/{id}
     */
    public function show($id): JsonResponse
    {
        $id = (int) $id;
        return $this->handle(function () use ($id): JsonResponse {
            return $this->ok($this->checkinService->find($id)->toArray());
        }, '开放 API 入住记录详情异常');
    }

    /**
     * POST /api/dormitory/checkins 办理入住
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'resident_id' => ['required', 'integer'],
            'room_id' => ['required', 'integer'],
            'bed_no' => ['nullable', 'string', 'max:20'],
            'checkin_date' => ['required', 'date_format:Y-m-d'],
            'expected_checkout_date' => ['nullable', 'date_format:Y-m-d'],
            'rent' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deposit' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deposit_status' => ['nullable', 'integer', 'in:0,1,2'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'resident_id.required' => '请选择入住人员',
            'room_id.required' => '请选择入住房间',
            'checkin_date.required' => '请填写入住日期',
            'checkin_date.date_format' => '入住日期格式须为 YYYY-MM-DD',
        ]);

        return $this->handle(function () use ($validated): JsonResponse {
            $checkin = $this->checkinService->create($validated);

            return $this->ok($checkin->toArray(), '入住登记成功');
        }, '开放 API 办理入住异常');
    }

    /**
     * POST /api/dormitory/checkins/{id}/checkout 办理退宿
     */
    public function checkout(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        $validated = $request->validate([
            'checkout_date' => ['nullable', 'date_format:Y-m-d'],
            'deposit_status' => ['nullable', 'integer', 'in:0,1,2'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'checkout_date.date_format' => '退宿日期格式须为 YYYY-MM-DD',
        ]);

        return $this->handle(function () use ($id, $validated): JsonResponse {
            $checkin = $this->checkinService->checkout($id, $validated);

            return $this->ok($checkin->toArray(), '已办理退宿');
        }, '开放 API 办理退宿异常');
    }
}