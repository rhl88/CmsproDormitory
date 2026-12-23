<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>出入库记录</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" id="searchForm" onsubmit="return false;">
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md3 layui-col-sm6 layui-col-xs12">
                        <div class="layui-input-inline" style="width:100%;">
                            <input type="text" name="keyword" placeholder="物品名称 / 编码 / 备注" class="layui-input" autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-col-md3 layui-col-sm6 layui-col-xs12">
                        <div class="layui-input-inline" style="width:100%;">
                            <select name="item_id" id="searchItem" lay-ignore>
                                <option value="">全部物品</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-col-md3 layui-col-sm6 layui-col-xs12">
                        <div class="layui-input-inline" style="width:100%;">
                            <select name="room_id" id="searchRoom" lay-ignore>
                                <option value="">全部房间</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-col-md3 layui-col-sm6 layui-col-xs12">
                        <div class="layui-input-inline" style="width:100%;">
                            <select name="type">
                                <option value="">全部变动类型</option>
                                <option value="in">入库</option>
                                <option value="assign">调入房间</option>
                                <option value="return">退回仓库</option>
                                <option value="repair">报修</option>
                                <option value="scrap">报废</option>
                                <option value="lost">丢失</option>
                                <option value="adjust">盘点调整</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-col-md3 layui-col-sm6 layui-col-xs12">
                        <button type="button" class="layui-btn layui-btn-md" id="btnSearch"><i class="layui-icon layui-icon-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-md layui-btn-primary" id="btnReset"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="movementTable" lay-filter="movementTable"></table>
        </div>
    </div>
</div>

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

    function escapeHtml(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    var TYPE_MAP = {
        'in': { text: '入库', cls: 'layui-bg-green' },
        'assign': { text: '调入房间', cls: 'layui-bg-blue' },
        'return': { text: '退回仓库', cls: 'layui-bg-cyan' },
        'repair': { text: '报修', cls: 'layui-bg-orange' },
        'scrap': { text: '报废', cls: 'layui-bg-gray' },
        'lost': { text: '丢失', cls: 'layui-bg-red' },
        'adjust': { text: '盘点调整', cls: 'layui-bg-blue' }
    };

    // 动态下拉：物品、房间（lay-ignore 原生渲染）
    $.get('/admin/cmspro/dormitory/api/items/options', function (res) {
        if (res.code === 0 && res.data) {
            var html = '<option value="">全部物品</option>';
            res.data.forEach(function (item) { html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>'; });
            $('#searchItem').html(html);
        }
    });
    $.get('/admin/cmspro/dormitory/api/rooms/options', function (res) {
        if (res.code === 0 && res.data) {
            var html = '<option value="">全部房间</option>';
            res.data.forEach(function (item) { html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>'; });
            $('#searchRoom').html(html);
        }
    });

    table.render({
        elem: '#movementTable',
        url: '/admin/cmspro/dormitory/api/movements',
        method: 'get',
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
        cols: [[
            { field: 'id', title: 'ID', width: 80, sort: true },
            { field: 'create_time', title: '变动时间', width: 170, sort: true },
            {
                field: 'item', title: '物品', minWidth: 140,
                templet: function (d) { return d.item ? escapeHtml(d.item.name) : '-'; }
            },
            {
                field: 'type', title: '类型', width: 110,
                templet: function (d) {
                    var t = TYPE_MAP[d.type] || { text: d.type, cls: 'layui-bg-gray' };
                    return '<span class="layui-badge ' + t.cls + '">' + t.text + '</span>';
                }
            },
            { field: 'quantity', title: '数量', width: 80 },
            { field: 'before_stock', title: '变动前库存', width: 110 },
            { field: 'after_stock', title: '变动后库存', width: 110 },
            {
                field: 'room', title: '涉及房间', width: 160,
                templet: function (d) {
                    if (!d.room) { return '-'; }
                    var f = d.room.floor ? ((d.room.floor.building ? d.room.floor.building + ' ' : '') + d.room.floor.name) : '';
                    return escapeHtml((f ? f + ' ' : '') + d.room.room_no);
                }
            },
            { field: 'operator_name', title: '操作人', width: 110 },
            { field: 'remark', title: '备注', minWidth: 140 }
        ]]
    });

    function currentWhere() {
        return {
            keyword: $('input[name="keyword"]').val(),
            item_id: $('select[name="item_id"]').val(),
            room_id: $('select[name="room_id"]').val(),
            type: $('select[name="type"]').val()
        };
    }

    $('#btnSearch').on('click', function () {
        table.reload('movementTable', { where: currentWhere(), page: { curr: 1 } });
    });

    $('#btnReset').on('click', function () {
        setTimeout(function () {
            table.reload('movementTable', { where: currentWhere(), page: { curr: 1 } });
        }, 0);
    });
});
</script>
</body>
</html>