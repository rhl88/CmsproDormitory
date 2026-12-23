<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\FeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 费用记录（查询 + 新增 + 更新收款状态）
 */
class FeeController extends BaseApiController
{
    public function __construct(
        private readonly FeeService $feeService
    ) {
    }

    /**
     * GET /api/dormitory/fees
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->feeService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'type' => $request->input('type', ''),
            'status' => $request->input('status', ''),
            'resident_id' => $request->input('resident_id', ''),
            'room_id' => $request->input('room_id', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * GET /api/dormitory/fees/{id}
     */
    public function show($id): JsonResponse
    {
        $id = (int) $id;
        return $this->handle(function () use ($id): JsonResponse {
            return $this->ok($this->feeService->find($id)->toArray());
        }, '开放 API 费用记录详情异常');
    }

    /**
     * POST /api/dormitory/fees 新增费用记录
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'checkin_id' => ['nullable', 'integer'],
            'resident_id' => ['nullable', 'integer'],
            'room_id' => ['nullable', 'integer'],
            'type' => ['required', 'integer', 'in:1,2,3,4'],
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'period' => ['nullable', 'string', 'max:20'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'paid_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'type.required' => '请选择费用类型',
            'amount.required' => '请填写金额',
            'amount.min' => '金额不能为负数',
        ]);

        return $this->handle(function () use ($validated): JsonResponse {
            $fee = $this->feeService->create($validated);

            return $this->ok($fee->toArray(), '新增成功');
        }, '开放 API 费用记录新增异常');
    }

    /**
     * POST /api/dormitory/fees/{id}/status 更新收款状态
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        $validated = $request->validate([
            'status' => ['required', 'integer', 'in:0,1,2'],
            'paid_date' => ['nullable', 'date_format:Y-m-d'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'status.required' => '请选择收款状态',
            'status.in' => '收款状态仅支持未收、已收、已退',
        ]);

        $payload = ['status' => (int) $validated['status']];
        if (! empty($validated['paid_date'])) {
            $payload['paid_date'] = $validated['paid_date'];
        }
        if (array_key_exists('remark', $validated)) {
            $payload['remark'] = $validated['remark'];
        }

        return $this->handle(function () use ($id, $payload): JsonResponse {
            $fee = $this->feeService->update($id, $payload);

            return $this->ok($fee->toArray(), '状态已更新');
        }, '开放 API 费用状态更新异常');
    }
}