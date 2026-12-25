<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\Item;
use App\Apps\CmsproDormitory\Models\ItemCategory;
use App\Apps\CmsproDormitory\Models\ItemMovement;
use App\Apps\CmsproDormitory\Models\RoomItem;
use App\Apps\CmsproDormitory\Services\ItemService;
use App\Apps\CmsproDormitory\Services\RoomService;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;

/**
 * 后台接口测试：物品分类 / 物品档案 / 出入库 / 调拨 / 房间处理 / 盘点 / 流水
 */
class ItemMovementTest extends DormitoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAdmin();
    }

    public function test_item_category_and_item_crud(): void
    {
        // 分类
        $cat = $this->postJson('/admin/cmspro/dormitory/api/item-categories', [
            'name' => '电器',
            'sort' => 1,
            'status' => 1,
        ]);
        $cat->assertOk()->assertJsonPath('code', 0);
        $categoryId = (int) $cat->json('data.id');

        $this->postJson('/admin/cmspro/dormitory/api/item-categories', ['name' => ''])->assertStatus(422);

        // 新增物品（初始库存 2 自动生成入库流水）
        $res = $this->postJson('/admin/cmspro/dormitory/api/items', [
            'category_id' => $categoryId,
            'name' => '空调',
            'code' => 'AC-001',
            'spec' => '格力 1.5P',
            'unit' => '台',
            'price' => 2600,
            'stock_qty' => 2,
            'status' => 1,
        ]);
        $res->assertOk()->assertJsonPath('code', 0);
        $itemId = (int) $res->json('data.id');
        $this->assertSame(2, (int) $res->json('data.stock_qty'));

        $this->assertDatabaseHas('app_cmspro_dormitory_item_movements', [
            'item_id' => $itemId,
            'type' => ItemMovement::TYPE_IN,
            'quantity' => 2,
            'before_stock' => 0,
            'after_stock' => 2,
        ]);

        // 资产编号唯一
        $this->postJson('/admin/cmspro/dormitory/api/items', [
            'name' => '空调2',
            'code' => 'AC-001',
        ])->assertStatus(422);

        // 列表按分类与关键字筛选
        $list = $this->getJson('/admin/cmspro/dormitory/api/items?category_id=' . $categoryId . '&keyword=空调');
        $list->assertOk()->assertJsonPath('count', 1);
        $this->assertSame('电器', $list->json('data.0.category.name'));

        // 编辑
        $this->putJson('/admin/cmspro/dormitory/api/items/' . $itemId, [
            'category_id' => $categoryId,
            'name' => '变频空调',
            'code' => 'AC-001',
            'unit' => '台',
            'price' => 2800,
            'status' => 1,
        ])->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('变频空调', Item::find($itemId)->name);

        // 仓库有库存时不可删除
        $this->deleteJson('/admin/cmspro/dormitory/api/items/' . $itemId)->assertStatus(422);

        // 盘点清零后可删除
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $itemId . '/adjust', ['quantity' => -2])
            ->assertOk()->assertJsonPath('data.stock_qty', 0);
        $this->deleteJson('/admin/cmspro/dormitory/api/items/' . $itemId)->assertOk()->assertJsonPath('code', 0);
        $this->assertNull(Item::find($itemId));
    }

    public function test_stock_in_assign_room_action_adjust_and_movements(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '501');
        $item = $this->makeItem('遥控器', 0);

        // 入库 +5
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/stock-in', [
            'quantity' => 5,
            'remark' => '首次采购入库',
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.stock_qty', 5);

        // 调入房间 2 台
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/assign', [
            'room_id' => $room->id,
            'quantity' => 2,
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.stock_qty', 3);

        $roomItem = RoomItem::where('room_id', $room->id)->where('item_id', $item->id)->first();
        $this->assertNotNull($roomItem);
        $this->assertSame(2, (int) $roomItem->quantity);

        // 库存不足时拒绝调拨
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/assign', [
            'room_id' => $room->id,
            'quantity' => 99,
        ])->assertStatus(422);
        $this->assertSame(3, (int) Item::find($item->id)->stock_qty);

        // 退回仓库 1 台：房间 -1，仓库 +1
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/room-action', [
            'room_id' => $room->id,
            'quantity' => 1,
            'type' => ItemMovement::TYPE_RETURN,
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.stock_qty', 4);
        $this->assertSame(1, (int) RoomItem::where('room_id', $room->id)->where('item_id', $item->id)->value('quantity'));

        // 报废剩余 1 台：房间清空，仓库不变
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/room-action', [
            'room_id' => $room->id,
            'quantity' => 1,
            'type' => ItemMovement::TYPE_SCRAP,
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.stock_qty', 4);
        $this->assertNull(RoomItem::where('room_id', $room->id)->where('item_id', $item->id)->first());

        // 房间已无该物品，再次处理被拒
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/room-action', [
            'room_id' => $room->id,
            'quantity' => 1,
            'type' => ItemMovement::TYPE_LOST,
        ])->assertStatus(422);

        // 盘点调整 -4 → 0；减到负数被拒
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/adjust', ['quantity' => -4])
            ->assertOk()->assertJsonPath('data.stock_qty', 0);
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/adjust', ['quantity' => -1])
            ->assertStatus(422);

        // 流水完整：in / assign / return / scrap / adjust
        $movements = $this->getJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/movements');
        $movements->assertOk()->assertJsonPath('code', 0);
        $types = array_column($movements->json('data'), 'type');
        $this->assertSame(
            [ItemMovement::TYPE_ADJUST, ItemMovement::TYPE_SCRAP, ItemMovement::TYPE_RETURN, ItemMovement::TYPE_ASSIGN, ItemMovement::TYPE_IN],
            $types
        );

        // 全局流水查询（只读）
        $all = $this->getJson('/admin/cmspro/dormitory/api/movements?item_id=' . $item->id);
        $all->assertOk()->assertJsonPath('code', 0)->assertJsonPath('count', 5);
    }

    public function test_item_delete_is_blocked_when_still_assigned_to_room(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '502');
        $item = $this->makeItem('冰箱', 2);

        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/assign', [
            'room_id' => $room->id,
            'quantity' => 2,
        ])->assertOk()->assertJsonPath('data.stock_qty', 0);

        // 仓库无库存但房间仍在用 → 拒绝删除
        $this->deleteJson('/admin/cmspro/dormitory/api/items/' . $item->id)->assertStatus(422);
        $this->assertNotNull(Item::find($item->id));

        // 全部退回后可删除
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/room-action', [
            'room_id' => $room->id,
            'quantity' => 2,
            'type' => ItemMovement::TYPE_RETURN,
        ])->assertOk();
        $this->postJson('/admin/cmspro/dormitory/api/items/' . $item->id . '/adjust', ['quantity' => -2])->assertOk();
        $this->deleteJson('/admin/cmspro/dormitory/api/items/' . $item->id)->assertOk()->assertJsonPath('code', 0);
    }

    public function test_disabled_item_cannot_be_assigned_to_room(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '503');
        $item = $this->makeItem('旧空调', 1, ['status' => Item::STATUS_DISABLED]);

        try {
            app(ItemService::class)->assign((int) $item->id, (int) $room->id, 1, '停用物品测试');
            $this->fail('停用物品不应允许调入房间');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('已停用', $e->getMessage());
        }

        $this->assertSame(1, (int) Item::find($item->id)->stock_qty);
        $this->assertDatabaseMissing('app_cmspro_dormitory_room_items', ['room_id' => $room->id, 'item_id' => $item->id]);
    }

    public function test_sync_room_items_rolls_back_when_a_later_item_fails(): void
    {
        $floor = $this->makeFloor();
        $type = $this->makeRoomType();
        $room = $this->makeRoom((int) $floor->id, (int) $type->id, '504');
        $kept = $this->makeItem('洗衣机', 1);
        $disabled = $this->makeItem('停用冰箱', 1, ['status' => Item::STATUS_DISABLED]);

        $service = app(RoomService::class);
        // 先把洗衣机配置进房间（仓库库存 1 → 0）
        $service->syncRoomItems((int) $room->id, [(int) $kept->id]);
        $this->assertSame(0, (int) Item::find($kept->id)->stock_qty);
        $this->assertDatabaseHas('app_cmspro_dormitory_room_items', ['room_id' => $room->id, 'item_id' => $kept->id]);

        $movementCount = \App\Apps\CmsproDormitory\Models\ItemMovement::where('item_id', $kept->id)->count();

        // 取消勾选洗衣机（应先退回仓库）同时勾选停用冰箱（后续校验失败）→ 全部回滚
        try {
            $service->syncRoomItems((int) $room->id, [(int) $disabled->id]);
            $this->fail('停用物品不应允许配置到房间');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('已停用', $e->getMessage());
        }

        $this->assertSame(0, (int) Item::find($kept->id)->stock_qty);
        $this->assertDatabaseHas('app_cmspro_dormitory_room_items', [
            'room_id' => $room->id,
            'item_id' => $kept->id,
        ]);
        $this->assertDatabaseMissing('app_cmspro_dormitory_room_items', [
            'room_id' => $room->id,
            'item_id' => $disabled->id,
        ]);
        $this->assertSame($movementCount, \App\Apps\CmsproDormitory\Models\ItemMovement::where('item_id', $kept->id)->count());
    }
}