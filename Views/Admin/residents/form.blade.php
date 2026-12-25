<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>人员资料表单</title>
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
<form class="layui-form" lay-filter="residentForm" id="residentForm">
    <div class="layui-row">
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>姓名<i class="layui-icon layui-icon-tips field-tips" data-tips="入住人真实姓名，用于入住登记、费用记录与查询展示"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="name" class="layui-input" lay-verify="required" placeholder="请输入姓名" autocomplete="off" maxlength="50" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">性别<i class="layui-icon layui-icon-tips field-tips" data-tips="性别信息，办理入住时会与房间的性别限制做校验"></i></label>
                <div class="layui-input-block" style="width: 120px;">
                    <select name="gender">
                        <option value="0">未知</option>
                        <option value="1">男</option>
                        <option value="2">女</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">联系电话<i class="layui-icon layui-icon-tips field-tips" data-tips="入住人手机号码，可在人员列表与房间详情中查询联系"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="phone" class="layui-input" placeholder="请输入联系电话" autocomplete="off" maxlength="30" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">证件号<i class="layui-icon layui-icon-tips field-tips" data-tips="身份证号或其他证件号码，用于身份核对，可按关键词检索"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="id_card" class="layui-input" placeholder="请输入身份证号 / 证件号" autocomplete="off" maxlength="30" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">所属单位<i class="layui-icon layui-icon-tips field-tips" data-tips="入住人所属公司、部门、学校或院系等信息（选填）"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="org" class="layui-input" placeholder="请输入所属单位 / 部门" autocomplete="off" maxlength="100" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">紧急联系人<i class="layui-icon layui-icon-tips field-tips" data-tips="紧急情况下的联系人姓名（选填）"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="emergency_contact" class="layui-input" placeholder="请输入紧急联系人" autocomplete="off" maxlength="50" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">紧急电话<i class="layui-icon layui-icon-tips field-tips" data-tips="紧急联系人电话（选填）"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="emergency_phone" class="layui-input" placeholder="请输入紧急联系电话" autocomplete="off" maxlength="30" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">状态<i class="layui-icon layui-icon-tips field-tips" data-tips="停用后该人员不可再办理入住，已有入住记录与费用保留"></i></label>
                <div class="layui-input-block">
                    <input type="checkbox" name="status" lay-skin="switch" lay-text="正常|停用" value="1" checked>
                </div>
            </div>
        </div>
        <div class="layui-col-md12 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">备注<i class="layui-icon layui-icon-tips field-tips" data-tips="人员补充说明，如健康状况、作息要求等"></i></label>
                <div class="layui-input-block">
                    <textarea name="remark" class="layui-textarea" placeholder="请输入备注" rows="3" maxlength="500" style="width:100%;max-width:560px;"></textarea>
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
            url: '/admin/cmspro/dormitory/api/residents/' + recordId,
            method: 'GET',
            success: function (res) {
                if (res.code === 0 && res.data) {
                    var d = res.data;
                    form.val('residentForm', {
                        name: d.name,
                        gender: String(d.gender),
                        phone: d.phone,
                        id_card: d.id_card,
                        org: d.org,
                        emergency_contact: d.emergency_contact,
                        emergency_phone: d.emergency_phone,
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
        f.gender = parseInt(f.gender || 0, 10);

        var url = '/admin/cmspro/dormitory/api/residents';
        var method = 'POST';
        if (recordId > 0) {
            url = '/admin/cmspro/dormitory/api/residents/' + recordId;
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
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('residentTable'); }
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