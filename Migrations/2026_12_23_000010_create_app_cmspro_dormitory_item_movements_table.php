<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_item_movements')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_item_movements', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('item_id')->comment('物品ID');
            $table->unsignedBigInteger('room_id')->default(0)->comment('关联房间ID（0 表示仓库操作）');
            $table->string('type', 20)->comment('变动类型：in-入库 assign-调入房间 return-退回仓库 repair-报修 scrap-报废 lost-丢失 adjust-盘点调整');
            $table->unsignedInteger('quantity')->default(1)->comment('变动数量');
            $table->integer('before_stock')->default(0)->comment('变动前仓库库存');
            $table->integer('after_stock')->default(0)->comment('变动后仓库库存');
            $table->unsignedBigInteger('operator_id')->default(0)->comment('操作人管理员ID');
            $table->string('operator_name', 50)->nullable()->comment('操作人名称');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('item_id', 'idx_movement_item');
            $table->index('room_id', 'idx_movement_room');
            $table->index('type', 'idx_movement_type');
            $table->index('create_time', 'idx_movement_time');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_item_movements` COMMENT '宿舍物品出入库/调拨流水表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_item_movements');
    }
};