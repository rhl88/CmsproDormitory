<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 宿舍楼栋模型
 *
 * 楼栋作为楼层表单「所属楼栋」的下拉数据源；
 * 楼层表 floors.building 保存楼栋名称，楼栋改名时由 BuildingService 同步更新楼层。
 */
class Building extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_buildings';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：启用 */
    public const STATUS_ENABLED = 1;
    /** 状态：停用 */
    public const STATUS_DISABLED = 0;

    protected $fillable = [
        'name', 'sort', 'status', 'remark', 'create_by', 'update_by',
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
     * 楼栋下的楼层（按楼栋名称关联 floors.building）
     */
    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class, 'building', 'name');
    }

    /**
     * 状态名称
     */
    public function statusName(): string
    {
        return $this->status === self::STATUS_ENABLED ? '启用' : '停用';
    }
}