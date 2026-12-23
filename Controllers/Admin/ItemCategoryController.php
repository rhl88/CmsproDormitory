<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\ItemCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 物品分类管理（空调、洗衣机、冰箱、遥控器等，可自定义）
 */
class ItemCategoryController extends AdminBaseController
{
    public function __construct(
        private readonly ItemCategoryService $itemCategoryService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.item-categories.index');
    }

    public function form(Request $request): View
    {
        return view('cmspro.dormitory::Admin.item-categories.form', [
            'id' => (int) $request->input('id', 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.itemcategory.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->itemCategoryService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'status' => $request->input('status', ''),
        ], $page, $perPage);

        return $this->listJson($result);
    }

    public function show($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.itemcategory.view')) {
            return $this->deny();
        }

        try {
            return $this->ok($this->itemCategoryService->find($id)->toArray());
        } catch (\Throwable $e) {
            return $this->failed($e, '物品分类加载异常');
        }
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.itemcategory.create')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'remark' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '分类名称不能为空',
        ]);

        try {
            $category = $this->itemCategoryService->create($validated);

            return $this->ok($category->toArray(), '新增成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品分类新增异常');
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.itemcategory.update')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'remark' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'name.required' => '分类名称不能为空',
        ]);

        try {
            $category = $this->itemCategoryService->update($id, $validated);

            return $this->ok($category->toArray(), '保存成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品分类保存异常');
        }
    }

    public function destroy($id): JsonResponse
    {
        $id = (int) $id;
        if (! $this->hasPermission('cmspro.dormitory.itemcategory.delete')) {
            return $this->deny();
        }

        try {
            $this->itemCategoryService->delete($id);

            return $this->ok(null, '删除成功');
        } catch (\Throwable $e) {
            return $this->failed($e, '物品分类删除异常');
        }
    }

    public function batchDelete(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.itemcategory.delete')) {
            return $this->deny();
        }

        $ids = $this->inputIds($request);
        if (empty($ids)) {
            return $this->error('请先选择要删除的物品分类');
        }

        $success = 0;
        $errors = [];
        foreach ($ids as $id) {
            try {
                $this->itemCategoryService->delete($id);
                $success++;
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            } catch (\Throwable $e) {
                return $this->failed($e, '物品分类批量删除异常');
            }
        }

        $message = '成功删除 ' . $success . ' 个分类';
        if (! empty($errors)) {
            $message .= '；' . count($errors) . ' 个跳过：' . implode('；', array_slice($errors, 0, 3));
        }

        return $this->ok(null, $message);
    }

    public function options(): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.itemcategory.view')) {
            return $this->deny();
        }

        return $this->ok($this->itemCategoryService->options());
    }
}