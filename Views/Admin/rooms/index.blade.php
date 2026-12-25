<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>房间管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .room-detail { padding: 15px 20px; }
        .room-detail h3 { font-size: 16px; margin: 15px 0 10px; color: #5f5f5f; }
        .room-detail h3:first-child { margin-top: 0; }
        .room-detail table { width: 100%; border-collapse: collapse; }
        .room-detail th, .room-detail td { border: 1px solid #e6e6e6; padding: 8px 10px; text-align: left; font-size: 13px; }
        .room-detail th { background: whitesmoke; font-weight: 500; }
        .room-detail .empty-tip { color: #5f5f5f; padding: 10px 0; font-size: 13px; }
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
                        <input type="text" name="keyword" placeholder="房间号 / 房间名称" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-input-inline" style="width: 160px; margin-right: 0; flex: 0 0 auto;">
                        <select name="floor_id" id="searchFloor" lay-search>
                            <option value="">全部楼层</option>
                        </select>
                    </div>
                    <div class="layui-input-inline" style="width: 160px; margin-right: 0; flex: 0 0 auto;">
                        <select name="room_type_id" id="searchRoomType" lay-search>
                            <option value="">全部房型</option>
                        </select>
                    </div>
                    <div class="layui-input-inline" style="width: 120px; margin-right: 0; flex: 0 0 auto;">
                        <select name="status">
                            <option value="">全部房态</option>
                            <option value="0">空闲</option>
                            <option value="1">在住</option>
                            <option value="2">维修</option>
                            <option value="3">停用</option>
                        </select>
                    </div>
                    <div class="layui-input-inline" style="width: 120px; margin-right: 0; flex: 0 0 auto;">
                        <select name="gender">
                            <option value="">全部性别</option>
                            <option value="0">不限</option>
                            <option value="1">男生</option>
                            <option value="2">女生</option>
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
            <table id="roomTable" lay-filter="roomTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="toolbarTpl">
@verbatim
<div class="layui-btn-container">
    <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="add" data-permission="cmspro.dormitory.room.create">
        <i class="layui-icon layui-icon-add-1"></i> 新增房间
    </button>
    <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="batchDelete" data-permission="cmspro.dormitory.room.delete">
        <i class="layui-icon layui-icon-delete"></i> 批量删除
    </button>
</div>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer'], function () {
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var $ = layui.$;

    form.render();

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

    // 搜索区楼层 / 房型下拉（Layui 渲染，动态填充后重新渲染）
    $.get('/admin/cmspro/dormitory/api/floors/options', function (res) {
        if (res.code === 0 && res.data) {
            var html = '<option value="">全部楼层</option>';
            res.data.forEach(function (item) { html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>'; });
            $('#searchFloor').html(html);
            form.render('select', 'searchForm');
        }
    });
    $.get('/admin/cmspro/dormitory/api/room-types/options', function (res) {
        if (res.code === 0 && res.data) {
            var html = '<option value="">全部房型</option>';
            res.data.forEach(function (item) { html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>'; });
            $('#searchRoomType').html(html);
            form.render('select', 'searchForm');
        }
    });

    var STATUS_MAP = {
        0: { text: '空闲', cls: 'layui-bg-green' },
        1: { text: '在住', cls: 'layui-bg-blue' },
        2: { text: '维修', cls: 'layui-bg-orange' },
        3: { text: '停用', cls: 'layui-bg-gray' }
    };
    var GENDER_MAP = { 0: '不限', 1: '男生', 2: '女生' };

    table.render({
        elem: '#roomTable',
        url: '/admin/cmspro/dormitory/api/rooms',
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
        },
        cols: [[
            { type: 'checkbox' },
            { field: 'id', title: 'ID', width: 70, sort: true },
            {
                field: 'floor', title: '楼层', width: 150,
                templet: function (d) {
                    if (!d.floor) { return '-'; }
                    return escapeHtml((d.floor.building ? d.floor.building + ' ' : '') + d.floor.name);
                }
            },
            { field: 'room_no', title: '房间号', minWidth: 100 },
            {
                field: 'room_type', title: '房型', width: 110,
                templet: function (d) { return d.room_type ? escapeHtml(d.room_type.name) : '-'; }
            },
            {
                field: 'capacity', title: '在住/容量', width: 100,
                templet: function (d) { return (d.occupied || 0) + ' / ' + (d.capacity || 0); }
            },
            {
                field: 'gender', title: '性别限制', width: 90,
                templet: function (d) { return GENDER_MAP[d.gender] || '不限'; }
            },
            { field: 'rent', title: '租金(元)', width: 100 },
            { field: 'deposit', title: '押金(元)', width: 100 },
            {
                field: 'status', title: '房态', width: 90,
                templet: function (d) {
                    var s = STATUS_MAP[d.status] || { text: '未知', cls: 'layui-bg-gray' };
                    return '<span class="layui-badge ' + s.cls + '">' + s.text + '</span>';
                }
            },
            { field: 'create_time', title: '创建时间', width: 170, sort: true },
            {
                title: '操作', width: 180, fixed: 'right',
                templet: function (d) {
                    var html = '';
                    if (hasPermission('cmspro.dormitory.room.view')) {
                        html += '<a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>';
                    }
                    if (hasPermission('cmspro.dormitory.room.update')) {
                        html += '<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>';
                    }
                    if (hasPermission('cmspro.dormitory.room.delete')) {
                        html += '<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>';
                    }
                    return html;
                }
            }
        ]]
    });

    function currentWhere() {
        return {
            keyword: $('input[name="keyword"]').val(),
            floor_id: $('select[name="floor_id"]').val(),
            room_type_id: $('select[name="room_type_id"]').val(),
            status: $('select[name="status"]').val(),
            gender: $('select[name="gender"]').val()
        };
    }

    $('#btnSearch').on('click', function () {
        table.reload('roomTable', { where: currentWhere(), page: { curr: 1 } });
    });

    $('#btnReset').on('click', function () {
        setTimeout(function () {
            form.render('select', 'searchForm');
            table.reload('roomTable', { where: currentWhere(), page: { curr: 1 } });
        }, 0);
    });

    function openForm(id) {
        if (id && !hasPermission('cmspro.dormitory.room.update')) { layer.msg('无编辑权限', { icon: 2 }); return; }
        if (!id && !hasPermission('cmspro.dormitory.room.create')) { layer.msg('无新增权限', { icon: 2 }); return; }
        layer.open({
            end: function () {
                table.reload('roomTable');
            },
            type: 2,
            title: id ? '编辑房间' : '新增房间',
            area: ['1020px', '500px'],
            shade: [0.5, '#000'],
            shadeClose: false,
            closeBtn: 1,
            content: '/admin/cmspro/dormitory/rooms/form?id=' + id
        });
    }

    // 房间详情：在住人员 + 房间物品
    function openDetail(id) {
        if (!hasPermission('cmspro.dormitory.room.view')) { layer.msg('无查看权限', { icon: 2 }); return; }
        var loadIdx = layer.load(1);
        $.get('/admin/cmspro/dormitory/api/rooms/' + id, function (res) {
            layer.close(loadIdx);
            if (res.code !== 0 || !res.data) {
                layer.msg(res.message || res.msg || '加载失败', { icon: 2 });
                return;
            }
            var d = res.data;
            var floorName = d.floor ? ((d.floor.building ? d.floor.building + ' ' : '') + d.floor.name) : '-';
            var typeName = d.room_type ? d.room_type.name : '-';
            var statusInfo = STATUS_MAP[d.status] || { text: '未知', cls: 'layui-bg-gray' };

            var html = '<div class="room-detail">';
            html += '<h3>房间信息</h3><table>';
            html += '<tr><th style="width:110px;">楼层</th><td>' + escapeHtml(floorName) + '</td><th style="width:110px;">房间号</th><td>' + escapeHtml(d.room_no) + '</td></tr>';
            html += '<tr><th>房型</th><td>' + escapeHtml(typeName) + '</td><th>房态</th><td><span class="layui-badge ' + statusInfo.cls + '">' + statusInfo.text + '</span></td></tr>';
            html += '<tr><th>在住/容量</th><td>' + (d.occupied || 0) + ' / ' + (d.capacity || 0) + '（剩余 ' + (d.available_beds || 0) + '）</td><th>性别限制</th><td>' + (GENDER_MAP[d.gender] || '不限') + '</td></tr>';
            html += '<tr><th>租金</th><td>' + escapeHtml(d.rent) + ' 元</td><th>押金</th><td>' + escapeHtml(d.deposit) + ' 元</td></tr>';
            html += '<tr><th>面积</th><td>' + (d.area ? escapeHtml(d.area) + ' ㎡' : '-') + '</td><th>备注</th><td>' + escapeHtml(d.remark || '-') + '</td></tr>';
            html += '</table>';

            html += '<h3>当前在住人员（' + ((d.active_checkins || []).length) + ' 人）</h3>';
            if (d.active_checkins && d.active_checkins.length > 0) {
                html += '<table><tr><th>姓名</th><th>性别</th><th>联系电话</th><th>床位</th><th>入住日期</th><th>预计退宿</th></tr>';
                d.active_checkins.forEach(function (c) {
                    var r = c.resident || {};
                    var g = r.gender === 1 ? '男' : (r.gender === 2 ? '女' : '未知');
                    html += '<tr><td>' + escapeHtml(r.name || '-') + '</td><td>' + g + '</td><td>' + escapeHtml(r.phone || '-') + '</td><td>' + escapeHtml(c.bed_no || '-') + '</td><td>' + escapeHtml(c.checkin_date || '-') + '</td><td>' + escapeHtml(c.expected_checkout_date || '-') + '</td></tr>';
                });
                html += '</table>';
            } else {
                html += '<div class="empty-tip">当前房间暂无在住人员</div>';
            }

            html += '<h3>房间物品配置</h3>';
            if (d.room_items && d.room_items.length > 0) {
                html += '<table><tr><th>物品名称</th><th>分类</th><th>数量</th><th>单位</th><th>规格</th></tr>';
                d.room_items.forEach(function (ri) {
                    var item = ri.item || {};
                    var cat = item.category ? item.category.name : '-';
                    html += '<tr><td>' + escapeHtml(item.name || '-') + '</td><td>' + escapeHtml(cat) + '</td><td>' + (ri.quantity || 0) + '</td><td>' + escapeHtml(item.unit || '-') + '</td><td>' + escapeHtml(item.spec || '-') + '</td></tr>';
                });
                html += '</table>';
            } else {
                html += '<div class="empty-tip">该房间尚未配置物品，可在「物品台账」中调入</div>';
            }
            html += '</div>';

            layer.open({
                end: function () {
                    table.reload('roomTable');
                },
                type: 1,
                title: '房间详情 - ' + escapeHtml(d.room_no),
                area: ['760px', '620px'],
                shade: [0.5, '#000'],
                shadeClose: false,
                closeBtn: 1,
                content: html
            });
        }).fail(function (xhr) {
            layer.close(loadIdx);
            if (xhr && xhr.status === 401) { return; }
            layer.msg('加载失败', { icon: 2 });
        });
    }

    table.on('toolbar(roomTable)', function (obj) {
        if (obj.event === 'add') {
            openForm(0);
        } else if (obj.event === 'batchDelete') {
            if (!hasPermission('cmspro.dormitory.room.delete')) { layer.msg('无删除权限', { icon: 2 }); return; }
            var checked = table.checkStatus(obj.config.id).data;
            if (checked.length === 0) { layer.msg('请选择要删除的房间', { icon: 2 }); return; }
            layer.confirm('确定删除选中的 ' + checked.length + ' 个房间吗？', { icon: 3, title: '确认删除' }, function (index) {
        var loadIdx = layer.load(1);
        $.ajax({
                    url: '/admin/cmspro/dormitory/api/rooms/batch-delete',
                    method: 'POST',
                    traditional: true,
                    data: { ids: checked.map(function (item) { return item.id; }) },
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg(res.message || '删除成功', { icon: 1, time: 1500 }, function () {
                                table.reload('roomTable');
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

    table.on('tool(roomTable)', function (obj) {
        var row = obj.data;
        if (obj.event === 'detail') {
            openDetail(row.id);
        } else if (obj.event === 'edit') {
            openForm(row.id);
        } else if (obj.event === 'del') {
            if (!hasPermission('cmspro.dormitory.room.delete')) { layer.msg('无删除权限', { icon: 2 }); return; }
            layer.confirm('确定删除房间【' + row.room_no + '】吗？', { icon: 3, title: '确认删除' }, function (index) {
        var loadIdx = layer.load(1);
        $.ajax({
                    url: '/admin/cmspro/dormitory/api/rooms/' + row.id,
                    method: 'DELETE',
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1500 }, function () {
                                table.reload('roomTable');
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
});
</script>
</body>
</html>