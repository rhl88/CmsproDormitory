<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\ItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 后台 · 物品出入库记录（只读流水查询）
 */
class MovementController extends AdminBaseController
{
    public function __construct(
        private readonly ItemService $itemService
    ) {
    }

    public function index(): View
    {
        return view('cmspro.dormitory::Admin.movements.index');
    }

    public function list(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.movement.view')) {
            return $this->deny();
        }

        [$page, $perPage] = $this->pageParams($request);

        $result = $this->itemService->movements([
            'item_id' => $request->input('item_id', ''),
            'room_id' => $request->input('room_id', ''),
            'type' => $request->input('type', ''),
            'keyword' => trim((string) $request->input('keyword', '')),
        ], $page, $perPage);

        return $this->listJson($result);
    }
}