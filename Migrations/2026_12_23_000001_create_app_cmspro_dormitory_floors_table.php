<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_floors')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_floors', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('building', 100)->default('主楼')->comment('楼栋名称');
            $table->string('name', 50)->comment('楼层名称，如 1F、2F');
            $table->integer('floor_no')->default(1)->comment('楼层序号（用于排序与展示）');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->integer('sort')->default(0)->comment('排序值（越小越靠前）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-启用 0-停用');
            $table->unsignedBigInteger('create_by')->default(0)->comment('创建人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('building', 'idx_floor_building');
            $table->index('status', 'idx_floor_status');
            $table->index('sort', 'idx_floor_sort');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_floors` COMMENT '宿舍楼层表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_floors');
    }
};