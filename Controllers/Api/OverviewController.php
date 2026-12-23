<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\FeeRecord;
use App\Apps\CmsproDormitory\Models\Floor;
use App\Apps\CmsproDormitory\Models\Item;
use App\Apps\CmsproDormitory\Models\Resident;
use App\Apps\CmsproDormitory\Models\Room;
use App\Apps\CmsproDormitory\Models\RoomItem;
use App\Apps\CmsproDormitory\Models\RoomType;
use Illuminate\Http\JsonResponse;

/**
 * 开放 API · 概览统计
 */
class OverviewController extends BaseApiController
{
    /**
     * GET /api/dormitory/overview
     */
    public function summary(): JsonResponse
    {
        $capacityTotal = (int) Room::sum('capacity');
        $livingCount = (int) Checkin::where('status', Checkin::STATUS_LIVING)->count();

        $lowStockWarn = (int) cmspro_dormitory_config('low_stock_warn', 0);
        $lowStockQuery = Item::where('status', 1)->where('stock_qty', '<', $lowStockWarn);
        $lowStockCount = $lowStockWarn > 0 ? (int) $lowStockQuery->count() : 0;

        return $this->ok([
            'floors_count' => (int) Floor::count(),
            'room_types_count' => (int) RoomType::count(),
            'rooms' => [
                'total' => (int) Room::count(),
                'free' => (int) Room::where('status', Room::STATUS_FREE)->count(),
                'occupied' => (int) Room::where('status', Room::STATUS_OCCUPIED)->count(),
                'repair' => (int) Room::where('status', Room::STATUS_REPAIR)->count(),
                'disabled' => (int) Room::where('status', Room::STATUS_DISABLED)->count(),
            ],
            'beds' => [
                'total' => $capacityTotal,
                'used' => $livingCount,
                'available' => max($capacityTotal - $livingCount, 0),
            ],
            'residents' => [
                'total' => (int) Resident::count(),
                'living' => $livingCount,
                'normal' => (int) Resident::where('status', Resident::STATUS_NORMAL)->count(),
            ],
            'items' => [
                'kinds' => (int) Item::where('status', 1)->count(),
                'stock_total' => (int) Item::where('status', 1)->sum('stock_qty'),
                'in_rooms_total' => (int) RoomItem::where('quantity', '>', 0)->sum('quantity'),
                'low_stock_warn' => $lowStockWarn,
                'low_stock_count' => $lowStockCount,
            ],
            'fees' => [
                'unpaid_count' => (int) FeeRecord::where('status', FeeRecord::STATUS_UNPAID)->count(),
                'unpaid_amount' => round((float) FeeRecord::where('status', FeeRecord::STATUS_UNPAID)->sum('amount'), 2),
                'paid_amount' => round((float) FeeRecord::where('status', FeeRecord::STATUS_PAID)->sum('amount'), 2),
            ],
        ]);
    }
}