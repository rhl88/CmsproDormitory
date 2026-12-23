<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\Resident;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;

/**
 * H5 移动端测试：页面入口与「登录 → 现场新增人员 → 办理入住 → 查询记录 → 退宿」闭环
 */
class H5Test extends DormitoryTestCase
{
    public function test_h5_page_is_public_and_renders_mobile_app(): void
    {
        $res = $this->get('/h5/dormitory');

        $res->assertOk();
        $res->assertSee('宿舍管理 · 移动端', false);
        $res->assertSee('办理入住', false);
        $res->assertSee('入住记录', false);
        $res->assertSee('费用记录', false);
        $res->assertSee('/api/dormitory', false);
        // 移动端视口与底部导航
        $res->assertSee('name="viewport"', false);
        $res->assertSee('id="tabbar"', false);
    }

    public function test_h5_quick_resident_and_checkin_checkout_flow(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType(['name' => '单人间', 'capacity' => 1, 'default_rent' => 800, 'default_deposit' => 800]);
        $room = $this->makeRoom($floor->id, $type->id, 'A201', ['capacity' => 1, 'rent' => 800, 'deposit' => 800]);
        $headers = $this->apiHeaders();

        // 未登录不可新增人员
        $this->postJson('/api/dormitory/residents', ['name' => '游客'])->assertStatus(401);

        // 1. H5 现场快速新增人员
        $create = $this->withHeaders($headers)->postJson('/api/dormitory/residents', [
            'name' => '李小红',
            'gender' => Resident::GENDER_FEMALE,
            'phone' => '13912345678',
        ]);
        $create->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.name', '李小红');
        $residentId = (int) $create->json('data.id');
        $this->assertGreaterThan(0, $residentId);
        $this->assertDatabaseHas('app_cmspro_dormitory_residents', [
            'id' => $residentId,
            'name' => '李小红',
            'gender' => Resident::GENDER_FEMALE,
        ]);

        // 2. H5 人员选择器：仅返回未在住的正常人员
        $list = $this->withHeaders($headers)->getJson('/api/dormitory/residents?keyword=' . urlencode('李小红') . '&status=1&in_room=0');
        $list->assertOk()->assertJsonPath('code', 0);
        $this->assertCount(1, $list->json('data.items'));
        $this->assertSame($residentId, $list->json('data.items.0.id'));
        $this->assertSame(0, $list->json('data.items.0.in_room'));

        // 3. 办理入住（房型单人间、女性）
        $checkin = $this->withHeaders($headers)->postJson('/api/dormitory/checkins', [
            'resident_id' => $residentId,
            'room_id' => $room->id,
            'bed_no' => '1号床',
            'checkin_date' => '2026-12-20',
            'expected_checkout_date' => '2027-03-20',
            'rent' => 800,
            'deposit' => 800,
            'deposit_status' => Checkin::DEPOSIT_PAID,
            'remark' => 'H5 登记',
        ]);
        $checkin->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.resident_id', $residentId);
        $checkinId = (int) $checkin->json('data.id');
        $this->assertDatabaseHas('app_cmspro_dormitory_checkins', [
            'id' => $checkinId,
            'status' => Checkin::STATUS_LIVING,
        ]);

        // 工作人员在住后不再出现在未在住筛选里
        $list2 = $this->withHeaders($headers)->getJson('/api/dormitory/residents?status=1&in_room=0');
        $list2->assertOk();
        $this->assertNotContains($residentId, array_column($list2->json('data.items') ?? [], 'id'));

        // 4. 概览与房间详情反映在住
        $overview = $this->withHeaders($headers)->getJson('/api/dormitory/overview');
        $overview->assertOk()
            ->assertJsonPath('data.residents.living', 1)
            ->assertJsonPath('data.rooms.occupied', 1);

        $detail = $this->withHeaders($headers)->getJson('/api/dormitory/rooms/' . $room->id);
        $detail->assertOk()
            ->assertJsonPath('data.active_checkins.0.resident.name', '李小红')
            ->assertJsonPath('data.active_checkins.0.bed_no', '1号床');

        // 5. 入住记录可查询
        $records = $this->withHeaders($headers)->getJson('/api/dormitory/checkins?status=1&keyword=' . urlencode('李小红'));
        $records->assertOk();
        $this->assertSame(1, $records->json('data.total'));
        $this->assertSame($checkinId, $records->json('data.items.0.id'));

        // 6. H5 办理退宿
        $this->withHeaders($headers)->postJson('/api/dormitory/checkins/' . $checkinId . '/checkout', [
            'checkout_date' => '2026-12-22',
            'deposit_status' => Checkin::DEPOSIT_REFUNDED,
            'remark' => 'H5 退宿',
        ])->assertOk()->assertJsonPath('code', 0);

        $after = $this->withHeaders($headers)->getJson('/api/dormitory/overview');
        $after->assertOk()->assertJsonPath('data.residents.living', 0);
        $this->assertDatabaseHas('app_cmspro_dormitory_checkins', [
            'id' => $checkinId,
            'status' => Checkin::STATUS_CHECKED_OUT,
        ]);
    }

    public function test_h5_quick_create_resident_validation(): void
    {
        $headers = $this->apiHeaders();

        $this->withHeaders($headers)->postJson('/api/dormitory/residents', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 40201)
            ->assertJsonStructure(['data' => ['name']]);

        $this->withHeaders($headers)->postJson('/api/dormitory/residents', [
            'name' => '错误性别',
            'gender' => 9,
        ])->assertStatus(422)->assertJsonPath('code', 40201);
    }

    public function test_h5_fee_pay_and_room_records_flow(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom($floor->id, $type->id, 'B301');
        $resident = $this->makeResident('王五');
        $this->makeCheckin($resident->id, $room->id);
        $headers = $this->apiHeaders();

        // 创建费用 → 标记已缴 → 查询
        $fee = $this->withHeaders($headers)->postJson('/api/dormitory/fees', [
            'resident_id' => $resident->id,
            'room_id' => $room->id,
            'type' => 2,
            'amount' => 600,
            'period' => '2026-12',
            'due_date' => '2026-12-10',
        ]);
        $fee->assertOk()->assertJsonPath('code', 0);
        $feeId = (int) $fee->json('data.id');

        $this->withHeaders($headers)->postJson('/api/dormitory/fees/' . $feeId . '/status', [
            'status' => 1,
            'paid_date' => '2026-12-22',
        ])->assertOk()->assertJsonPath('code', 0);

        $this->withHeaders($headers)->getJson('/api/dormitory/fees?status=1&keyword=' . urlencode('王五'))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $feeId);

        // 房间列表与详情记录可查
        $this->withHeaders($headers)->getJson('/api/dormitory/rooms?keyword=' . urlencode('B301'))
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $detail = $this->withHeaders($headers)->getJson('/api/dormitory/rooms/' . $room->id);
        $detail->assertOk()->assertJsonPath('data.active_checkins.0.resident.name', '王五');
    }
}