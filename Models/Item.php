<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 宿舍物品台账模型
 *
 * stock_qty 为仓库库存（在库可用数）；房间在用量由 room_items 汇总。
 * 数量变更统一通过 ItemService 并写入 item_movements 流水。
 */
class Item extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_items';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：启用 */
    public const STATUS_ENABLED = 1;
    /** 状态：停用 */
    public const STATUS_DISABLED = 0;

    protected $fillable = [
        'category_id', 'name', 'code', 'spec', 'unit', 'price',
        'stock_qty', 'remark', 'sort', 'status', 'create_by', 'update_by',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'price' => 'decimal:2',
        'stock_qty' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 所属分类
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    /**
     * 房间配置记录
     */
    public function roomItems(): HasMany
    {
        return $this->hasMany(RoomItem::class, 'item_id');
    }

    /**
     * 出入库流水
     */
    public function movements(): HasMany
    {
        return $this->hasMany(ItemMovement::class, 'item_id');
    }

    /**
     * 状态名称
     */
    public function statusName(): string
    {
        return $this->status === self::STATUS_ENABLED ? '启用' : '停用';
    }
}