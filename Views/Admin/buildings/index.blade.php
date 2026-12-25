<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>楼栋管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    {{-- 搜索卡 --}}
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm" id="searchForm" onsubmit="return false;">
                <div style="display: flex; flex-wrap: nowrap; align-items: center; gap: 10px; overflow: visible;">
                    <div class="layui-input-inline" style="width: 180px; margin-right: 0; flex: 0 0 auto;">
                        <input type="text" name="keyword" placeholder="楼栋名称" class="layui-input" autocomplete="off">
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

    {{-- 表格卡 --}}
    <div class="layui-card">
        <div class="layui-card-body">
            <table id="buildingTable" lay-filter="buildingTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="toolbarTpl">
@verbatim
<div class="layui-btn-container">
    <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="add" data-permission="cmspro.dormitory.floor.create">
        <i class="layui-icon layui-icon-add-1"></i> 新增楼栋
    </button>
</div>
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 1){ }}
<span class="layui-badge layui-bg-green">启用</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">停用</span>
{{# } }}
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

    table.render({
        elem: '#buildingTable',
        url: '/admin/cmspro/dormitory/api/buildings',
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
            { field: 'id', title: 'ID', width: 70, sort: true },
            { field: 'name', title: '楼栋名称', minWidth: 140 },
            { field: 'floors_count', title: '楼层数', width: 90 },
            { field: 'sort', title: '排序', width: 80, sort: true },
            { field: 'status', title: '状态', width: 90, templet: '#statusTpl' },
            { field: 'remark', title: '备注', minWidth: 160 },
            { field: 'create_time', title: '创建时间', width: 170, sort: true },
            {
                title: '操作', width: 140, fixed: 'right',
                templet: function (d) {
                    var html = '';
                    if (hasPermission('cmspro.dormitory.floor.update')) {
                        html += '<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>';
                    }
                    if (hasPermission('cmspro.dormitory.floor.delete')) {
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
            status: $('select[name="status"]').val()
        };
    }

    $('#btnSearch').on('click', function () {
        table.reload('buildingTable', { where: currentWhere(), page: { curr: 1 } });
    });

    $('#btnReset').on('click', function () {
        setTimeout(function () {
            form.render('select', 'searchForm');
            table.reload('buildingTable', { where: currentWhere(), page: { curr: 1 } });
        }, 0);
    });

    function openForm(id) {
        if (id && !hasPermission('cmspro.dormitory.floor.update')) { layer.msg('无编辑权限', { icon: 2 }); return; }
        if (!id && !hasPermission('cmspro.dormitory.floor.create')) { layer.msg('无新增权限', { icon: 2 }); return; }
        layer.open({
            end: function () {
                table.reload('buildingTable');
            },
            type: 2,
            title: id ? '编辑楼栋' : '新增楼栋',
            area: ['720px', '500px'],
            shade: [0.5, '#000'],
            shadeClose: false,
            closeBtn: 1,
            content: '/admin/cmspro/dormitory/buildings/form?id=' + id
        });
    }

    table.on('toolbar(buildingTable)', function (obj) {
        if (obj.event === 'add') {
            openForm(0);
        }
    });

    table.on('tool(buildingTable)', function (obj) {
        var row = obj.data;
        if (obj.event === 'edit') {
            openForm(row.id);
        } else if (obj.event === 'del') {
            if (!hasPermission('cmspro.dormitory.floor.delete')) { layer.msg('无删除权限', { icon: 2 }); return; }
            layer.confirm('确定删除楼栋【' + row.name + '】吗？', { icon: 3, title: '确认删除' }, function (index) {
                var loadIdx = layer.load(1);
                $.ajax({
                    url: '/admin/cmspro/dormitory/api/buildings/' + row.id,
                    method: 'DELETE',
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1500 }, function () {
                                table.reload('buildingTable');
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