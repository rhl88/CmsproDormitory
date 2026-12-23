<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\BuildingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 楼栋管理（从楼层页「楼栋管理」按钮弹出层进入）
 *
 * 权限复用楼层权限：floor.view / floor.create / floor.update / floor.delete。
 */
class BuildingController extends AdminBaseController
{
    public function __construct(
        private readonly BuildingService $buildingService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.buildings.index');
    }

    public function form(Request $request): View
    {
        return view('cmspro.dormitory::Admin.buildings.form', [
            'id' => (int) $request->input('id', 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.floor.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->buildingService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'status' => $request->input('status', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }

    public function show($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.floor.view')) {
            return $this->deny();
        }

        try {
            return $this->ok($this->buildingService->find($id)->toArray());
        } catch (\Throwable $e) {
            return $this->failed($e, '楼栋详情加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.floor.create')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => '楼栋名称不能为空',
            'name.max' => '楼栋名称不能超过 100 个字符',
        ]);

        try {
            $building = $this->buildingService->create($validated);

            return $this->ok($building->toArray(), '新增成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '楼栋新增异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.floor.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => '楼栋名称不能为空',
            'name.max' => '楼栋名称不能超过 100 个字符',
        ]);

        try {
            $building = $this->buildingService->update($id, $validated);

            return $this->ok($building->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '楼栋保存异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.floor.delete')) {
            return $this->deny();
        }

        try {
            $this->buildingService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '楼栋删除异常');
        }
    }

    public function options(): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.floor.view')) {
            return $this->deny();
        }

        return $this->ok($this->buildingService->options());
    }
}