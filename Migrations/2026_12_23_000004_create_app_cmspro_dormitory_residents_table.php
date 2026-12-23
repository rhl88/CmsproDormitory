<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_residents')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_residents', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('姓名');
            $table->unsignedTinyInteger('gender')->default(0)->comment('性别：0-未知 1-男 2-女');
            $table->string('phone', 30)->nullable()->comment('手机号码（联系方式）');
            $table->string('id_card', 30)->nullable()->comment('证件号码（身份证）');
            $table->string('org', 100)->nullable()->comment('工作单位/部门/学校');
            $table->string('emergency_contact', 50)->nullable()->comment('紧急联系人');
            $table->string('emergency_phone', 30)->nullable()->comment('紧急联系电话');
            $table->string('remark', 500)->nullable()->comment('备注');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-正常 0-停用');
            $table->unsignedBigInteger('create_by')->default(0)->comment('创建人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('name', 'idx_resident_name');
            $table->index('phone', 'idx_resident_phone');
            $table->index('status', 'idx_resident_status');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_residents` COMMENT '宿舍入住人员资料表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_residents');
    }
};