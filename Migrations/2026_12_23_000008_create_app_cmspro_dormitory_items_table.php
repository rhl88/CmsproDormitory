<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_items')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_items', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('category_id')->default(0)->comment('物品分类ID（0 表示未分类）');
            $table->string('name', 100)->comment('物品名称，如 1.5匹挂机空调');
            $table->string('code', 64)->nullable()->comment('资产编号/物品编码（唯一）');
            $table->string('spec', 100)->nullable()->comment('规格型号');
            $table->string('unit', 20)->default('件')->comment('计量单位，如 台/个/套');
            $table->decimal('price', 10, 2)->default(0)->comment('参考单价（元）');
            $table->integer('stock_qty')->default(0)->comment('仓库库存数量（在库可用数）');
            $table->string('remark', 500)->nullable()->comment('备注');
            $table->integer('sort')->default(0)->comment('排序值（越小越靠前）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-启用 0-停用');
            $table->unsignedBigInteger('create_by')->default(0)->comment('创建人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('code', 'uk_item_code');
            $table->index('category_id', 'idx_item_category');
            $table->index('status', 'idx_item_status');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_items` COMMENT '宿舍物品台账表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_items');
    }
};