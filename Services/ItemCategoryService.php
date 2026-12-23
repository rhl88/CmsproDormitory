<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\ItemCategory;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * 物品分类服务（空调、洗衣机、冰箱、遥控器等，可自定义）
 */
class ItemCategoryService
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    /**
     * 分页查询物品分类（含物品数量）
     *
     * @param array<string,mixed> $filters keyword/status
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = ItemCategory::query()->withCount('items');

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
     * 启用中的分类下拉选项
     *
     * @return array<int, array<string,mixed>>
     */
    public function options(): array
    {
        return ItemCategory::where('status', ItemCategory::STATUS_ENABLED)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (ItemCategory $c): array => ['id' => $c->id, 'label' => $c->name])
            ->all();
    }

    /**
     * @throws ModelNotFoundException
     */
    public function find(int $id): ItemCategory
    {
        return ItemCategory::withCount('items')->findOrFail($id);
    }

    /**
     * 新增分类
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): ItemCategory
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('分类名称不能为空');
        }

        if (ItemCategory::where('name', $name)->exists()) {
            throw new \InvalidArgumentException('物品分类「' . $name . '」已存在');
        }

        $category = ItemCategory::create([
            'name' => $name,
            'remark' => $data['remark'] ?? null,
            'sort' => (int) ($data['sort'] ?? 0),
            'status' => (int) ($data['status'] ?? ItemCategory::STATUS_ENABLED) ? ItemCategory::STATUS_ENABLED : ItemCategory::STATUS_DISABLED,
            'create_by' => $this->logService->currentAdminId(),
        ]);

        $this->logService->record('itemcategory', 'create', (int) $category->id, '新增物品分类：' . $category->name);

        return $category;
    }

    /**
     * 编辑分类
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $data): ItemCategory
    {
        $category = ItemCategory::findOrFail($id);

        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                throw new \InvalidArgumentException('分类名称不能为空');
            }
            if (ItemCategory::where('name', $name)->where('id', '!=', $id)->exists()) {
                throw new \InvalidArgumentException('物品分类「' . $name . '」已存在');
            }
            $category->name = $name;
        }

        $category->fill([
            'remark' => array_key_exists('remark', $data) ? $data['remark'] : $category->remark,
            'sort' => isset($data['sort']) ? (int) $data['sort'] : $category->sort,
            'status' => isset($data['status']) ? ((int) $data['status'] ? ItemCategory::STATUS_ENABLED : ItemCategory::STATUS_DISABLED) : $category->status,
            'update_by' => $this->logService->currentAdminId(),
        ]);
        $category->save();

        $this->logService->record('itemcategory', 'update', (int) $category->id, '编辑物品分类：' . $category->name);

        return $category;
    }

    /**
     * 删除分类（存在物品时拒绝）
     *
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function delete(int $id): void
    {
        $category = ItemCategory::withCount('items')->findOrFail($id);

        if ((int) $category->items_count > 0) {
            throw new \InvalidArgumentException('该分类下仍有 ' . $category->items_count . ' 种物品，无法删除');
        }

        $name = $category->name;
        $category->delete();

        $this->logService->record('itemcategory', 'delete', $id, '删除物品分类：' . $name);
    }
}