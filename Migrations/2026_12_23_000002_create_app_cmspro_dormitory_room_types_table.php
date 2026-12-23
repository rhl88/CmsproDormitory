<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_room_types')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_room_types', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('房型名称，如单人间、双人间、四人间（可自定义）');
            $table->unsignedInteger('capacity')->default(1)->comment('可住人数');
            $table->decimal('default_rent', 10, 2)->default(0)->comment('默认月租（元）');
            $table->decimal('default_deposit', 10, 2)->default(0)->comment('默认押金（元）');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->integer('sort')->default(0)->comment('排序值（越小越靠前）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-启用 0-停用');
            $table->unsignedBigInteger('create_by')->default(0)->comment('创建人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('status', 'idx_room_type_status');
            $table->index('sort', 'idx_room_type_sort');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_room_types` COMMENT '宿舍房型表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_room_types');
    }
};