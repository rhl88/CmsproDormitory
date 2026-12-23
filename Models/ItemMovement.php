<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 宿舍物品出入库 / 调拨流水模型
 *
 * 基础字段：status（1正常 0作废）、create_time、update_time（流水写入后不更新）。
 */
class ItemMovement extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_item_movements';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：正常 */
    public const STATUS_NORMAL = 1;
    /** 状态：作废 */
    public const STATUS_VOID = 0;

    protected $attributes = [
        'status' => self::STATUS_NORMAL,
    ];

    /** 变动类型：入库（仓库 +N） */
    public const TYPE_IN = 'in';
    /** 变动类型：调入房间（仓库 -N，房间 +N） */
    public const TYPE_ASSIGN = 'assign';
    /** 变动类型：退回仓库（房间 -N，仓库 +N） */
    public const TYPE_RETURN = 'return';
    /** 变动类型：报修（房间 -N） */
    public const TYPE_REPAIR = 'repair';
    /** 变动类型：报废（房间 -N） */
    public const TYPE_SCRAP = 'scrap';
    /** 变动类型：丢失（房间 -N） */
    public const TYPE_LOST = 'lost';
    /** 变动类型：盘点调整（仓库 ±N） */
    public const TYPE_ADJUST = 'adjust';

    protected $fillable = [
        'item_id', 'room_id', 'type', 'quantity', 'status',
        'before_stock', 'after_stock', 'operator_id', 'operator_name', 'remark',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'room_id' => 'integer',
        'quantity' => 'integer',
        'status' => 'integer',
        'before_stock' => 'integer',
        'after_stock' => 'integer',
        'operator_id' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 对应物品
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    /**
     * 关联房间（仓库操作为空）
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * 变动类型名称
     */
    public function typeName(): string
    {
        return match ($this->type) {
            self::TYPE_IN => '入库',
            self::TYPE_ASSIGN => '调入房间',
            self::TYPE_RETURN => '退回仓库',
            self::TYPE_REPAIR => '报修',
            self::TYPE_SCRAP => '报废',
            self::TYPE_LOST => '丢失',
            self::TYPE_ADJUST => '盘点调整',
            default => '未知',
        };
    }

    /**
     * 全部变动类型（后台筛选用）
     *
     * @return array<string,string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_IN => '入库',
            self::TYPE_ASSIGN => '调入房间',
            self::TYPE_RETURN => '退回仓库',
            self::TYPE_REPAIR => '报修',
            self::TYPE_SCRAP => '报废',
            self::TYPE_LOST => '丢失',
            self::TYPE_ADJUST => '盘点调整',
        ];
    }
}