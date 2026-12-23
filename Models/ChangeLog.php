<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;

/**
 * 宿舍管理变动日志模型
 *
 * 记录入住/退宿/房态/物品等关键动作的摘要，供后台「变动日志」检索。
 * 基础字段：status（1正常 0隐藏）、create_time、update_time（日志写入后不更新）。
 */
class ChangeLog extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_change_logs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：正常 */
    public const STATUS_NORMAL = 1;
    /** 状态：隐藏 */
    public const STATUS_HIDDEN = 0;

    protected $attributes = [
        'status' => self::STATUS_NORMAL,
    ];

    protected $fillable = [
        'module', 'action', 'target_id', 'summary', 'operator_id', 'operator_name', 'status',
    ];

    protected $casts = [
        'target_id' => 'integer',
        'operator_id' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 模块名称
     */
    public function moduleName(): string
    {
        return match ($this->module) {
            'building' => '楼栋',
            'floor' => '楼层',
            'roomtype' => '房型',
            'room' => '房间',
            'resident' => '人员',
            'checkin' => '入住',
            'fee' => '费用',
            'itemcategory' => '物品分类',
            'item' => '物品',
            default => (string) $this->module,
        };
    }

    /**
     * 动作名称
     */
    public function actionName(): string
    {
        return match ($this->action) {
            'create' => '新增',
            'update' => '编辑',
            'delete' => '删除',
            'checkin' => '入住登记',
            'checkout' => '办理退宿',
            'stock_in' => '物品入库',
            'assign' => '调入房间',
            'return' => '退回仓库',
            'repair' => '报修',
            'scrap' => '报废',
            'lost' => '丢失',
            'adjust' => '盘点调整',
            default => (string) $this->action,
        };
    }

    /**
     * 模块选项（后台筛选用）
     *
     * @return array<string,string>
     */
    public static function moduleOptions(): array
    {
        return [
            'building' => '楼栋',
            'floor' => '楼层',
            'roomtype' => '房型',
            'room' => '房间',
            'resident' => '人员',
            'checkin' => '入住',
            'fee' => '费用',
            'itemcategory' => '物品分类',
            'item' => '物品',
        ];
    }
}