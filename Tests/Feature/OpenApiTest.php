<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\FeeRecord;
use App\Apps\CmsproDormitory\Models\Item;
use App\Apps\CmsproDormitory\Models\ItemMovement;
use App\Apps\CmsproDormitory\Models\Room;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;
use App\Models\AdminUser;

/**
 * 开放 API 测试：令牌认证、只读查询与业务写操作
 */
class OpenApiTest extends DormitoryTestCase
{
    public function test_api_requires_valid_bearer_token(): void
    {
        $this->getJson('/api/dormitory/overview')
            ->assertStatus(401)
            ->assertJsonPath('code', 40100);

        $this->withHeaders(['Authorization' => 'Bearer not-a-real-token'])
            ->getJson('/api/dormitory/floors')
            ->assertStatus(401)
            ->assertJsonPath('code', 40100);
    }

    public function test_login_me_logout_flow(): void
    {
        $username = 'api_login_' . uniqid();
        $this->createSuperAdmin($username, 'secret123');

        // 密码错误
        $this->postJson('/api/dormitory/login', [
            'username' => $username,
            'password' => 'wrong-password',
        ])->assertStatus(401)->assertJsonPath('code', 40001);

        // 登录成功
        $login = $this->postJson('/api/dormitory/login', [
            'username' => $username,
            'password' => 'secret123',
            'name' => '测试客户端',
        ]);
        $login->assertOk()->assertJsonPath('code', 0);
        $token = (string) $login->json('data.token');
        $this->assertNotSame('', $token);

        // 令牌只存哈希，库中不出现明文
        $this->assertDatabaseMissing('app_cmspro_dormitory_api_tokens', ['token_hash' => $token]);
        $this->assertDatabaseHas('app_cmspro_dormitory_api_tokens', ['token_hash' => hash('sha256', $token)]);

        $headers = ['Authorization' => 'Bearer ' . $token];

        // me
        $this->withHeaders($headers)->getJson('/api/dormitory/me')
            ->assertOk()->assertJsonPath('code', 0);

        // 注销后令牌失效
        $this->withHeaders($headers)->postJson('/api/dormitory/logout')
            ->assertOk()->assertJsonPath('code', 0);
        $this->withHeaders($headers)->getJson('/api/dormitory/me')
            ->assertStatus(401)->assertJsonPath('code', 40100);
    }

    public function test_login_rejected_when_admin_has_no_dormitory_permission(): void
    {
        $username = 'api_no_perm_' . uniqid();
        AdminUser::create([
            'username' => $username,
            'password' => bcrypt('secret123'),
            'name' => '无权限管理员',
            'status' => 1,
        ]);

        $res = $this->postJson('/api/dormitory/login', [
            'username' => $username,
            'password' => 'secret123',
        ]);
        $res->assertStatus(401)->assertJsonPath('code', 40001);
        $this->assertStringContainsString('无宿舍管理权限', (string) $res->json('message'));
        $this->assertDatabaseMissing('app_cmspro_dormitory_api_tokens', [
            'admin_id' => AdminUser::where('username', $username)->value('id'),
        ]);
    }

    public function test_api_module_permissions_are_enforced(): void
    {
        $admin = $this->createAdminWithPermissions(['cmspro.dormitory.floor.view']);
        $headers = $this->apiHeadersFor($admin->username, 'secret123');
        $this->makeFloor();

        // 拥有 floor.view 的账号可访问楼层与概览（任一查看权限即可）
        $this->withHeaders($headers)->getJson('/api/dormitory/floors')
            ->assertOk()->assertJsonPath('code', 0);
        $this->withHeaders($headers)->getJson('/api/dormitory/overview')
            ->assertOk()->assertJsonPath('code', 0);

        // 未授权的模块与写操作被拒
        $this->withHeaders($headers)->getJson('/api/dormitory/rooms')
            ->assertStatus(403)->assertJsonPath('code', 40101);
        $this->withHeaders($headers)->postJson('/api/dormitory/checkins', [])
            ->assertStatus(403)->assertJsonPath('code', 40101);
        $this->withHeaders($headers)->getJson('/api/dormitory/logs')
            ->assertStatus(403)->assertJsonPath('code', 40101);
        $this->withHeaders($headers)->postJson('/api/dormitory/items/1/stock-in', ['quantity' => 1])
            ->assertStatus(403)->assertJsonPath('code', 40101);

        // 移除全部宿舍权限后，已签发令牌立即失效
        $admin->roles()->detach();
        $this->withHeaders($headers)->getJson('/api/dormitory/floors')
            ->assertStatus(403)->assertJsonPath('code', 40101);
    }

    public function test_overview_and_readonly_queries(): void
    {
        $headers = $this->apiHeaders();

        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '601');
        $resident = $this->makeResident('赵六', ['phone' => '13700000001']);
        $checkin = $this->makeCheckin((int) $resident->id, (int) $room->id);
        $item = $this->makeItem('洗衣机', 5);

        // 概览
        $overview = $this->withHeaders($headers)->getJson('/api/dormitory/overview');
        $overview->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(1, $overview->json('data.floors_count'));
        $this->assertSame(1, $overview->json('data.rooms.total'));
        $this->assertSame(1, $overview->json('data.rooms.occupied'));
        $this->assertSame(1, $overview->json('data.beds.used'));
        $this->assertSame(1, $overview->json('data.residents.living'));
        $this->assertSame(5, $overview->json('data.items.stock_total'));

        // 楼层列表 / 详情
        $floors = $this->withHeaders($headers)->getJson('/api/dormitory/floors');
        $floors->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.total', 1);

        $this->withHeaders($headers)->getJson('/api/dormitory/floors/' . $floor->id)
            ->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.name', '一楼');

        // 房型 / 分类
        $this->withHeaders($headers)->getJson('/api/dormitory/room-types')
            ->assertOk()->assertJsonPath('data.total', 1);
        $this->withHeaders($headers)->getJson('/api/dormitory/item-categories')
            ->assertOk()->assertJsonPath('code', 0);

        // 房间详情：在住人员与联系方式
        $roomDetail = $this->withHeaders($headers)->getJson('/api/dormitory/rooms/' . $room->id);
        $roomDetail->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('赵六', $roomDetail->json('data.active_checkins.0.resident.name'));
        $this->assertSame('13700000001', $roomDetail->json('data.active_checkins.0.resident.phone'));
        $this->assertSame(Room::STATUS_OCCUPIED, (int) $roomDetail->json('data.status'));

        // 人员详情
        $this->withHeaders($headers)->getJson('/api/dormitory/residents/' . $resident->id)
            ->assertOk()->assertJsonPath('data.phone', '13700000001');

        // 入住记录（含退宿字段）
        $checkins = $this->withHeaders($headers)->getJson('/api/dormitory/checkins?status=' . Checkin::STATUS_LIVING);
        $checkins->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.total', 1);

        // 入住记录详情：关联人员、房间、楼层、房型与费用字段
        $checkinDetail = $this->withHeaders($headers)->getJson('/api/dormitory/checkins/' . $checkin->id);
        $checkinDetail->assertOk()->assertJsonPath('code', 0)
            ->assertJsonPath('data.resident.name', '赵六')
            ->assertJsonPath('data.resident.phone', '13700000001')
            ->assertJsonPath('data.room.room_no', '601')
            ->assertJsonPath('data.room.floor.name', '一楼')
            ->assertJsonPath('data.room.room_type.name', '双人间')
            ->assertJsonPath('data.status', Checkin::STATUS_LIVING)
            ->assertJsonPath('data.deposit_status', Checkin::DEPOSIT_PAID);
        $this->assertSame('2026-12-01', substr((string) $checkinDetail->json('data.checkin_date'), 0, 10));
        $this->assertEquals(600, $checkinDetail->json('data.rent'));
        $this->assertEquals(600, $checkinDetail->json('data.deposit'));

        // 物品与流水
        $this->withHeaders($headers)->getJson('/api/dormitory/items')
            ->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.total', 1);
        $this->withHeaders($headers)->getJson('/api/dormitory/items/' . $item->id)
            ->assertOk()->assertJsonPath('data.stock_qty', 5);
        $this->withHeaders($headers)->getJson('/api/dormitory/items/' . $item->id . '/movements')
            ->assertOk()->assertJsonPath('data.total', 1);
        $this->withHeaders($headers)->getJson('/api/dormitory/movements')
            ->assertOk()->assertJsonPath('data.total', 1);

        // 变动日志（只读）
        $logs = $this->withHeaders($headers)->getJson('/api/dormitory/logs');
        $logs->assertOk()->assertJsonPath('code', 0);
        $this->assertGreaterThanOrEqual(1, (int) $logs->json('data.total'));
    }

    public function test_api_checkin_and_item_write_flow(): void
    {
        $headers = $this->apiHeaders();

        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '602');
        $resident = $this->makeResident('钱七');
        $item = $this->makeItem('电视遥控器', 0);

        // 办理入住
        $checkin = $this->withHeaders($headers)->postJson('/api/dormitory/checkins', [
            'resident_id' => $resident->id,
            'room_id' => $room->id,
            'checkin_date' => '2026-12-01',
            'rent' => 600,
            'deposit' => 600,
            'deposit_status' => Checkin::DEPOSIT_UNPAID,
        ]);
        $checkin->assertOk()->assertJsonPath('code', 0);
        $checkinId = (int) $checkin->json('data.id');
        $this->assertSame(Room::STATUS_OCCUPIED, (int) Room::find($room->id)->status);

        // 办理退宿
        $this->withHeaders($headers)->postJson('/api/dormitory/checkins/' . $checkinId . '/checkout', [
            'checkout_date' => '2026-12-15',
            'deposit_status' => Checkin::DEPOSIT_REFUNDED,
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.status', Checkin::STATUS_CHECKED_OUT);
        $this->assertSame(Room::STATUS_FREE, (int) Room::find($room->id)->status);

        // 入库 +5
        $this->withHeaders($headers)->postJson('/api/dormitory/items/' . $item->id . '/stock-in', [
            'quantity' => 5,
            'remark' => 'API 入库',
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.stock_qty', 5);

        // 调拨 2 到房间
        $this->withHeaders($headers)->postJson('/api/dormitory/items/' . $item->id . '/assign', [
            'room_id' => $room->id,
            'quantity' => 2,
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.stock_qty', 3);

        // 退回 1
        $this->withHeaders($headers)->postJson('/api/dormitory/items/' . $item->id . '/room-action', [
            'room_id' => $room->id,
            'quantity' => 1,
            'type' => ItemMovement::TYPE_RETURN,
        ])->assertOk()->assertJsonPath('data.stock_qty', 4);

        // 盘点 -1
        $this->withHeaders($headers)->postJson('/api/dormitory/items/' . $item->id . '/adjust', [
            'quantity' => -1,
            'remark' => '盘亏',
        ])->assertOk()->assertJsonPath('data.stock_qty', 3);

        $this->assertSame(3, (int) Item::find($item->id)->stock_qty);

        // 流水 4 条：in / assign / return / adjust
        $movements = $this->withHeaders($headers)->getJson('/api/dormitory/items/' . $item->id . '/movements');
        $movements->assertOk()->assertJsonPath('data.total', 4);

        // 停用房间不允许配置物品
        app(\App\Apps\CmsproDormitory\Services\RoomService::class)->update((int) $room->id, ['status' => Room::STATUS_DISABLED]);
        $this->withHeaders($headers)->postJson('/api/dormitory/items/' . $item->id . '/assign', [
            'room_id' => $room->id,
            'quantity' => 1,
        ])->assertStatus(422);
    }

    public function test_api_fee_create_and_status_update(): void
    {
        $headers = $this->apiHeaders();

        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '603');
        $resident = $this->makeResident('孙八');
        $checkin = $this->makeCheckin((int) $resident->id, (int) $room->id);

        $create = $this->withHeaders($headers)->postJson('/api/dormitory/fees', [
            'checkin_id' => $checkin->id,
            'type' => FeeRecord::TYPE_RENT,
            'amount' => 600,
            'period' => '2026-12',
        ]);
        $create->assertOk()->assertJsonPath('code', 0);
        $feeId = (int) $create->json('data.id');
        $this->assertSame((int) $resident->id, (int) $create->json('data.resident_id'));

        // 更新收款状态为已收
        $this->withHeaders($headers)->postJson('/api/dormitory/fees/' . $feeId . '/status', [
            'status' => FeeRecord::STATUS_PAID,
            'paid_date' => '2026-12-06',
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.status', FeeRecord::STATUS_PAID);

        $this->assertSame('2026-12-06', FeeRecord::find($feeId)->paid_date->toDateString());

        // 查询列表与详情
        $this->withHeaders($headers)->getJson('/api/dormitory/fees?status=' . FeeRecord::STATUS_PAID)
            ->assertOk()->assertJsonPath('data.total', 1);
        $this->withHeaders($headers)->getJson('/api/dormitory/fees/' . $feeId)
            ->assertOk()->assertJsonPath('data.amount', '600.00');

        // 非法状态
        $this->withHeaders($headers)->postJson('/api/dormitory/fees/' . $feeId . '/status', ['status' => 9])
            ->assertStatus(422);
    }
}