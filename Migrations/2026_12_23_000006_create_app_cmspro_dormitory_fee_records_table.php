<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_fee_records')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_fee_records', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('checkin_id')->default(0)->comment('关联入住记录ID（0 表示未关联）');
            $table->unsignedBigInteger('resident_id')->default(0)->comment('入住人员ID（冗余，便于查询）');
            $table->unsignedBigInteger('room_id')->default(0)->comment('房间ID（冗余，便于查询）');
            $table->unsignedTinyInteger('type')->default(2)->comment('费用类型：1-押金 2-租金 3-水电 4-其他');
            $table->decimal('amount', 10, 2)->default(0)->comment('金额（元）');
            $table->string('period', 20)->nullable()->comment('费用期间，如 2026-12');
            $table->date('due_date')->nullable()->comment('应缴日期');
            $table->date('paid_date')->nullable()->comment('实际缴纳/退还日期');
            $table->unsignedTinyInteger('status')->default(0)->comment('缴费状态：0-未缴 1-已缴 2-已退');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedBigInteger('create_by')->default(0)->comment('创建人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('checkin_id', 'idx_fee_checkin');
            $table->index('resident_id', 'idx_fee_resident');
            $table->index('room_id', 'idx_fee_room');
            $table->index('status', 'idx_fee_status');
            $table->index('type', 'idx_fee_type');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_fee_records` COMMENT '宿舍费用记录表（押金/租金等）'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_fee_records');
    }
};