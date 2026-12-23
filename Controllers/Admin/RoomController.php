<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\ItemService;
use App\Apps\CmsproDormitory\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 房间管理
 */
class RoomController extends AdminBaseController
{
    public function __construct(
        private readonly RoomService $roomService,
        private readonly ItemService $itemService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.rooms.index');
    }

    public function form(Request $request): View
    {
        return view('cmspro.dormitory::Admin.rooms.form', [
            'id' => (int) $request->input('id', 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.room.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->roomService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'floor_id' => $request->input('floor_id', ''),
            'room_type_id' => $request->input('room_type_id', ''),
            'status' => $request->input('status', ''),
            'gender' => $request->input('gender', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }

    public function show($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.room.view')) {
            return $this->deny();
        }

        try {
            return $this->ok($this->roomService->detail($id));
        } catch (\Throwable $e) {
            return $this->failed($e, '房间详情加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.room.create')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'floor_id' => ['required', 'integer'],
            'room_type_id' => ['required', 'integer'],
            'room_no' => ['required', 'string', 'max:50'],
            'name' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'gender' => ['nullable', 'integer', 'in:0,1,2'],
            'area' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'rent' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deposit' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status' => ['nullable', 'integer', 'in:0,1,2,3'],
            'remark' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'sync_items' => ['nullable', 'integer', 'in:0,1'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer', 'distinct'],
        ], [
            'floor_id.required' => '请选择所属楼层',
            'room_type_id.required' => '请选择所属房型',
            'room_no.required' => '房间号不能为空',
        ]);

        $syncItems = (int) ($validated['sync_items'] ?? 0) === 1;
        unset($validated['sync_items'], $validated['item_ids']);
        if ($syncItems) {
            $validated['item_ids'] = array_map('intval', (array) $request->input('item_ids', []));
        }

        try {
            $room = $this->roomService->create($validated);

            return $this->ok($room->toArray(), '新增成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '房间新增异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.room.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'floor_id' => ['nullable', 'integer'],
            'room_type_id' => ['nullable', 'integer'],
            'room_no' => ['required', 'string', 'max:50'],
            'name' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'gender' => ['nullable', 'integer', 'in:0,1,2'],
            'area' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'rent' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deposit' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status' => ['nullable', 'integer', 'in:0,1,2,3'],
            'remark' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'sync_items' => ['nullable', 'integer', 'in:0,1'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer', 'distinct'],
        ], [
            'room_no.required' => '房间号不能为空',
        ]);

        $syncItems = (int) ($validated['sync_items'] ?? 0) === 1;
        unset($validated['sync_items'], $validated['item_ids']);
        if ($syncItems) {
            $validated['item_ids'] = array_map('intval', (array) $request->input('item_ids', []));
        }

        try {
            $room = $this->roomService->update($id, $validated);

            return $this->ok($room->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '房间保存异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.room.delete')) {
            return $this->deny();
        }

        try {
            $this->roomService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '房间删除异常');
        }
    }

    public function batchDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.room.delete')) {
            return $this->deny();
        }

        $ids = $this->inputIds($request);
        if (empty($ids)) {
            return $this->error('请先选择要删除的房间');
        }

        $success = 0;
        $errors = [];
        foreach ($ids as $id) {
            try {
                $this->roomService->delete($id);
                $success++;
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            } catch (\Throwable $e) {
                return $this->failed($e, '房间批量删除异常');
            }
        }

        $message = '成功删除 ' . $success . ' 个房间';
        if (! empty($errors)) {
            $message .= '；' . count($errors) . ' 个跳过：' . implode('；', array_slice($errors, 0, 3));
        }

        return $this->ok(null, $message);
    }

    public function options(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.room.view')) {
            return $this->deny();
        }

        $onlyAvailable = (int) $request->input('only_available', 0) === 1;

        return $this->ok($this->roomService->options($onlyAvailable));
    }

    /**
     * 房间表单「房间物品」Tab 的物品勾选列表（复用启用物品，带分类与规格）
     */
    public function itemOptions(): JsonResponse
    {
        if (
            ! $this->hasPermission('cmspro.dormitory.room.view')
            && ! $this->hasPermission('cmspro.dormitory.room.create')
            && ! $this->hasPermission('cmspro.dormitory.room.update')
        ) {
            return $this->deny();
        }

        return $this->ok($this->itemService->options());
    }
}