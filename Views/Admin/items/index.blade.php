<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>物品台账</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .action-box { padding: 20px 25px 10px; }
        .action-box .layui-form-item { margin-bottom: 15px; }
        .action-box .layui-form-label { width: 90px; padding: 9px 0; margin-right: 10px; box-sizing: border-box; text-align: left; white-space: nowrap; }
        .action-box .layui-input-block { margin-left: 100px; }
        .mv-table { width: 100%; border-collapse: collapse; }
        .mv-table th, .mv-table td { border: 1px solid #e6e6e6; padding: 7px 8px; font-size: 13px; text-align: left; }
        .mv-table th { background: whitesmoke; font-weight: 500; }
        .mv-wrap { padding: 15px; max-height: 520px; overflow-y: auto; }
        .mv-empty { color: #5f5f5f; padding: 20px 0; text-align: center; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm" id="searchForm" onsubmit="return false;">
                <div style="display: flex; flex-wrap: nowrap; align-items: center; gap: 10px; overflow: visible;">
                    <div class="layui-input-inline" style="width: 180px; margin-right: 0; flex: 0 0 auto;">
                        <input type="text" name="keyword" placeholder="物品名称 / 编码 / 规格" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-input-inline" style="width: 160px; margin-right: 0; flex: 0 0 auto;">
                        <select name="category_id" id="searchCategory" lay-search>
                            <option value="">全部物品分类</option>
                        </select>
                    </div>
                    <div class="layui-input-inline" style="width: 160px; margin-right: 0; flex: 0 0 auto;">
                        <select name="low_stock">
                            <option value="">全部库存</option>
                            <option value="1">仅看低库存预警</option>
                        </select>
                    </div>
                    <div class="layui-input-inline" style="width: 120px; margin-right: 0; flex: 0 0 auto;">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="1">启用</option>
                            <option value="0">停用</option>
                        </select>
                    </div>
                    <div style="flex: 0 0 auto; display: flex; gap: 10px;">
                        <button type="button" class="layui-btn layui-btn-md" id="btnSearch"><i class="layui-icon layui-icon-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-md layui-btn-primary" id="btnReset"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="itemTable" lay-filter="itemTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="toolbarTpl">
@verbatim
<div class="layui-btn-container">
    <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="add" data-permission="cmspro.dormitory.item.create">
        <i class="layui-icon layui-icon-add-1"></i> 新增物品
    </button>
    <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="batchDelete" data-permission="cmspro.dormitory.item.delete">
        <i class="layui-icon layui-icon-delete"></i> 批量删除
    </button>
</div>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'dropdown'], function () {
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var dropdown = layui.dropdown;
    var $ = layui.$;

    form.render();

    // 字段提示：名称右侧问号图标悬停展示 layer.tips
    $(document).on('mouseenter', '.field-tips', function () {
        var $icon = $(this);
        if (!$icon.attr('data-tips')) { return; }
        layer.tips($icon.attr('data-tips'), $icon, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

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

    function hasPermission(code) {
        if (typeof window.hasPermission === 'function') { return window.hasPermission(code); }
        if (typeof window.permissions === 'undefined' || !window.permissions) { return true; }
        if (window.permissions.indexOf('*') !== -1) { return true; }
        return window.permissions.indexOf(code) !== -1;
    }

    function applyPermission() {
        $('[data-permission]').each(function () {
            if (!hasPermission($(this).data('permission'))) { $(this).remove(); }
        });
    }

    function escapeHtml(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // 搜索区物品分类下拉（Layui 渲染，动态填充后重新渲染）
    $.get('/admin/cmspro/dormitory/api/item-categories/options', function (res) {
        if (res.code === 0 && res.data) {
            var html = '<option value="">全部物品分类</option>';
            res.data.forEach(function (item) { html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>'; });
            $('#searchCategory').html(html);
            form.render('select', 'searchForm');
        }
    });

    var MOVEMENT_TYPE = { 'in': '入库', 'assign': '调入房间', 'return': '退回仓库', 'repair': '报修', 'scrap': '报废', 'lost': '丢失', 'adjust': '盘点调整' };

    table.render({
        elem: '#itemTable',
        url: '/admin/cmspro/dormitory/api/items',
        method: 'get',
        toolbar: '#toolbarTpl',
        defaultToolbar: ['filter', 'exports', 'print'],
        skin: false,
        even: true,
        page: {
            curr: 1,
            limit: 20,
            limits: [10, 20, 50, 100],
            layout: ['count', 'prev', 'page', 'next', 'limit', 'skip'],
            groups: 5
        },
        parseData: function (res) {
            return { code: res.code, msg: res.msg || res.message || '', count: res.count, data: res.data };
        },
        request: { pageName: 'page', limitName: 'per_page' },
        response: { statusCode: 0 },
        done: function () {
            applyPermission();
            bindMoreDropdowns();
        },
        cols: [[
            { type: 'checkbox' },
            { field: 'id', title: 'ID', width: 70, sort: true },
            {
                field: 'category', title: '分类', width: 100,
                templet: function (d) { return d.category ? escapeHtml(d.category.name) : '-'; }
            },
            { field: 'name', title: '物品名称', minWidth: 130 },
            { field: 'code', title: '编码', width: 110 },
            { field: 'spec', title: '规格', width: 110 },
            { field: 'unit', title: '单位', width: 70 },
            { field: 'price', title: '单价(元)', width: 100 },
            {
                field: 'stock_qty', title: '仓库库存', width: 110, sort: true,
                templet: function (d) {
                    if (d.low_stock === 1) {
                        return '<span class="layui-badge layui-bg-red">' + d.stock_qty + '</span>';
                    }
                    return d.stock_qty;
                }
            },
            { field: 'room_qty', title: '房间在用', width: 100 },
            {
                field: 'status', title: '状态', width: 80,
                templet: function (d) {
                    return d.status === 1
                        ? '<span class="layui-badge layui-bg-green">启用</span>'
                        : '<span class="layui-badge layui-bg-gray">停用</span>';
                }
            },
            { field: 'create_time', title: '创建时间', width: 170, sort: true },
            {
                title: '操作', width: 230, fixed: 'right',
                templet: function (d) {
                    var html = '';
                    if (hasPermission('cmspro.dormitory.item.stock')) {
                        html += '<a class="layui-btn layui-btn-xs" lay-event="stockIn">入库</a>';
                    }
                    if (hasPermission('cmspro.dormitory.item.update')) {
                        html += '<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>';
                    }
                    html += '<a class="layui-btn layui-btn-xs layui-btn-primary item-more-btn" data-id="' + d.id + '">更多</a>';
                    return html;
                }
            }
        ]]
    });

    function currentWhere() {
        return {
            keyword: $('input[name="keyword"]').val(),
            category_id: $('select[name="category_id"]').val(),
            low_stock: $('select[name="low_stock"]').val(),
            status: $('select[name="status"]').val()
        };
    }

    $('#btnSearch').on('click', function () {
        table.reload('itemTable', { where: currentWhere(), page: { curr: 1 } });
    });

    $('#btnReset').on('click', function () {
        setTimeout(function () {
            form.render('select', 'searchForm');
            table.reload('itemTable', { where: currentWhere(), page: { curr: 1 } });
        }, 0);
    });

    function openForm(id) {
        if (id && !hasPermission('cmspro.dormitory.item.update')) { layer.msg('无编辑权限', { icon: 2 }); return; }
        if (!id && !hasPermission('cmspro.dormitory.item.create')) { layer.msg('无新增权限', { icon: 2 }); return; }
        layer.open({
            end: function () {
                table.reload('itemTable');
            },
            type: 2,
            title: id ? '编辑物品' : '新增物品',
            area: ['620px', '490px'],
            shade: [0.5, '#000'],
            shadeClose: false,
            closeBtn: 1,
            content: '/admin/cmspro/dormitory/items/form?id=' + id
        });
    }

    // 通用数量操作弹窗（入库 / 调拨 / 房间处理 / 盘点调整）
    function openQuantityAction(row, action) {
        if (!hasPermission('cmspro.dormitory.item.stock')) { layer.msg('无库存操作权限', { icon: 2 }); return; }
        var meta = {
            stockIn: { title: '物品入库 - ' + row.name, url: '/api/items/' + row.id + '/stock-in' },
            assign: { title: '调入房间 - ' + row.name, url: '/api/items/' + row.id + '/assign' },
            roomAction: { title: '房间物品处理 - ' + row.name, url: '/api/items/' + row.id + '/room-action' },
            adjust: { title: '盘点调整 - ' + row.name, url: '/api/items/' + row.id + '/adjust' }
        }[action];

        var html = '<div class="action-box"><form class="layui-form" lay-filter="actionForm" id="actionForm">';
        if (action === 'assign' || action === 'roomAction') {
            html += '<div class="layui-form-item"><label class="layui-form-label">房间</label><div class="layui-input-block" style="width: 180px;"><select name="room_id" id="actionRoom" lay-search><option value="">请选择房间</option></select></div></div>';
        }
        if (action === 'roomAction') {
            html += '<div class="layui-form-item"><label class="layui-form-label">处理方式</label><div class="layui-input-block" style="width: 120px;"><select name="type">'
                + '<option value="return">退回仓库</option><option value="repair">报修</option><option value="scrap">报废</option><option value="lost">丢失</option>'
                + '</select></div></div>';
        }
        html += '<div class="layui-form-item"><label class="layui-form-label">' + (action === 'adjust' ? '调整数量' : '数量') + (action === 'adjust' ? '<i class="layui-icon layui-icon-tips field-tips" data-tips="增加填正数，减少填负数（不改动房间在用量）"></i>' : '') + '</label><div class="layui-input-block"><input type="number" name="quantity" class="layui-input" min="' + (action === 'adjust' ? '-999999' : '1') + '" value="1" autocomplete="off"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">备注</label><div class="layui-input-block"><textarea name="remark" class="layui-textarea" rows="2" maxlength="255" placeholder="请输入备注（选填）"></textarea></div></div>';
        html += '</form></div>';

        layer.open({
            end: function () {
                table.reload('itemTable');
            },
            type: 1,
            title: meta.title,
            area: ['500px', action === 'assign' || action === 'roomAction' ? '440px' : '400px'],
            shade: [0.5, '#000'],
            shadeClose: false,
            closeBtn: 1,
            content: html,
            btn: ['确定', '取消'],
            success: function () {
                form.render(null, 'actionForm');
                if (action === 'assign' || action === 'roomAction') {
                    $.get('/admin/cmspro/dormitory/api/rooms/options', function (res) {
                        if (res.code === 0 && res.data) {
                            var opt = '<option value="">请选择房间</option>';
                            res.data.forEach(function (r) { opt += '<option value="' + r.id + '">' + escapeHtml(r.label) + '</option>'; });
                            $('#actionRoom').html(opt);
                            form.render('select', 'actionForm');
                        }
                    });
                }
            },
            yes: function (index) {
                var data = {
                    quantity: $('#actionForm input[name="quantity"]').val(),
                    remark: $('#actionForm textarea[name="remark"]').val()
                };
                if (action === 'assign' || action === 'roomAction') {
                    data.room_id = $('#actionRoom').val();
                    if (!data.room_id) { layer.msg('请选择房间', { icon: 2 }); return; }
                }
                if (action === 'roomAction') {
                    data.type = $('#actionForm select[name="type"]').val();
                }
                if (!data.quantity || parseInt(data.quantity, 10) === 0) { layer.msg('请填写正确的数量', { icon: 2 }); return; }

        var loadIdx = layer.load(1);
        $.ajax({
                    url: '/admin/cmspro/dormitory' + meta.url,
                    method: 'POST',
                    data: data,
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg(res.message || '操作成功', { icon: 1, time: 1500 }, function () {
                                layer.close(index);
                            });
                        } else {
                            layer.msg(res.message || res.msg || '操作失败', { icon: 2, time: 2500 });
                        }
                    },
                    error: function (xhr) {
                        layer.close(loadIdx);
                        if (xhr.status === 401) { return; }
                        var res = xhr.responseJSON || {};
                        if (!res.message && !res.msg && xhr.responseText) {
                            try { res = JSON.parse(xhr.responseText) || res; } catch (e) {}
                        }
                        layer.msg(res.message || res.msg || '操作失败', { icon: 2, time: 2500 });
                    }
                });
            }
        });
    }

    // 查看单个物品出入库流水
    function openMovements(row) {
        var loadIdx = layer.load(1);
        $.get('/admin/cmspro/dormitory/api/items/' + row.id + '/movements', { per_page: 100 }, function (res) {
            layer.close(loadIdx);
            if (res.code !== 0) {
                layer.msg(res.message || res.msg || '加载失败', { icon: 2 });
                return;
            }
            var list = res.data || [];
            var html = '<div class="mv-wrap">';
            if (list.length === 0) {
                html += '<div class="mv-empty">暂无出入库记录</div>';
            } else {
                html += '<table class="mv-table"><tr><th>时间</th><th>类型</th><th>数量</th><th>变动前</th><th>变动后</th><th>操作人</th><th>备注</th></tr>';
                list.forEach(function (m) {
                    html += '<tr><td>' + escapeHtml(m.create_time || '') + '</td><td>' + (MOVEMENT_TYPE[m.type] || m.type) + '</td><td>' + m.quantity + '</td><td>' + m.before_stock + '</td><td>' + m.after_stock + '</td><td>' + escapeHtml(m.operator_name || '-') + '</td><td>' + escapeHtml(m.remark || '-') + '</td></tr>';
                });
                html += '</table>';
            }
            html += '</div>';
            layer.open({
                end: function () {
                    table.reload('itemTable');
                },
                type: 1,
                title: '出入库流水 - ' + escapeHtml(row.name),
                area: ['860px', '560px'],
                shade: [0.5, '#000'],
                shadeClose: false,
                closeBtn: 1,
                content: html
            });
        }).fail(function (xhr) {
            layer.close(loadIdx);
            if (xhr && xhr.status === 401) { return; }
            var res = xhr.responseJSON || {};
            if (!res.message && !res.msg && xhr.responseText) {
                try { res = JSON.parse(xhr.responseText) || res; } catch (e) {}
            }
            layer.msg(res.message || res.msg || '加载失败', { icon: 2 });
        });
    }

    // 「更多」下拉菜单项（按权限过滤）
    function buildMoreMenu() {
        var menu = [];
        if (hasPermission('cmspro.dormitory.item.stock')) {
            menu.push({ id: 'assign', title: '调入房间' });
            menu.push({ id: 'roomAction', title: '房间物品处理' });
            menu.push({ id: 'adjust', title: '盘点调整' });
        }
        if (hasPermission('cmspro.dormitory.movement.view')) {
            menu.push({ id: 'movements', title: '查看出入库流水' });
        }
        if (hasPermission('cmspro.dormitory.item.delete')) {
            menu.push({ id: 'delete', title: '删除物品' });
        }
        return menu;
    }

    function handleMoreAction(row, act) {
        if (act === 'movements') {
            openMovements(row);
        } else if (act === 'delete') {
            confirmDelete(row);
        } else {
            openQuantityAction(row, act);
        }
    }

    // 操作列「更多」：点击按钮展开下拉菜单
    function bindMoreDropdowns() {
        var rows = table.cache['itemTable'] || [];
        var rowMap = {};
        rows.forEach(function (r) { rowMap[r.id] = r; });
        $('.item-more-btn').each(function () {
            var $btn = $(this);
            if ($btn.data('dropdown-ready')) { return; }
            var row = rowMap[parseInt($btn.attr('data-id'), 10)];
            if (!row) { return; }
            var menu = buildMoreMenu();
            if (menu.length === 0) {
                $btn.on('click', function () { layer.msg('暂无可执行操作', { icon: 0 }); });
                $btn.data('dropdown-ready', true);
                return;
            }
            dropdown.render({
                elem: this,
                data: menu,
                trigger: 'click',
                click: function (item) {
                    handleMoreAction(row, item.id);
                }
            });
            $btn.data('dropdown-ready', true);
        });
    }

    function confirmDelete(row) {
        layer.confirm('确定删除物品【' + row.name + '】吗？仓库有库存或房间正在使用时不可删除。', { icon: 3, title: '确认删除' }, function (index) {
        var loadIdx = layer.load(1);
        $.ajax({
                url: '/admin/cmspro/dormitory/api/items/' + row.id,
                method: 'DELETE',
                success: function (res) {
                    layer.close(loadIdx);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1500 }, function () {
                            table.reload('itemTable');
                        });
                    } else {
                        layer.msg(res.message || res.msg || '删除失败', { icon: 2 });
                    }
                },
                error: function (xhr) {
                    layer.close(loadIdx);
                    if (xhr.status === 401) { return; }
                    var res = xhr.responseJSON || {};
                    if (!res.message && !res.msg && xhr.responseText) {
                        try { res = JSON.parse(xhr.responseText) || res; } catch (e) {}
                    }
                    layer.msg(res.message || res.msg || '删除失败', { icon: 2 });
                }
            });
            layer.close(index);
        });
    }

    table.on('toolbar(itemTable)', function (obj) {
        if (obj.event === 'add') {
            openForm(0);
        } else if (obj.event === 'batchDelete') {
            if (!hasPermission('cmspro.dormitory.item.delete')) { layer.msg('无删除权限', { icon: 2 }); return; }
            var checked = table.checkStatus(obj.config.id).data;
            if (checked.length === 0) { layer.msg('请选择要删除的物品', { icon: 2 }); return; }
            layer.confirm('确定删除选中的 ' + checked.length + ' 种物品吗？', { icon: 3, title: '确认删除' }, function (index) {
        var loadIdx = layer.load(1);
        $.ajax({
                    url: '/admin/cmspro/dormitory/api/items/batch-delete',
                    method: 'POST',
                    traditional: true,
                    data: { ids: checked.map(function (item) { return item.id; }) },
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg(res.message || '删除成功', { icon: 1, time: 1500 }, function () {
                                table.reload('itemTable');
                            });
                        } else {
                            layer.msg(res.message || res.msg || '删除失败', { icon: 2 });
                        }
                    },
                    error: function (xhr) {
                        layer.close(loadIdx);
                        if (xhr.status === 401) { return; }
                        var res = xhr.responseJSON || {};
                        if (!res.message && !res.msg && xhr.responseText) {
                            try { res = JSON.parse(xhr.responseText) || res; } catch (e) {}
                        }
                        layer.msg(res.message || res.msg || '删除失败', { icon: 2 });
                    }
                });
                layer.close(index);
            });
        }
    });

    table.on('tool(itemTable)', function (obj) {
        var row = obj.data;
        if (obj.event === 'edit') {
            openForm(row.id);
        } else if (obj.event === 'stockIn') {
            openQuantityAction(row, 'stockIn');
        }
    });
});
</script>
</body>
</html>