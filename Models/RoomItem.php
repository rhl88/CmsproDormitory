<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 宿舍房间物品配置模型（某房间当前有哪些物品、各多少）
 */
class RoomItem extends BaseModel
{
    /** 状态：启用 */
    public const STATUS_ENABLED = 1;
    /** 状态：停用 */
    public const STATUS_DISABLED = 0;

    protected $table = 'app_cmspro_dormitory_room_items';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $attributes = [
        'status' => self::STATUS_ENABLED,
    ];

    protected $fillable = [
        'room_id', 'item_id', 'quantity', 'assigned_at', 'remark', 'status',
        'create_by', 'update_by',
    ];

    protected $casts = [
        'room_id' => 'integer',
        'item_id' => 'integer',
        'quantity' => 'integer',
        'status' => 'integer',
        'assigned_at' => 'datetime:Y-m-d H:i:s',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 所属房间
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * 对应物品
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}