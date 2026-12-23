<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * 宿舍入住人员资料模型
 */
class Resident extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_residents';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：正常 */
    public const STATUS_NORMAL = 1;
    /** 状态：停用 */
    public const STATUS_DISABLED = 0;

    /** 性别：未知 */
    public const GENDER_UNKNOWN = 0;
    /** 性别：男 */
    public const GENDER_MALE = 1;
    /** 性别：女 */
    public const GENDER_FEMALE = 2;

    protected $fillable = [
        'name', 'gender', 'phone', 'id_card', 'org',
        'emergency_contact', 'emergency_phone', 'remark', 'status',
        'create_by', 'update_by',
    ];

    protected $casts = [
        'gender' => 'integer',
        'status' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 全部入住记录
     */
    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class, 'resident_id');
    }

    /**
     * 当前在住记录（一人同一时间最多一条在住记录）
     */
    public function activeCheckin(): HasOne
    {
        return $this->hasOne(Checkin::class, 'resident_id')->where('status', Checkin::STATUS_LIVING);
    }

    /**
     * 费用记录
     */
    public function fees(): HasMany
    {
        return $this->hasMany(FeeRecord::class, 'resident_id');
    }

    /**
     * 性别名称
     */
    public function genderName(): string
    {
        return match ($this->gender) {
            self::GENDER_MALE => '男',
            self::GENDER_FEMALE => '女',
            default => '未知',
        };
    }

    /**
     * 状态名称
     */
    public function statusName(): string
    {
        return $this->status === self::STATUS_NORMAL ? '正常' : '停用';
    }
}