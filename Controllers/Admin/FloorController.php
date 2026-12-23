<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Models\Building;
use App\Apps\CmsproDormitory\Services\BuildingService;
use App\Apps\CmsproDormitory\Services\FloorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * 后台 · 楼层管理
 */
class FloorController extends AdminBaseController
{
    public function __construct(
        private readonly FloorService $floorService,
        private readonly BuildingService $buildingService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.floors.index');
    }

    public function form(Request $request): View
    {
        $buildings = $this->buildingService->all();
        $defaultBuilding = '';
        foreach ($buildings as $building) {
            if ((int) $building['status'] === Building::STATUS_ENABLED) {
                $defaultBuilding = (string) $building['name'];
                break;
            }
        }

        return view('cmspro.dormitory::Admin.floors.form', [
            'id' => (int) $request->input('id', 0),
            'buildings' => $buildings,
            'defaultBuilding' => $defaultBuilding,
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.floor.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->floorService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'building' => $request->input('building', ''),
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
            return $this->ok($this->floorService->find($id)->toArray());
        } catch (\Throwable $e) {
            return $this->failed($e, '楼层详情加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.floor.create')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'building' => ['nullable', 'string', 'max:100', Rule::exists('app_cmspro_dormitory_buildings', 'name')],
            'name' => ['required', 'string', 'max:50'],
            'floor_no' => ['nullable', 'integer', 'min:-10', 'max:200'],
            'remark' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '楼层名称不能为空',
            'name.max' => '楼层名称不能超过 50 个字符',
        ]);

        try {
            $floor = $this->floorService->create($validated);

            return $this->ok($floor->toArray(), '新增成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '楼层新增异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.floor.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'building' => ['nullable', 'string', 'max:100', Rule::exists('app_cmspro_dormitory_buildings', 'name')],
            'name' => ['required', 'string', 'max:50'],
            'floor_no' => ['nullable', 'integer', 'min:-10', 'max:200'],
            'remark' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '楼层名称不能为空',
        ]);

        try {
            $floor = $this->floorService->update($id, $validated);

            return $this->ok($floor->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '楼层保存异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.floor.delete')) {
            return $this->deny();
        }

        try {
            $this->floorService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '楼层删除异常');
        }
    }

    public function batchDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.floor.delete')) {
            return $this->deny();
        }

        $ids = $this->inputIds($request);
        if (empty($ids)) {
            return $this->error('请先选择要删除的楼层');
        }

        $success = 0;
        $errors = [];
        foreach ($ids as $id) {
            try {
                $this->floorService->delete($id);
                $success++;
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            } catch (\Throwable $e) {
                return $this->failed($e, '楼层批量删除异常');
            }
        }

        $message = '成功删除 ' . $success . ' 个楼层';
        if (! empty($errors)) {
            $message .= '；' . count($errors) . ' 个跳过：' . implode('；', array_slice($errors, 0, 3));
        }

        return $this->ok(null, $message);
    }

    public function options(): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.floor.view')) {
            return $this->deny();
        }

        return $this->ok($this->floorService->options());
    }
}