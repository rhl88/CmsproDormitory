<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\CheckinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 入住登记管理（办理入住 / 退宿 / 查询）
 */
class CheckinController extends AdminBaseController
{
    public function __construct(
        private readonly CheckinService $checkinService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.checkins.index');
    }

    public function form(Request $request): View
    {
        return view('cmspro.dormitory::Admin.checkins.form', [
            'id' => (int) $request->input('id', 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.checkin.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->checkinService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'floor_id' => $request->input('floor_id', ''),
            'room_id' => $request->input('room_id', ''),
            'status' => $request->input('status', ''),
            'deposit_status' => $request->input('deposit_status', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }

    public function show($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.checkin.view')) {
            return $this->deny();
        }

        try {
            return $this->ok($this->checkinService->find($id)->toArray());
        } catch (\Throwable $e) {
            return $this->failed($e, '入住记录加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.checkin.create')) {
            return $this->deny();
        }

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

        try {
            $checkin = $this->checkinService->create($validated);

            return $this->ok($checkin->toArray(), '入住登记成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '入住登记异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.checkin.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'bed_no' => ['nullable', 'string', 'max:20'],
            'checkin_date' => ['nullable', 'date_format:Y-m-d'],
            'expected_checkout_date' => ['nullable', 'date_format:Y-m-d'],
            'rent' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deposit' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deposit_status' => ['nullable', 'integer', 'in:0,1,2'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $checkin = $this->checkinService->update($id, $validated);

            return $this->ok($checkin->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '入住记录保存异常');
        }
    }

    /**
     * 办理退宿
     */
    public function checkout(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.checkin.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'checkout_date' => ['nullable', 'date_format:Y-m-d'],
            'deposit_status' => ['nullable', 'integer', 'in:0,1,2'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'checkout_date.date_format' => '退宿日期格式须为 YYYY-MM-DD',
        ]);

        try {
            $checkin = $this->checkinService->checkout($id, $validated);

            return $this->ok($checkin->toArray(), '已办理退宿');
        } catch (\Throwable $e) {
            return $this->failed($e, '办理退宿异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.checkin.delete')) {
            return $this->deny();
        }

        try {
            $this->checkinService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '入住记录删除异常');
        }
    }

    public function batchDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.checkin.delete')) {
            return $this->deny();
        }

        $ids = $this->inputIds($request);
        if (empty($ids)) {
            return $this->error('请先选择要删除的入住记录');
        }

        $success = 0;
        foreach ($ids as $id) {
            try {
                $this->checkinService->delete($id);
                $success++;
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                continue;
            } catch (\Throwable $e) {
                return $this->failed($e, '入住记录批量删除异常');
            }
        }

        return $this->ok(null, '成功删除 ' . $success . ' 条入住记录');
    }

    public function options(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.checkin.view')) {
            return $this->deny();
        }

        $livingOnly = (int) $request->input('living_only', 1) === 1;

        return $this->ok($this->checkinService->options($livingOnly));
    }
}