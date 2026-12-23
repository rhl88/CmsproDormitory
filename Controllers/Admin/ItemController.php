<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\ItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 物品台账（物品档案 + 入库 + 调入房间 + 退回/报修/报废/丢失 + 盘点调整）
 */
class ItemController extends AdminBaseController
{
    public function __construct(
        private readonly ItemService $itemService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.items.index');
    }

    public function form(Request $request): View
    {
        return view('cmspro.dormitory::Admin.items.form', [
            'id' => (int) $request->input('id', 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.item.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->itemService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'category_id' => $request->input('category_id', ''),
            'status' => $request->input('status', ''),
            'low_stock' => $request->input('low_stock', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }

    public function show($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.item.view')) {
            return $this->deny();
        }

        try {
            $item = $this->itemService->find($id);

            return $this->ok($item->toArray());
        } catch (\Throwable $e) {
            return $this->failed($e, '物品详情加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.item.create')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:64'],
            'spec' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:20'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'stock_qty' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'remark' => ['nullable', 'string', 'max:500'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '物品名称不能为空',
        ]);

        try {
            $item = $this->itemService->create($validated);

            return $this->ok($item->toArray(), '新增成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品新增异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.item.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:64'],
            'spec' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:20'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'remark' => ['nullable', 'string', 'max:500'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '物品名称不能为空',
        ]);

        try {
            $item = $this->itemService->update($id, $validated);

            return $this->ok($item->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品保存异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.item.delete')) {
            return $this->deny();
        }

        try {
            $this->itemService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品删除异常');
        }
    }

    public function batchDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.item.delete')) {
            return $this->deny();
        }

        $ids = $this->inputIds($request);
        if (empty($ids)) {
            return $this->error('请先选择要删除的物品');
        }

        $success = 0;
        $errors = [];
        foreach ($ids as $id) {
            try {
                $this->itemService->delete($id);
                $success++;
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            } catch (\Throwable $e) {
                return $this->failed($e, '物品批量删除异常');
            }
        }

        $message = '成功删除 ' . $success . ' 种物品';
        if (! empty($errors)) {
            $message .= '；' . count($errors) . ' 种跳过：' . implode('；', array_slice($errors, 0, 3));
        }

        return $this->ok(null, $message);
    }

    /**
     * 物品入库
     */
    public function stockIn(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.item.stock')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'quantity.required' => '请填写入库数量',
            'quantity.min' => '入库数量必须大于 0',
        ]);

        try {
            $item = $this->itemService->stockIn($id, (int) $validated['quantity'], (string) ($validated['remark'] ?? ''));

            return $this->ok($item->toArray(), '入库成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品入库异常');
        }
    }

    /**
     * 调入房间
     */
    public function assign(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.item.stock')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'room_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'room_id.required' => '请选择目标房间',
            'quantity.required' => '请填写调拨数量',
            'quantity.min' => '调拨数量必须大于 0',
        ]);

        try {
            $item = $this->itemService->assign($id, (int) $validated['room_id'], (int) $validated['quantity'], (string) ($validated['remark'] ?? ''));

            return $this->ok($item->toArray(), '已调入房间');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品调拨异常');
        }
    }

    /**
     * 房间物品处理：退回仓库 / 报修 / 报废 / 丢失
     */
    public function roomAction(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.item.stock')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'room_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'type' => ['required', 'string', 'in:return,repair,scrap,lost'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'room_id.required' => '请选择房间',
            'quantity.required' => '请填写处理数量',
            'type.in' => '处理类型仅支持退回仓库、报修、报废、丢失',
        ]);

        try {
            $item = $this->itemService->roomAction(
                $id,
                (int) $validated['room_id'],
                (int) $validated['quantity'],
                (string) $validated['type'],
                (string) ($validated['remark'] ?? '')
            );

            return $this->ok($item->toArray(), '处理成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '房间物品处理异常');
        }
    }

    /**
     * 盘点调整仓库库存
     */
    public function adjust(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.item.stock')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'not_in:0', 'min:-999999', 'max:999999'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'quantity.required' => '请填写调整数量（增加填正数，减少填负数）',
            'quantity.not_in' => '调整数量不能为 0',
        ]);

        try {
            $item = $this->itemService->adjust($id, (int) $validated['quantity'], (string) ($validated['remark'] ?? ''));

            return $this->ok($item->toArray(), '盘点调整成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品盘点调整异常');
        }
    }

    /**
     * 单个物品的出入库流水
     */
    public function movements(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.movement.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->itemService->movements(['item_id' => $id], $page, $perPage);

        return $this->listJson($result);
    }

    public function options(): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.item.view')) {
            return $this->deny();
        }

        return $this->ok($this->itemService->options());
    }
}