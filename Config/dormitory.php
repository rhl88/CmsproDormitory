<?php

/**
 * 宿舍管理应用默认配置
 *
 * 通过 ServiceProvider::register() 中的 mergeConfigFrom() 合并到
 * config('apps.cmspro.dormitory.*')，作为数据库 config_items 尚未写入时的兜底值。
 *
 * 与 manifest.json 中 config_groups 的默认值保持一致：
 * manifest.json 是「用户可在后台修改的配置」的唯一声明来源，
 * 本文件则是「代码读取配置时的兜底默认值」，二者需同步维护。
 */
return [
    // 后台列表每页条数
    'per_page' => '20',

    // 开放 API 登录令牌有效期（小时），0 表示永不过期
    'token_expire_hours' => '168',

    // 入住/退宿是否自动联动房态
    'auto_room_status' => '1',

    // 仓库库存预警值，0 表示不预警
    'low_stock_warn' => '0',
];