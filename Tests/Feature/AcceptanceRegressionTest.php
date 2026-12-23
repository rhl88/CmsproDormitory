<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\ChangeLog;
use App\Apps\CmsproDormitory\Models\ItemMovement;
use App\Apps\CmsproDormitory\Models\RoomItem;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;

/**
 * 验收修复回归测试
 *
 * 覆盖验收报告中的强制修复项：
 * - F61/F62：开放 API 强制 JSON（非 JSON Accept 的普通 POST 校验失败返回 422 JSON）
 * - F52：写接口四类验证用例（历史报错 payload、逐必填置空、合法空值走默认、更新必填传空原记录不变）
 * - F65：后台选项/详情接口派生字段断言、剩余写接口（更新/删除/批量删除）真实调用
 * - F18：三张表补充的基础字段（status / update_time）存在且默认值正确
 */
class AcceptanceRegressionTest extends DormitoryTestCase
{
    private const ADMIN_API = '/admin/cmspro/dormitory/api';

    private const OPEN_API = '/api/dormitory';

    /**
     * 通过后台写接口构造一套完整关联数据
     *
     * @return array<string,int>
     */
    private function seedAll(): array
    {
        $this->actingAdmin();

        // 楼栋先建档（楼层表单/接口只能选择楼栋管理中已有楼栋）
        $this->postJson(self::ADMIN_API . '/buildings', ['name' => 'A栋'])->assertOk()->assertJsonPath('code', 0);

        $floorId = (int) $this->postJson(self::ADMIN_API . '/floors', [
            'building' => 'A栋', 'name' => '一楼', 'floor_no' => 1, 'sort' => 0, 'status' => 1,
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        $roomTypeId = (int) $this->postJson(self::ADMIN_API . '/room-types', [
            'name' => '双人间', 'capacity' => 2, 'default_rent' => 600, 'default_deposit' => 600, 'sort' => 0, 'status' => 1,
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        $roomId = (int) $this->postJson(self::ADMIN_API . '/rooms', [
            'floor_id' => $floorId, 'room_type_id' => $roomTypeId, 'room_no' => 'A101',
            'capacity' => 2, 'rent' => 600, 'deposit' => 600, 'gender' => 0, 'status' => 0,
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        $residentId = (int) $this->postJson(self::ADMIN_API . '/residents', [
            'name' => '张伟', 'gender' => 1, 'phone' => '13800000001', 'org' => '后勤部', 'status' => 1,
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        $checkinId = (int) $this->postJson(self::ADMIN_API . '/checkins', [
            'resident_id' => $residentId, 'room_id' => $roomId, 'checkin_date' => '2026-12-01',
            'bed_no' => '1', 'rent' => 600, 'deposit' => 600, 'deposit_status' => 1,
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        $feeId = (int) $this->postJson(self::ADMIN_API . '/fees', [
            'checkin_id' => $checkinId, 'type' => 2, 'amount' => 600, 'period' => '2026-12', 'due_date' => '2026-12-05',
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        $categoryId = (int) $this->postJson(self::ADMIN_API . '/item-categories', [
            'name' => '电器', 'sort' => 1, 'status' => 1,
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        $itemId = (int) $this->postJson(self::ADMIN_API . '/items', [
            'category_id' => $categoryId, 'name' => '空调', 'code' => 'AC-001', 'spec' => '1.5P',
            'unit' => '台', 'price' => 2600, 'stock_qty' => 5, 'status' => 1,
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        return [
            'floor' => $floorId,
            'room_type' => $roomTypeId,
            'room' => $roomId,
            'resident' => $residentId,
            'checkin' => $checkinId,
            'fee' => $feeId,
            'category' => $categoryId,
            'item' => $itemId,
        ];
    }

    /**
     * 断言响应为 422 JSON 且包含 errors 字段
     */
    private function assertValidationFailed(TestResponse $res, string $label): void
    {
        $this->assertSame(422, $res->getStatusCode(), $label . ' 期望 422，实际 ' . $res->getStatusCode());
        $this->assertStringContainsString('application/json', (string) $res->headers->get('Content-Type'), $label . ' 应返回 JSON');
        $this->assertIsArray($res->json('data'), $label . ' 缺少 data 校验明细');
        $this->assertSame(40201, $res->json('code'), $label . ' 应返回框架校验错误码 40201');
    }

    // ══════════════════════════════════════════════════════════
    // 一、F61 / F62：开放 API 强制 JSON
    // ══════════════════════════════════════════════════════════

    public function test_open_api_plain_post_validation_returns_json_422(): void
    {
        // 登录接口：普通 POST（无 Accept: application/json），空参数校验失败应为 422 JSON 而非 302 重定向
        $login = $this->post(self::OPEN_API . '/login', []);
        $this->assertValidationFailed($login, '开放 API 登录空参数');
        $this->assertNotEmpty($login->json('data.username'), '登录校验应提示 username 必填');

        $ids = $this->seedAll();
        $headers = $this->apiHeaders();

        // 办理入住：普通 POST 空参数
        $beforeCheckins = DB::table('app_cmspro_dormitory_checkins')->count();
        $plain = $this->withHeaders($headers)->post(self::OPEN_API . '/checkins', []);
        $this->assertValidationFailed($plain, '开放 API 办理入住空参数');
        $this->assertSame($beforeCheckins, DB::table('app_cmspro_dormitory_checkins')->count());
        $this->assertArrayHasKey('resident_id', (array) $plain->json('data'));

        // 费用新增：普通 POST 非法参数
        $beforeFees = DB::table('app_cmspro_dormitory_fee_records')->count();
        $fee = $this->withHeaders($headers)->post(self::OPEN_API . '/fees', ['type' => 9, 'amount' => 10]);
        $this->assertValidationFailed($fee, '开放 API 费用新增非法类型');
        $this->assertSame($beforeFees, DB::table('app_cmspro_dormitory_fee_records')->count());

        // 物品入库：普通 POST 数量非法，库存不变
        $stock = $this->withHeaders($headers)->post(self::OPEN_API . '/items/' . $ids['item'] . '/stock-in', ['quantity' => 0]);
        $this->assertValidationFailed($stock, '开放 API 物品入库数量为 0');
        $this->assertDatabaseHas('app_cmspro_dormitory_items', ['id' => $ids['item'], 'stock_qty' => 5]);
    }

    public function test_open_api_write_validation_contract(): void
    {
        $ids = $this->seedAll();
        $headers = $this->apiHeaders();

        $post = fn (string $path, array $payload) => $this->withHeaders($headers)->postJson(self::OPEN_API . $path, $payload);

        $checkinCount = DB::table('app_cmspro_dormitory_checkins')->count();
        $badCheckin = $post('/checkins', ['resident_id' => 999, 'room_id' => 999, 'checkin_date' => '2026/12/01']);
        $this->assertValidationFailed($badCheckin, 'API 入住日期格式非法');
        $this->assertArrayHasKey('checkin_date', (array) $badCheckin->json('data'));
        $this->assertSame($checkinCount, DB::table('app_cmspro_dormitory_checkins')->count());

        $feeCount = DB::table('app_cmspro_dormitory_fee_records')->count();
        $badFee = $post('/fees', []);
        $this->assertValidationFailed($badFee, 'API 费用缺少必填');
        $this->assertArrayHasKey('type', (array) $badFee->json('data'));
        $this->assertArrayHasKey('amount', (array) $badFee->json('data'));
        $this->assertSame($feeCount, DB::table('app_cmspro_dormitory_fee_records')->count());

        $badStatus = $post('/fees/' . $ids['fee'] . '/status', []);
        $this->assertValidationFailed($badStatus, 'API 费用状态缺少 status');
        $this->assertDatabaseHas('app_cmspro_dormitory_fee_records', ['id' => $ids['fee'], 'status' => 0]);

        $this->assertValidationFailed($post('/items/' . $ids['item'] . '/stock-in', ['quantity' => 0]), 'API 入库数量 0');
        $this->assertValidationFailed(
            $post('/items/' . $ids['item'] . '/assign', ['room_id' => $ids['room'], 'quantity' => '']),
            'API 调拨数量为空'
        );
        $this->assertValidationFailed(
            $post('/items/' . $ids['item'] . '/room-action', ['room_id' => $ids['room'], 'quantity' => 1, 'type' => 'bad']),
            'API 房间处理类型非法'
        );
        $this->assertValidationFailed($post('/items/' . $ids['item'] . '/adjust', ['quantity' => 0]), 'API 盘点数量为 0');
        $this->assertDatabaseHas('app_cmspro_dormitory_items', ['id' => $ids['item'], 'stock_qty' => 5]);

        $badCheckout = $post('/checkins/' . $ids['checkin'] . '/checkout', ['checkout_date' => '2026/12/31']);
        $this->assertValidationFailed($badCheckout, 'API 退宿日期格式非法');
        $this->assertDatabaseHas('app_cmspro_dormitory_checkins', ['id' => $ids['checkin'], 'status' => 1]);
    }

    // ══════════════════════════════════════════════════════════
    // 二、F52：后台写接口验证矩阵
    // ══════════════════════════════════════════════════════════

    public function test_admin_write_validation_matrix_no_persist(): void
    {
        $ids = $this->seedAll();

        // 备用可入住人员与空房间（用于入住必填项逐项置空）
        $spareRoomId = (int) $this->postJson(self::ADMIN_API . '/rooms', [
            'floor_id' => $ids['floor'], 'room_type_id' => $ids['room_type'], 'room_no' => 'A102', 'capacity' => 2,
        ])->assertOk()->json('data.id');
        $spareResidentId = (int) $this->postJson(self::ADMIN_API . '/residents', [
            'name' => '李四', 'gender' => 1,
        ])->assertOk()->json('data.id');

        // 新增类接口：逐必填项置空 + 历史报错/类型错误载荷，全部应 422 且不落库
        $cases = [
            ['/floors', ['name' => ''], 'app_cmspro_dormitory_floors'],
            ['/floors', ['name' => ['非法数组值'], 'building' => 'B栋'], 'app_cmspro_dormitory_floors'],
            ['/floors', ['name' => '测试楼层', 'status' => 99], 'app_cmspro_dormitory_floors'],
            ['/room-types', ['name' => '', 'capacity' => 2], 'app_cmspro_dormitory_room_types'],
            ['/room-types', ['name' => '单人间', 'capacity' => ''], 'app_cmspro_dormitory_room_types'],
            ['/rooms', ['floor_id' => '', 'room_type_id' => $ids['room_type'], 'room_no' => 'B201'], 'app_cmspro_dormitory_rooms'],
            ['/rooms', ['floor_id' => $ids['floor'], 'room_type_id' => '', 'room_no' => 'B201'], 'app_cmspro_dormitory_rooms'],
            ['/rooms', ['floor_id' => $ids['floor'], 'room_type_id' => $ids['room_type'], 'room_no' => ''], 'app_cmspro_dormitory_rooms'],
            ['/residents', ['name' => ''], 'app_cmspro_dormitory_residents'],
            ['/residents', ['name' => '王五', 'gender' => 9], 'app_cmspro_dormitory_residents'],
            ['/checkins', ['resident_id' => '', 'room_id' => $spareRoomId, 'checkin_date' => '2026-12-02'], 'app_cmspro_dormitory_checkins'],
            ['/checkins', ['resident_id' => $spareResidentId, 'room_id' => '', 'checkin_date' => '2026-12-02'], 'app_cmspro_dormitory_checkins'],
            ['/checkins', ['resident_id' => $spareResidentId, 'room_id' => $spareRoomId, 'checkin_date' => ''], 'app_cmspro_dormitory_checkins'],
            ['/checkins', ['resident_id' => $spareResidentId, 'room_id' => $spareRoomId, 'checkin_date' => '2026.12.02'], 'app_cmspro_dormitory_checkins'],
            ['/fees', ['type' => '', 'amount' => 100], 'app_cmspro_dormitory_fee_records'],
            ['/fees', ['type' => 2, 'amount' => ''], 'app_cmspro_dormitory_fee_records'],
            ['/fees', ['type' => 9, 'amount' => 100], 'app_cmspro_dormitory_fee_records'],
            ['/item-categories', ['name' => ''], 'app_cmspro_dormitory_item_categories'],
            ['/items', ['name' => ''], 'app_cmspro_dormitory_items'],
            ['/items', ['name' => '洗衣机', 'price' => 'abc'], 'app_cmspro_dormitory_items'],
        ];

        foreach ($cases as [$path, $payload, $table]) {
            $before = DB::table($table)->count();
            $res = $this->postJson(self::ADMIN_API . $path, $payload);
            $this->assertValidationFailed($res, 'POST ' . $path . ' payload=' . json_encode($payload, JSON_UNESCAPED_UNICODE));
            $this->assertSame($before, DB::table($table)->count(), 'POST ' . $path . ' 校验失败后不应落库');
        }

        // 设置保存：必填置空 / 越界
        $this->putJson(self::ADMIN_API . '/settings', ['token_expire_hours' => 10, 'low_stock_warn' => 5])
            ->assertStatus(422)->assertJsonPath('code', 40201)->assertJsonStructure(['data']);
        $this->putJson(self::ADMIN_API . '/settings', ['per_page' => 0, 'token_expire_hours' => 10, 'low_stock_warn' => 5])
            ->assertStatus(422)->assertJsonPath('code', 40201)->assertJsonStructure(['data']);

        // 物品子操作：必填置空 / 越界，库存保持不变
        $itemUri = self::ADMIN_API . '/items/' . $ids['item'];
        $childCases = [
            [$itemUri . '/stock-in', ['quantity' => ''], 'POST'],
            [$itemUri . '/stock-in', ['quantity' => 0], 'POST'],
            [$itemUri . '/assign', ['room_id' => '', 'quantity' => 1], 'POST'],
            [$itemUri . '/assign', ['room_id' => $ids['room'], 'quantity' => ''], 'POST'],
            [$itemUri . '/room-action', ['room_id' => $ids['room'], 'quantity' => 1, 'type' => ''], 'POST'],
            [$itemUri . '/room-action', ['room_id' => $ids['room'], 'quantity' => 1, 'type' => 'unknown'], 'POST'],
            [$itemUri . '/adjust', ['quantity' => 0], 'POST'],
            [$itemUri . '/adjust', ['quantity' => ''], 'POST'],
            [self::ADMIN_API . '/checkins/' . $ids['checkin'] . '/checkout', ['checkout_date' => '2026/12/31'], 'POST'],
        ];
        foreach ($childCases as [$uri, $payload, $method]) {
            $res = $this->postJson($uri, $payload);
            $this->assertValidationFailed($res, $method . ' ' . $uri . ' payload=' . json_encode($payload, JSON_UNESCAPED_UNICODE));
        }
        $this->assertDatabaseHas('app_cmspro_dormitory_items', ['id' => $ids['item'], 'stock_qty' => 5]);
        $this->assertDatabaseHas('app_cmspro_dormitory_checkins', ['id' => $ids['checkin'], 'status' => 1]);
    }

    public function test_admin_update_validation_keeps_original_record(): void
    {
        $ids = $this->seedAll();

        $cases = [
            ['/floors/' . $ids['floor'], ['name' => ''], 'app_cmspro_dormitory_floors', $ids['floor'], ['name' => '一楼']],
            ['/room-types/' . $ids['room_type'], ['name' => '双人间', 'capacity' => ''], 'app_cmspro_dormitory_room_types', $ids['room_type'], ['capacity' => 2]],
            ['/rooms/' . $ids['room'], ['room_no' => ''], 'app_cmspro_dormitory_rooms', $ids['room'], ['room_no' => 'A101']],
            ['/residents/' . $ids['resident'], ['name' => ''], 'app_cmspro_dormitory_residents', $ids['resident'], ['name' => '张伟']],
            ['/fees/' . $ids['fee'], ['type' => 2, 'amount' => ''], 'app_cmspro_dormitory_fee_records', $ids['fee'], ['amount' => 600]],
            ['/fees/' . $ids['fee'], ['type' => '', 'amount' => 600], 'app_cmspro_dormitory_fee_records', $ids['fee'], ['type' => 2]],
            ['/item-categories/' . $ids['category'], ['name' => ''], 'app_cmspro_dormitory_item_categories', $ids['category'], ['name' => '电器']],
            ['/items/' . $ids['item'], ['name' => ''], 'app_cmspro_dormitory_items', $ids['item'], ['name' => '空调']],
            ['/checkins/' . $ids['checkin'], ['rent' => 'abc'], 'app_cmspro_dormitory_checkins', $ids['checkin'], ['rent' => 600, 'bed_no' => '1']],
        ];

        foreach ($cases as [$path, $payload, $table, $id, $expected]) {
            $res = $this->putJson(self::ADMIN_API . $path, $payload);
            $this->assertValidationFailed($res, 'PUT ' . $path . ' payload=' . json_encode($payload, JSON_UNESCAPED_UNICODE));
            $this->assertDatabaseHas($table, array_merge(['id' => $id], $expected));
        }
    }

    public function test_admin_empty_optional_values_fall_back_to_defaults(): void
    {
        $this->actingAdmin();

        // 楼层：仅传名称，其余走默认（楼栋主楼、楼层号 1、排序 0、启用）
        $floor = $this->postJson(self::ADMIN_API . '/floors', ['name' => '三楼', 'building' => '', 'floor_no' => '', 'sort' => '', 'status' => ''])
            ->assertOk()->assertJsonPath('code', 0);
        $floorId = (int) $floor->json('data.id');
        $this->assertSame('主楼', $floor->json('data.building'));
        $this->assertSame(1, $floor->json('data.floor_no'));
        $this->assertSame(0, $floor->json('data.sort'));
        $this->assertSame(1, $floor->json('data.status'));

        // 房型：仅传名称与人数，默认租金/押金为 0
        $type = $this->postJson(self::ADMIN_API . '/room-types', ['name' => '单人间', 'capacity' => 1, 'default_rent' => '', 'default_deposit' => ''])
            ->assertOk()->assertJsonPath('code', 0);
        $typeId = (int) $type->json('data.id');
        $this->assertEquals(0, $type->json('data.default_rent'));
        $this->assertEquals(0, $type->json('data.default_deposit'));

        // 房间：不传容量/租金/押金时取房型默认
        $room = $this->postJson(self::ADMIN_API . '/rooms', [
            'floor_id' => $floorId, 'room_type_id' => $typeId, 'room_no' => 'C301', 'capacity' => '', 'rent' => '', 'deposit' => '',
        ])->assertOk()->assertJsonPath('code', 0);
        $roomId = (int) $room->json('data.id');
        $this->assertSame(1, $room->json('data.capacity'));
        $this->assertEquals(0, $room->json('data.rent'));
        $this->assertSame(0, $room->json('data.status'));
        $this->assertSame(0, $room->json('data.gender'));

        // 人员：不传性别/状态，默认未知(0)/正常(1)
        $resident = $this->postJson(self::ADMIN_API . '/residents', ['name' => '赵六', 'gender' => '', 'status' => ''])
            ->assertOk()->assertJsonPath('code', 0);
        $residentId = (int) $resident->json('data.id');
        $this->assertSame(0, $resident->json('data.gender'));
        $this->assertSame(1, $resident->json('data.status'));

        // 入住：不传租金/押金/押金状态，默认取房间租金押金且押金未收
        $checkin = $this->postJson(self::ADMIN_API . '/checkins', [
            'resident_id' => $residentId, 'room_id' => $roomId, 'checkin_date' => '2026-12-02',
            'rent' => '', 'deposit' => '', 'deposit_status' => '',
        ])->assertOk()->assertJsonPath('code', 0);
        $this->assertEquals(0, $checkin->json('data.rent'));
        $this->assertEquals(0, $checkin->json('data.deposit'));
        $this->assertSame(0, $checkin->json('data.deposit_status'));
        $this->assertSame(1, $checkin->json('data.status'));

        // 费用：不传状态，默认待收(0)
        $fee = $this->postJson(self::ADMIN_API . '/fees', ['resident_id' => $residentId, 'type' => 2, 'amount' => 100, 'status' => ''])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(0, $fee->json('data.status'));

        // 物品分类：不传排序/状态，默认 0/启用(1)
        $cat = $this->postJson(self::ADMIN_API . '/item-categories', ['name' => '家具', 'sort' => '', 'status' => ''])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(0, $cat->json('data.sort'));
        $this->assertSame(1, $cat->json('data.status'));

        // 物品：不传单位/库存/状态，默认单位「件」、库存 0、启用(1)
        $item = $this->postJson(self::ADMIN_API . '/items', ['name' => '洗衣机', 'unit' => '', 'stock_qty' => '', 'status' => ''])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('件', $item->json('data.unit'));
        $this->assertSame(0, $item->json('data.stock_qty'));
        $this->assertSame(1, $item->json('data.status'));

        // 开放 API 合法空值同样走默认：费用仅传 type/amount 且 resident 存在
        $headers = $this->apiHeaders();
        $apiFee = $this->withHeaders($headers)->postJson(self::OPEN_API . '/fees', [
            'resident_id' => $residentId, 'type' => 3, 'amount' => 88, 'status' => '', 'remark' => '',
        ]);
        $apiFee->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.status', 0);
    }

    // ══════════════════════════════════════════════════════════
    // 三、F65：后台选项 / 详情 / 剩余写接口
    // ══════════════════════════════════════════════════════════

    public function test_admin_options_and_show_derived_fields(): void
    {
        $ids = $this->seedAll();

        $res = $this->getJson(self::ADMIN_API . '/floors/options')->assertOk()->assertJsonPath('code', 0);
        $floorOpt = collect($res->json('data'))->firstWhere('id', $ids['floor']);
        $this->assertSame('A栋 一楼', $floorOpt['label']);

        $res = $this->getJson(self::ADMIN_API . '/rooms/options')->assertOk()->assertJsonPath('code', 0);
        $roomOpt = collect($res->json('data'))->firstWhere('id', $ids['room']);
        $this->assertSame('A栋 一楼 A101', $roomOpt['label']);
        $this->assertSame(1, $roomOpt['available_beds']);
        $this->assertSame($ids['floor'], $roomOpt['floor_id']);

        $res = $this->getJson(self::ADMIN_API . '/residents/options')->assertOk()->assertJsonPath('code', 0);
        $residentOpt = collect($res->json('data'))->firstWhere('id', $ids['resident']);
        $this->assertSame('张伟（13800000001）', $residentOpt['label']);
        $this->assertSame('男', $residentOpt['gender_name']);
        $this->assertSame('13800000001', $residentOpt['phone']);

        $res = $this->getJson(self::ADMIN_API . '/checkins/options')->assertOk()->assertJsonPath('code', 0);
        $checkinOpt = collect($res->json('data'))->firstWhere('id', $ids['checkin']);
        $this->assertSame('张伟（A101）', $checkinOpt['label']);
        $this->assertSame($ids['room'], $checkinOpt['room_id']);

        $res = $this->getJson(self::ADMIN_API . '/item-categories/options')->assertOk()->assertJsonPath('code', 0);
        $catOpt = collect($res->json('data'))->firstWhere('id', $ids['category']);
        $this->assertSame('电器', $catOpt['label']);

        $res = $this->getJson(self::ADMIN_API . '/items/options')->assertOk()->assertJsonPath('code', 0);
        $itemOpt = collect($res->json('data'))->firstWhere('id', $ids['item']);
        $this->assertSame('空调（1.5P）', $itemOpt['label']);
        $this->assertSame(5, $itemOpt['stock_qty']);
        $this->assertSame('台', $itemOpt['unit']);

        // 详情接口派生字段
        $this->getJson(self::ADMIN_API . '/room-types/' . $ids['room_type'])
            ->assertOk()->assertJsonPath('data.name', '双人间')->assertJsonPath('data.rooms_count', 1);

        $residentShow = $this->getJson(self::ADMIN_API . '/residents/' . $ids['resident'])->assertOk();
        $this->assertSame('张伟', $residentShow->json('data.name'));
        $this->assertNotNull($residentShow->json('data.active_checkin'));
        $this->assertSame('A101', $residentShow->json('data.active_checkin.room.room_no'));

        $feeShow = $this->getJson(self::ADMIN_API . '/fees/' . $ids['fee'])->assertOk();
        $this->assertSame('张伟', $feeShow->json('data.resident.name'));
        $this->assertSame('A101', $feeShow->json('data.room.room_no'));

        $catShow = $this->getJson(self::ADMIN_API . '/item-categories/' . $ids['category'])->assertOk();
        $this->assertSame('电器', $catShow->json('data.name'));
        $this->assertSame(1, $catShow->json('data.items_count'));

        $itemShow = $this->getJson(self::ADMIN_API . '/items/' . $ids['item'])->assertOk();
        $this->assertSame('空调', $itemShow->json('data.name'));
        $this->assertSame('电器', $itemShow->json('data.category.name'));

        $floorShow = $this->getJson(self::ADMIN_API . '/floors/' . $ids['floor'])->assertOk();
        $this->assertSame('一楼', $floorShow->json('data.name'));

        $roomShow = $this->getJson(self::ADMIN_API . '/rooms/' . $ids['room'])->assertOk();
        $this->assertSame('张伟', $roomShow->json('data.active_checkins.0.resident.name'));
        $this->assertSame('13800000001', $roomShow->json('data.active_checkins.0.resident.phone'));
        $this->assertSame(1, $roomShow->json('data.occupied'));
    }

    public function test_admin_checkin_update_delete_and_single_deletes(): void
    {
        $ids = $this->seedAll();

        // 编辑入住记录：合法更新
        $this->putJson(self::ADMIN_API . '/checkins/' . $ids['checkin'], ['bed_no' => '2', 'remark' => '换床'])
            ->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.bed_no', '2');
        $this->assertDatabaseHas('app_cmspro_dormitory_checkins', ['id' => $ids['checkin'], 'bed_no' => '2', 'remark' => '换床']);

        // 删除入住记录：新建一条记录后删除，数据库记录消失，房间在住人数回退
        $roomId = (int) $this->postJson(self::ADMIN_API . '/rooms', [
            'floor_id' => $ids['floor'], 'room_type_id' => $ids['room_type'], 'room_no' => 'A103', 'capacity' => 1,
        ])->assertOk()->json('data.id');
        $residentId = (int) $this->postJson(self::ADMIN_API . '/residents', ['name' => '李四', 'gender' => 1])
            ->assertOk()->json('data.id');
        $checkinId = (int) $this->postJson(self::ADMIN_API . '/checkins', [
            'resident_id' => $residentId, 'room_id' => $roomId, 'checkin_date' => '2026-12-03',
        ])->assertOk()->json('data.id');
        $this->assertDatabaseHas('app_cmspro_dormitory_rooms', ['id' => $roomId, 'occupied' => 1]);

        $this->deleteJson(self::ADMIN_API . '/checkins/' . $checkinId)->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_checkins', ['id' => $checkinId]);
        $this->assertDatabaseHas('app_cmspro_dormitory_rooms', ['id' => $roomId, 'occupied' => 0, 'status' => 0]);

        // 删除房型（无房间占用）
        $typeId = (int) $this->postJson(self::ADMIN_API . '/room-types', ['name' => '四人间', 'capacity' => 4])
            ->assertOk()->json('data.id');
        $this->deleteJson(self::ADMIN_API . '/room-types/' . $typeId)->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_room_types', ['id' => $typeId]);

        // 删除物品分类（无物品）
        $catId = (int) $this->postJson(self::ADMIN_API . '/item-categories', ['name' => '临时分类'])
            ->assertOk()->json('data.id');
        $this->deleteJson(self::ADMIN_API . '/item-categories/' . $catId)->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_item_categories', ['id' => $catId]);
    }

    public function test_admin_batch_delete_endpoints(): void
    {
        $ids = $this->seedAll();

        // 楼层
        $floorId = (int) $this->postJson(self::ADMIN_API . '/floors', ['name' => '待删楼层'])->assertOk()->json('data.id');
        $this->postJson(self::ADMIN_API . '/floors/batch-delete', ['ids' => [$floorId]])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_floors', ['id' => $floorId]);

        // 房型
        $typeId = (int) $this->postJson(self::ADMIN_API . '/room-types', ['name' => '待删房型', 'capacity' => 1])->assertOk()->json('data.id');
        $this->postJson(self::ADMIN_API . '/room-types/batch-delete', ['ids' => [$typeId]])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_room_types', ['id' => $typeId]);

        // 房间
        $roomId = (int) $this->postJson(self::ADMIN_API . '/rooms', [
            'floor_id' => $ids['floor'], 'room_type_id' => $ids['room_type'], 'room_no' => 'B301',
        ])->assertOk()->json('data.id');
        $this->postJson(self::ADMIN_API . '/rooms/batch-delete', ['ids' => [$roomId]])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_rooms', ['id' => $roomId]);

        // 人员
        $residentId = (int) $this->postJson(self::ADMIN_API . '/residents', ['name' => '待删人员'])->assertOk()->json('data.id');
        $this->postJson(self::ADMIN_API . '/residents/batch-delete', ['ids' => [$residentId]])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_residents', ['id' => $residentId]);

        // 入住记录（新建一条可删记录）
        $room2Id = (int) $this->postJson(self::ADMIN_API . '/rooms', [
            'floor_id' => $ids['floor'], 'room_type_id' => $ids['room_type'], 'room_no' => 'B302',
        ])->assertOk()->json('data.id');
        $resident2Id = (int) $this->postJson(self::ADMIN_API . '/residents', ['name' => '待删入住人'])->assertOk()->json('data.id');
        $checkinId = (int) $this->postJson(self::ADMIN_API . '/checkins', [
            'resident_id' => $resident2Id, 'room_id' => $room2Id, 'checkin_date' => '2026-12-04',
        ])->assertOk()->json('data.id');
        $this->postJson(self::ADMIN_API . '/checkins/batch-delete', ['ids' => [$checkinId]])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_checkins', ['id' => $checkinId]);

        // 费用记录
        $feeId = (int) $this->postJson(self::ADMIN_API . '/fees', [
            'resident_id' => $ids['resident'], 'type' => 4, 'amount' => 50,
        ])->assertOk()->json('data.id');
        $this->postJson(self::ADMIN_API . '/fees/batch-delete', ['ids' => [$feeId]])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_fee_records', ['id' => $feeId]);

        // 物品分类
        $catId = (int) $this->postJson(self::ADMIN_API . '/item-categories', ['name' => '待删分类'])->assertOk()->json('data.id');
        $this->postJson(self::ADMIN_API . '/item-categories/batch-delete', ['ids' => [$catId]])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_item_categories', ['id' => $catId]);

        // 物品
        $itemId = (int) $this->postJson(self::ADMIN_API . '/items', ['name' => '待删物品'])->assertOk()->json('data.id');
        $this->postJson(self::ADMIN_API . '/items/batch-delete', ['ids' => [$itemId]])
            ->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_dormitory_items', ['id' => $itemId]);
    }

    // ══════════════════════════════════════════════════════════
    // 四、F18：基础字段补齐
    // ══════════════════════════════════════════════════════════

    public function test_new_basic_columns_exist_and_default_status(): void
    {
        $this->assertTrue(Schema::hasColumn('app_cmspro_dormitory_room_items', 'status'));
        $this->assertTrue(Schema::hasColumn('app_cmspro_dormitory_item_movements', 'status'));
        $this->assertTrue(Schema::hasColumn('app_cmspro_dormitory_item_movements', 'update_time'));
        $this->assertTrue(Schema::hasColumn('app_cmspro_dormitory_change_logs', 'status'));
        $this->assertTrue(Schema::hasColumn('app_cmspro_dormitory_change_logs', 'update_time'));

        $ids = $this->seedAll();

        // 流入库流水并调拨到房间，校验新字段默认值
        $this->postJson(self::ADMIN_API . '/items/' . $ids['item'] . '/stock-in', ['quantity' => 2])
            ->assertOk()->assertJsonPath('code', 0);
        $this->postJson(self::ADMIN_API . '/items/' . $ids['item'] . '/assign', [
            'room_id' => $ids['room'], 'quantity' => 1, 'remark' => '配置',
        ])->assertOk()->assertJsonPath('code', 0);

        $roomItem = RoomItem::where('item_id', $ids['item'])->where('room_id', $ids['room'])->firstOrFail();
        $this->assertSame(RoomItem::STATUS_ENABLED, (int) $roomItem->status);

        $movement = ItemMovement::where('item_id', $ids['item'])->where('type', ItemMovement::TYPE_ASSIGN)->firstOrFail();
        $this->assertSame(ItemMovement::STATUS_NORMAL, (int) $movement->status);
        $this->assertTrue(Schema::hasColumn('app_cmspro_dormitory_item_movements', 'update_time'));

        $log = ChangeLog::query()->firstOrFail();
        $this->assertSame(ChangeLog::STATUS_NORMAL, (int) $log->status);
    }
}