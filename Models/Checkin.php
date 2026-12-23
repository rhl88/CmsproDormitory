<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 宿舍入住登记模型
 *
 * 一条记录代表某人在某房间的一段入住周期：
 * status=1 在住，status=2 已退宿（checkout_date 为实际退宿日期）。
 */
class Checkin extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_checkins';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 入住状态：在住 */
    public const STATUS_LIVING = 1;
    /** 入住状态：已退宿 */
    public const STATUS_CHECKED_OUT = 2;

    /** 押金状态：未收 */
    public const DEPOSIT_UNPAID = 0;
    /** 押金状态：已收 */
    public const DEPOSIT_PAID = 1;
    /** 押金状态：已退 */
    public const DEPOSIT_REFUNDED = 2;

    protected $fillable = [
        'resident_id', 'room_id', 'bed_no', 'checkin_date',
        'expected_checkout_date', 'checkout_date', 'status',
        'rent', 'deposit', 'deposit_status', 'remark',
        'create_by', 'update_by',
    ];

    protected $casts = [
        'resident_id' => 'integer',
        'room_id' => 'integer',
        'status' => 'integer',
        'rent' => 'decimal:2',
        'deposit' => 'decimal:2',
        'deposit_status' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'checkin_date' => 'date:Y-m-d',
        'expected_checkout_date' => 'date:Y-m-d',
        'checkout_date' => 'date:Y-m-d',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 入住人员
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'resident_id');
    }

    /**
     * 入住房间
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * 费用记录
     */
    public function fees(): HasMany
    {
        return $this->hasMany(FeeRecord::class, 'checkin_id');
    }

    /**
     * 是否在住
     */
    public function isLiving(): bool
    {
        return (int) $this->status === self::STATUS_LIVING;
    }

    /**
     * 入住状态名称
     */
    public function statusName(): string
    {
        return $this->isLiving() ? '在住' : '已退宿';
    }

    /**
     * 押金状态名称
     */
    public function depositStatusName(): string
    {
        return match ((int) $this->deposit_status) {
            self::DEPOSIT_PAID => '已收',
            self::DEPOSIT_REFUNDED => '已退',
            default => '未收',
        };
    }
}