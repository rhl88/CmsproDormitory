<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 为房间物品配置、物品出入库流水、变动日志补充基础字段（status / update_time）
 *
 * 幂等：字段已存在则跳过，已安装环境可通过升级执行本迁移补齐字段。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_room_items')
            && ! Schema::hasColumn('app_cmspro_dormitory_room_items', 'status')) {
            Schema::table('app_cmspro_dormitory_room_items', function (Blueprint $table) {
                $table->tinyInteger('status')->default(1)->comment('状态：1启用 0停用');
            });
        }

        if (Schema::hasTable('app_cmspro_dormitory_item_movements')
            && ! Schema::hasColumn('app_cmspro_dormitory_item_movements', 'status')) {
            Schema::table('app_cmspro_dormitory_item_movements', function (Blueprint $table) {
                $table->tinyInteger('status')->default(1)->comment('状态：1正常 0作废');
            });
        }

        if (Schema::hasTable('app_cmspro_dormitory_item_movements')
            && ! Schema::hasColumn('app_cmspro_dormitory_item_movements', 'update_time')) {
            Schema::table('app_cmspro_dormitory_item_movements', function (Blueprint $table) {
                $table->timestamp('update_time')->nullable()->comment('更新时间');
            });
        }

        if (Schema::hasTable('app_cmspro_dormitory_change_logs')
            && ! Schema::hasColumn('app_cmspro_dormitory_change_logs', 'status')) {
            Schema::table('app_cmspro_dormitory_change_logs', function (Blueprint $table) {
                $table->tinyInteger('status')->default(1)->comment('状态：1正常 0隐藏');
            });
        }

        if (Schema::hasTable('app_cmspro_dormitory_change_logs')
            && ! Schema::hasColumn('app_cmspro_dormitory_change_logs', 'update_time')) {
            Schema::table('app_cmspro_dormitory_change_logs', function (Blueprint $table) {
                $table->timestamp('update_time')->nullable()->comment('更新时间');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_room_items')
            && Schema::hasColumn('app_cmspro_dormitory_room_items', 'status')) {
            Schema::table('app_cmspro_dormitory_room_items', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasTable('app_cmspro_dormitory_item_movements')
            && Schema::hasColumn('app_cmspro_dormitory_item_movements', 'update_time')) {
            Schema::table('app_cmspro_dormitory_item_movements', function (Blueprint $table) {
                $table->dropColumn('update_time');
            });
        }

        if (Schema::hasTable('app_cmspro_dormitory_item_movements')
            && Schema::hasColumn('app_cmspro_dormitory_item_movements', 'status')) {
            Schema::table('app_cmspro_dormitory_item_movements', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasTable('app_cmspro_dormitory_change_logs')
            && Schema::hasColumn('app_cmspro_dormitory_change_logs', 'update_time')) {
            Schema::table('app_cmspro_dormitory_change_logs', function (Blueprint $table) {
                $table->dropColumn('update_time');
            });
        }

        if (Schema::hasTable('app_cmspro_dormitory_change_logs')
            && Schema::hasColumn('app_cmspro_dormitory_change_logs', 'status')) {
            Schema::table('app_cmspro_dormitory_change_logs', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};