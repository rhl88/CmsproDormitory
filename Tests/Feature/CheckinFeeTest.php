<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\FeeRecord;
use App\Apps\CmsproDormitory\Models\Room;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;

/**
 * 后台接口测试：入住 / 退宿（房态联动）与押金租金费用记录
 */
class CheckinFeeTest extends DormitoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAdmin();
    }

    public function test_checkin_and_checkout_flow_updates_room_occupancy(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType(['capacity' => 1]);
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '201', ['capacity' => 1]);
        $residentA = $this->makeResident('张三');
        $residentB = $this->makeResident('李四');

        // 办理入住
        $res = $this->postJson('/admin/cmspro/dormitory/api/checkins', [
            'resident_id' => $residentA->id,
            'room_id' => $room->id,
            'checkin_date' => '2026-12-01',
            'rent' => 600,
            'deposit' => 800,
            'deposit_status' => Checkin::DEPOSIT_PAID,
        ]);
        $res->assertOk()->assertJsonPath('code', 0);
        $checkinId = (int) $res->json('data.id');

        $room->refresh();
        $this->assertSame(1, (int) $room->occupied);
        $this->assertSame(Room::STATUS_OCCUPIED, (int) $room->status);

        // 房间已满员，拒绝第二人入住
        $this->postJson('/admin/cmspro/dormitory/api/checkins', [
            'resident_id' => $residentB->id,
            'room_id' => $room->id,
            'checkin_date' => '2026-12-02',
        ])->assertStatus(422);

        // 同一人不可重复入住
        $this->postJson('/admin/cmspro/dormitory/api/checkins', [
            'resident_id' => $residentA->id,
            'room_id' => $room->id,
            'checkin_date' => '2026-12-02',
        ])->assertStatus(422);

        // 在住列表可查
        $living = $this->getJson('/admin/cmspro/dormitory/api/checkins?status=' . Checkin::STATUS_LIVING . '&room_id=' . $room->id);
        $living->assertOk()->assertJsonPath('count', 1);
        $this->assertSame('张三', $living->json('data.0.resident.name'));

        // 办理退宿
        $out = $this->postJson('/admin/cmspro/dormitory/api/checkins/' . $checkinId . '/checkout', [
            'checkout_date' => '2026-12-20',
            'deposit_status' => Checkin::DEPOSIT_REFUNDED,
            'remark' => '正常退宿',
        ]);
        $out->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(Checkin::STATUS_CHECKED_OUT, (int) $out->json('data.status'));
        $this->assertSame('2026-12-20', substr((string) $out->json('data.checkout_date'), 0, 10));
        $this->assertSame(Checkin::DEPOSIT_REFUNDED, (int) $out->json('data.deposit_status'));

        $room->refresh();
        $this->assertSame(0, (int) $room->occupied);
        $this->assertSame(Room::STATUS_FREE, (int) $room->status);

        // 重复退宿被拒
        $this->postJson('/admin/cmspro/dormitory/api/checkins/' . $checkinId . '/checkout', [])
            ->assertStatus(422);

        // 退宿后房间可再次入住
        $this->postJson('/admin/cmspro/dormitory/api/checkins', [
            'resident_id' => $residentB->id,
            'room_id' => $room->id,
            'checkin_date' => '2026-12-21',
        ])->assertOk()->assertJsonPath('code', 0);

        // 变动日志包含入住与退宿
        $this->assertDatabaseHas('app_cmspro_dormitory_change_logs', ['module' => 'checkin', 'action' => 'checkin']);
        $this->assertDatabaseHas('app_cmspro_dormitory_change_logs', ['module' => 'checkin', 'action' => 'checkout']);
    }

    public function test_checkin_rejects_repair_room_and_gender_mismatch(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $repairRoom = app(\App\Apps\CmsproDormitory\Services\RoomService::class)->create([
            'floor_id' => $floor->id,
            'room_type_id' => $type->id,
            'room_no' => '301',
            'capacity' => 2,
            'status' => Room::STATUS_REPAIR,
        ]);
        $femaleRoom = $this->makeRoom((int) $floor->id, (int) $type->id, '302', ['gender' => Room::GENDER_FEMALE]);
        $male = $this->makeResident('男住户', ['gender' => 1]);

        $this->postJson('/admin/cmspro/dormitory/api/checkins', [
            'resident_id' => $male->id,
            'room_id' => $repairRoom->id,
            'checkin_date' => '2026-12-01',
        ])->assertStatus(422);

        $this->postJson('/admin/cmspro/dormitory/api/checkins', [
            'resident_id' => $male->id,
            'room_id' => $femaleRoom->id,
            'checkin_date' => '2026-12-01',
        ])->assertStatus(422);
    }

    public function test_fee_record_crud_and_status_update(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '401');
        $resident = $this->makeResident('王五');
        $checkin = $this->makeCheckin((int) $resident->id, (int) $room->id);

        // 新增费用（只传入住记录，人员与房间自动补全）
        $res = $this->postJson('/admin/cmspro/dormitory/api/fees', [
            'checkin_id' => $checkin->id,
            'type' => FeeRecord::TYPE_RENT,
            'amount' => 600,
            'period' => '2026-12',
            'due_date' => '2026-12-10',
        ]);
        $res->assertOk()->assertJsonPath('code', 0);
        $feeId = (int) $res->json('data.id');
        $this->assertSame((int) $resident->id, (int) $res->json('data.resident_id'));
        $this->assertSame((int) $room->id, (int) $res->json('data.room_id'));
        $this->assertSame(FeeRecord::STATUS_UNPAID, (int) $res->json('data.status'));

        // 非法金额
        $this->postJson('/admin/cmspro/dormitory/api/fees', [
            'resident_id' => $resident->id,
            'type' => FeeRecord::TYPE_RENT,
            'amount' => -1,
        ])->assertStatus(422);

        // 编辑为已收
        $this->putJson('/admin/cmspro/dormitory/api/fees/' . $feeId, [
            'checkin_id' => $checkin->id,
            'type' => FeeRecord::TYPE_RENT,
            'amount' => 650,
            'period' => '2026-12',
            'status' => FeeRecord::STATUS_PAID,
            'paid_date' => '2026-12-05',
        ])->assertOk()->assertJsonPath('code', 0);

        $fee = FeeRecord::findOrFail($feeId);
        $this->assertSame(650.0, (float) $fee->amount);
        $this->assertSame(FeeRecord::STATUS_PAID, (int) $fee->status);
        $this->assertSame('2026-12-05', $fee->paid_date->toDateString());

        // 列表按人员与状态筛选
        $list = $this->getJson('/admin/cmspro/dormitory/api/fees?resident_id=' . $resident->id . '&status=' . FeeRecord::STATUS_PAID);
        $list->assertOk()->assertJsonPath('count', 1);
        $this->assertSame('王五', $list->json('data.0.resident.name'));

        // 删除
        $this->deleteJson('/admin/cmspro/dormitory/api/fees/' . $feeId)->assertOk()->assertJsonPath('code', 0);
        $this->assertNull(FeeRecord::find($feeId));
    }

    public function test_admin_checkin_detail_contains_relations_and_fee_fields(): void
    {
        $floor = $this->makeFloor(['name' => '二楼']);
        $type = $this->makeRoomType(['name' => '四人间', 'capacity' => 4]);
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '405', ['capacity' => 4]);
        $resident = $this->makeResident('孙八', ['phone' => '13900000008']);
        $checkin = $this->makeCheckin((int) $resident->id, (int) $room->id, [
            'rent' => 880,
            'deposit' => 1000,
            'deposit_status' => Checkin::DEPOSIT_UNPAID,
        ]);

        $res = $this->getJson('/admin/cmspro/dormitory/api/checkins/' . $checkin->id);
        $res->assertOk()->assertJsonPath('code', 0)
            ->assertJsonPath('data.resident.name', '孙八')
            ->assertJsonPath('data.resident.phone', '13900000008')
            ->assertJsonPath('data.room.room_no', '405')
            ->assertJsonPath('data.room.floor.name', '二楼')
            ->assertJsonPath('data.room.room_type.name', '四人间')
            ->assertJsonPath('data.status', Checkin::STATUS_LIVING)
            ->assertJsonPath('data.deposit_status', Checkin::DEPOSIT_UNPAID);
        $this->assertSame('2026-12-01', substr((string) $res->json('data.checkin_date'), 0, 10));
        $this->assertEquals(880, $res->json('data.rent'));
        $this->assertEquals(1000, $res->json('data.deposit'));
    }
}