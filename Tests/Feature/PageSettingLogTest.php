<?php

namespace App\Apps\CmsproDormitory\Tests\Feature;

use App\Apps\CmsproDormitory\Tests\DormitoryTestCase;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;

/**
 * 后台测试：全部页面渲染、设置保存、操作日志查询
 */
class PageSettingLogTest extends DormitoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAdmin();
    }

    public function test_all_admin_pages_render(): void
    {
        $pages = [
            '/admin/cmspro/dormitory/floors',
            '/admin/cmspro/dormitory/floors/form',
            '/admin/cmspro/dormitory/buildings',
            '/admin/cmspro/dormitory/buildings/form',
            '/admin/cmspro/dormitory/room-types',
            '/admin/cmspro/dormitory/room-types/form',
            '/admin/cmspro/dormitory/rooms',
            '/admin/cmspro/dormitory/rooms/form',
            '/admin/cmspro/dormitory/residents',
            '/admin/cmspro/dormitory/residents/form',
            '/admin/cmspro/dormitory/checkins',
            '/admin/cmspro/dormitory/checkins/form',
            '/admin/cmspro/dormitory/fees',
            '/admin/cmspro/dormitory/fees/form',
            '/admin/cmspro/dormitory/item-categories',
            '/admin/cmspro/dormitory/item-categories/form',
            '/admin/cmspro/dormitory/items',
            '/admin/cmspro/dormitory/items/form',
            '/admin/cmspro/dormitory/movements',
            '/admin/cmspro/dormitory/logs',
            '/admin/cmspro/dormitory/settings',
        ];

        foreach ($pages as $url) {
            $res = $this->get($url);
            $res->assertOk();
            $html = (string) $res->getContent();
            $this->assertNotSame('', trim($html), $url . ' 返回了空页面');
            $this->assertStringContainsString('</html>', $html, $url . ' 页面渲染不完整');
        }
    }

    public function test_settings_get_and_update_persists_config(): void
    {
        // 预置配置组与 per_page 配置项（模拟安装后的 config_groups / config_items 记录）
        foreach (['general_settings' => '基础设置', 'checkin_settings' => '入住设置', 'item_settings' => '物品设置'] as $groupName => $groupTitle) {
            ConfigGroup::create([
                'name' => $groupTitle,
                'code' => 'app_cmspro_dormitory_' . $groupName,
                'app_id' => 'cmspro.dormitory',
                'sort' => 0,
                'status' => 1,
            ]);
        }
        ConfigItem::create([
            'group_id' => 0,
            'name' => 'per_page',
            'code' => 'app_cmspro_dormitory_per_page',
            'value' => '20',
            'type' => 'text',
            'sort' => 0,
            'status' => 1,
        ]);

        // GET 读取：数据库值优先
        $get = $this->getJson('/admin/cmspro/dormitory/api/settings');
        $get->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('20', (string) $get->json('data.per_page'));
        $this->assertArrayHasKey('token_expire_hours', $get->json('data'));
        $this->assertArrayHasKey('low_stock_warn', $get->json('data'));

        // PUT 保存
        $put = $this->putJson('/admin/cmspro/dormitory/api/settings', [
            'per_page' => 30,
            'token_expire_hours' => 24,
            'auto_room_status' => '0',
            'low_stock_warn' => 3,
        ]);
        $put->assertOk()->assertJsonPath('code', 0);

        $this->assertSame('30', (string) ConfigItem::where('code', 'app_cmspro_dormitory_per_page')->value('value'));

        // 保存后缓存已清，GET 立即读到新值
        $after = $this->getJson('/admin/cmspro/dormitory/api/settings');
        $after->assertOk();
        $this->assertSame('30', (string) $after->json('data.per_page'));
        $this->assertSame('0', (string) $after->json('data.auto_room_status'));

        // 非法参数校验
        $this->putJson('/admin/cmspro/dormitory/api/settings', [
            'per_page' => 0,
            'token_expire_hours' => 24,
            'low_stock_warn' => 3,
        ])->assertStatus(422);
    }

    public function test_room_form_layout_groups(): void
    {
        $html = (string) $this->get('/admin/cmspro/dormitory/rooms/form')->assertOk()->getContent();
        // 顶部 Tab：房间信息 / 房间物品
        $this->assertStringContainsString('data-tab="info">房间信息', $html);
        $this->assertStringContainsString('data-tab="items">房间物品', $html);
        $this->assertStringContainsString('id="tab-info"', $html);
        $this->assertStringContainsString('id="tab-items"', $html);
        // 房间物品勾选列表：接口、勾选框与提交同步字段
        $this->assertStringContainsString('/admin/cmspro/dormitory/api/rooms/item-options', $html);
        $this->assertStringContainsString('room-item-check', $html);
        $this->assertStringContainsString('sync_items', $html);
        $this->assertStringContainsString('item_ids', $html);
        $this->assertStringContainsString('id="roomItemSelectedCount"', $html);

        // 三列同行栅格：楼层/房型/房间号、名称/可住人数/性别限制、房态/排序、面积/租金/押金
        $this->assertSame(11, substr_count($html, 'layui-col-md4 layui-col-sm12'));

        $order = [
            'name="floor_id"', 'name="room_type_id"', 'name="room_no"',
            'name="name"', 'name="capacity"', 'name="gender"',
            'name="status"', 'name="sort"',
            'name="area"', 'name="rent"', 'name="deposit"',
            'name="remark"',
        ];
        $last = -1;
        foreach ($order as $token) {
            $pos = strpos($html, $token);
            $this->assertNotFalse($pos, '缺少字段 ' . $token);
            $this->assertGreaterThan($last, $pos, '字段顺序不符：' . $token);
            $last = $pos;
        }

        // 房间表单弹窗宽 1020px、高 500px
        $indexHtml = (string) $this->get('/admin/cmspro/dormitory/rooms')->assertOk()->getContent();
        $this->assertStringContainsString("area: ['1020px', '500px']", $indexHtml);
        $this->assertStringNotContainsString("area: ['1020px', '720px']", $indexHtml);
    }

    public function test_item_more_dropdown_and_room_select_search(): void
    {
        $html = (string) $this->get('/admin/cmspro/dormitory/items')->assertOk()->getContent();

        // 操作列「更多」改为下拉菜单（layui dropdown），不再弹出层
        $this->assertStringContainsString("layui.use(['table', 'form', 'layer', 'dropdown']", $html);
        $this->assertStringContainsString('item-more-btn', $html);
        $this->assertStringContainsString('dropdown.render(', $html);
        $this->assertStringNotContainsString('lay-event="more"', $html);
        $this->assertStringNotContainsString('openMore(', $html);

        // 调入房间 / 房间物品处理的房间下拉支持搜索（lay-search），选项异步填充后重新渲染
        $this->assertStringContainsString('<select name="room_id" id="actionRoom" lay-search>', $html);
        $this->assertStringContainsString("form.render('select', 'actionForm')", $html);

        // 房间物品处理「处理方式」为静态选项下拉，必须经 Layui 渲染，不得误加 lay-ignore
        $this->assertStringContainsString('<select name="type">', $html);
        $this->assertStringNotContainsString('<select name="type" lay-ignore', $html);
        $this->assertStringContainsString("form.render(null, 'actionForm')", $html);
    }

    public function test_item_form_modal_height(): void
    {
        $html = (string) $this->get('/admin/cmspro/dormitory/items')->assertOk()->getContent();
        // 新增/编辑物品弹窗高度 490px（宽度保持 620px）
        $this->assertStringContainsString("area: ['620px', '490px']", $html);
    }

    public function test_fee_form_layout_and_searchable_selects(): void
    {
        $form = (string) $this->get('/admin/cmspro/dormitory/fees/form')->assertOk()->getContent();
        $indexHtml = (string) $this->get('/admin/cmspro/dormitory/fees')->assertOk()->getContent();

        // 新增/编辑费用记录弹窗宽 1020px 方可触发 md 栅格，高度 490px
        $this->assertStringContainsString("area: ['1020px', '490px']", $indexHtml);

        // 入住记录/入住人员/房间 为可搜索下拉（lay-search），且动态填充选项后重新渲染
        $this->assertSame(3, substr_count($form, 'lay-search'));
        $this->assertStringNotContainsString('lay-ignore', $form);
        $this->assertStringContainsString("form.render('select')", $form);
        $this->assertStringContainsString('<select name="checkin_id" id="checkinSelect" lay-search>', $form);
        $this->assertStringContainsString('<select name="resident_id" id="residentSelect" lay-search>', $form);
        $this->assertStringContainsString('<select name="room_id" id="roomSelect" lay-search>', $form);

        // 三列同行（md4）：入住记录/入住人员/房间，费用类型/金额/周期，应缴日期/实缴日期/缴费状态
        $this->assertSame(9, substr_count($form, 'layui-col-md4 layui-col-sm12'));

        $order = [
            'name="checkin_id"', 'name="resident_id"', 'name="room_id"',
            'name="type"', 'name="amount"', 'name="period"',
            'name="due_date"', 'name="paid_date"', 'name="status"',
            'name="remark"',
        ];
        $last = -1;
        foreach ($order as $token) {
            $pos = strpos($form, $token);
            $this->assertNotFalse($pos, '缺少字段 ' . $token);
            $this->assertGreaterThan($last, $pos, '字段顺序不符：' . $token);
            $last = $pos;
        }
    }

    public function test_checkin_form_groups_rent_deposit_status_in_one_row(): void
    {
        $form = (string) $this->get('/admin/cmspro/dormitory/checkins/form')->assertOk()->getContent();
        $indexHtml = (string) $this->get('/admin/cmspro/dormitory/checkins')->assertOk()->getContent();

        // 办理入住/编辑弹窗宽 1020px 方可触发 md 栅格，高度 490px
        $this->assertStringContainsString("area: ['1020px', '490px']", $indexHtml);

        // 床位号/入住日期/预计退宿、租金/押金/押金状态各为三列同行（md4）
        $this->assertSame(6, substr_count($form, 'layui-col-md4 layui-col-sm12'));

        $order = [
            'name="resident_id"', 'name="room_id"',
            'name="bed_no"', 'name="checkin_date"', 'name="expected_checkout_date"',
            'name="rent"', 'name="deposit"', 'name="deposit_status"', 'name="remark"',
        ];
        $last = -1;
        foreach ($order as $token) {
            $pos = strpos($form, $token);
            $this->assertNotFalse($pos, '缺少字段 ' . $token);
            $this->assertGreaterThan($last, $pos, '字段顺序不符：' . $token);
            $last = $pos;
        }
    }

    public function test_checkin_table_uses_flexible_room_column(): void
    {
        $html = (string) $this->get('/admin/cmspro/dormitory/checkins')->assertOk()->getContent();
        // 房间列不设固定宽度，由 Layui 按容器分配剩余宽度，避免宽屏下表头拉伸而数据列不拉伸导致错位
        $this->assertStringContainsString("field: 'room', title: '房间', minWidth: 220", $html);
        $this->assertStringNotContainsString("field: 'room', title: '房间', width:", $html);
    }

    public function test_room_table_uses_flexible_floor_column(): void
    {
        $html = (string) $this->get('/admin/cmspro/dormitory/rooms')->assertOk()->getContent();
        // 楼层列使用自适应最小宽度，避免全固定列宽在宽屏下表头与数据列错位
        $this->assertStringContainsString("field: 'floor', title: '楼层', minWidth: 300", $html);
        $this->assertStringNotContainsString("field: 'floor', title: '楼层', width:", $html);
        $this->assertStringContainsString("field: 'room_no', title: '房间号', width: 90", $html);
    }

    public function test_resident_form_layout_and_modal_size(): void
    {
        $form = (string) $this->get('/admin/cmspro/dormitory/residents/form')->assertOk()->getContent();

        // 姓名与性别位于第一行两列（md6 在弹窗宽 1020px、md 断点 ≥992px 时生效）
        $firstCol = strpos($form, 'layui-col-md6');
        $secondCol = strpos($form, 'layui-col-md6', $firstCol + 1);
        $thirdCol = strpos($form, 'layui-col-md', $secondCol + 1);
        $this->assertNotFalse($firstCol);
        $this->assertNotFalse($secondCol);
        $this->assertNotFalse($thirdCol);

        $firstBlock = substr($form, $firstCol, $secondCol - $firstCol);
        $secondBlock = substr($form, $secondCol, $thirdCol - $secondCol);
        $this->assertStringContainsString('name="name"', $firstBlock);
        $this->assertStringNotContainsString('name="gender"', $firstBlock);
        $this->assertStringContainsString('name="gender"', $secondBlock);
        $this->assertStringNotContainsString('name="phone"', $secondBlock);

        $indexHtml = (string) $this->get('/admin/cmspro/dormitory/residents')->assertOk()->getContent();
        $this->assertStringContainsString("area: ['1020px', '490px']", $indexHtml);
    }

    public function test_logs_list_and_date_range_filter(): void
    {
        // 触发一条楼层新增日志
        $this->postJson('/admin/cmspro/dormitory/api/floors', [
            'name' => '测试楼层',
            'building' => '主楼',
            'floor_no' => 1,
        ])->assertOk()->assertJsonPath('code', 0);

        $today = date('Y-m-d');

        $list = $this->getJson('/admin/cmspro/dormitory/api/logs?module=floor&date_range=' . urlencode($today . '~' . $today));
        $list->assertOk()->assertJsonPath('code', 0);
        $this->assertGreaterThanOrEqual(1, (int) $list->json('count'));
        $this->assertSame('floor', $list->json('data.0.module'));

        // 区间外日期 → 无数据
        $empty = $this->getJson('/admin/cmspro/dormitory/api/logs?module=floor&date_range=' . urlencode('2020-01-01~2020-01-02'));
        $empty->assertOk()->assertJsonPath('count', 0);

        // 关键词筛选
        $kw = $this->getJson('/admin/cmspro/dormitory/api/logs?keyword=' . urlencode('测试楼层'));
        $kw->assertOk();
        $this->assertGreaterThanOrEqual(1, (int) $kw->json('count'));
    }

    public function test_admin_selects_layui_rendered_and_search_forms_single_row(): void
    {
        $adminDir = dirname(__DIR__, 2) . '/Views/Admin';
        $files = glob($adminDir . '/*/*.blade.php');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $content = (string) file_get_contents($file);
            $name = basename(dirname($file)) . '/' . basename($file);

            // U39/U63：所有下拉统一 Layui 渲染，禁止 lay-ignore
            $this->assertStringNotContainsString('lay-ignore', $content, $name . ' 仍存在 lay-ignore');

            // I4：AJAX 错误回调需解析 xhr.responseText 中的 message
            if (strpos($content, 'xhr.responseJSON') !== false) {
                $this->assertStringContainsString('responseText', $content, $name . ' 错误回调未解析 responseText');
            }
        }

        // 11 个列表页搜索表单：单行 flex 不换行、无多列栅格、含 searchForm 过滤器且重置时重新渲染下拉
        $listPages = [
            'buildings/index.blade.php', 'checkins/index.blade.php', 'fees/index.blade.php', 'floors/index.blade.php',
            'item-categories/index.blade.php', 'items/index.blade.php', 'logs/index.blade.php', 'movements/index.blade.php',
            'residents/index.blade.php', 'room-types/index.blade.php', 'rooms/index.blade.php',
        ];
        foreach ($listPages as $page) {
            $html = (string) $this->get('/admin/cmspro/dormitory/' . dirname($page))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<form[^>]*lay-filter="searchForm"[^>]*id="searchForm"[\s\S]*?<\/form>/', $html, $page . ' 缺少 searchForm 过滤器');
            preg_match('/<form[^>]*id="searchForm"[\s\S]*?<\/form>/', $html, $m);
            $form = $m[0] ?? '';
            $this->assertStringContainsString('flex-wrap: nowrap', $form, $page . ' 搜索表单未单行不换行');
            $this->assertStringContainsString('overflow: visible', $form, $page . ' 搜索行未设置 overflow: visible，会裁剪 Layui 下拉');
            $this->assertStringNotContainsString('overflow-x: auto', $form, $page . ' 搜索行 overflow-x:auto 会裁剪 Layui 下拉');
            $this->assertStringNotContainsString('layui-col-md', $form, $page . ' 搜索表单仍使用多列栅格');
            $this->assertStringContainsString("form.render('select', 'searchForm')", $html, $page . ' 未重新渲染搜索区下拉');
        }

        // U64：≤5 汉字短下拉容器固定 120px
        $shortSelectFiles = ['checkins/form.blade.php', 'fees/form.blade.php', 'items/index.blade.php', 'residents/form.blade.php', 'rooms/form.blade.php'];
        foreach ($shortSelectFiles as $file) {
            $content = (string) file_get_contents($adminDir . '/' . $file);
            $this->assertStringContainsString('style="width: 120px;"', $content, $file . ' 缺少 120px 短下拉容器');
        }

        // U39：动态填充选项后必须重新渲染 Layui 下拉（长下拉/联动）
        $checkinForm = (string) $this->get('/admin/cmspro/dormitory/checkins/form')->assertOk()->getContent();
        $this->assertStringContainsString("form.render('select', 'checkinForm')", $checkinForm);
        $this->assertStringContainsString("form.on('select(roomSelect)'", $checkinForm);
        $roomForm = (string) $this->get('/admin/cmspro/dormitory/rooms/form')->assertOk()->getContent();
        $this->assertStringContainsString("form.render('select', 'roomForm')", $roomForm);
        $this->assertStringContainsString("form.on('select(roomTypeSelect)'", $roomForm);
        $itemsHtml = (string) $this->get('/admin/cmspro/dormitory/items')->assertOk()->getContent();
        $this->assertStringContainsString("form.render('select', 'searchForm')", $itemsHtml);
        $movementsHtml = (string) $this->get('/admin/cmspro/dormitory/movements')->assertOk()->getContent();
        $this->assertStringContainsString("form.render('select', 'searchForm')", $movementsHtml);
    }

    public function test_settings_require_setting_edit_permission(): void
    {
        $admin = $this->createAdminWithPermissions(['cmspro.dormitory.floor.view']);
        $this->actingAs($admin, 'admin');

        $this->get('/admin/cmspro/dormitory/settings')
            ->assertStatus(403)
            ->assertJsonPath('code', 40101);
        $this->getJson('/admin/cmspro/dormitory/api/settings')
            ->assertStatus(403)
            ->assertJsonPath('code', 40101);
        $this->putJson('/admin/cmspro/dormitory/api/settings', [
            'per_page' => 20,
            'token_expire_hours' => 24,
            'low_stock_warn' => 2,
        ])->assertStatus(403)->assertJsonPath('code', 40101);

        // 拥有 floor.view 时楼层列表仍可访问
        $this->getJson('/admin/cmspro/dormitory/api/floors')->assertOk()->assertJsonPath('code', 0);
    }
}