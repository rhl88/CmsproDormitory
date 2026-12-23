<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>变动日志</title>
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
                            <input type="text" name="keyword" placeholder="操作摘要 / 操作人" class="layui-input" autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-col-md3 layui-col-sm6 layui-col-xs12">
                        <div class="layui-input-inline" style="width:100%;">
                            <select name="module">
                                <option value="">全部模块</option>
                                <option value="building">楼栋</option>
                                <option value="floor">楼层</option>
                                <option value="roomtype">房型</option>
                                <option value="room">房间</option>
                                <option value="resident">人员</option>
                                <option value="checkin">入住</option>
                                <option value="fee">费用</option>
                                <option value="itemcategory">物品分类</option>
                                <option value="item">物品</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-col-md3 layui-col-sm6 layui-col-xs12">
                        <div class="layui-input-inline" style="width:100%;">
                            <input type="text" name="date_range" id="dateRange" placeholder="时间范围" class="layui-input" readonly autocomplete="off">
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
            <table id="logTable" lay-filter="logTable"></table>
        </div>
    </div>
</div>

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

    // 时间范围：单个输入框 + range 双月面板（U56）
    laydate.render({ elem: '#dateRange', range: '~' });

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

    var MODULE_MAP = {
        'building': '楼栋', 'floor': '楼层', 'roomtype': '房型', 'room': '房间', 'resident': '人员',
        'checkin': '入住', 'fee': '费用', 'itemcategory': '物品分类', 'item': '物品'
    };
    var ACTION_MAP = {
        'create': '新增', 'update': '编辑', 'delete': '删除',
        'checkin': '入住登记', 'checkout': '办理退宿',
        'stock_in': '物品入库', 'assign': '调入房间', 'return': '退回仓库',
        'repair': '报修', 'scrap': '报废', 'lost': '丢失', 'adjust': '盘点调整'
    };

    table.render({
        elem: '#logTable',
        url: '/admin/cmspro/dormitory/api/logs',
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
            { field: 'create_time', title: '操作时间', width: 170, sort: true },
            {
                field: 'module', title: '模块', width: 100,
                templet: function (d) { return MODULE_MAP[d.module] || d.module; }
            },
            {
                field: 'action', title: '动作', width: 110,
                templet: function (d) { return ACTION_MAP[d.action] || d.action; }
            },
            { field: 'target_id', title: '对象ID', width: 80 },
            { field: 'summary', title: '操作摘要', minWidth: 240 },
            { field: 'operator_name', title: '操作人', width: 120 }
        ]]
    });

    function currentWhere() {
        return {
            keyword: $('input[name="keyword"]').val(),
            module: $('select[name="module"]').val(),
            date_range: $('input[name="date_range"]').val()
        };
    }

    $('#btnSearch').on('click', function () {
        table.reload('logTable', { where: currentWhere(), page: { curr: 1 } });
    });

    $('#btnReset').on('click', function () {
        setTimeout(function () {
            table.reload('logTable', { where: currentWhere(), page: { curr: 1 } });
        }, 0);
    });
});
</script>
</body>
</html>