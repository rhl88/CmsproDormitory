<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\Floor;
use App\Apps\CmsproDormitory\Models\Resident;
use App\Apps\CmsproDormitory\Models\Room;
use App\Apps\CmsproDormitory\Models\RoomType;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;

/**
 * 后台接口测试：楼层 / 房型 / 房间 / 人员资料
 */
class FloorRoomResidentTest extends DormitoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAdmin();
    }

    public function test_floor_crud_flow(): void
    {
        // 楼栋需先在楼栋管理中建档，楼层表单只能选择已有楼栋
        $this->postJson('/admin/cmspro/dormitory/api/buildings', ['name' => 'A栋'])->assertOk()->assertJsonPath('code', 0);
        $this->postJson('/admin/cmspro/dormitory/api/buildings', ['name' => 'B栋'])->assertOk()->assertJsonPath('code', 0);

        // 新增
        $res = $this->postJson('/admin/cmspro/dormitory/api/floors', [
            'name' => '一楼',
            'building' => 'A栋',
            'floor_no' => 1,
            'sort' => 1,
            'status' => 1,
        ]);
        $res->assertOk()->assertJsonPath('code', 0);
        $floorId = (int) $res->json('data.id');
        $this->assertGreaterThan(0, $floorId);

        // 必填校验
        $this->postJson('/admin/cmspro/dormitory/api/floors', ['name' => ''])->assertStatus(422);

        // 列表
        $list = $this->getJson('/admin/cmspro/dormitory/api/floors?keyword=一楼');
        $list->assertOk()->assertJsonPath('code', 0)->assertJsonPath('count', 1);
        $this->assertSame('一楼', $list->json('data.0.name'));

        // 详情
        $this->getJson('/admin/cmspro/dormitory/api/floors/' . $floorId)
            ->assertOk()->assertJsonPath('data.name', '一楼');

        // 编辑
        $this->putJson('/admin/cmspro/dormitory/api/floors/' . $floorId, [
            'name' => '一楼（修改）',
            'building' => 'B栋',
            'floor_no' => 2,
            'status' => 0,
        ])->assertOk()->assertJsonPath('code', 0);

        $floor = Floor::findOrFail($floorId);
        $this->assertSame('一楼（修改）', $floor->name);
        $this->assertSame('B栋', $floor->building);
        $this->assertSame(0, $floor->status);

        // 删除
        $this->deleteJson('/admin/cmspro/dormitory/api/floors/' . $floorId)
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertNull(Floor::find($floorId));

        // 操作日志已记录
        $this->assertDatabaseHas('app_cmspro_dormitory_change_logs', [
            'module' => 'floor',
            'action' => 'delete',
            'target_id' => $floorId,
        ]);
    }

    public function test_floor_delete_is_blocked_when_room_exists(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '101');

        $res = $this->deleteJson('/admin/cmspro/dormitory/api/floors/' . $floor->id);
        $res->assertStatus(422)->assertJsonPath('code', 40001);
        $this->assertNotNull(Floor::find($floor->id));

        // 批量删除时跳过被占用的楼层
        $res = $this->postJson('/admin/cmspro/dormitory/api/floors/batch-delete', ['ids' => [$floor->id]]);
        $res->assertOk()->assertJsonPath('code', 0);
        $this->assertNotNull(Floor::find($floor->id));

        // 先删房间再删楼层成功
        $this->deleteJson('/admin/cmspro/dormitory/api/rooms/' . $room->id)->assertOk();
        $this->deleteJson('/admin/cmspro/dormitory/api/floors/' . $floor->id)->assertOk()->assertJsonPath('code', 0);
    }

    public function test_room_type_custom_capacity_and_options(): void
    {
        $res = $this->postJson('/admin/cmspro/dormitory/api/room-types', [
            'name' => '四人间',
            'capacity' => 4,
            'default_rent' => 400,
            'default_deposit' => 500,
            'status' => 1,
        ]);
        $res->assertOk()->assertJsonPath('code', 0);
        $typeId = (int) $res->json('data.id');

        $this->postJson('/admin/cmspro/dormitory/api/room-types', ['name' => '四人间', 'capacity' => 4])
            ->assertStatus(422);

        $options = $this->getJson('/admin/cmspro/dormitory/api/room-types/options');
        $options->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('四人间', $options->json('data.0.label'));
        $this->assertSame(4, $options->json('data.0.capacity'));

        // 编辑
        $this->putJson('/admin/cmspro/dormitory/api/room-types/' . $typeId, [
            'name' => '六人间',
            'capacity' => 6,
            'default_rent' => 300,
            'default_deposit' => 300,
            'status' => 1,
        ])->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('六人间', RoomType::find($typeId)->name);
    }

    public function test_room_crud_and_detail_with_residents_and_items(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();

        // 新增
        $res = $this->postJson('/admin/cmspro/dormitory/api/rooms', [
            'floor_id' => $floor->id,
            'room_type_id' => $type->id,
            'room_no' => '101',
            'capacity' => 2,
            'gender' => Room::GENDER_ANY,
            'rent' => 600,
            'deposit' => 800,
            'status' => Room::STATUS_FREE,
        ]);
        $res->assertOk()->assertJsonPath('code', 0);
        $roomId = (int) $res->json('data.id');

        // 同楼层房间号唯一
        $this->postJson('/admin/cmspro/dormitory/api/rooms', [
            'floor_id' => $floor->id,
            'room_type_id' => $type->id,
            'room_no' => '101',
        ])->assertStatus(422);

        // 必填校验
        $this->postJson('/admin/cmspro/dormitory/api/rooms', ['room_no' => ''])->assertStatus(422);

        // 列表筛选
        $list = $this->getJson('/admin/cmspro/dormitory/api/rooms?floor_id=' . $floor->id . '&keyword=101');
        $list->assertOk()->assertJsonPath('count', 1);
        $this->assertSame('101', $list->json('data.0.room_no'));
        $this->assertSame('双人间', $list->json('data.0.room_type.name'));

        // 编辑
        $this->putJson('/admin/cmspro/dormitory/api/rooms/' . $roomId, [
            'room_no' => '101',
            'name' => '向阳间',
            'capacity' => 3,
            'rent' => 700,
            'status' => Room::STATUS_FREE,
        ])->assertOk()->assertJsonPath('code', 0);

        // 入住一人 + 调入物品
        $resident = $this->makeResident('李四');
        $this->makeCheckin((int) $resident->id, $roomId);

        $item = $this->makeItem('空调', 3);
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/assign', [
            'room_id' => $roomId,
            'quantity' => 1,
        ])->assertOk()->assertJsonPath('code', 0);

        // 房间详情：包含在住人员（含联系方式）与房间物品
        $detail = $this->getJson('/admin/cmspro/dormitory/api/rooms/' . $roomId);
        $detail->assertOk()->assertJsonPath('code', 0);
        $this->assertCount(1, $detail->json('data.active_checkins'));
        $this->assertSame('李四', $detail->json('data.active_checkins.0.resident.name'));
        $this->assertSame('13800000000', $detail->json('data.active_checkins.0.resident.phone'));
        $this->assertCount(1, $detail->json('data.room_items'));
        $this->assertSame('空调', $detail->json('data.room_items.0.item.name'));
        $this->assertSame(1, $detail->json('data.room_items.0.quantity'));

        // 存在入住记录时不可删除
        $this->deleteJson('/admin/cmspro/dormitory/api/rooms/' . $roomId)->assertStatus(422);
    }

    public function test_resident_crud_and_living_filter(): void
    {
        $res = $this->postJson('/admin/cmspro/dormitory/api/residents', [
            'name' => '王五',
            'gender' => Resident::GENDER_MALE,
            'phone' => '13900000001',
            'id_card' => '440101199001010011',
            'org' => '生产部',
            'emergency_contact' => '王父',
            'emergency_phone' => '13900000002',
            'status' => 1,
        ]);
        $res->assertOk()->assertJsonPath('code', 0);
        $residentId = (int) $res->json('data.id');

        $this->postJson('/admin/cmspro/dormitory/api/residents', ['name' => ''])->assertStatus(422);

        // 未入住
        $list = $this->getJson('/admin/cmspro/dormitory/api/residents?in_room=0');
        $list->assertOk()->assertJsonPath('count', 1);
        $this->assertSame(0, $list->json('data.0.in_room'));

        // 办理入住后在住筛选命中
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '102');
        $this->makeCheckin($residentId, (int) $room->id);

        $living = $this->getJson('/admin/cmspro/dormitory/api/residents?in_room=1&keyword=王五');
        $living->assertOk()->assertJsonPath('count', 1);
        $this->assertSame(1, $living->json('data.0.in_room'));
        $this->assertStringContainsString('102', (string) $living->json('data.0.room_name'));

        // 有入住记录不可删除
        $this->deleteJson('/admin/cmspro/dormitory/api/residents/' . $residentId)->assertStatus(422);

        // 编辑
        $this->putJson('/admin/cmspro/dormitory/api/residents/' . $residentId, [
            'name' => '王五（改）',
            'gender' => Resident::GENDER_MALE,
            'phone' => '13900000009',
            'status' => 1,
        ])->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('13900000009', Resident::find($residentId)->phone);
    }
}