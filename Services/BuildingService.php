<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\Building;
use App\Apps\CmsproDormitory\Models\Floor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * 楼栋服务
 *
 * 楼栋名称与楼层表 floors.building 保持同步：改名时批量更新楼层，删除时校验是否仍有楼层使用。
 */
class BuildingService
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    /**
     * 分页查询楼栋列表（含使用楼层数）
     *
     * @param array<string,mixed> $filters keyword/status
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = Building::query()->withCount('floors');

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
     * 全部启用楼栋（下拉选项）
     *
     * @return array<int, array<string,mixed>>
     */
    public function options(): array
    {
        return Building::where('status', Building::STATUS_ENABLED)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (Building $b): array => [
                'id' => $b->id,
                'label' => $b->name,
                'name' => $b->name,
                'status' => $b->status,
            ])
            ->all();
    }

    /**
     * 全部楼栋（含停用，供楼层表单下拉回显）
     *
     * @return array<int, array<string,mixed>>
     */
    public function all(): array
    {
        return Building::orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'name', 'status'])
            ->toArray();
    }

    /**
     * 楼栋详情
     *
     * @throws ModelNotFoundException
     */
    public function find(int $id): Building
    {
        return Building::withCount('floors')->findOrFail($id);
    }

    /**
     * 新增楼栋
     *
     * @param array<string,mixed> $data
     * @throws \InvalidArgumentException
     */
    public function create(array $data): Building
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('楼栋名称不能为空');
        }
        if (Building::where('name', $name)->exists()) {
            throw new \InvalidArgumentException('楼栋名称「' . $name . '」已存在');
        }

        return DB::transaction(function () use ($name, $data): Building {
            $building = Building::create([
                'name' => $name,
                'sort' => (int) ($data['sort'] ?? 0),
                'status' => (int) ($data['status'] ?? Building::STATUS_ENABLED) ? Building::STATUS_ENABLED : Building::STATUS_DISABLED,
                'remark' => $data['remark'] ?? null,
                'create_by' => $this->logService->currentAdminId(),
            ]);

            $this->logService->record('building', 'create', (int) $building->id, '新增楼栋：' . $building->name);

            return $building;
        });
    }

    /**
     * 编辑楼栋（改名时同步更新楼层表 floors.building）
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function update(int $id, array $data): Building
    {
        $building = Building::findOrFail($id);

        $name = trim((string) ($data['name'] ?? $building->name));
        if ($name === '') {
            throw new \InvalidArgumentException('楼栋名称不能为空');
        }
        if (Building::where('name', $name)->where('id', '<>', $building->id)->exists()) {
            throw new \InvalidArgumentException('楼栋名称「' . $name . '」已存在');
        }

        $oldName = (string) $building->name;

        return DB::transaction(function () use ($building, $oldName, $name, $data): Building {
            $building->update([
                'name' => $name,
                'sort' => (int) ($data['sort'] ?? $building->sort),
                'status' => isset($data['status']) ? ((int) $data['status'] ? Building::STATUS_ENABLED : Building::STATUS_DISABLED) : $building->status,
                'remark' => $data['remark'] ?? $building->remark,
                'update_by' => $this->logService->currentAdminId(),
            ]);

            if ($oldName !== $name) {
                Floor::where('building', $oldName)->update([
                    'building' => $name,
                    'update_by' => $this->logService->currentAdminId(),
                    'update_time' => date('Y-m-d H:i:s'),
                ]);
            }

            $summary = $oldName !== $name ? '编辑楼栋：' . $oldName . ' → ' . $name : '编辑楼栋：' . $building->name;
            $this->logService->record('building', 'update', (int) $building->id, $summary);

            return $building;
        });
    }

    /**
     * 删除楼栋（楼栋下仍有楼层时拒绝）
     *
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function delete(int $id): void
    {
        $building = Building::withCount('floors')->findOrFail($id);

        if ((int) $building->floors_count > 0) {
            throw new \InvalidArgumentException('该楼栋下仍有 ' . $building->floors_count . ' 个楼层，请先删除或转移楼层');
        }

        DB::transaction(function () use ($building): void {
            $name = (string) $building->name;
            $building->delete();
            $this->logService->record('building', 'delete', (int) $building->id, '删除楼栋：' . $name);
        });
    }

    /**
     * 确保楼栋存在（楼层保存时兜底，用于开放 API 等直接传楼栋名称的场景）
     */
    public function ensureExists(string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            return;
        }

        if (! Building::where('name', $name)->exists()) {
            Building::create([
                'name' => $name,
                'sort' => 0,
                'status' => Building::STATUS_ENABLED,
            ]);
        }
    }
}