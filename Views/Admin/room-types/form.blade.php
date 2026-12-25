<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>房型表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; overflow: hidden; background: #fff; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; background: #fff; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; background: #fff; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .bottom .button-container button { margin-left: 10px; }
        .layui-form-label { width: 130px; margin-right: 15px; box-sizing: border-box; text-align: left; white-space: nowrap; }
        .layui-input-block { margin-left: 145px; }
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        .required-mark { color: #ff5722; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
@php $id = $id ?? 0; @endphp
<form class="layui-form" lay-filter="roomTypeForm" id="roomTypeForm">
    <div class="layui-row">
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>房型名称<i class="layui-icon layui-icon-tips field-tips" data-tips="自定义房型名称，如单间、双人间、四人间、套房等，新增房间时选择"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="name" class="layui-input" lay-verify="required" placeholder="请输入房型名称，如 双人间" autocomplete="off" maxlength="50" style="width:100%;max-width:400px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>可住人数<i class="layui-icon layui-icon-tips field-tips" data-tips="该房型默认最多可住人数（1-100），新增房间时作为默认容量，可再单独调整"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="capacity" class="layui-input" lay-verify="required|number" value="2" min="1" max="100" placeholder="请输入可住人数" autocomplete="off" style="width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">默认租金<i class="layui-icon layui-icon-tips field-tips" data-tips="该房型默认月租金（元），新增房间时作为默认值，可再单独调整"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="default_rent" class="layui-input" value="0" min="0" step="0.01" placeholder="元/月" autocomplete="off" style="width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">默认押金<i class="layui-icon layui-icon-tips field-tips" data-tips="该房型默认押金（元），新增房间时作为默认值，可再单独调整"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="default_deposit" class="layui-input" value="0" min="0" step="0.01" placeholder="元" autocomplete="off" style="width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">排序<i class="layui-icon layui-icon-tips field-tips" data-tips="数值越小越靠前，影响房型下拉与列表的展示顺序"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="sort" class="layui-input" value="0" min="0" placeholder="数值越小越靠前" autocomplete="off" style="width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">状态<i class="layui-icon layui-icon-tips field-tips" data-tips="停用后该房型不再出现在新增房间的房型选项中，已有房间数据保留"></i></label>
                <div class="layui-input-block">
                    <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|停用" value="1" checked>
                </div>
            </div>
        </div>
        <div class="layui-col-md12 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">备注<i class="layui-icon layui-icon-tips field-tips" data-tips="房型补充说明，如配套设施、朝向等"></i></label>
                <div class="layui-input-block">
                    <textarea name="remark" class="layui-textarea" placeholder="请输入备注" rows="3" maxlength="255" style="width:100%;max-width:560px;"></textarea>
                </div>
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
layui.use(['form', 'layer'], function () {
    var form = layui.form;
    var layer = layui.layer;
    var $ = layui.$;

    $(document).on('mouseenter', '.field-tips', function () {
        var $icon = $(this);
        if (!$icon.attr('data-tips')) { return; }
        layer.tips($icon.attr('data-tips'), $icon, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

    var recordId = {{ (int) $id }};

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

    if (recordId > 0) {
        $.ajax({
            url: '/admin/cmspro/dormitory/api/room-types/' + recordId,
            method: 'GET',
            success: function (res) {
                if (res.code === 0 && res.data) {
                    var d = res.data;
                    form.val('roomTypeForm', {
                        name: d.name,
                        capacity: d.capacity,
                        default_rent: d.default_rent,
                        default_deposit: d.default_deposit,
                        sort: d.sort,
                        remark: d.remark,
                        status: String(d.status) === '1'
                    });
                    form.render();
                } else {
                    layer.msg(res.message || res.msg || '数据加载失败', { icon: 2 });
                }
            }
        });
    }

    form.on('submit(submitForm)', function (data) {
        var $submitBtn = $('#btnSubmit');
        if ($submitBtn.hasClass('layui-btn-disabled')) { return false; }
        var f = data.field;
        f.status = f.status ? 1 : 0;
        f.capacity = parseInt(f.capacity || 1, 10);
        f.default_rent = parseFloat(f.default_rent || 0);
        f.default_deposit = parseFloat(f.default_deposit || 0);
        f.sort = parseInt(f.sort || 0, 10);

        var url = '/admin/cmspro/dormitory/api/room-types';
        var method = 'POST';
        if (recordId > 0) {
            url = '/admin/cmspro/dormitory/api/room-types/' + recordId;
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
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('roomTypeTable'); }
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