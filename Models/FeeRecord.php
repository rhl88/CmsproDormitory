<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 宿舍费用记录模型（押金 / 租金 / 水电 / 其他）
 */
class FeeRecord extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_fee_records';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 费用类型：押金 */
    public const TYPE_DEPOSIT = 1;
    /** 费用类型：租金 */
    public const TYPE_RENT = 2;
    /** 费用类型：水电 */
    public const TYPE_UTILITY = 3;
    /** 费用类型：其他 */
    public const TYPE_OTHER = 4;

    /** 缴费状态：未缴 */
    public const STATUS_UNPAID = 0;
    /** 缴费状态：已缴 */
    public const STATUS_PAID = 1;
    /** 缴费状态：已退 */
    public const STATUS_REFUNDED = 2;

    protected $fillable = [
        'checkin_id', 'resident_id', 'room_id', 'type', 'amount',
        'period', 'due_date', 'paid_date', 'status', 'remark',
        'create_by', 'update_by',
    ];

    protected $casts = [
        'checkin_id' => 'integer',
        'resident_id' => 'integer',
        'room_id' => 'integer',
        'type' => 'integer',
        'amount' => 'decimal:2',
        'status' => 'integer',
        'create_by' => 'integer',
        'update_by' => 'integer',
        'due_date' => 'date:Y-m-d',
        'paid_date' => 'date:Y-m-d',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联入住记录
     */
    public function checkin(): BelongsTo
    {
        return $this->belongsTo(Checkin::class, 'checkin_id');
    }

    /**
     * 入住人员
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'resident_id');
    }

    /**
     * 房间
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * 费用类型名称
     */
    public function typeName(): string
    {
        return match ((int) $this->type) {
            self::TYPE_DEPOSIT => '押金',
            self::TYPE_RENT => '租金',
            self::TYPE_UTILITY => '水电',
            self::TYPE_OTHER => '其他',
            default => '未知',
        };
    }

    /**
     * 缴费状态名称
     */
    public function statusName(): string
    {
        return match ((int) $this->status) {
            self::STATUS_PAID => '已缴',
            self::STATUS_REFUNDED => '已退',
            default => '未缴',
        };
    }
}