<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\RoomType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * 房型服务（单人间、双人间、四人间等，可自定义）
 */
class RoomTypeService
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    /**
     * 分页查询房型列表（含房间数量）
     *
     * @param array<string,mixed> $filters keyword/status
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = RoomType::query()->withCount('rooms');

        if (! empty($filters['keyword'])) {
            $query->where('name', 'like', '%' . $filters['keyword'] . '%');
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->forPage($page, $perPage)
            ->get()
            ->toArray();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * 全部启用房型（下拉选项）
     *
     * @return array<int, array<string,mixed>>
     */
    public function options(): array
    {
        return RoomType::where('status', RoomType::STATUS_ENABLED)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (RoomType $t): array => [
                'id' => $t->id,
                'label' => $t->name,
                'capacity' => $t->capacity,
                'default_rent' => (string) $t->default_rent,
                'default_deposit' => (string) $t->default_deposit,
            ])
            ->all();
    }

    /**
     * @throws ModelNotFoundException
     */
    public function find(int $id): RoomType
    {
        return RoomType::withCount('rooms')->findOrFail($id);
    }

    /**
     * 新增房型
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): RoomType
    {
        $name = trim((string) $data['name']);

        if (RoomType::where('name', $name)->exists()) {
            throw new \InvalidArgumentException('房型名称「' . $name . '」已存在');
        }

        $type = RoomType::create([
            'name' => $name,
            'capacity' => max(1, (int) ($data['capacity'] ?? 1)),
            'default_rent' => (float) ($data['default_rent'] ?? 0),
            'default_deposit' => (float) ($data['default_deposit'] ?? 0),
            'remark' => $data['remark'] ?? null,
            'sort' => (int) ($data['sort'] ?? 0),
            'status' => (int) ($data['status'] ?? RoomType::STATUS_ENABLED) ? RoomType::STATUS_ENABLED : RoomType::STATUS_DISABLED,
            'create_by' => $this->logService->currentAdminId(),
        ]);

        $this->logService->record('roomtype', 'create', (int) $type->id, '新增房型：' . $type->name . '（可住 ' . $type->capacity . ' 人）');

        return $type;
    }

    /**
     * 编辑房型
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $data): RoomType
    {
        $type = RoomType::findOrFail($id);

        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if (RoomType::where('name', $name)->where('id', '!=', $id)->exists()) {
                throw new \InvalidArgumentException('房型名称「' . $name . '」已存在');
            }
            $type->name = $name;
        }

        $type->fill([
            'capacity' => max(1, (int) ($data['capacity'] ?? $type->capacity)),
            'default_rent' => (float) ($data['default_rent'] ?? $type->default_rent),
            'default_deposit' => (float) ($data['default_deposit'] ?? $type->default_deposit),
            'remark' => $data['remark'] ?? $type->remark,
            'sort' => (int) ($data['sort'] ?? $type->sort),
            'status' => isset($data['status']) ? ((int) $data['status'] ? RoomType::STATUS_ENABLED : RoomType::STATUS_DISABLED) : $type->status,
            'update_by' => $this->logService->currentAdminId(),
        ]);
        $type->save();

        $this->logService->record('roomtype', 'update', (int) $type->id, '编辑房型：' . $type->name);

        return $type;
    }

    /**
     * 删除房型（已有房间使用该房型时拒绝）
     *
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function delete(int $id): void
    {
        $type = RoomType::withCount('rooms')->findOrFail($id);

        if ((int) $type->rooms_count > 0) {
            throw new \InvalidArgumentException('该房型已被 ' . $type->rooms_count . ' 个房间使用，无法删除');
        }

        DB::transaction(function () use ($type): void {
            $name = $type->name;
            $type->delete();
            $this->logService->record('roomtype', 'delete', (int) $type->id, '删除房型：' . $name);
        });
    }
}