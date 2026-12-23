<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\ResidentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 入住人员资料管理
 */
class ResidentController extends AdminBaseController
{
    public function __construct(
        private readonly ResidentService $residentService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.residents.index');
    }

    public function form(Request $request): View
    {
        return view('cmspro.dormitory::Admin.residents.form', [
            'id' => (int) $request->input('id', 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.resident.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->residentService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'status' => $request->input('status', ''),
            'in_room' => $request->input('in_room', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }

    public function show($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.resident.view')) {
            return $this->deny();
        }

        try {
            return $this->ok($this->residentService->find($id)->toArray());
        } catch (\Throwable $e) {
            return $this->failed($e, '人员资料加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.resident.create')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'gender' => ['nullable', 'integer', 'in:0,1,2'],
            'phone' => ['nullable', 'string', 'max:30'],
            'id_card' => ['nullable', 'string', 'max:30'],
            'org' => ['nullable', 'string', 'max:100'],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'remark' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '姓名不能为空',
        ]);

        try {
            $resident = $this->residentService->create($validated);

            return $this->ok($resident->toArray(), '新增成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '人员新增异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.resident.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'gender' => ['nullable', 'integer', 'in:0,1,2'],
            'phone' => ['nullable', 'string', 'max:30'],
            'id_card' => ['nullable', 'string', 'max:30'],
            'org' => ['nullable', 'string', 'max:100'],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'remark' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '姓名不能为空',
        ]);

        try {
            $resident = $this->residentService->update($id, $validated);

            return $this->ok($resident->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '人员保存异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.resident.delete')) {
            return $this->deny();
        }

        try {
            $this->residentService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '人员删除异常');
        }
    }

    public function batchDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.resident.delete')) {
            return $this->deny();
        }

        $ids = $this->inputIds($request);
        if (empty($ids)) {
            return $this->error('请先选择要删除的人员');
        }

        $success = 0;
        $errors = [];
        foreach ($ids as $id) {
            try {
                $this->residentService->delete($id);
                $success++;
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            } catch (\Throwable $e) {
                return $this->failed($e, '人员批量删除异常');
            }
        }

        $message = '成功删除 ' . $success . ' 人';
        if (! empty($errors)) {
            $message .= '；' . count($errors) . ' 人跳过：' . implode('；', array_slice($errors, 0, 3));
        }

        return $this->ok(null, $message);
    }

    public function options(): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.resident.view')) {
            return $this->deny();
        }

        return $this->ok($this->residentService->options());
    }
}