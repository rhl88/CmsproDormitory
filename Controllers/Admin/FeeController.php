<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\FeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 费用记录管理（押金 / 租金 / 水电 / 其他）
 */
class FeeController extends AdminBaseController
{
    public function __construct(
        private readonly FeeService $feeService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.fees.index');
    }

    public function form(Request $request): View
    {
        return view('cmspro.dormitory::Admin.fees.form', [
            'id' => (int) $request->input('id', 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.fee.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->feeService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'type' => $request->input('type', ''),
            'status' => $request->input('status', ''),
            'resident_id' => $request->input('resident_id', ''),
            'room_id' => $request->input('room_id', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }

    public function show($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.fee.view')) {
            return $this->deny();
        }

        try {
            return $this->ok($this->feeService->find($id)->toArray());
        } catch (\Throwable $e) {
            return $this->failed($e, '费用记录加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.fee.create')) {
            return $this->deny();
        }

        $validated = $request->validate($this->rules(), $this->messages());

        try {
            $fee = $this->feeService->create($validated);

            return $this->ok($fee->toArray(), '新增成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '费用记录新增异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.fee.update')) {
            return $this->deny();
        }

        $validated = $request->validate($this->rules(), $this->messages());

        try {
            $fee = $this->feeService->update($id, $validated);

            return $this->ok($fee->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '费用记录保存异常');
        }
    }

    /**
     * 更新收款状态（WebOS 移动端标记已缴复用）
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.fee.update')) {
            return $this->deny();
        }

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

        try {
            $fee = $this->feeService->update($id, $payload);

            return $this->ok($fee->toArray(), '状态已更新');
        } catch (\Throwable $e) {
            return $this->failed($e, '费用状态更新异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.fee.delete')) {
            return $this->deny();
        }

        try {
            $this->feeService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '费用记录删除异常');
        }
    }

    public function batchDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.fee.delete')) {
            return $this->deny();
        }

        $ids = $this->inputIds($request);
        if (empty($ids)) {
            return $this->error('请先选择要删除的费用记录');
        }

        $success = 0;
        foreach ($ids as $id) {
            try {
                $this->feeService->delete($id);
                $success++;
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                continue;
            } catch (\Throwable $e) {
                return $this->failed($e, '费用记录批量删除异常');
            }
        }

        return $this->ok(null, '成功删除 ' . $success . ' 条费用记录');
    }

    /**
     * @return array<string,mixed>
     */
    protected function rules(): array
    {
        return [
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
        ];
    }

    /**
     * @return array<string,string>
     */
    protected function messages(): array
    {
        return [
            'type.required' => '请选择费用类型',
            'amount.required' => '请填写金额',
            'amount.min' => '金额不能为负数',
        ];
    }
}