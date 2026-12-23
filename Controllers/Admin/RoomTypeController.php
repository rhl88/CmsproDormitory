<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\RoomTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 房型管理（单人间、双人间、四人间等，可自定义）
 */
class RoomTypeController extends AdminBaseController
{
    public function __construct(
        private readonly RoomTypeService $roomTypeService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.room-types.index');
    }

    public function form(Request $request): View
    {
        return view('cmspro.dormitory::Admin.room-types.form', [
            'id' => (int) $request->input('id', 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.roomtype.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->roomTypeService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'status' => $request->input('status', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }

    public function show($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.roomtype.view')) {
            return $this->deny();
        }

        try {
            return $this->ok($this->roomTypeService->find($id)->toArray());
        } catch (\Throwable $e) {
            return $this->failed($e, '房型详情加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.roomtype.create')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'default_rent' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'default_deposit' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'remark' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '房型名称不能为空',
            'capacity.required' => '可住人数不能为空',
            'capacity.min' => '可住人数至少为 1 人',
        ]);

        try {
            $type = $this->roomTypeService->create($validated);

            return $this->ok($type->toArray(), '新增成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '房型新增异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.roomtype.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'default_rent' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'default_deposit' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'remark' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '房型名称不能为空',
            'capacity.min' => '可住人数至少为 1 人',
        ]);

        try {
            $type = $this->roomTypeService->update($id, $validated);

            return $this->ok($type->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '房型保存异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.roomtype.delete')) {
            return $this->deny();
        }

        try {
            $this->roomTypeService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '房型删除异常');
        }
    }

    public function batchDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.roomtype.delete')) {
            return $this->deny();
        }

        $ids = $this->inputIds($request);
        if (empty($ids)) {
            return $this->error('请先选择要删除的房型');
        }

        $success = 0;
        $errors = [];
        foreach ($ids as $id) {
            try {
                $this->roomTypeService->delete($id);
                $success++;
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            } catch (\Throwable $e) {
                return $this->failed($e, '房型批量删除异常');
            }
        }

        $message = '成功删除 ' . $success . ' 个房型';
        if (! empty($errors)) {
            $message .= '；' . count($errors) . ' 个跳过：' . implode('；', array_slice($errors, 0, 3));
        }

        return $this->ok(null, $message);
    }

    public function options(): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.roomtype.view')) {
            return $this->deny();
        }

        return $this->ok($this->roomTypeService->options());
    }
}