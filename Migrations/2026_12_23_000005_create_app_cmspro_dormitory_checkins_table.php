<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_checkins')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_checkins', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('resident_id')->comment('入住人员ID');
            $table->unsignedBigInteger('room_id')->comment('入住房间ID');
            $table->string('bed_no', 20)->nullable()->comment('床位号，如 1号床');
            $table->date('checkin_date')->comment('入住日期');
            $table->date('expected_checkout_date')->nullable()->comment('预计退宿日期');
            $table->date('checkout_date')->nullable()->comment('实际退宿日期');
            $table->unsignedTinyInteger('status')->default(1)->comment('入住状态：1-在住 2-已退宿');
            $table->decimal('rent', 10, 2)->default(0)->comment('月租（元）');
            $table->decimal('deposit', 10, 2)->default(0)->comment('押金（元）');
            $table->unsignedTinyInteger('deposit_status')->default(0)->comment('押金状态：0-未收 1-已收 2-已退');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedBigInteger('create_by')->default(0)->comment('办理人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('resident_id', 'idx_checkin_resident');
            $table->index('room_id', 'idx_checkin_room');
            $table->index('status', 'idx_checkin_status');
            $table->index('checkin_date', 'idx_checkin_date');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_checkins` COMMENT '宿舍入住登记表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_checkins');
    }
};