<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_room_items')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_room_items', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('room_id')->comment('房间ID');
            $table->unsignedBigInteger('item_id')->comment('物品ID');
            $table->unsignedInteger('quantity')->default(1)->comment('房间内该物品数量');
            $table->timestamp('assigned_at')->nullable()->comment('最近一次配置/调入时间');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedBigInteger('create_by')->default(0)->comment('创建人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['room_id', 'item_id'], 'uk_room_item');
            $table->index('item_id', 'idx_room_item_item');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_room_items` COMMENT '宿舍房间物品配置表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_room_items');
    }
};