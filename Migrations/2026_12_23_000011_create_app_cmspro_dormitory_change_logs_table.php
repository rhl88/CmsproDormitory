<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_change_logs')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_change_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('module', 30)->comment('所属模块：floor/roomtype/room/resident/checkin/fee/item/itemcategory');
            $table->string('action', 30)->comment('动作：create/update/delete/checkin/checkout/stock_in/assign/return/repair/scrap/lost/adjust');
            $table->unsignedBigInteger('target_id')->default(0)->comment('目标记录ID');
            $table->string('summary', 255)->default('')->comment('变动摘要');
            $table->unsignedBigInteger('operator_id')->default(0)->comment('操作人管理员ID');
            $table->string('operator_name', 50)->nullable()->comment('操作人名称');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('module', 'idx_log_module');
            $table->index('action', 'idx_log_action');
            $table->index('create_time', 'idx_log_time');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_change_logs` COMMENT '宿舍管理变动日志表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_change_logs');
    }
};