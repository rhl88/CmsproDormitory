<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>费用记录表单</title>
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
<form class="layui-form" lay-filter="feeForm" id="feeForm">
    <div class="layui-row">
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">入住记录<i class="layui-icon layui-icon-tips field-tips" data-tips="关联一条入住记录后，自动补全人员与房间；关联后优先以入住记录为准"></i></label>
                <div class="layui-input-block" style="width: 180px;">
                    <select name="checkin_id" id="checkinSelect" lay-search>
                        <option value="">不关联入住记录（选填）</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">入住人员<i class="layui-icon layui-icon-tips field-tips" data-tips="未关联入住记录时，选择费用所属人员；关联入住记录后可不填"></i></label>
                <div class="layui-input-block" style="width: 180px;">
                    <select name="resident_id" id="residentSelect" lay-search>
                        <option value="">请选择人员（选填）</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">房间<i class="layui-icon layui-icon-tips field-tips" data-tips="未关联入住记录时，选择费用所属房间（选填，与人员至少填一项）"></i></label>
                <div class="layui-input-block" style="width: 180px;">
                    <select name="room_id" id="roomSelect" lay-search>
                        <option value="">请选择房间（选填）</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>费用类型<i class="layui-icon layui-icon-tips field-tips" data-tips="押金、租金、水电或其他费用"></i></label>
                <div class="layui-input-block" style="width: 120px;">
                    <select name="type" lay-verify="required">
                        <option value="1">押金</option>
                        <option value="2" selected>租金</option>
                        <option value="3">水电</option>
                        <option value="4">其他</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>金额<i class="layui-icon layui-icon-tips field-tips" data-tips="费用金额，单位元，支持两位小数"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="amount" class="layui-input" lay-verify="required|number" min="0" step="0.01" placeholder="请输入金额（元）" autocomplete="off" style="width:100%;max-width:200px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">周期<i class="layui-icon layui-icon-tips field-tips" data-tips="费用所属周期（选填），如 2026-12 或 2026年12月，便于按月统计"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="period" class="layui-input" placeholder="如 2026-12" autocomplete="off" maxlength="20" style="width:100%;max-width:200px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">应缴日期<i class="layui-icon layui-icon-tips field-tips" data-tips="应缴费用的截止日期（选填），格式 YYYY-MM-DD"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="due_date" id="dueDate" class="layui-input" placeholder="请选择应缴日期" readonly autocomplete="off" style="width:100%;max-width:200px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">实缴日期<i class="layui-icon layui-icon-tips field-tips" data-tips="实际收款日期（选填），状态为已缴时建议填写，格式 YYYY-MM-DD"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="paid_date" id="paidDate" class="layui-input" placeholder="请选择实缴日期" readonly autocomplete="off" style="width:100%;max-width:200px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">缴费状态<i class="layui-icon layui-icon-tips field-tips" data-tips="未缴：尚未收款；已缴：已收款；已退：押金等已退还"></i></label>
                <div class="layui-input-block" style="width: 120px;">
                    <select name="status">
                        <option value="0">未缴</option>
                        <option value="1">已缴</option>
                        <option value="2">已退</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md12 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">备注<i class="layui-icon layui-icon-tips field-tips" data-tips="费用补充说明，如收款方式、约定事项等"></i></label>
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
layui.use(['form', 'layer', 'laydate'], function () {
    var form = layui.form;
    var layer = layui.layer;
    var laydate = layui.laydate;
    var $ = layui.$;

    $(document).on('mouseenter', '.field-tips', function () {
        var $icon = $(this);
        if (!$icon.attr('data-tips')) { return; }
        layer.tips($icon.attr('data-tips'), $icon, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

    var recordId = {{ (int) $id }};

    laydate.render({ elem: '#dueDate' });
    laydate.render({ elem: '#paidDate' });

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
        return String(str === null || str === undefined ? '' : str).replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function fillSelect(selector, list, placeholder) {
        var html = '<option value="">' + placeholder + '</option>';
        (list || []).forEach(function (item) {
            html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>';
        });
        $(selector).html(html);
        form.render('select');
    }

    var loaded = 0;
    function tryFillDetail() {
        loaded++;
        if (loaded < 3 || recordId <= 0) { return; }
        $.get('/admin/cmspro/dormitory/api/fees/' + recordId, function (res) {
            if (res.code !== 0 || !res.data) {
                layer.msg(res.message || '数据加载失败', { icon: 2 });
                return;
            }
            var d = res.data;
            $('#checkinSelect').val(d.checkin_id ? String(d.checkin_id) : '');
            $('#residentSelect').val(d.resident_id ? String(d.resident_id) : '');
            $('#roomSelect').val(d.room_id ? String(d.room_id) : '');
            form.val('feeForm', {
                type: String(d.type),
                amount: d.amount,
                period: d.period,
                due_date: d.due_date ? String(d.due_date).substring(0, 10) : '',
                paid_date: d.paid_date ? String(d.paid_date).substring(0, 10) : '',
                status: String(d.status),
                remark: d.remark
            });
            form.render();
        });
    }

    $.get('/admin/cmspro/dormitory/api/checkins/options?living_only=0', function (res) {
        if (res.code === 0) { fillSelect('#checkinSelect', res.data, '不关联入住记录（选填）'); }
        tryFillDetail();
    });
    $.get('/admin/cmspro/dormitory/api/residents/options', function (res) {
        if (res.code === 0) { fillSelect('#residentSelect', res.data, '请选择人员（选填）'); }
        tryFillDetail();
    });
    $.get('/admin/cmspro/dormitory/api/rooms/options', function (res) {
        if (res.code === 0) { fillSelect('#roomSelect', res.data, '请选择房间（选填）'); }
        tryFillDetail();
    });

    form.on('submit(submitForm)', function (data) {
        var $submitBtn = $('#btnSubmit');
        if ($submitBtn.hasClass('layui-btn-disabled')) { return false; }
        var f = data.field;
        if (!f.checkin_id && !f.resident_id && !f.room_id) {
            layer.msg('请选择入住记录，或至少选择入住人员 / 房间之一', { icon: 2 });
            return false;
        }
        f.type = parseInt(f.type || 1, 10);
        f.amount = parseFloat(f.amount || 0);
        f.status = parseInt(f.status || 0, 10);

        var url = '/admin/cmspro/dormitory/api/fees';
        var method = 'POST';
        if (recordId > 0) {
            url = '/admin/cmspro/dormitory/api/fees/' + recordId;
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
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('feeTable'); }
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