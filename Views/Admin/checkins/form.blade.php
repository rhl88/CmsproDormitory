<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>入住登记表单</title>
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
        .form-select { width: 100%; max-width: 320px; height: 38px; padding: 0 8px; border: 1px solid #e6e6e6; border-radius: 2px; background: #fff; }
        .form-select[disabled] { background: whitesmoke; color: #5f5f5f; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
@php $id = $id ?? 0; @endphp
<form class="layui-form" lay-filter="checkinForm" id="checkinForm">
    <div class="layui-row">
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>入住人员<i class="layui-icon layui-icon-tips field-tips" data-tips="从人员资料中选择入住人；需先维护好人员资料，状态停用或已在住的人员不可重复办理"></i></label>
                <div class="layui-input-block" style="width: 180px;">
                    <select name="resident_id" id="residentSelect" lay-filter="residentSelect" lay-search>
                        <option value="">请选择入住人员</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>入住房间<i class="layui-icon layui-icon-tips field-tips" data-tips="仅列出空闲或在住且未满员的房间；维修/停用、已满或性别限制不匹配的房间不可办理入住"></i></label>
                <div class="layui-input-block" style="width: 180px;">
                    <select name="room_id" id="roomSelect" lay-filter="roomSelect" lay-search>
                        <option value="">请选择入住房间</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">床位号<i class="layui-icon layui-icon-tips field-tips" data-tips="床位标识（选填），如 1号床、上铺、A 床"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="bed_no" class="layui-input" placeholder="如 1号床" autocomplete="off" maxlength="20" style="width:100%;max-width:200px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>入住日期<i class="layui-icon layui-icon-tips field-tips" data-tips="实际入住日期，格式 YYYY-MM-DD，默认今天"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="checkin_date" id="checkinDate" class="layui-input" lay-verify="required" placeholder="请选择入住日期" readonly autocomplete="off" style="width:100%;max-width:200px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">预计退宿<i class="layui-icon layui-icon-tips field-tips" data-tips="预计退宿日期（选填），用于提前提醒与查询，到期不会自动退宿"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="expected_checkout_date" id="expectedCheckoutDate" class="layui-input" placeholder="请选择预计退宿日期" readonly autocomplete="off" style="width:100%;max-width:200px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">租金<i class="layui-icon layui-icon-tips field-tips" data-tips="本次入住的租金金额（元），默认带出所选房间的租金，可手工调整"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="rent" class="layui-input" value="0" min="0" step="0.01" placeholder="元" autocomplete="off" style="width:100%;max-width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">押金<i class="layui-icon layui-icon-tips field-tips" data-tips="本次入住的押金金额（元），默认带出所选房间的押金，可手工调整"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="deposit" class="layui-input" value="0" min="0" step="0.01" placeholder="元" autocomplete="off" style="width:100%;max-width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">押金状态<i class="layui-icon layui-icon-tips field-tips" data-tips="押金是否已收取，退宿时可将状态改为已退"></i></label>
                <div class="layui-input-block" style="width: 120px;">
                    <select name="deposit_status">
                        <option value="0">未收</option>
                        <option value="1">已收</option>
                        <option value="2">已退</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md12 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">备注<i class="layui-icon layui-icon-tips field-tips" data-tips="入住补充说明，如随行物品、特殊约定等"></i></label>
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
    var rooms = [];
    var detailLoaded = false;

    function todayStr() {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    laydate.render({ elem: '#checkinDate' });
    laydate.render({ elem: '#expectedCheckoutDate' });

    if (recordId <= 0) {
        $('#checkinDate').val(todayStr());
    }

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
        form.render('select', 'checkinForm');
    }

    var loaded = 0;
    function tryFillDetail() {
        loaded++;
        if (loaded < 2 || recordId <= 0) { return; }
        $.get('/admin/cmspro/dormitory/api/checkins/' + recordId, function (res) {
            if (res.code !== 0 || !res.data) {
                layer.msg(res.message || '数据加载失败', { icon: 2 });
                return;
            }
            var d = res.data;

            if ($('#residentSelect option[value="' + d.resident_id + '"]').length === 0) {
                var rn = d.resident ? d.resident.name : ('人员#' + d.resident_id);
                $('#residentSelect').append('<option value="' + d.resident_id + '">' + escapeHtml(rn) + '</option>');
            }
            if ($('#roomSelect option[value="' + d.room_id + '"]').length === 0) {
                var rno = d.room ? d.room.room_no : ('房间#' + d.room_id);
                $('#roomSelect').append('<option value="' + d.room_id + '">' + escapeHtml(rno) + '</option>');
            }
            $('#residentSelect').val(String(d.resident_id)).prop('disabled', true);
            $('#roomSelect').val(String(d.room_id)).prop('disabled', true);

            form.val('checkinForm', {
                bed_no: d.bed_no,
                checkin_date: String(d.checkin_date || '').substring(0, 10),
                expected_checkout_date: d.expected_checkout_date ? String(d.expected_checkout_date).substring(0, 10) : '',
                rent: d.rent,
                deposit: d.deposit,
                deposit_status: String(d.deposit_status),
                remark: d.remark
            });
            form.render();
            detailLoaded = true;
        });
    }

    if (recordId > 0) {
        $.get('/admin/cmspro/dormitory/api/residents/options', function (res) {
            if (res.code === 0) { fillSelect('#residentSelect', res.data, '请选择入住人员'); }
            tryFillDetail();
        });
        $.get('/admin/cmspro/dormitory/api/rooms/options', function (res) {
            if (res.code === 0) { fillSelect('#roomSelect', res.data, '请选择入住房间'); }
            tryFillDetail();
        });
    } else {
        $.get('/admin/cmspro/dormitory/api/residents/options', function (res) {
            if (res.code === 0) { fillSelect('#residentSelect', res.data, '请选择入住人员'); }
        });
        $.get('/admin/cmspro/dormitory/api/rooms/options?only_available=1', function (res) {
            if (res.code === 0) {
                rooms = res.data || [];
                fillSelect('#roomSelect', rooms, '请选择入住房间');
            }
        });
    }

    // 选择房间后带出租金/押金默认值（Layui 渲染后的下拉通过 select 事件触发）
    form.on('select(roomSelect)', function (obj) {
        if (detailLoaded) { return; }
        var rid = String(obj.value);
        for (var i = 0; i < rooms.length; i++) {
            if (String(rooms[i].id) === rid) {
                $('input[name="rent"]').val(rooms[i].rent || 0);
                $('input[name="deposit"]').val(rooms[i].deposit || 0);
                break;
            }
        }
    });

    form.on('submit(submitForm)', function (data) {
        var $submitBtn = $('#btnSubmit');
        if ($submitBtn.hasClass('layui-btn-disabled')) { return false; }
        var f = data.field;
        if (recordId <= 0) {
            if (!f.resident_id) { layer.msg('请选择入住人员', { icon: 2 }); return false; }
            if (!f.room_id) { layer.msg('请选择入住房间', { icon: 2 }); return false; }
        }
        f.rent = parseFloat(f.rent || 0);
        f.deposit = parseFloat(f.deposit || 0);
        f.deposit_status = parseInt(f.deposit_status || 0, 10);

        var url = '/admin/cmspro/dormitory/api/checkins';
        var method = 'POST';
        if (recordId > 0) {
            url = '/admin/cmspro/dormitory/api/checkins/' + recordId;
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
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('checkinTable'); }
                        parent.layer.close(parent.layer.getFrameIndex(window.name));
                    });
                } else {
                    $submitBtn.removeClass('layui-btn-disabled').prop('disabled', false);
                    layer.msg(res.message || res.msg || '保存失败', { icon: 2, time: 2500 });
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
                layer.msg(res.message || res.msg || '保存失败', { icon: 2, time: 2500 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>