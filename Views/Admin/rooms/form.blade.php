<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>房间表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; overflow: hidden; background: #fff; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; display: flex; flex-direction: column; background: #fff; }
        /* 房间信息 / 房间物品 Tab：统一使用 Layui Tab */
        .room-tabs { flex: 1; min-height: 0; display: flex; flex-direction: column; margin: 0; background: #fff; }
        .room-tabs > .layui-tab-title { flex: none; height: 46px; line-height: 46px; padding: 0 15px; border-bottom: 1px solid #e6e6e6; background: #fff; }
        .room-tabs > .layui-tab-title li { min-width: auto; padding: 0 16px; font-size: 14px; line-height: 46px; color: #5f5f5f; }
        .room-tabs > .layui-tab-title .layui-this { color: #1e9fff; font-weight: 600; }
        .room-tabs > .layui-tab-title .layui-this:after { border: none; border-bottom: 2px solid #1e9fff; height: 45px; }
        .room-tabs > .layui-tab-content { flex: 1; min-height: 0; padding: 0; display: flex; }
        .room-tabs > .layui-tab-content > .layui-tab-item { width: 100%; display: none; overflow-y: auto; padding: 15px; background: #fff; }
        .room-tabs > .layui-tab-content > .layui-tab-item.layui-show { display: block; }
        .room-tabs .layui-row { margin: 0; }
        .bottom { position: static; height: 52px; flex: none; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .bottom .button-container button { margin-left: 10px; }
        .layui-form-label { width: 130px; margin-right: 15px; box-sizing: border-box; text-align: left; white-space: nowrap; }
        .layui-input-block { margin-left: 145px; }
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        .required-mark { color: #ff5722; }

        /* 房间物品 Tab */
        .room-items-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; padding: 9px 12px; background: whitesmoke; border: 1px solid #e6e6e6; border-radius: 4px; }
        .room-items-tip { font-size: 12px; color: #5f5f5f; line-height: 1.6; }
        .room-items-count { flex: none; font-size: 13px; color: #5f5f5f; white-space: nowrap; }
        .room-items-count b { color: #1e9fff; font-size: 15px; margin: 0 2px; }
        .room-item-group { margin-bottom: 16px; }
        .room-item-group:last-child { margin-bottom: 0; }
        .room-item-group-title { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #5f5f5f; margin-bottom: 8px; }
        .room-item-group-title::before { content: ""; width: 3px; height: 12px; background: #1e9fff; border-radius: 2px; }
        .room-item-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 8px; }
        .room-item-tile { display: flex; align-items: flex-start; gap: 8px; padding: 9px 11px; border: 1px solid #e6e6e6; border-radius: 4px; background: #fff; cursor: pointer; transition: border-color .15s, background .15s; }
        .room-item-tile:hover { border-color: #1e9fff; }
        .room-item-tile.selected { border-color: #1e9fff; background: whitesmoke; }
        .room-item-tile.disabled { opacity: .6; cursor: not-allowed; background: whitesmoke; }
        .room-item-tile.disabled:hover { border-color: #e6e6e6; }
        /* Layui 复选框位于物品卡片左侧，卡片文本区点击时联动触发复选框 */
        .room-item-tile .layui-form-checkbox[lay-skin="primary"] { flex: none; margin: 1px 0 0; padding-left: 20px; padding-right: 0; height: 20px; line-height: 18px; }
        .room-item-tile .layui-form-checkbox[lay-skin="primary"] i { width: 16px; height: 16px; line-height: 14px; font-size: 12px; border-radius: 2px; }
        .room-item-tile.disabled .layui-form-checkbox[lay-skin="primary"] { cursor: not-allowed; }
        .ri-text { min-width: 0; flex: 1; }
        .ri-name { display: flex; align-items: center; flex-wrap: wrap; gap: 5px; font-size: 13px; font-weight: 500; color: #5f5f5f; line-height: 1.4; }
        .ri-sub { margin-top: 3px; font-size: 12px; color: #5f5f5f; line-height: 1.4; word-break: break-all; }
        .ri-badge { display: inline-block; padding: 0 5px; border-radius: 2px; font-size: 11px; font-weight: 400; line-height: 18px; background: whitesmoke; color: #5f5f5f; }
        .ri-badge.stock { background: whitesmoke; color: #16b777; }
        .ri-badge.room { background: whitesmoke; color: #1e9fff; }
        .ri-badge.warn { background: whitesmoke; color: #ffb800; }
        .ri-badge.off { background: whitesmoke; color: #5f5f5f; }
        .room-items-empty { text-align: center; color: #5f5f5f; font-size: 13px; padding: 40px 0; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
@php $id = $id ?? 0; @endphp
<form class="layui-form" lay-filter="roomForm" id="roomForm">
    <div class="layui-tab layui-tab-brief room-tabs" lay-filter="roomTabs">
        <ul class="layui-tab-title">
            <li class="layui-this" lay-id="info" data-tab="info">房间信息</li>
            <li lay-id="items" data-tab="items">房间物品</li>
        </ul>
        <div class="layui-tab-content">
    <div class="layui-tab-item layui-show" id="tab-info">
        <div class="layui-row">
            {{-- 第一行：所在楼层 / 房型 / 房间号 --}}
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label"><span class="required-mark">*</span>所属楼层<i class="layui-icon layui-icon-tips field-tips" data-tips="房间所在的楼栋与楼层，需先在「楼层管理」中创建"></i></label>
                    <div class="layui-input-block" style="width: 180px;">
                        <select name="floor_id" id="floorSelect" lay-filter="floorSelect" lay-search>
                            <option value="">请选择楼层</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label"><span class="required-mark">*</span>所属房型<i class="layui-icon layui-icon-tips field-tips" data-tips="房间的房型（单间/双人间等），选择后自动带出可住人数与默认租金押金"></i></label>
                    <div class="layui-input-block" style="width: 180px;">
                        <select name="room_type_id" id="roomTypeSelect" lay-filter="roomTypeSelect" lay-search>
                            <option value="">请选择房型</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label"><span class="required-mark">*</span>房间号<i class="layui-icon layui-icon-tips field-tips" data-tips="房间编号，如 101、A201；同一楼层内不可重复"></i></label>
                    <div class="layui-input-block">
                        <input type="text" name="room_no" class="layui-input" lay-verify="required" placeholder="请输入房间号，如 101" autocomplete="off" maxlength="50" style="width:100%;max-width:300px;">
                    </div>
                </div>
            </div>
            {{-- 第二行：房间名称 / 可住人数 / 性别限制 --}}
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">房间名称<i class="layui-icon layui-icon-tips field-tips" data-tips="房间显示别名（选填），如「向阳单间」「VIP 套房」"></i></label>
                    <div class="layui-input-block">
                        <input type="text" name="name" class="layui-input" placeholder="请输入房间名称（选填）" autocomplete="off" maxlength="100" style="width:100%;max-width:300px;">
                    </div>
                </div>
            </div>
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">可住人数<i class="layui-icon layui-icon-tips field-tips" data-tips="该房间最多可住人数（1-100），办理入住时按此校验是否满员"></i></label>
                    <div class="layui-input-block">
                        <input type="number" name="capacity" class="layui-input" value="1" min="1" max="100" placeholder="可住人数" autocomplete="off" style="width:100%;max-width:300px;">
                    </div>
                </div>
            </div>
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">性别限制<i class="layui-icon layui-icon-tips field-tips" data-tips="限制入住人员性别，办理入住时校验入住人性别是否匹配；不限则不做校验"></i></label>
                    <div class="layui-input-block" style="width: 120px;">
                        <select name="gender">
                            <option value="0">不限</option>
                            <option value="1">男生</option>
                            <option value="2">女生</option>
                        </select>
                    </div>
                </div>
            </div>
            {{-- 第三行：房态 / 排序 --}}
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">房态<i class="layui-icon layui-icon-tips field-tips" data-tips="空闲/在住由入住退宿自动联动（需开启「联动房态」设置）；手工可设为维修或停用，维修/停用房间不可办理入住"></i></label>
                    <div class="layui-input-block" style="width: 120px;">
                        <select name="status">
                            <option value="0">空闲</option>
                            <option value="1">在住</option>
                            <option value="2">维修</option>
                            <option value="3">停用</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">排序<i class="layui-icon layui-icon-tips field-tips" data-tips="数值越小越靠前，影响房间列表与下拉选项顺序"></i></label>
                    <div class="layui-input-block">
                        <input type="number" name="sort" class="layui-input" value="0" min="0" placeholder="数值越小越靠前" autocomplete="off" style="width:100%;max-width:300px;">
                    </div>
                </div>
            </div>
            {{-- 第四行：面积 / 租金 / 押金 --}}
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">面积<i class="layui-icon layui-icon-tips field-tips" data-tips="房间面积，单位平方米（选填）"></i></label>
                    <div class="layui-input-block">
                        <input type="number" name="area" class="layui-input" value="0" min="0" step="0.01" placeholder="㎡" autocomplete="off" style="width:100%;max-width:300px;">
                    </div>
                </div>
            </div>
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">租金<i class="layui-icon layui-icon-tips field-tips" data-tips="该房间默认月租金（元），办理入住时可带出作为租金参考"></i></label>
                    <div class="layui-input-block">
                        <input type="number" name="rent" class="layui-input" value="0" min="0" step="0.01" placeholder="元/月" autocomplete="off" style="width:100%;max-width:300px;">
                    </div>
                </div>
            </div>
            <div class="layui-col-md4 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">押金<i class="layui-icon layui-icon-tips field-tips" data-tips="该房间默认押金（元），办理入住时可带出作为押金参考"></i></label>
                    <div class="layui-input-block">
                        <input type="number" name="deposit" class="layui-input" value="0" min="0" step="0.01" placeholder="元" autocomplete="off" style="width:100%;max-width:300px;">
                    </div>
                </div>
            </div>
            {{-- 备注 --}}
            <div class="layui-col-md12 layui-col-sm12">
                <div class="layui-form-item">
                    <label class="layui-form-label">备注<i class="layui-icon layui-icon-tips field-tips" data-tips="房间补充说明，如朝向、设施情况等"></i></label>
                    <div class="layui-input-block">
                        <textarea name="remark" class="layui-textarea" placeholder="请输入备注" rows="3" maxlength="255" style="width:100%;max-width:560px;"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-tab-item" id="tab-items">
        <div class="room-items-head">
            <div class="room-items-tip">勾选该房间配备的物品（如空调、冰箱、洗衣机等），保存后同步到房间物品清单：新勾选从仓库调入 1 件，取消勾选将房间内该物品全部退回仓库并生成流水；数量调整请到「物品台账」操作。</div>
            <div class="room-items-count">已选 <b id="roomItemSelectedCount">0</b> 项</div>
        </div>
        <div id="roomItemList"><div class="room-items-empty">加载物品中...</div></div>
    </div>
        </div>
    </div>

    <div class="bottom">
        <div class="button-container">
            <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSubmit" lay-submit lay-filter="submitForm">
                <i class="layui-icon layui-icon-ok"></i> 提交保存
            </button>
            <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                <i class="layui-icon layui-icon-refresh"></i> 重置
            </button>
        </div>
    </div>
</form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'element'], function () {
    var form = layui.form;
    var layer = layui.layer;
    var element = layui.element;
    var $ = layui.$;

    $(document).on('mouseenter', '.field-tips', function () {
        var $icon = $(this);
        if (!$icon.attr('data-tips')) { return; }
        layer.tips($icon.attr('data-tips'), $icon, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

    // Layui Tab 切换（房间信息 / 房间物品）：切换后重新渲染复选框，避免隐藏状态渲染异常
    element.render('tab', 'roomTabs');
    element.on('tab(roomTabs)', function () {
        form.render('checkbox', 'roomForm');
        updateRoomItemCount();
    });

    var recordId = {{ (int) $id }};
    var roomTypes = [];
    var detailLoaded = false;
    var detailFailed = false;
    var detailData = null;
    var roomItemOptions = [];
    var roomItemOptionsReady = false;
    var roomItemOptionsFailed = false;
    var roomItemSyncEnabled = false;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    top.location.href = '/admin/login?redirect=' + encodeURIComponent(top.location.pathname + top.location.search);
                });
            }
        }
    });

    function escapeHtml(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function fillSelect(selector, list, placeholder) {
        var html = '<option value="">' + placeholder + '</option>';
        (list || []).forEach(function (item) {
            html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>';
        });
        $(selector).html(html);
        form.render('select', 'roomForm');
    }

    function updateRoomItemCount() {
        $('#roomItemSelectedCount').text($('.room-item-check:checked').length);
    }

    // 渲染房间物品勾选（按分类分组；编辑时回显房间已配置物品）
    function renderRoomItems() {
        var box = $('#roomItemList');
        if (roomItemOptionsFailed) {
            roomItemSyncEnabled = false;
            box.html('<div class="room-items-empty">物品列表加载失败，请稍后重试或检查物品台账权限</div>');
            updateRoomItemCount();
            return;
        }
        if (!roomItemOptionsReady) { return; }

        if (recordId > 0 && !detailLoaded) {
            roomItemSyncEnabled = false;
            if (detailFailed) {
                box.html('<div class="room-items-empty">房间信息加载失败，暂不可配置房间物品，请关闭后重试</div>');
            }
            updateRoomItemCount();
            return;
        }

        var list = [];
        (roomItemOptions || []).forEach(function (o) {
            list.push({
                id: parseInt(o.id, 10),
                name: o.name || '',
                spec: o.spec || '',
                unit: o.unit || '',
                category_name: o.category_name || '未分类',
                stock_qty: parseInt(o.stock_qty || 0, 10),
                status: o.status === undefined || o.status === null ? 1 : parseInt(o.status, 10),
                room_qty: 0
            });
        });

        var existingRoomItems = {};
        if (detailData && detailData.room_items) {
            detailData.room_items.forEach(function (ri) {
                var item = ri.item || {};
                var qty = parseInt(ri.quantity || 0, 10);
                var itemId = parseInt(ri.item_id, 10);
                existingRoomItems[itemId] = qty;
                var found = null;
                for (var i = 0; i < list.length; i++) {
                    if (list[i].id === itemId) { found = list[i]; break; }
                }
                if (found) {
                    found.room_qty = qty;
                    if (item.status !== undefined && item.status !== null) { found.status = parseInt(item.status, 10); }
                } else {
                    list.push({
                        id: itemId,
                        name: item.name || ('物品#' + itemId),
                        spec: item.spec || '',
                        unit: item.unit || '',
                        category_name: (item.category && item.category.name) || '未分类',
                        stock_qty: parseInt(item.stock_qty || 0, 10),
                        status: item.status === undefined || item.status === null ? 1 : parseInt(item.status, 10),
                        room_qty: qty
                    });
                }
            });
        }

        roomItemSyncEnabled = true;

        if (!list.length) {
            box.html('<div class="room-items-empty">物品台账暂无可选物品，请先在「物品台账」中新增物品</div>');
            updateRoomItemCount();
            return;
        }

        // 按分类分组（保持接口返回顺序）
        var groups = [];
        var groupMap = {};
        list.forEach(function (item) {
            var key = item.category_name || '未分类';
            if (!groupMap[key]) {
                groupMap[key] = { name: key, items: [] };
                groups.push(groupMap[key]);
            }
            groupMap[key].items.push(item);
        });

        var html = '';
        groups.forEach(function (group) {
            html += '<div class="room-item-group"><div class="room-item-group-title">' + escapeHtml(group.name) + '</div><div class="room-item-grid">';
            group.items.forEach(function (item) {
                var inRoom = !!existingRoomItems[item.id];
                var checked = inRoom;
                var enabled = item.status === 1;
                var hasStock = item.stock_qty > 0;
                var canCheck = inRoom || (enabled && hasStock);
                var badges = '';
                if (!enabled) { badges += '<span class="ri-badge off">已停用</span>'; }
                if (item.room_qty > 0) { badges += '<span class="ri-badge room">房间在用 ' + item.room_qty + ' ' + escapeHtml(item.unit) + '</span>'; }
                if (enabled) {
                    if (hasStock) { badges += '<span class="ri-badge stock">在库 ' + item.stock_qty + ' ' + escapeHtml(item.unit) + '</span>'; }
                    else if (!inRoom) { badges += '<span class="ri-badge warn">仓库无库存</span>'; }
                }
                var subParts = [];
                if (item.spec) { subParts.push(item.spec); }
                subParts.push(item.category_name);
                var title = canCheck ? '' : '仓库无库存或物品已停用，请先在物品台账入库/启用';
                html += '<div class="room-item-tile' + (checked ? ' selected' : '') + (canCheck ? '' : ' disabled') + '"' + (title ? ' title="' + escapeHtml(title) + '"' : '') + '>' +
                    '<input type="checkbox" class="room-item-check" lay-skin="primary" lay-filter="roomItem" value="' + item.id + '" title=""' + (checked ? ' checked' : '') + (canCheck ? '' : ' disabled') + '>' +
                    '<div class="ri-text"><div class="ri-name">' + escapeHtml(item.name) + badges + '</div>' +
                    '<div class="ri-sub">' + escapeHtml(subParts.join(' · ')) + '</div></div></div>';
            });
            html += '</div></div>';
        });

        box.html(html);
        form.render('checkbox', 'roomForm');
        updateRoomItemCount();
    }

    // Layui 复选框选中事件：同步卡片选中态与计数
    form.on('checkbox(roomItem)', function (obj) {
        $(obj.elem).closest('.room-item-tile').toggleClass('selected', obj.elem.checked);
        updateRoomItemCount();
    });

    // 点击卡片文本区时联动触发布局内的 Layui 复选框
    $('#roomItemList').on('click', '.room-item-tile', function (e) {
        if ($(this).hasClass('disabled')) { return; }
        if ($(e.target).closest('.layui-form-checkbox').length) { return; }
        $(this).find('.layui-form-checkbox').trigger('click');
    });

    // 加载房间物品勾选列表（走房间权限接口，不要求物品台账权限）
    $.get('/admin/cmspro/dormitory/api/rooms/item-options', function (res) {
        if (res && res.code === 0 && res.data) {
            roomItemOptions = res.data;
            roomItemOptionsReady = true;
        } else {
            roomItemOptionsFailed = true;
            roomItemOptionsReady = false;
        }
        renderRoomItems();
    }).fail(function (xhr) {
        if (xhr && xhr.status === 401) { return; }
        roomItemOptionsFailed = true;
        roomItemOptionsReady = false;
        renderRoomItems();
    });

    // 加载楼层、房型下拉，并在编辑模式下回填
    var loaded = 0;
    function tryFillDetail() {
        loaded++;
        if (loaded < 2) { return; }
        if (recordId <= 0) { return; }

        $.get('/admin/cmspro/dormitory/api/rooms/' + recordId, function (res) {
            if (!res || res.code !== 0 || !res.data) {
                detailFailed = true;
                layer.msg((res && (res.message || res.msg)) || '数据加载失败', { icon: 2 });
                renderRoomItems();
                return;
            }
            var d = res.data;
            $('#floorSelect').val(String(d.floor_id));
            $('#roomTypeSelect').val(String(d.room_type_id));
            form.val('roomForm', {
                room_no: d.room_no,
                name: d.name,
                capacity: d.capacity,
                gender: String(d.gender),
                area: d.area,
                rent: d.rent,
                deposit: d.deposit,
                status: String(d.status),
                sort: d.sort,
                remark: d.remark
            });
            form.render();
            detailData = d;
            detailLoaded = true;
            renderRoomItems();
        }).fail(function (xhr) {
            if (xhr && xhr.status === 401) { return; }
            detailFailed = true;
            layer.msg('房间信息加载失败', { icon: 2 });
            renderRoomItems();
        });
    }

    $.get('/admin/cmspro/dormitory/api/floors/options', function (res) {
        if (res.code === 0) { fillSelect('#floorSelect', res.data, '请选择楼层'); }
        tryFillDetail();
    });
    $.get('/admin/cmspro/dormitory/api/room-types/options', function (res) {
        if (res.code === 0) {
            roomTypes = res.data || [];
            fillSelect('#roomTypeSelect', roomTypes, '请选择房型');
        }
        tryFillDetail();
    });

    // 选择房型时带出默认容量与租金押金（Layui 渲染后的下拉通过 select 事件触发；编辑回填期间不覆盖）
    form.on('select(roomTypeSelect)', function (obj) {
        if (detailLoaded) { return; }
        var tid = String(obj.value);
        for (var i = 0; i < roomTypes.length; i++) {
            if (String(roomTypes[i].id) === tid) {
                var rt = roomTypes[i];
                if (rt.capacity) { $('input[name="capacity"]').val(rt.capacity); }
                $('input[name="rent"]').val(rt.default_rent || 0);
                $('input[name="deposit"]').val(rt.default_deposit || 0);
                break;
            }
        }
    });

    form.on('submit(submitForm)', function (data) {
        var $submitBtn = $('#btnSubmit');
        if ($submitBtn.hasClass('layui-btn-disabled')) { return false; }
        var f = data.field;
        if (!f.floor_id) { layer.msg('请选择所属楼层', { icon: 2 }); return false; }
        if (!f.room_type_id) { layer.msg('请选择所属房型', { icon: 2 }); return false; }
        f.capacity = parseInt(f.capacity || 1, 10);
        f.gender = parseInt(f.gender || 0, 10);
        f.status = parseInt(f.status || 0, 10);
        f.area = parseFloat(f.area || 0);
        f.rent = parseFloat(f.rent || 0);
        f.deposit = parseFloat(f.deposit || 0);
        f.sort = parseInt(f.sort || 0, 10);

        // 房间物品勾选：仅物品列表与房间详情加载成功时提交同步
        if (roomItemSyncEnabled) {
            var itemIds = [];
            $('.room-item-check:checked').each(function () {
                itemIds.push(parseInt($(this).val(), 10));
            });
            f.item_ids = itemIds;
            f.sync_items = 1;
        }

        var url = '/admin/cmspro/dormitory/api/rooms';
        var method = 'POST';
        if (recordId > 0) {
            url = '/admin/cmspro/dormitory/api/rooms/' + recordId;
            method = 'PUT';
        }

        $submitBtn.addClass('layui-btn-disabled').prop('disabled', true);
        var loadIdx = layer.load(1);
        $.ajax({
            url: url,
            method: method,
            data: f,
            success: function (res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1500 }, function () {
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('roomTable'); }
                        parent.layer.close(parent.layer.getFrameIndex(window.name));
                    });
                } else {
                    $submitBtn.removeClass('layui-btn-disabled').prop('disabled', false);
                    layer.msg(res.message || res.msg || '保存失败', { icon: 2 });
                }
            },
            error: function (xhr) {
                layer.close(loadIdx);
                $submitBtn.removeClass('layui-btn-disabled').prop('disabled', false);
                if (xhr.status === 401) { return; }
                var res = xhr.responseJSON || {};
                if (!res.message && !res.msg && xhr.responseText) {
                    try { res = JSON.parse(xhr.responseText) || res; } catch (e) {}
                }
                layer.msg(res.message || res.msg || '保存失败', { icon: 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>