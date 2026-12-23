<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\ItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 物品台账（查询 + 入库 / 调拨 / 房间处理 / 盘点调整）
 */
class ItemController extends BaseApiController
{
    public function __construct(
        private readonly ItemService $itemService
    ) {
    }

    /**
     * GET /api/dormitory/items
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->itemService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'category_id' => $request->input('category_id', ''),
            'status' => $request->input('status', ''),
            'low_stock' => $request->input('low_stock', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * GET /api/dormitory/items/{id}
     */
    public function show($id): JsonResponse
    {
        $id = (int) $id;
        return $this->handle(function () use ($id): JsonResponse {
            return $this->ok($this->itemService->find($id)->toArray());
        }, '开放 API 物品详情异常');
    }

    /**
     * POST /api/dormitory/items/{id}/stock-in 物品入库
     */
    public function stockIn(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'quantity.required' => '请填写入库数量',
            'quantity.min' => '入库数量必须大于 0',
        ]);

        return $this->handle(function () use ($id, $validated): JsonResponse {
            $item = $this->itemService->stockIn($id, (int) $validated['quantity'], (string) ($validated['remark'] ?? ''));

            return $this->ok($item->toArray(), '入库成功');
        }, '开放 API 物品入库异常');
    }

    /**
     * POST /api/dormitory/items/{id}/assign 调入房间
     */
    public function assign(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        $validated = $request->validate([
            'room_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'room_id.required' => '请选择目标房间',
            'quantity.required' => '请填写调拨数量',
            'quantity.min' => '调拨数量必须大于 0',
        ]);

        return $this->handle(function () use ($id, $validated): JsonResponse {
            $item = $this->itemService->assign($id, (int) $validated['room_id'], (int) $validated['quantity'], (string) ($validated['remark'] ?? ''));

            return $this->ok($item->toArray(), '已调入房间');
        }, '开放 API 物品调拨异常');
    }

    /**
     * POST /api/dormitory/items/{id}/room-action 房间物品处理（退回/报修/报废/丢失）
     */
    public function roomAction(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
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

        return $this->handle(function () use ($id, $validated): JsonResponse {
            $item = $this->itemService->roomAction(
                $id,
                (int) $validated['room_id'],
                (int) $validated['quantity'],
                (string) $validated['type'],
                (string) ($validated['remark'] ?? '')
            );

            return $this->ok($item->toArray(), '处理成功');
        }, '开放 API 房间物品处理异常');
    }

    /**
     * POST /api/dormitory/items/{id}/adjust 盘点调整仓库库存
     */
    public function adjust(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'not_in:0', 'min:-999999', 'max:999999'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'quantity.required' => '请填写调整数量（增加填正数，减少填负数）',
            'quantity.not_in' => '调整数量不能为 0',
        ]);

        return $this->handle(function () use ($id, $validated): JsonResponse {
            $item = $this->itemService->adjust($id, (int) $validated['quantity'], (string) ($validated['remark'] ?? ''));

            return $this->ok($item->toArray(), '盘点调整成功');
        }, '开放 API 物品盘点调整异常');
    }

    /**
     * GET /api/dormitory/items/{id}/movements 单个物品的出入库流水
     */
    public function movements(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->itemService->movements(['item_id' => $id], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }
}