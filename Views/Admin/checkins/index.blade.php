<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>入住登记</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .checkout-box { padding: 20px 25px 10px; }
        .checkout-person { padding: 9px 0; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm" id="searchForm" onsubmit="return false;">
                <div style="display: flex; flex-wrap: nowrap; align-items: center; gap: 10px; overflow: visible;">
                    <div class="layui-input-inline" style="width: 200px; margin-right: 0; flex: 0 0 auto;">
                        <input type="text" name="keyword" placeholder="姓名 / 电话 / 房间号" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-input-inline" style="width: 160px; margin-right: 0; flex: 0 0 auto;">
                        <select name="floor_id" id="searchFloor" lay-search>
                            <option value="">全部楼层</option>
                        </select>
                    </div>
                    <div class="layui-input-inline" style="width: 150px; margin-right: 0; flex: 0 0 auto;">
                        <select name="status">
                            <option value="">全部入住状态</option>
                            <option value="1">在住</option>
                            <option value="2">已退宿</option>
                        </select>
                    </div>
                    <div class="layui-input-inline" style="width: 150px; margin-right: 0; flex: 0 0 auto;">
                        <select name="deposit_status">
                            <option value="">全部押金状态</option>
                            <option value="0">未收</option>
                            <option value="1">已收</option>
                            <option value="2">已退</option>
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
            <table id="checkinTable" lay-filter="checkinTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="toolbarTpl">
@verbatim
<div class="layui-btn-container">
    <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="add" data-permission="cmspro.dormitory.checkin.create">
        <i class="layui-icon layui-icon-add-1"></i> 办理入住
    </button>
    <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="batchDelete" data-permission="cmspro.dormitory.checkin.delete">
        <i class="layui-icon layui-icon-delete"></i> 批量删除
    </button>
</div>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'laydate'], function () {
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var laydate = layui.laydate;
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

    $.get('/admin/cmspro/dormitory/api/floors/options', function (res) {
        if (res.code === 0 && res.data) {
            var html = '<option value="">全部楼层</option>';
            res.data.forEach(function (item) { html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>'; });
            $('#searchFloor').html(html);
            form.render('select', 'searchForm');
        }
    });

    var DEPOSIT_MAP = { 0: '未收', 1: '已收', 2: '已退' };

    table.render({
        elem: '#checkinTable',
        url: '/admin/cmspro/dormitory/api/checkins',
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
                field: 'resident', title: '入住人', width: 110,
                templet: function (d) { return escapeHtml(d.resident ? d.resident.name : '-'); }
            },
            {
                field: 'phone', title: '联系电话', width: 130,
                templet: function (d) { return escapeHtml(d.resident && d.resident.phone ? d.resident.phone : '-'); }
            },
            {
                field: 'room', title: '房间', minWidth: 220,
                templet: function (d) {
                    if (!d.room) { return '-'; }
                    var f = d.room.floor ? ((d.room.floor.building ? d.room.floor.building + ' ' : '') + d.room.floor.name) : '';
                    return escapeHtml((f ? f + ' ' : '') + d.room.room_no);
                }
            },
            { field: 'bed_no', title: '床位', width: 80 },
            { field: 'checkin_date', title: '入住日期', width: 110 },
            { field: 'expected_checkout_date', title: '预计退宿', width: 110 },
            { field: 'checkout_date', title: '实际退宿', width: 110 },
            { field: 'rent', title: '租金(元)', width: 100 },
            { field: 'deposit', title: '押金(元)', width: 100 },
            {
                field: 'deposit_status', title: '押金状态', width: 90,
                templet: function (d) { return DEPOSIT_MAP[d.deposit_status] || '未收'; }
            },
            {
                field: 'status', title: '状态', width: 90,
                templet: function (d) {
                    return d.status === 1
                        ? '<span class="layui-badge layui-bg-green">在住</span>'
                        : '<span class="layui-badge layui-bg-gray">已退宿</span>';
                }
            },
            {
                title: '操作', width: 190, fixed: 'right',
                templet: function (d) {
                    var html = '';
                    if (d.status === 1 && hasPermission('cmspro.dormitory.checkin.update')) {
                        html += '<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="checkout">退宿</a>';
                    }
                    if (hasPermission('cmspro.dormitory.checkin.update')) {
                        html += '<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>';
                    }
                    if (hasPermission('cmspro.dormitory.checkin.delete')) {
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
            status: $('select[name="status"]').val(),
            deposit_status: $('select[name="deposit_status"]').val()
        };
    }

    $('#btnSearch').on('click', function () {
        table.reload('checkinTable', { where: currentWhere(), page: { curr: 1 } });
    });

    $('#btnReset').on('click', function () {
        setTimeout(function () {
            form.render('select', 'searchForm');
            table.reload('checkinTable', { where: currentWhere(), page: { curr: 1 } });
        }, 0);
    });

    function openForm(id) {
        if (id && !hasPermission('cmspro.dormitory.checkin.update')) { layer.msg('无编辑权限', { icon: 2 }); return; }
        if (!id && !hasPermission('cmspro.dormitory.checkin.create')) { layer.msg('无办理入住权限', { icon: 2 }); return; }
        layer.open({
            end: function () {
                table.reload('checkinTable');
            },
            type: 2,
            title: id ? '编辑入住记录' : '办理入住',
            area: ['1020px', '490px'],
            shade: [0.5, '#000'],
            shadeClose: false,
            closeBtn: 1,
            content: '/admin/cmspro/dormitory/checkins/form?id=' + id
        });
    }

    // 办理退宿弹窗
    function openCheckout(row) {
        if (!hasPermission('cmspro.dormitory.checkin.update')) { layer.msg('无办理退宿权限', { icon: 2 }); return; }
        var residentName = row.resident ? row.resident.name : ('人员#' + row.resident_id);
        var roomNo = row.room ? row.room.room_no : ('房间#' + row.room_id);
        var today = new Date();
        var todayStr = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

        var html = '<div class="checkout-box"><form class="layui-form" lay-filter="checkoutForm" id="checkoutForm">'
            + '<div class="layui-form-item"><label class="layui-form-label">退宿人员</label><div class="layui-input-block"><div class="checkout-person">' + escapeHtml(residentName) + '（' + escapeHtml(roomNo) + '）</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">退宿日期</label><div class="layui-input-block"><input type="text" name="checkout_date" id="checkoutDate" class="layui-input" value="' + todayStr + '" readonly autocomplete="off"></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">押金状态</label><div class="layui-input-block" style="width: 120px;"><select name="deposit_status">'
            + '<option value="0"' + (row.deposit_status === 0 ? ' selected' : '') + '>未收</option>'
            + '<option value="1"' + (row.deposit_status === 1 ? ' selected' : '') + '>已收</option>'
            + '<option value="2"' + (row.deposit_status === 2 ? ' selected' : '') + '>已退</option>'
            + '</select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">备注</label><div class="layui-input-block"><textarea name="remark" class="layui-textarea" placeholder="退宿备注（选填）" rows="3" maxlength="255"></textarea></div></div>'
            + '</form></div>';

        layer.open({
            end: function () {
                table.reload('checkinTable');
            },
            type: 1,
            title: '办理退宿',
            area: ['520px', '400px'],
            shade: [0.5, '#000'],
            shadeClose: false,
            closeBtn: 1,
            content: html,
            btn: ['确认退宿', '取消'],
            success: function () {
                form.render(null, 'checkoutForm');
                laydate.render({ elem: '#checkoutDate' });
            },
            yes: function (index) {
                var data = {
                    checkout_date: $('#checkoutDate').val(),
                    deposit_status: $('#checkoutForm select[name="deposit_status"]').val(),
                    remark: $('#checkoutForm textarea[name="remark"]').val()
                };
        var loadIdx = layer.load(1);
        $.ajax({
                    url: '/admin/cmspro/dormitory/api/checkins/' + row.id + '/checkout',
                    method: 'POST',
                    data: data,
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg('已办理退宿', { icon: 1, time: 1500 }, function () {
                                layer.close(index);
                            });
                        } else {
                            layer.msg(res.message || res.msg || '退宿失败', { icon: 2 });
                        }
                    },
                    error: function (xhr) {
                        layer.close(loadIdx);
                        if (xhr.status === 401) { return; }
                        var res = xhr.responseJSON || {};
                        if (!res.message && !res.msg && xhr.responseText) {
                            try { res = JSON.parse(xhr.responseText) || res; } catch (e) {}
                        }
                        layer.msg(res.message || res.msg || '退宿失败', { icon: 2 });
                    }
                });
            }
        });
    }

    table.on('toolbar(checkinTable)', function (obj) {
        if (obj.event === 'add') {
            openForm(0);
        } else if (obj.event === 'batchDelete') {
            if (!hasPermission('cmspro.dormitory.checkin.delete')) { layer.msg('无删除权限', { icon: 2 }); return; }
            var checked = table.checkStatus(obj.config.id).data;
            if (checked.length === 0) { layer.msg('请选择要删除的入住记录', { icon: 2 }); return; }
            layer.confirm('确定删除选中的 ' + checked.length + ' 条入住记录吗？', { icon: 3, title: '确认删除' }, function (index) {
        var loadIdx = layer.load(1);
        $.ajax({
                    url: '/admin/cmspro/dormitory/api/checkins/batch-delete',
                    method: 'POST',
                    traditional: true,
                    data: { ids: checked.map(function (item) { return item.id; }) },
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg(res.message || '删除成功', { icon: 1, time: 1500 }, function () {
                                table.reload('checkinTable');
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

    table.on('tool(checkinTable)', function (obj) {
        var row = obj.data;
        if (obj.event === 'edit') {
            openForm(row.id);
        } else if (obj.event === 'checkout') {
            openCheckout(row);
        } else if (obj.event === 'del') {
            if (!hasPermission('cmspro.dormitory.checkin.delete')) { layer.msg('无删除权限', { icon: 2 }); return; }
            layer.confirm('确定删除该入住记录吗？删除后房间在住人数会同步刷新。', { icon: 3, title: '确认删除' }, function (index) {
        var loadIdx = layer.load(1);
        $.ajax({
                    url: '/admin/cmspro/dormitory/api/checkins/' + row.id,
                    method: 'DELETE',
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1500 }, function () {
                                table.reload('checkinTable');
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