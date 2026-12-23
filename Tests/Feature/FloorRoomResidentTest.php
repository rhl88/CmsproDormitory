<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\Floor;
use App\Apps\CmsproDormitory\Models\Item;
use App\Apps\CmsproDormitory\Models\ItemMovement;
use App\Apps\CmsproDormitory\Models\Resident;
use App\Apps\CmsproDormitory\Models\Room;
use App\Apps\CmsproDormitory\Models\RoomItem;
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

    public function test_room_form_syncs_checked_items_with_stock(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $ac = $this->makeItem('空调', 3);
        $fridge = $this->makeItem('冰箱', 1);
        $empty = $this->makeItem('洗衣机', 0);

        // 房间表单物品勾选列表（房间权限接口，带分类与规格）
        $opt = $this->getJson('/admin/cmspro/dormitory/api/rooms/item-options')->assertOk()->assertJsonPath('code', 0);
        $acOpt = collect($opt->json('data'))->firstWhere('id', $ac->id);
        $this->assertNotNull($acOpt);
        $this->assertSame('空调', $acOpt['name']);
        $this->assertSame(3, $acOpt['stock_qty']);
        $this->assertArrayHasKey('category_name', $acOpt);
        $this->assertArrayHasKey('spec', $acOpt);

        // 新增房间并勾选空调、冰箱：仓库库存扣减、房间物品各 1、写入调拨流水
        $create = $this->postJson('/admin/cmspro/dormitory/api/rooms', [
            'floor_id' => $floor->id,
            'room_type_id' => $type->id,
            'room_no' => 'R301',
            'capacity' => 2,
            'item_ids' => [$ac->id, $fridge->id],
            'sync_items' => 1,
        ])->assertOk()->assertJsonPath('code', 0);
        $roomId = (int) $create->json('data.id');

        $this->assertDatabaseHas('app_cmspro_dormitory_room_items', ['room_id' => $roomId, 'item_id' => $ac->id, 'quantity' => 1]);
        $this->assertDatabaseHas('app_cmspro_dormitory_room_items', ['room_id' => $roomId, 'item_id' => $fridge->id, 'quantity' => 1]);
        $this->assertSame(2, (int) $ac->fresh()->stock_qty);
        $this->assertSame(0, (int) $fridge->fresh()->stock_qty);
        $this->assertSame(2, ItemMovement::where('room_id', $roomId)->where('type', ItemMovement::TYPE_ASSIGN)->count());

        $detail = $this->getJson('/admin/cmspro/dormitory/api/rooms/' . $roomId)->assertOk();
        $this->assertCount(2, $detail->json('data.room_items'));

        // 普通编辑房间（不传 sync_items）不改动已配置物品
        $this->putJson('/admin/cmspro/dormitory/api/rooms/' . $roomId, [
            'room_no' => 'R301',
            'name' => '向阳间',
        ])->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(2, RoomItem::where('room_id', $roomId)->count());

        // 取消勾选空调、保留冰箱：空调全部退回仓库并回补库存与流水
        $this->putJson('/admin/cmspro/dormitory/api/rooms/' . $roomId, [
            'room_no' => 'R301',
            'sync_items' => 1,
            'item_ids' => [$fridge->id],
        ])->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_room_items', ['room_id' => $roomId, 'item_id' => $ac->id]);
        $this->assertSame(1, RoomItem::where('room_id', $roomId)->count());
        $this->assertSame(3, (int) $ac->fresh()->stock_qty);
        $this->assertSame(1, ItemMovement::where('item_id', $ac->id)->where('room_id', $roomId)->where('type', ItemMovement::TYPE_RETURN)->count());

        // 全部取消勾选：房间物品清空，冰箱退回仓库
        $this->putJson('/admin/cmspro/dormitory/api/rooms/' . $roomId, [
            'room_no' => 'R301',
            'sync_items' => 1,
            'item_ids' => [],
        ])->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(0, RoomItem::where('room_id', $roomId)->count());
        $this->assertSame(1, (int) $fridge->fresh()->stock_qty);

        // 仓库无库存的物品不可勾选：返回 422 且房间新增整体回滚（不落库、不扣已勾选物品库存）
        $beforeRooms = Room::count();
        $this->postJson('/admin/cmspro/dormitory/api/rooms', [
            'floor_id' => $floor->id,
            'room_type_id' => $type->id,
            'room_no' => 'R302',
            'sync_items' => 1,
            'item_ids' => [$empty->id],
        ])->assertStatus(422)->assertJsonPath('code', 40001);
        $this->assertSame($beforeRooms, Room::count());

        // 勾选不存在的物品：422 且回滚
        $this->postJson('/admin/cmspro/dormitory/api/rooms', [
            'floor_id' => $floor->id,
            'room_type_id' => $type->id,
            'room_no' => 'R303',
            'sync_items' => 1,
            'item_ids' => [999999],
        ])->assertStatus(422);
        $this->assertSame($beforeRooms, Room::count());

        // 已停用物品不可新配置到房间，且不出现在物品勾选列表
        $disabled = $this->makeItem('旧式门锁', 2, ['status' => Item::STATUS_DISABLED]);
        $opt2 = $this->getJson('/admin/cmspro/dormitory/api/rooms/item-options')->assertOk();
        $this->assertNull(collect($opt2->json('data'))->firstWhere('id', $disabled->id));
        $this->postJson('/admin/cmspro/dormitory/api/rooms', [
            'floor_id' => $floor->id,
            'room_type_id' => $type->id,
            'room_no' => 'R304',
            'sync_items' => 1,
            'item_ids' => [$disabled->id],
        ])->assertStatus(422);
        $this->assertSame($beforeRooms, Room::count());
    }
}