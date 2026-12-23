<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 宿舍楼层模型
 */
class Floor extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_floors';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：启用 */
    public const STATUS_ENABLED = 1;
    /** 状态：停用 */
    public const STATUS_DISABLED = 0;

    protected $fillable = [
        'building', 'name', 'floor_no', 'remark', 'sort', 'status',
        'create_by', 'update_by',
    ];

    protected $casts = [
        'floor_no' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 楼层下的房间
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'floor_id');
    }

    /**
     * 楼层展示名（楼栋 + 楼层）
     */
    public function fullName(): string
    {
        return trim(($this->building ?: '') . ' ' . $this->name);
    }

    /**
     * 状态名称
     */
    public function statusName(): string
    {
        return $this->status === self::STATUS_ENABLED ? '启用' : '停用';
    }
}