<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_api_tokens')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_api_tokens', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('admin_id')->comment('绑定的管理员ID');
            $table->string('name', 50)->default('开放接口')->comment('令牌名称/使用设备');
            $table->string('token_hash', 64)->comment('令牌 SHA256 哈希值');
            $table->timestamp('expires_at')->nullable()->comment('过期时间（NULL 表示永不过期）');
            $table->timestamp('last_used_at')->nullable()->comment('最近使用时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-有效 0-禁用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('token_hash', 'uk_token_hash');
            $table->index('admin_id', 'idx_token_admin');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_api_tokens` COMMENT '宿舍管理开放 API 令牌表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_api_tokens');
    }
};