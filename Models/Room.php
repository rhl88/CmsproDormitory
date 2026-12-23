<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 宿舍房间模型
 */
class Room extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_rooms';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 房间状态：空闲 */
    public const STATUS_FREE = 0;
    /** 房间状态：在住 */
    public const STATUS_OCCUPIED = 1;
    /** 房间状态：维修 */
    public const STATUS_REPAIR = 2;
    /** 房间状态：停用 */
    public const STATUS_DISABLED = 3;

    /** 性别限制：不限 */
    public const GENDER_ANY = 0;
    /** 性别限制：男生 */
    public const GENDER_MALE = 1;
    /** 性别限制：女生 */
    public const GENDER_FEMALE = 2;

    protected $fillable = [
        'floor_id', 'room_type_id', 'room_no', 'name', 'capacity', 'gender',
        'area', 'rent', 'deposit', 'status', 'occupied', 'remark', 'sort',
        'create_by', 'update_by',
    ];

    protected $casts = [
        'floor_id' => 'integer',
        'room_type_id' => 'integer',
        'capacity' => 'integer',
        'gender' => 'integer',
        'area' => 'decimal:2',
        'rent' => 'decimal:2',
        'deposit' => 'decimal:2',
        'status' => 'integer',
        'occupied' => 'integer',
        'sort' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 所属楼层
     */
    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class, 'floor_id');
    }

    /**
     * 所属房型
     */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class, 'room_type_id');
    }

    /**
     * 入住记录
     */
    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class, 'room_id');
    }

    /**
     * 当前在住记录
     */
    public function activeCheckins(): HasMany
    {
        return $this->hasMany(Checkin::class, 'room_id')->where('status', Checkin::STATUS_LIVING);
    }

    /**
     * 房间物品配置
     */
    public function roomItems(): HasMany
    {
        return $this->hasMany(RoomItem::class, 'room_id');
    }

    /**
     * 作用域：按楼层筛选
     */
    public function scopeByFloor(Builder $query, int $floorId): Builder
    {
        return $query->where('floor_id', $floorId);
    }

    /**
     * 房间状态名称
     */
    public function statusName(): string
    {
        return match ($this->status) {
            self::STATUS_FREE => '空闲',
            self::STATUS_OCCUPIED => '在住',
            self::STATUS_REPAIR => '维修',
            self::STATUS_DISABLED => '停用',
            default => '未知',
        };
    }

    /**
     * 房间状态徽标样式
     */
    public function statusBadge(): string
    {
        return match ($this->status) {
            self::STATUS_FREE => 'layui-bg-green',
            self::STATUS_OCCUPIED => 'layui-bg-blue',
            self::STATUS_REPAIR => 'layui-bg-orange',
            self::STATUS_DISABLED => 'layui-bg-gray',
            default => 'layui-bg-gray',
        };
    }

    /**
     * 性别限制名称
     */
    public function genderName(): string
    {
        return match ($this->gender) {
            self::GENDER_MALE => '男生',
            self::GENDER_FEMALE => '女生',
            default => '不限',
        };
    }

    /**
     * 剩余可住人数
     */
    public function availableBeds(): int
    {
        return max(0, (int) $this->capacity - (int) $this->occupied);
    }
}