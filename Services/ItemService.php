<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\Item;
use App\Apps\CmsproDormitory\Models\ItemCategory;
use App\Apps\CmsproDormitory\Models\ItemMovement;
use App\Apps\CmsproDormitory\Models\Room;
use App\Apps\CmsproDormitory\Models\RoomItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * 物品台账与出入库/调拨服务
 *
 * 库存口径：
 * - items.stock_qty：仓库库存（在库可用数）
 * - room_items.quantity：已调入各房间的在用数量
 * 每次数量变动都写入 item_movements 流水（记录变动前后库存）。
 */
class ItemService
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    /**
     * 分页查询物品台账
     *
     * @param array<string,mixed> $filters keyword/category_id/status/low_stock
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = Item::query()
            ->with(['category'])
            ->withSum('roomItems as room_qty', 'quantity');

        if (! empty($filters['keyword'])) {
            $kw = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($kw): void {
                $q->where('name', 'like', $kw)->orWhere('code', 'like', $kw)->orWhere('spec', 'like', $kw);
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        $warn = (int) cmspro_dormitory_config('low_stock_warn', 0);
        if (! empty($filters['low_stock']) && $warn > 0) {
            $query->where('stock_qty', '<', $warn);
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('sort', 'asc')
            ->orderBy('id', 'desc')
            ->forPage($page, $perPage)
            ->get()
            ->map(function (Item $item) use ($warn): array {
                $data = $item->toArray();
                $data['room_qty'] = (int) ($data['room_qty'] ?? 0);
                $data['low_stock'] = $warn > 0 && (int) $item->stock_qty < $warn ? 1 : 0;

                return $data;
            })
            ->all();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * 启用中的物品下拉选项
     *
     * @return array<int, array<string,mixed>>
     */
    public function options(): array
    {
        return Item::with(['category'])
            ->where('status', Item::STATUS_ENABLED)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (Item $i): array => [
                'id' => $i->id,
                'label' => $i->name . ($i->spec ? '（' . $i->spec . '）' : ''),
                'name' => $i->name,
                'code' => $i->code,
                'spec' => $i->spec,
                'unit' => $i->unit,
                'stock_qty' => $i->stock_qty,
                'category_id' => $i->category_id,
                'category_name' => $i->category ? $i->category->name : '未分类',
                'status' => $i->status,
            ])
            ->all();
    }

    /**
     * @throws ModelNotFoundException
     */
    public function find(int $id): Item
    {
        return Item::with(['category'])->withSum('roomItems as room_qty', 'quantity')->findOrFail($id);
    }

    /**
     * 新增物品档案
     *
     * 初始库存 stock_qty > 0 时自动写入一条入库流水。
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): Item
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('物品名称不能为空');
        }

        $categoryId = (int) ($data['category_id'] ?? 0);
        if ($categoryId > 0 && ! ItemCategory::where('id', $categoryId)->exists()) {
            throw new \InvalidArgumentException('物品分类不存在');
        }

        $code = isset($data['code']) ? trim((string) $data['code']) : '';
        if ($code === '') {
            $code = null;
        }
        if ($code !== null && Item::where('code', $code)->exists()) {
            throw new \InvalidArgumentException('资产编号「' . $code . '」已存在');
        }

        $initStock = max(0, (int) ($data['stock_qty'] ?? 0));

        $item = DB::transaction(function () use ($data, $name, $categoryId, $code, $initStock): Item {
            $item = Item::create([
                'category_id' => $categoryId,
                'name' => $name,
                'code' => $code,
                'spec' => $data['spec'] ?? null,
                'unit' => trim((string) ($data['unit'] ?? '件')) ?: '件',
                'price' => (float) ($data['price'] ?? 0),
                'stock_qty' => $initStock,
                'remark' => $data['remark'] ?? null,
                'sort' => (int) ($data['sort'] ?? 0),
                'status' => (int) ($data['status'] ?? Item::STATUS_ENABLED) ? Item::STATUS_ENABLED : Item::STATUS_DISABLED,
                'create_by' => $this->logService->currentAdminId(),
            ]);

            if ($initStock > 0) {
                $this->writeMovement($item->id, 0, ItemMovement::TYPE_IN, $initStock, 0, $initStock, '新建物品初始入库');
            }

            $this->logService->record('item', 'create', (int) $item->id, '新增物品：' . $item->name);

            return $item;
        });

        return $this->find((int) $item->id);
    }

    /**
     * 编辑物品档案（数量不在此处修改，统一走出入库操作）
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $data): Item
    {
        $item = Item::findOrFail($id);

        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                throw new \InvalidArgumentException('物品名称不能为空');
            }
            $item->name = $name;
        }

        if (array_key_exists('code', $data)) {
            $code = trim((string) ($data['code'] ?? ''));
            $code = $code === '' ? null : $code;
            if ($code !== null && Item::where('code', $code)->where('id', '!=', $id)->exists()) {
                throw new \InvalidArgumentException('资产编号「' . $code . '」已存在');
            }
            $item->code = $code;
        }

        if (isset($data['category_id'])) {
            $categoryId = (int) $data['category_id'];
            if ($categoryId > 0 && ! ItemCategory::where('id', $categoryId)->exists()) {
                throw new \InvalidArgumentException('物品分类不存在');
            }
            $item->category_id = $categoryId;
        }

        $item->fill([
            'spec' => array_key_exists('spec', $data) ? $data['spec'] : $item->spec,
            'unit' => isset($data['unit']) ? (trim((string) $data['unit']) ?: '件') : $item->unit,
            'price' => isset($data['price']) ? (float) $data['price'] : $item->price,
            'remark' => array_key_exists('remark', $data) ? $data['remark'] : $item->remark,
            'sort' => isset($data['sort']) ? (int) $data['sort'] : $item->sort,
            'status' => isset($data['status']) ? ((int) $data['status'] ? Item::STATUS_ENABLED : Item::STATUS_DISABLED) : $item->status,
            'update_by' => $this->logService->currentAdminId(),
        ]);
        $item->save();

        $this->logService->record('item', 'update', (int) $item->id, '编辑物品：' . $item->name);

        return $this->find((int) $item->id);
    }

    /**
     * 删除物品（仍有仓库库存或房间在用时拒绝）
     *
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function delete(int $id): void
    {
        $item = Item::withSum('roomItems as room_qty', 'quantity')->findOrFail($id);

        if ((int) $item->stock_qty > 0) {
            throw new \InvalidArgumentException('该物品仓库仍有库存 ' . $item->stock_qty . '，无法删除');
        }

        if ((int) ($item->room_qty ?? 0) > 0) {
            throw new \InvalidArgumentException('该物品仍有 ' . (int) $item->room_qty . ' 件配置在房间中，请先退回仓库');
        }

        $name = $item->name;
        $item->delete();

        $this->logService->record('item', 'delete', $id, '删除物品：' . $name);
    }

    /**
     * 物品入库（仓库 +N）
     *
     * @throws ModelNotFoundException
     */
    public function stockIn(int $id, int $qty, string $remark = ''): Item
    {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('入库数量必须大于 0');
        }

        DB::transaction(function () use ($id, $qty, $remark): void {
            $item = $this->lockItem($id);
            $before = (int) $item->stock_qty;
            $after = $before + $qty;

            $item->stock_qty = $after;
            $item->update_by = $this->logService->currentAdminId();
            $item->save();

            $this->writeMovement($id, 0, ItemMovement::TYPE_IN, $qty, $before, $after, $remark);

            $this->logService->record('item', 'stock_in', $id, '物品入库：' . $item->name . ' ×' . $qty . '（库存 ' . $before . ' → ' . $after . '）');
        });

        return $this->find($id);
    }

    /**
     * 调入房间（仓库 -N，房间 +N）
     *
     * @throws ModelNotFoundException
     */
    public function assign(int $id, int $roomId, int $qty, string $remark = ''): Item
    {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('调拨数量必须大于 0');
        }

        $room = Room::find($roomId);
        if ($room === null) {
            throw new \InvalidArgumentException('目标房间不存在');
        }

        if ((int) $room->status === Room::STATUS_DISABLED) {
            throw new \InvalidArgumentException('房间 ' . $room->room_no . ' 已停用，无法配置物品');
        }

        DB::transaction(function () use ($id, $room, $qty, $remark): void {
            $item = $this->lockItem($id);
            if ((int) $item->status !== Item::STATUS_ENABLED) {
                throw new \InvalidArgumentException('物品「' . $item->name . '」已停用，无法调入房间');
            }
            $before = (int) $item->stock_qty;

            if ($before < $qty) {
                throw new \InvalidArgumentException('仓库库存不足（当前库存 ' . $before . '）');
            }

            $after = $before - $qty;
            $item->stock_qty = $after;
            $item->update_by = $this->logService->currentAdminId();
            $item->save();

            $roomItem = RoomItem::where('room_id', $room->id)->where('item_id', $id)->lockForUpdate()->first();
            if ($roomItem === null) {
                RoomItem::create([
                    'room_id' => $room->id,
                    'item_id' => $id,
                    'quantity' => $qty,
                    'assigned_at' => now(),
                    'remark' => $remark !== '' ? $remark : null,
                    'create_by' => $this->logService->currentAdminId(),
                ]);
            } else {
                $roomItem->quantity = (int) $roomItem->quantity + $qty;
                $roomItem->assigned_at = now();
                $roomItem->update_by = $this->logService->currentAdminId();
                $roomItem->save();
            }

            $this->writeMovement($id, (int) $room->id, ItemMovement::TYPE_ASSIGN, $qty, $before, $after, $remark);

            $this->logService->record('item', 'assign', $id, '物品调入房间：' . $room->room_no . ' ← ' . $item->name . ' ×' . $qty);
        });

        return $this->find($id);
    }

    /**
     * 房间物品处理：退回仓库 / 报修 / 报废 / 丢失
     *
     * 退回仓库：房间 -N，仓库 +N；报修/报废/丢失：仅房间 -N（仓库不变）。
     *
     * @throws ModelNotFoundException
     */
    public function roomAction(int $id, int $roomId, int $qty, string $type, string $remark = ''): Item
    {
        $allowed = [
            ItemMovement::TYPE_RETURN,
            ItemMovement::TYPE_REPAIR,
            ItemMovement::TYPE_SCRAP,
            ItemMovement::TYPE_LOST,
        ];

        if (! in_array($type, $allowed, true)) {
            throw new \InvalidArgumentException('不支持的物品处理类型');
        }

        if ($qty <= 0) {
            throw new \InvalidArgumentException('处理数量必须大于 0');
        }

        $room = Room::find($roomId);
        if ($room === null) {
            throw new \InvalidArgumentException('房间不存在');
        }

        DB::transaction(function () use ($id, $room, $qty, $type, $remark): void {
            $item = $this->lockItem($id);

            $roomItem = RoomItem::where('room_id', $room->id)->where('item_id', $id)->lockForUpdate()->first();
            if ($roomItem === null) {
                throw new \InvalidArgumentException('房间 ' . $room->room_no . ' 内没有该物品');
            }

            if ((int) $roomItem->quantity < $qty) {
                throw new \InvalidArgumentException('房间内该物品仅剩 ' . $roomItem->quantity . ' 件');
            }

            $roomItem->quantity = (int) $roomItem->quantity - $qty;
            $roomItem->update_by = $this->logService->currentAdminId();
            if ((int) $roomItem->quantity <= 0) {
                $roomItem->delete();
            } else {
                $roomItem->save();
            }

            $before = (int) $item->stock_qty;
            $after = $before;

            if ($type === ItemMovement::TYPE_RETURN) {
                $after = $before + $qty;
                $item->stock_qty = $after;
                $item->update_by = $this->logService->currentAdminId();
                $item->save();
            }

            $this->writeMovement($id, (int) $room->id, $type, $qty, $before, $after, $remark);

            $movement = new ItemMovement(['type' => $type]);
            $this->logService->record(
                'item',
                $type,
                $id,
                $item->name . ' 在房间 ' . $room->room_no . ' ' . $movement->typeName() . ' ×' . $qty
            );
        });

        return $this->find($id);
    }

    /**
     * 盘点调整仓库库存（qty 可为正数增加或负数减少）
     *
     * @throws ModelNotFoundException
     */
    public function adjust(int $id, int $qty, string $remark = ''): Item
    {
        if ($qty === 0) {
            throw new \InvalidArgumentException('调整数量不能为 0');
        }

        DB::transaction(function () use ($id, $qty, $remark): void {
            $item = $this->lockItem($id);
            $before = (int) $item->stock_qty;
            $after = $before + $qty;

            if ($after < 0) {
                throw new \InvalidArgumentException('调整后库存不能为负数（当前库存 ' . $before . '）');
            }

            $item->stock_qty = $after;
            $item->update_by = $this->logService->currentAdminId();
            $item->save();

            $this->writeMovement($id, 0, ItemMovement::TYPE_ADJUST, abs($qty), $before, $after, $remark);

            $this->logService->record('item', 'adjust', $id, '盘点调整：' . $item->name . '（' . $before . ' → ' . $after . '）');
        });

        return $this->find($id);
    }

    /**
     * 分页查询出入库流水
     *
     * @param array<string,mixed> $filters item_id/room_id/type/keyword
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function movements(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = ItemMovement::query()->with(['item', 'room.floor']);

        if (! empty($filters['item_id'])) {
            $query->where('item_id', (int) $filters['item_id']);
        }

        if (! empty($filters['room_id'])) {
            $query->where('room_id', (int) $filters['room_id']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', (string) $filters['type']);
        }

        if (! empty($filters['keyword'])) {
            $kw = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($kw): void {
                $q->whereHas('item', function ($iq) use ($kw): void {
                    $iq->where('name', 'like', $kw)->orWhere('code', 'like', $kw);
                })->orWhere('remark', 'like', $kw);
            });
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('id', 'desc')
            ->forPage($page, $perPage)
            ->get()
            ->toArray();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * 某房间的物品清单
     *
     * @return array<int, array<string,mixed>>
     */
    public function roomItems(int $roomId): array
    {
        return RoomItem::with(['item.category'])
            ->where('room_id', $roomId)
            ->orderBy('id', 'asc')
            ->get()
            ->toArray();
    }

    // ══════════════════════════════════════════════════════════════
    // 内部辅助
    // ══════════════════════════════════════════════════════════════

    /**
     * 加行锁读取物品（事务内调用）
     *
     * @throws ModelNotFoundException
     */
    protected function lockItem(int $id): Item
    {
        $item = Item::where('id', $id)->lockForUpdate()->first();

        if ($item === null) {
            throw new ModelNotFoundException('物品不存在');
        }

        return $item;
    }

    /**
     * 写入一条物品流水
     */
    protected function writeMovement(
        int $itemId,
        int $roomId,
        string $type,
        int $quantity,
        int $beforeStock,
        int $afterStock,
        string $remark = ''
    ): ItemMovement {
        return ItemMovement::create([
            'item_id' => $itemId,
            'room_id' => $roomId,
            'type' => $type,
            'quantity' => $quantity,
            'before_stock' => $beforeStock,
            'after_stock' => $afterStock,
            'operator_id' => $this->logService->currentAdminId(),
            'operator_name' => $this->logService->currentAdminName(),
            'remark' => $remark !== '' ? mb_substr($remark, 0, 255) : null,
        ]);
    }
}