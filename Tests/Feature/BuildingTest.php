<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Models\Building;
use App\Apps\CmsproDormitory\Models\Floor;
use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;

/**
 * 后台接口与页面测试：楼栋管理（楼层页「楼栋管理」弹出层）与楼层表单楼栋下拉
 */
class BuildingTest extends DormitoryTestCase
{
    private const API = '/admin/cmspro/dormitory/api';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAdmin();
    }

    public function test_default_building_initialized_and_crud_flow(): void
    {
        // 迁移初始化默认楼栋「主楼」
        $this->assertDatabaseHas('app_cmspro_dormitory_buildings', ['name' => '主楼', 'status' => 1]);

        $list = $this->getJson(self::API . '/buildings')->assertOk()->assertJsonPath('code', 0);
        $this->assertContains('主楼', array_column($list->json('data'), 'name'));

        // 新增
        $create = $this->postJson(self::API . '/buildings', [
            'name' => 'A栋', 'sort' => 2, 'status' => 1, 'remark' => '东区宿舍',
        ])->assertOk()->assertJsonPath('code', 0);
        $id = (int) $create->json('data.id');
        $this->assertSame('A栋', $create->json('data.name'));
        $this->assertSame(2, $create->json('data.sort'));
        $this->assertDatabaseHas('app_cmspro_dormitory_buildings', ['id' => $id, 'name' => 'A栋', 'remark' => '东区宿舍', 'status' => 1]);
        $this->assertDatabaseHas('app_cmspro_dormitory_change_logs', ['module' => 'building', 'action' => 'create', 'target_id' => $id]);

        // 详情
        $this->getJson(self::API . '/buildings/' . $id)
            ->assertOk()->assertJsonPath('data.name', 'A栋')->assertJsonPath('data.floors_count', 0);

        // 重名拒绝（业务校验）
        $dup = $this->postJson(self::API . '/buildings', ['name' => 'A栋']);
        $dup->assertStatus(422)->assertJsonPath('code', 40001);
        $this->assertSame(1, Building::where('name', 'A栋')->count());

        // 必填校验
        $this->postJson(self::API . '/buildings', ['name' => ''])->assertStatus(422)->assertJsonPath('code', 40201);

        // 编辑
        $this->putJson(self::API . '/buildings/' . $id, [
            'name' => 'A栋（新）', 'sort' => 1, 'status' => 0, 'remark' => '停用改造',
        ])->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.name', 'A栋（新）')->assertJsonPath('data.status', 0);

        // 停用楼栋不出现在启用选项接口，仍出现在列表
        $options = $this->getJson(self::API . '/buildings/options')->assertOk();
        $this->assertNotContains('A栋（新）', array_column($options->json('data'), 'name'));
        $this->assertContains('主楼', array_column($options->json('data'), 'name'));
        $filtered = $this->getJson(self::API . '/buildings?keyword=A栋')->assertOk();
        $this->assertSame(1, (int) $filtered->json('count'));
        $this->assertSame(0, $filtered->json('data.0.status'));

        // 删除（无楼层引用）
        $this->deleteJson(self::API . '/buildings/' . $id)->assertOk()->assertJsonPath('code', 0);
        $this->assertNull(Building::find($id));
        $this->assertDatabaseHas('app_cmspro_dormitory_change_logs', ['module' => 'building', 'action' => 'delete', 'target_id' => $id]);
    }

    public function test_rename_syncs_floors_and_delete_blocked_when_in_use(): void
    {
        $building = Building::create(['name' => 'A栋', 'sort' => 0, 'status' => 1]);
        $floorId = (int) $this->postJson(self::API . '/floors', [
            'name' => '一楼', 'building' => 'A栋', 'floor_no' => 1,
        ])->assertOk()->assertJsonPath('code', 0)->json('data.id');

        // 列表回显使用楼层数
        $list = $this->getJson(self::API . '/buildings?keyword=A栋')->assertOk();
        $this->assertSame(1, $list->json('data.0.floors_count'));

        // 改名 → 楼层表 building 同步更新
        $this->putJson(self::API . '/buildings/' . $building->id, ['name' => 'A座'])->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('A座', Floor::findOrFail($floorId)->building);
        $this->assertDatabaseHas('app_cmspro_dormitory_change_logs', [
            'module' => 'building', 'action' => 'update', 'target_id' => $building->id, 'summary' => '编辑楼栋：A栋 → A座',
        ]);

        // 改名与其它楼栋重名时拒绝
        $other = Building::create(['name' => 'C栋', 'sort' => 0, 'status' => 1]);
        $this->putJson(self::API . '/buildings/' . $other->id, ['name' => 'A座'])
            ->assertStatus(422)->assertJsonPath('code', 40001);
        $this->assertDatabaseHas('app_cmspro_dormitory_buildings', ['id' => $other->id, 'name' => 'C栋']);

        // 有楼层引用时拒绝删除
        $blocked = $this->deleteJson(self::API . '/buildings/' . $building->id);
        $blocked->assertStatus(422)->assertJsonPath('code', 40001);
        $this->assertNotNull(Building::find($building->id));
        $this->assertNotNull(Floor::find($floorId));

        // 楼层删除后可删除楼栋
        $this->deleteJson(self::API . '/floors/' . $floorId)->assertOk();
        $this->deleteJson(self::API . '/buildings/' . $building->id)->assertOk()->assertJsonPath('code', 0);
        $this->assertNull(Building::find($building->id));
    }

    public function test_floor_form_uses_building_select_and_index_has_manage_button(): void
    {
        $this->postJson(self::API . '/buildings', ['name' => 'B栋', 'sort' => 1, 'status' => 1])->assertOk();
        Building::create(['name' => '旧楼', 'sort' => 2, 'status' => 0]);

        // 楼层列表页：搜索行最右侧楼栋管理入口
        $index = $this->get('/admin/cmspro/dormitory/floors')->assertOk();
        $html = (string) $index->getContent();
        $this->assertStringContainsString('id="btnBuildingManage"', $html);
        $this->assertStringContainsString('楼栋管理', $html);
        $this->assertStringContainsString('/admin/cmspro/dormitory/buildings', $html);

        // 楼层表单：楼栋为下拉选择（非文本输入），含默认楼栋与停用标记
        $form = $this->get('/admin/cmspro/dormitory/floors/form')->assertOk();
        $formHtml = (string) $form->getContent();
        $this->assertStringContainsString('<select name="building"', $formHtml);
        $this->assertStringNotContainsString('<input type="text" name="building"', $formHtml);
        $this->assertStringContainsString('请选择楼栋', $formHtml);
        $this->assertStringContainsString('主楼', $formHtml);
        $this->assertStringContainsString('B栋', $formHtml);
        $this->assertStringContainsString('旧楼（已停用）', $formHtml);

        // 楼栋管理弹出层页面与表单页可渲染
        $buildings = $this->get('/admin/cmspro/dormitory/buildings')->assertOk();
        $this->assertStringContainsString('buildingTable', (string) $buildings->getContent());
        $buildingsForm = $this->get('/admin/cmspro/dormitory/buildings/form?id=0')->assertOk();
        $this->assertStringContainsString('buildingForm', (string) $buildingsForm->getContent());
    }

    public function test_floor_store_only_accepts_existing_building_and_logs_filter(): void
    {
        // 不存在的楼栋被校验拒绝
        $invalid = $this->postJson(self::API . '/floors', ['name' => '二楼', 'building' => '不存在的楼栋']);
        $invalid->assertStatus(422)->assertJsonPath('code', 40201);
        $this->assertArrayHasKey('building', (array) $invalid->json('data'));
        $this->assertDatabaseMissing('app_cmspro_dormitory_floors', ['name' => '二楼']);

        // 已有楼栋可正常创建
        $ok = $this->postJson(self::API . '/floors', ['name' => '三楼', 'building' => '主楼'])->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('主楼', $ok->json('data.building'));

        // 合法空值走默认楼栋
        $default = $this->postJson(self::API . '/floors', ['name' => '四楼', 'building' => ''])->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('主楼', $default->json('data.building'));

        // 变动日志按楼栋模块筛选
        $this->postJson(self::API . '/buildings', ['name' => 'D栋'])->assertOk();
        $logs = $this->getJson(self::API . '/logs?module=building')->assertOk()->assertJsonPath('code', 0);
        $this->assertGreaterThanOrEqual(1, (int) $logs->json('count'));
        $this->assertSame('building', $logs->json('data.0.module'));
        $this->assertSame('新增楼栋：D栋', $logs->json('data.0.summary'));
    }
}