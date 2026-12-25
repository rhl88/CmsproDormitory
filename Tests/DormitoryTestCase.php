<?php

namespace App\Apps\CmsproDormitory\Tests;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\Floor;
use App\Apps\CmsproDormitory\Models\Item;
use App\Apps\CmsproDormitory\Models\ItemCategory;
use App\Apps\CmsproDormitory\Models\Resident;
use App\Apps\CmsproDormitory\Models\Room;
use App\Apps\CmsproDormitory\Models\RoomType;
use App\Apps\CmsproDormitory\Services\CheckinService;
use App\Apps\CmsproDormitory\Services\ItemService;
use App\Apps\CmsproDormitory\Services\RoomService;
use App\Enums\Status;
use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * 宿舍管理应用 · 测试基类
 *
 * - 直接 require 应用迁移文件建表（与 Install::runMigrations 一致，SQLite 兼容）
 * - 手动注册 ServiceProvider 以加载路由、视图命名空间与 helpers
 * - 提供业务种子方法，测试通过 Service 层走真实业务校验
 */
abstract class DormitoryTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createAppTables();
        $this->registerAppProvider();
    }

    protected function tearDown(): void
    {
        // 清理应用配置缓存，避免用例间串扰
        foreach (['per_page', 'token_expire_hours', 'auto_room_status', 'low_stock_warn', 'access_mode', 'access_path', 'access_domain'] as $key) {
            Cache::forget('cmspro_dormitory:config:' . $key);
        }

        parent::tearDown();
    }

    /**
     * 执行应用迁移建表
     */
    protected function createAppTables(): void
    {
        $files = glob(base_path('app/Apps/CmsproDormitory/Migrations/*.php')) ?: [];
        sort($files);

        foreach ($files as $file) {
            $migration = require $file;
            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
            }
        }
    }

    /**
     * 手动注册应用 ServiceProvider
     */
    protected function registerAppProvider(): void
    {
        $provider = $this->app->register(\App\Apps\CmsproDormitory\ServiceProvider::class);
        if ($provider && method_exists($provider, 'boot')) {
            $this->app->call([$provider, 'boot']);
        }

        $this->app->make('router')->getRoutes()->refreshNameLookups();
    }

    /**
     * 构造并登录一个超管管理员（super_admin 放行全部权限）
     */
    protected function actingAdmin(bool $login = true): AdminUser
    {
        $admin = $this->createSuperAdmin('dorm_admin_' . uniqid(), '123456');

        if ($login) {
            $this->actingAs($admin, 'admin');
        }

        return $admin;
    }

    /**
     * 创建并绑定 super_admin 角色的管理员
     */
    protected function createSuperAdmin(string $username, string $password = '123456'): AdminUser
    {
        $admin = AdminUser::create([
            'username' => $username,
            'password' => bcrypt($password),
            'name' => '宿舍测试管理员',
            'status' => 1,
        ]);

        $role = AdminRole::firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => '超级管理员',
                'description' => '系统内置超级管理员',
                'parent_id' => 0,
                'sort' => 0,
                'status' => Status::ENABLED,
            ]
        );
        $admin->roles()->attach($role->id);

        return $admin;
    }

    /**
     * 创建仅拥有指定宿舍权限点的管理员（用于权限拦截用例）
     *
     * @param array<int,string> $permissionCodes
     */
    protected function createAdminWithPermissions(array $permissionCodes, string $username = '', string $password = 'secret123'): AdminUser
    {
        $username = $username ?: 'perm_admin_' . uniqid();

        $admin = AdminUser::create([
            'username' => $username,
            'password' => bcrypt($password),
            'name' => '权限测试管理员',
            'status' => 1,
        ]);

        $role = AdminRole::create([
            'name' => '宿舍权限角色' . uniqid(),
            'code' => 'dorm_role_' . uniqid(),
            'description' => '测试角色',
            'parent_id' => 0,
            'sort' => 0,
            'status' => Status::ENABLED,
        ]);

        $permissionIds = [];
        foreach ($permissionCodes as $code) {
            $permission = AdminPermission::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $code,
                    'module' => 'cmspro.dormitory',
                    'app_id' => 'cmspro.dormitory',
                    'status' => Status::ENABLED,
                ]
            );
            $permissionIds[] = $permission->id;
        }

        if (! empty($permissionIds)) {
            $role->permissions()->attach($permissionIds);
        }
        $admin->roles()->attach($role->id);

        return $admin;
    }

    /**
     * 使用后台账号密码登录开放 API 并返回 Bearer 头
     *
     * @return array<string,string>
     */
    protected function apiHeadersFor(string $username, string $password = 'secret123'): array
    {
        $res = $this->postJson('/api/dormitory/login', [
            'username' => $username,
            'password' => $password,
        ]);
        $token = (string) $res->json('data.token');

        return ['Authorization' => 'Bearer ' . $token];
    }

    protected function makeFloor(array $attrs = []): Floor
    {
        return Floor::create(array_merge([
            'building' => 'A栋',
            'name' => '一楼',
            'floor_no' => 1,
            'sort' => 0,
            'status' => Floor::STATUS_ENABLED,
        ], $attrs));
    }

    protected function makeRoomType(array $attrs = []): RoomType
    {
        return RoomType::create(array_merge([
            'name' => '双人间',
            'capacity' => 2,
            'default_rent' => 600,
            'default_deposit' => 600,
            'sort' => 0,
            'status' => RoomType::STATUS_ENABLED,
        ], $attrs));
    }

    protected function makeRoom(int $floorId, int $roomTypeId, string $roomNo = '101', array $attrs = []): Room
    {
        return app(RoomService::class)->create(array_merge([
            'floor_id' => $floorId,
            'room_type_id' => $roomTypeId,
            'room_no' => $roomNo,
            'capacity' => 2,
            'rent' => 600,
            'deposit' => 600,
        ], $attrs));
    }

    protected function makeResident(string $name = '张三', array $attrs = []): Resident
    {
        return Resident::create(array_merge([
            'name' => $name,
            'gender' => Resident::GENDER_MALE,
            'phone' => '13800000000',
            'status' => Resident::STATUS_NORMAL,
        ], $attrs));
    }

    protected function makeCategory(string $name = '电器'): ItemCategory
    {
        return ItemCategory::create([
            'name' => $name,
            'sort' => 0,
            'status' => ItemCategory::STATUS_ENABLED,
        ]);
    }

    protected function makeItem(string $name = '空调', int $stock = 0, array $attrs = []): Item
    {
        return app(ItemService::class)->create(array_merge([
            'name' => $name,
            'unit' => '台',
            'stock_qty' => $stock,
        ], $attrs));
    }

    protected function makeCheckin(int $residentId, int $roomId, array $attrs = []): Checkin
    {
        return app(CheckinService::class)->create(array_merge([
            'resident_id' => $residentId,
            'room_id' => $roomId,
            'checkin_date' => '2026-12-01',
            'rent' => 600,
            'deposit' => 600,
            'deposit_status' => Checkin::DEPOSIT_PAID,
        ], $attrs));
    }

    /**
     * 通过开放 API 登录并返回 Bearer 头
     *
     * @return array<string,string>
     */
    protected function apiHeaders(): array
    {
        $username = 'api_admin_' . uniqid();
        $this->createSuperAdmin($username, 'secret123');

        return $this->apiHeadersFor($username, 'secret123');
    }
}