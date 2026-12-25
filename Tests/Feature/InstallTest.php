<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Install;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 安装 / 升级 / 卸载脚本测试
 */
class InstallTest extends DormitoryTestCase
{
    public function test_install_upgrade_and_uninstall(): void
    {
        $manifest = json_decode((string) file_get_contents(base_path('app/Apps/CmsproDormitory/manifest.json')), true);
        $expectedGroups = count($manifest['config_groups'] ?? []);
        $expectedItems = 0;
        foreach (($manifest['config_groups'] ?? []) as $group) {
            $expectedItems += count($group['items'] ?? []);
        }
        $this->assertSame(7, $expectedItems, 'manifest 应包含 7 个配置项');

        $install = new Install();
        $install->install();

        // 配置组与配置项按 manifest 建好
        $this->assertSame($expectedGroups, ConfigGroup::where('app_id', Install::APP_ID)->count());
        $this->assertSame($expectedItems, ConfigItem::where('code', 'like', 'app_cmspro_dormitory_%')->count());
        $this->assertSame('20', (string) ConfigItem::where('code', 'app_cmspro_dormitory_per_page')->value('value'));
        $this->assertDatabaseHas('migrations', ['migration' => '2026_12_23_000001_create_app_cmspro_dormitory_floors_table']);

        // 修改用户配置后重复安装 / 升级：不覆盖已保存的 value
        ConfigItem::where('code', 'app_cmspro_dormitory_per_page')->update(['value' => '30']);
        $install->install();
        $install->upgrade('1.0.0', '1.0.1');
        $this->assertSame('30', (string) ConfigItem::where('code', 'app_cmspro_dormitory_per_page')->value('value'));
        $this->assertSame($expectedItems, ConfigItem::where('code', 'like', 'app_cmspro_dormitory_%')->count());

        // 卸载：配置清理 + 数据表回滚
        $install->uninstall();
        $this->assertSame(0, ConfigGroup::where('app_id', Install::APP_ID)->count());
        $this->assertSame(0, ConfigItem::where('code', 'like', 'app_cmspro_dormitory_%')->count());
        $this->assertFalse(Schema::hasTable('app_cmspro_dormitory_floors'));
        $this->assertFalse(Schema::hasTable('app_cmspro_dormitory_rooms'));
        $this->assertFalse(Schema::hasTable('app_cmspro_dormitory_api_tokens'));
        $this->assertSame(0, DB::table('migrations')->where('migration', 'like', '2026_12_23_%_app_cmspro_dormitory_%')->count());
    }
}