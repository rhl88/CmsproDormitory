<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_rooms')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_rooms', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('floor_id')->comment('所属楼层ID');
            $table->unsignedBigInteger('room_type_id')->comment('所属房型ID');
            $table->string('room_no', 50)->comment('房间号，如 101、A203');
            $table->string('name', 100)->nullable()->comment('房间名称（可选，如 阳光单间）');
            $table->unsignedInteger('capacity')->default(1)->comment('可住人数（默认取房型，可单独覆盖）');
            $table->unsignedTinyInteger('gender')->default(0)->comment('性别限制：0-不限 1-男生 2-女生');
            $table->decimal('area', 8, 2)->nullable()->comment('房间面积（平方米）');
            $table->decimal('rent', 10, 2)->default(0)->comment('月租（元）');
            $table->decimal('deposit', 10, 2)->default(0)->comment('押金（元）');
            $table->unsignedTinyInteger('status')->default(0)->comment('房间状态：0-空闲 1-在住 2-维修 3-停用');
            $table->unsignedInteger('occupied')->default(0)->comment('当前在住人数（冗余统计）');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->integer('sort')->default(0)->comment('排序值（越小越靠前）');
            $table->unsignedBigInteger('create_by')->default(0)->comment('创建人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['floor_id', 'room_no'], 'uk_room_floor_no');
            $table->index('room_type_id', 'idx_room_type');
            $table->index('status', 'idx_room_status');
            $table->index('room_no', 'idx_room_no');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_rooms` COMMENT '宿舍房间表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_rooms');
    }
};