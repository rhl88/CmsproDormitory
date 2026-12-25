<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Services\FeeService;
use App\Apps\CmsproDormitory\Services\H5AccessService;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;

/**
 * H5 访问设置与 WebOS 移动端适配测试
 */
class H5AccessAndMobileTest extends DormitoryTestCase
{
    public function test_admin_settings_page_contains_h5_access_tab(): void
    {
        $this->actingAdmin();

        $res = $this->get('/admin/cmspro/dormitory/settings');
        $res->assertOk();
        $res->assertSee('H5设置', false);
        $res->assertSee('h5-preview-link', false);
        $res->assertSee('name="access_mode"', false);
        $res->assertSee('id="access_path"', false);
        $res->assertSee('id="access_domain"', false);
    }

    public function test_h5_access_settings_default_and_save_normalization(): void
    {
        $this->actingAdmin();

        $defaults = $this->getJson('/admin/cmspro/dormitory/api/settings');
        $defaults->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.access_mode', 'path')
            ->assertJsonPath('data.access_path', 'h5/dormitory')
            ->assertJsonPath('data.access_domain', '');

        $payload = [
            'per_page' => 20,
            'token_expire_hours' => 168,
            'auto_room_status' => 1,
            'low_stock_warn' => 0,
            'access_mode' => 'path',
            'access_path' => ' https://example.com/custom/dorm/?from=settings ',
            'access_domain' => '',
        ];
        $this->putJson('/admin/cmspro/dormitory/api/settings', $payload)
            ->assertOk()
            ->assertJsonPath('code', 0);
        $this->getJson('/admin/cmspro/dormitory/api/settings')
            ->assertOk()
            ->assertJsonPath('data.access_mode', 'path')
            ->assertJsonPath('data.access_path', 'custom/dorm');

        // 域名绑定与多域名规范化
        $payload['access_mode'] = 'domain';
        $payload['access_domain'] = 'https://H5.Example.com/path，demo.example.com, H5.Example.com';
        $this->putJson('/admin/cmspro/dormitory/api/settings', $payload)
            ->assertOk()
            ->assertJsonPath('code', 0);
        $this->getJson('/admin/cmspro/dormitory/api/settings')
            ->assertOk()
            ->assertJsonPath('data.access_mode', 'domain')
            ->assertJsonPath('data.access_domain', 'h5.example.com,demo.example.com');
    }

    public function test_h5_access_settings_validation(): void
    {
        $this->actingAdmin();

        $base = [
            'per_page' => 20,
            'token_expire_hours' => 168,
            'auto_room_status' => 1,
            'low_stock_warn' => 0,
        ];

        $this->putJson('/admin/cmspro/dormitory/api/settings', array_merge($base, [
            'access_mode' => 'domain',
            'access_path' => 'h5/dormitory',
            'access_domain' => '',
        ]))->assertStatus(422)->assertJsonPath('message', '域名绑定模式下请填写绑定域名');

        $this->putJson('/admin/cmspro/dormitory/api/settings', array_merge($base, [
            'access_mode' => 'path',
            'access_path' => 'admin/dormitory',
            'access_domain' => '',
        ]))->assertStatus(422)->assertJsonPath('message', '访问路径不能以 admin 或 api 开头');

        $this->putJson('/admin/cmspro/dormitory/api/settings', array_merge($base, [
            'access_mode' => 'path',
            'access_path' => '',
            'access_domain' => '',
        ]))->assertStatus(422)->assertJsonPath('message', '路径访问模式下请填写访问路径');
    }

    public function test_h5_access_service_normalizes_path_domain_and_preview_url(): void
    {
        $service = app(H5AccessService::class);

        $this->assertSame('h5/dormitory', $service->normalizePath('/h5//dormitory/'));
        $this->assertSame('custom/dorm', $service->normalizePath('https://example.com/custom/dorm?x=1'));
        $this->assertSame('h5.example.com,demo.example.com', $service->normalizeDomain('https://H5.Example.com/a，demo.example.com'));
        $this->assertSame('h5/dormitory', $service->accessPath());
        $this->assertSame('path', $service->accessMode());
        $this->assertSame('http://localhost/h5/dormitory', $service->previewUrl('http://localhost'));
    }

    public function test_manifest_declares_h5_settings_and_webos_mobile_support(): void
    {
        $manifest = json_decode((string) file_get_contents(base_path('app/Apps/CmsproDormitory/manifest.json')), true);

        $this->assertIsArray($manifest);
        $this->assertTrue($manifest['mobile']['support'] ?? false);
        $this->assertSame('/admin/cmspro/dormitory/mobile', $manifest['mobile']['entry'] ?? '');
        $this->assertSame('wm', $manifest['mobile']['ui'] ?? '');

        $groups = array_column($manifest['config_groups'] ?? [], null, 'name');
        $this->assertArrayHasKey('h5_settings', $groups);
        $items = array_column($groups['h5_settings']['items'] ?? [], 'value', 'name');
        $this->assertSame('path', $items['access_mode'] ?? null);
        $this->assertSame('h5/dormitory', $items['access_path'] ?? null);
        $this->assertSame('', $items['access_domain'] ?? null);
    }

    public function test_webos_mobile_page_renders_wm_navbar_and_reuses_admin_api(): void
    {
        $this->actingAdmin();

        $res = $this->get('/admin/cmspro/dormitory/mobile');
        $res->assertOk();
        $res->assertSee('class="wm-page"', false);
        $res->assertSee('class="wm-navbar"', false);
        $res->assertSee('webos-mobile.js', false);
        $res->assertSee('body class="webos-mobile"', false);
        $res->assertSee("base = '/admin/cmspro/dormitory/api'", false);
        $res->assertSee('WEBOS_MOBILE = true', false);
        $res->assertSee('id="tabbar"', false);
        $res->assertSee('/admin/cmspro/dormitory/checkins', false);
    }

    public function test_webos_mobile_requires_checkin_or_manage_permission(): void
    {
        $admin = $this->createAdminWithPermissions(['cmspro.dormitory.room.view']);
        $this->actingAs($admin, 'admin');
        $this->get('/admin/cmspro/dormitory/mobile')->assertStatus(403);
        $this->getJson('/admin/cmspro/dormitory/api/overview')->assertStatus(403);
    }

    public function test_webos_mobile_overview_and_fee_status_endpoint(): void
    {
        $admin = $this->actingAdmin();
        $floor = $this->makeFloor();
        $type = $this->makeRoomType(['name' => '单人间', 'capacity' => 1, 'default_rent' => 500, 'default_deposit' => 500]);
        $room = $this->makeRoom($floor->id, $type->id, 'C101', ['capacity' => 1, 'rent' => 500, 'deposit' => 500]);
        $resident = $this->makeResident('赵六');
        $checkin = $this->makeCheckin($resident->id, $room->id, [
            'rent' => 500,
            'deposit' => 500,
            'deposit_status' => Checkin::DEPOSIT_UNPAID,
        ]);

        $this->getJson('/admin/cmspro/dormitory/api/overview')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.residents.living', 1)
            ->assertJsonPath('data.rooms.occupied', 1);

        // 后台房间列表保持 Layui 表格结构，移动端在 api() 内统一转换为 items/total
        $rooms = $this->getJson('/admin/cmspro/dormitory/api/rooms?per_page=10');
        $rooms->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.room_no', 'C101');

        $fee = app(FeeService::class)->create([
            'checkin_id' => $checkin->id,
            'resident_id' => $resident->id,
            'room_id' => $room->id,
            'type' => 2,
            'amount' => 500,
            'period' => '2026-12',
            'status' => 0,
        ]);

        $this->postJson('/admin/cmspro/dormitory/api/fees/' . $fee->id . '/status', [
            'status' => 1,
            'paid_date' => '2026-12-25',
            'remark' => '移动端收款',
        ])->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', 1);

        $this->assertDatabaseHas('app_cmspro_dormitory_fee_records', [
            'id' => $fee->id,
            'status' => 1,
            'paid_date' => '2026-12-25',
        ]);
    }
}