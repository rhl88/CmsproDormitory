<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_dormitory_buildings')) {
            return;
        }

        Schema::create('app_cmspro_dormitory_buildings', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('楼栋名称');
            $table->integer('sort')->default(0)->comment('排序值（越小越靠前）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-启用 0-停用');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedBigInteger('create_by')->default(0)->comment('创建人管理员ID');
            $table->unsignedBigInteger('update_by')->nullable()->comment('最后修改人管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('name', 'uk_building_name');
            $table->index('status', 'idx_building_status');
            $table->index('sort', 'idx_building_sort');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_dormitory_buildings` COMMENT '宿舍楼栋表'");
        }

        // 初始化楼栋数据：沿用已有楼层的楼栋名称；没有任何楼层时写入默认楼栋「主楼」
        $names = [];
        if (Schema::hasTable('app_cmspro_dormitory_floors')) {
            $names = DB::table('app_cmspro_dormitory_floors')
                ->select('building')
                ->distinct()
                ->whereNotNull('building')
                ->where('building', '<>', '')
                ->orderBy('building', 'asc')
                ->pluck('building')
                ->all();
        }

        if (empty($names)) {
            $names = ['主楼'];
        }

        $now = date('Y-m-d H:i:s');
        $rows = [];
        foreach (array_values($names) as $index => $name) {
            $rows[] = [
                'name' => (string) $name,
                'sort' => $index,
                'status' => 1,
                'remark' => null,
                'create_by' => 0,
                'update_by' => null,
                'create_time' => $now,
                'update_time' => $now,
            ];
        }

        DB::table('app_cmspro_dormitory_buildings')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_dormitory_buildings');
    }
};