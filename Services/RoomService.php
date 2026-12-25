<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\Floor;
use App\Apps\CmsproDormitory\Models\Item;
use App\Apps\CmsproDormitory\Models\ItemMovement;
use App\Apps\CmsproDormitory\Models\Room;
use App\Apps\CmsproDormitory\Models\RoomItem;
use App\Apps\CmsproDormitory\Models\RoomType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * 房间服务
 */
class RoomService
{
    public function __construct(
        private readonly LogService $logService,
        private readonly ItemService $itemService
    ) {
    }

    /**
     * 分页查询房间列表
     *
     * @param array<string,mixed> $filters keyword/floor_id/room_type_id/status/gender
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = Room::query()->with(['floor', 'roomType']);

        if (! empty($filters['keyword'])) {
            $kw = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($kw): void {
                $q->where('room_no', 'like', $kw)->orWhere('name', 'like', $kw);
            });
        }

        if (! empty($filters['floor_id'])) {
            $query->where('floor_id', (int) $filters['floor_id']);
        }

        if (! empty($filters['room_type_id'])) {
            $query->where('room_type_id', (int) $filters['room_type_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        if (isset($filters['gender']) && $filters['gender'] !== '') {
            $query->where('gender', (int) $filters['gender']);
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('sort', 'asc')
            ->orderBy('room_no', 'asc')
            ->orderBy('id', 'asc')
            ->forPage($page, $perPage)
            ->get()
            ->toArray();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * 房间详情（含当前在住人员与房间物品清单）
     *
     * @return array<string,mixed>
     * @throws ModelNotFoundException
     */
    public function detail(int $id): array
    {
        $room = Room::with([
            'floor',
            'roomType',
            'activeCheckins.resident',
            'roomItems.item.category',
        ])->findOrFail($id);

        $data = $room->toArray();
        $data['available_beds'] = $room->availableBeds();
        $data['status_name'] = $room->statusName();
        $data['gender_name'] = $room->genderName();

        return $data;
    }

    /**
     * 房间下拉选项
     *
     * @param bool $onlyAvailable 是否只返回当前可办理入住的房间（空闲、未满员）
     * @return array<int, array<string,mixed>>
     */
    public function options(bool $onlyAvailable = false): array
    {
        $query = Room::with(['floor', 'roomType'])->whereIn('status', [Room::STATUS_FREE, Room::STATUS_OCCUPIED]);

        $rooms = $query->orderBy('sort', 'asc')->orderBy('room_no', 'asc')->get();

        $result = [];
        foreach ($rooms as $room) {
            if ($onlyAvailable && ($room->status !== Room::STATUS_FREE && (int) $room->occupied >= (int) $room->capacity)) {
                continue;
            }

            $floorName = $room->floor ? $room->floor->fullName() : '';
            $result[] = [
                'id' => $room->id,
                'label' => trim($floorName . ' ' . $room->room_no),
                'room_no' => $room->room_no,
                'floor_id' => $room->floor_id,
                'room_type_id' => $room->room_type_id,
                'capacity' => $room->capacity,
                'occupied' => $room->occupied,
                'available_beds' => $room->availableBeds(),
                'status' => $room->status,
                'gender' => $room->gender,
                'gender_name' => $room->genderName(),
                'rent' => (string) $room->rent,
                'deposit' => (string) $room->deposit,
            ];
        }

        return $result;
    }

    /**
     * @throws ModelNotFoundException
     */
    public function find(int $id): Room
    {
        return Room::with(['floor', 'roomType'])->findOrFail($id);
    }

    /**
     * 新增房间
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): Room
    {
        $floorId = (int) ($data['floor_id'] ?? 0);
        $roomTypeId = (int) ($data['room_type_id'] ?? 0);

        if (! Floor::where('id', $floorId)->exists()) {
            throw new \InvalidArgumentException('所属楼层不存在');
        }

        $roomType = RoomType::find($roomTypeId);
        if ($roomType === null) {
            throw new \InvalidArgumentException('所属房型不存在');
        }

        $roomNo = trim((string) ($data['room_no'] ?? ''));
        if ($roomNo === '') {
            throw new \InvalidArgumentException('房间号不能为空');
        }

        if (Room::where('floor_id', $floorId)->where('room_no', $roomNo)->exists()) {
            throw new \InvalidArgumentException('该楼层下已存在房间号「' . $roomNo . '」');
        }

        $capacity = isset($data['capacity']) && (int) $data['capacity'] > 0
            ? (int) $data['capacity']
            : (int) $roomType->capacity;

        return DB::transaction(function () use ($data, $floorId, $roomTypeId, $roomNo, $capacity, $roomType): Room {
            $room = Room::create([
                'floor_id' => $floorId,
                'room_type_id' => $roomTypeId,
                'room_no' => $roomNo,
                'name' => $data['name'] ?? null,
                'capacity' => max(1, $capacity),
                'gender' => (int) ($data['gender'] ?? Room::GENDER_ANY),
                'area' => isset($data['area']) && $data['area'] !== '' ? (float) $data['area'] : null,
                'rent' => (float) ($data['rent'] ?? $roomType->default_rent),
                'deposit' => (float) ($data['deposit'] ?? $roomType->default_deposit),
                'status' => (int) ($data['status'] ?? Room::STATUS_FREE),
                'occupied' => 0,
                'remark' => $data['remark'] ?? null,
                'sort' => (int) ($data['sort'] ?? 0),
                'create_by' => $this->logService->currentAdminId(),
            ]);

            $this->logService->record('room', 'create', (int) $room->id, '新增房间：' . $roomNo);

            if (array_key_exists('item_ids', $data) && is_array($data['item_ids'])) {
                $this->syncRoomItems((int) $room->id, $data['item_ids']);
            }

            return $room;
        });
    }

    /**
     * 编辑房间
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $data): Room
    {
        return DB::transaction(function () use ($id, $data): Room {
            $room = Room::findOrFail($id);

            if (isset($data['floor_id']) && (int) $data['floor_id'] !== (int) $room->floor_id) {
                if (! Floor::where('id', (int) $data['floor_id'])->exists()) {
                    throw new \InvalidArgumentException('所属楼层不存在');
                }
            }

            if (isset($data['room_type_id']) && ! RoomType::where('id', (int) $data['room_type_id'])->exists()) {
                throw new \InvalidArgumentException('所属房型不存在');
            }

            $floorId = isset($data['floor_id']) ? (int) $data['floor_id'] : (int) $room->floor_id;
            $roomNo = isset($data['room_no']) ? trim((string) $data['room_no']) : (string) $room->room_no;

            if ($roomNo === '') {
                throw new \InvalidArgumentException('房间号不能为空');
            }

            if (Room::where('floor_id', $floorId)->where('room_no', $roomNo)->where('id', '!=', $id)->exists()) {
                throw new \InvalidArgumentException('该楼层下已存在房间号「' . $roomNo . '」');
            }

            $capacity = isset($data['capacity']) && (int) $data['capacity'] > 0
                ? (int) $data['capacity']
                : (int) $room->capacity;

            if ($capacity < (int) $room->occupied) {
                throw new \InvalidArgumentException('可住人数不能小于当前在住人数（' . $room->occupied . ' 人）');
            }

            $room->fill([
                'floor_id' => $floorId,
                'room_type_id' => isset($data['room_type_id']) ? (int) $data['room_type_id'] : $room->room_type_id,
                'room_no' => $roomNo,
                'name' => array_key_exists('name', $data) ? $data['name'] : $room->name,
                'capacity' => $capacity,
                'gender' => isset($data['gender']) ? (int) $data['gender'] : $room->gender,
                'area' => array_key_exists('area', $data)
                    ? ($data['area'] !== '' && $data['area'] !== null ? (float) $data['area'] : null)
                    : $room->area,
                'rent' => isset($data['rent']) ? (float) $data['rent'] : $room->rent,
                'deposit' => isset($data['deposit']) ? (float) $data['deposit'] : $room->deposit,
                'status' => isset($data['status']) ? (int) $data['status'] : $room->status,
                'remark' => array_key_exists('remark', $data) ? $data['remark'] : $room->remark,
                'sort' => isset($data['sort']) ? (int) $data['sort'] : $room->sort,
                'update_by' => $this->logService->currentAdminId(),
            ]);
            $room->save();

            $this->logService->record('room', 'update', (int) $room->id, '编辑房间：' . $room->room_no);

            if (array_key_exists('item_ids', $data) && is_array($data['item_ids'])) {
                $this->syncRoomItems((int) $room->id, $data['item_ids']);
            }

            return $room;
        });
    }

    /**
     * 同步房间物品勾选（房间表单「房间物品」Tab）
     *
     * - 新勾选：从仓库调入 1 件到房间（扣减库存并写入调拨流水）
     * - 取消勾选：将房间内该物品全部退回仓库（回补库存并写入退回流水）
     * - 已勾选保持不变（数量调整仍走物品台账）
     *
     * @param array<int,int|string> $itemIds
     * @return array{added: int, removed: int}
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function syncRoomItems(int $roomId, array $itemIds): array
    {
        return DB::transaction(function () use ($roomId, $itemIds): array {
            $room = Room::find($roomId);
            if ($room === null) {
                throw (new ModelNotFoundException())->setModel(Room::class, [$roomId]);
            }

            $selectedMap = [];
            foreach ($itemIds as $raw) {
                $id = (int) $raw;
                if ($id > 0) {
                    $selectedMap[$id] = true;
                }
            }
            $selectedIds = array_keys($selectedMap);

            if (! empty($selectedIds)) {
                $foundIds = Item::whereIn('id', $selectedIds)->pluck('id')->map(fn ($v): int => (int) $v)->all();
                $missing = array_values(array_diff($selectedIds, $foundIds));
                if (! empty($missing)) {
                    throw new \InvalidArgumentException('所选房间物品不存在（ID：' . implode('、', $missing) . '）');
                }
            }

            $existing = RoomItem::where('room_id', $roomId)->get()->keyBy('item_id');

            $added = [];
            $removed = [];

            // 取消勾选：全部退回仓库
            foreach ($existing as $itemId => $roomItem) {
                if (! in_array((int) $itemId, $selectedIds, true)) {
                    $this->itemService->roomAction(
                        (int) $itemId,
                        $roomId,
                        (int) $roomItem->quantity,
                        ItemMovement::TYPE_RETURN,
                        '房间表单取消勾选，退回仓库'
                    );
                    $removed[] = (int) $itemId;
                }
            }

            // 新勾选：从仓库调入 1 件
            foreach ($selectedIds as $itemId) {
                if ($existing->has($itemId)) {
                    continue;
                }

                $item = Item::find($itemId);
                if ($item === null) {
                    throw new \InvalidArgumentException('所选房间物品不存在');
                }
                if ((int) $item->status !== Item::STATUS_ENABLED) {
                    throw new \InvalidArgumentException('物品「' . $item->name . '」已停用，无法配置到房间');
                }

                $this->itemService->assign($itemId, $roomId, 1, '房间表单勾选配置');
                $added[] = $itemId;
            }

            if (! empty($added) || ! empty($removed)) {
                $this->logService->record(
                    'room',
                    'items',
                    $roomId,
                    '房间物品配置：新增 ' . count($added) . ' 项，退回 ' . count($removed) . ' 项'
                );
            }

            return ['added' => count($added), 'removed' => count($removed)];
        });
    }

    /**
     * 删除房间（存在入住记录或房间物品时拒绝）
     *
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function delete(int $id): void
    {
        $room = Room::withCount(['checkins', 'roomItems'])->findOrFail($id);

        if ((int) $room->checkins_count > 0) {
            throw new \InvalidArgumentException('该房间存在入住记录，无法删除');
        }

        if ((int) $room->room_items_count > 0) {
            throw new \InvalidArgumentException('该房间内仍有物品，请先在物品台账中退回或移除');
        }

        $roomNo = $room->room_no;
        $room->delete();

        $this->logService->record('room', 'delete', $id, '删除房间：' . $roomNo);
    }

    /**
     * 重新统计并刷新房间在住人数与房态
     *
     * 在住人数始终按 checkins 表实时统计；房态仅在配置「联动房态」开启时自动切换，
     * 维修（2）与停用（3）状态不会被自动改写。
     */
    public function refreshOccupancy(int $roomId): void
    {
        $room = Room::find($roomId);
        if ($room === null) {
            return;
        }

        $occupied = Checkin::where('room_id', $roomId)
            ->where('status', Checkin::STATUS_LIVING)
            ->count();

        $data = ['occupied' => $occupied];

        if ((string) cmspro_dormitory_config('auto_room_status', '1') === '1') {
            if ($occupied > 0 && (int) $room->status === Room::STATUS_FREE) {
                $data['status'] = Room::STATUS_OCCUPIED;
            } elseif ($occupied === 0 && (int) $room->status === Room::STATUS_OCCUPIED) {
                $data['status'] = Room::STATUS_FREE;
            }
        }

        $room->update($data);
    }

    /**
     * 房间物品数量汇总（供删除前校验）
     */
    public function roomItemCount(int $roomId): int
    {
        return (int) RoomItem::where('room_id', $roomId)->sum('quantity');
    }
}