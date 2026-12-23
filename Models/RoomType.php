<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 宿舍房型模型（单人间、双人间、四人间等，可自定义）
 */
class RoomType extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_room_types';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：启用 */
    public const STATUS_ENABLED = 1;
    /** 状态：停用 */
    public const STATUS_DISABLED = 0;

    protected $fillable = [
        'name', 'capacity', 'default_rent', 'default_deposit',
        'remark', 'sort', 'status', 'create_by', 'update_by',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'default_rent' => 'decimal:2',
        'default_deposit' => 'decimal:2',
        'sort' => 'integer',
        'status' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 房型下的房间
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'room_type_id');
    }

    /**
     * 状态名称
     */
    public function statusName(): string
    {
        return $this->status === self::STATUS_ENABLED ? '启用' : '停用';
    }
}