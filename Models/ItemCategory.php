<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 宿舍物品分类模型（空调、洗衣机、冰箱、遥控器等）
 */
class ItemCategory extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_item_categories';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：启用 */
    public const STATUS_ENABLED = 1;
    /** 状态：停用 */
    public const STATUS_DISABLED = 0;

    protected $fillable = [
        'name', 'remark', 'sort', 'status', 'create_by', 'update_by',
    ];

    protected $casts = [
        'sort' => 'integer',
        'status' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 分类下的物品
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'category_id');
    }

    /**
     * 状态名称
     */
    public function statusName(): string
    {
        return $this->status === self::STATUS_ENABLED ? '启用' : '停用';
    }
}