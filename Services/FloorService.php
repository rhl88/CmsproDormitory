<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\Building;
use App\Apps\CmsproDormitory\Models\Floor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * 楼层服务
 */
class FloorService
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    /**
     * 分页查询楼层列表（含房间数量）
     *
     * @param array<string,mixed> $filters keyword/building/status
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = Floor::query()->withCount('rooms');

        if (! empty($filters['keyword'])) {
            $kw = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($kw): void {
                $q->where('name', 'like', $kw)->orWhere('building', 'like', $kw);
            });
        }

        if (isset($filters['building']) && $filters['building'] !== '') {
            $query->where('building', $filters['building']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('sort', 'asc')
            ->orderBy('floor_no', 'asc')
            ->orderBy('id', 'asc')
            ->forPage($page, $perPage)
            ->get()
            ->toArray();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * 全部启用楼层（下拉选项）
     *
     * @return array<int, array<string,mixed>>
     */
    public function options(): array
    {
        return Floor::where('status', Floor::STATUS_ENABLED)
            ->orderBy('sort', 'asc')
            ->orderBy('floor_no', 'asc')
            ->get()
            ->map(fn (Floor $f): array => [
                'id' => $f->id,
                'label' => $f->fullName(),
                'building' => $f->building,
                'name' => $f->name,
            ])
            ->all();
    }

    /**
     * 启用楼栋名称列表（来自楼栋管理表）
     *
     * @return array<int, string>
     */
    public function buildings(): array
    {
        return Building::where('status', Building::STATUS_ENABLED)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->pluck('name')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * 确保楼栋记录存在（开放 API 等直接传楼栋名称时兜底建档）
     */
    protected function ensureBuilding(string $name): void
    {
        if (! Building::where('name', $name)->exists()) {
            Building::create([
                'name' => $name,
                'sort' => 0,
                'status' => Building::STATUS_ENABLED,
            ]);
        }
    }

    /**
     * 楼层详情
     *
     * @throws ModelNotFoundException
     */
    public function find(int $id): Floor
    {
        return Floor::withCount('rooms')->findOrFail($id);
    }

    /**
     * 新增楼层
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): Floor
    {
        $building = trim((string) ($data['building'] ?? '主楼')) ?: '主楼';
        $this->ensureBuilding($building);

        $floor = Floor::create([
            'building' => $building,
            'name' => trim((string) $data['name']),
            'floor_no' => (int) ($data['floor_no'] ?? 1),
            'remark' => $data['remark'] ?? null,
            'sort' => (int) ($data['sort'] ?? 0),
            'status' => (int) ($data['status'] ?? Floor::STATUS_ENABLED) ? Floor::STATUS_ENABLED : Floor::STATUS_DISABLED,
            'create_by' => $this->logService->currentAdminId(),
        ]);

        $this->logService->record('floor', 'create', (int) $floor->id, '新增楼层：' . $floor->fullName());

        return $floor;
    }

    /**
     * 编辑楼层
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $data): Floor
    {
        $floor = Floor::findOrFail($id);

        $building = trim((string) ($data['building'] ?? $floor->building)) ?: '主楼';
        $this->ensureBuilding($building);

        $floor->update([
            'building' => $building,
            'name' => trim((string) ($data['name'] ?? $floor->name)),
            'floor_no' => (int) ($data['floor_no'] ?? $floor->floor_no),
            'remark' => $data['remark'] ?? $floor->remark,
            'sort' => (int) ($data['sort'] ?? $floor->sort),
            'status' => isset($data['status']) ? ((int) $data['status'] ? Floor::STATUS_ENABLED : Floor::STATUS_DISABLED) : $floor->status,
            'update_by' => $this->logService->currentAdminId(),
        ]);

        $this->logService->record('floor', 'update', (int) $floor->id, '编辑楼层：' . $floor->fullName());

        return $floor;
    }

    /**
     * 删除楼层（楼层下存在房间时拒绝）
     *
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function delete(int $id): void
    {
        $floor = Floor::withCount('rooms')->findOrFail($id);

        if ((int) $floor->rooms_count > 0) {
            throw new \InvalidArgumentException('该楼层下仍有 ' . $floor->rooms_count . ' 个房间，请先删除或转移房间');
        }

        DB::transaction(function () use ($floor): void {
            $name = $floor->fullName();
            $floor->delete();
            $this->logService->record('floor', 'delete', (int) $floor->id, '删除楼层：' . $name);
        });
    }
}