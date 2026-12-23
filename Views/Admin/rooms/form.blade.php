<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>房间表单</title>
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
        .form-select { width: 100%; height: 38px; padding: 0 8px; border: 1px solid #e6e6e6; border-radius: 2px; background: #fff; }
        .form-section-title { font-size: 16px; font-weight: 600; color: #333; line-height: 1.2; padding-left: 8px; border-left: 3px solid #1e9fff; margin: 0 0 18px 5px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
@php $id = $id ?? 0; @endphp
<form class="layui-form" lay-filter="roomForm" id="roomForm">
    <div class="layui-row">
        <div class="layui-col-md12">
            <div class="form-section-title">房间信息</div>
        </div>
        {{-- 第一行：所在楼层 / 房型 / 房间号 --}}
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>所属楼层<i class="layui-icon layui-icon-tips field-tips" data-tips="房间所在的楼栋与楼层，需先在「楼层管理」中创建"></i></label>
                <div class="layui-input-block">
                    <select name="floor_id" id="floorSelect" class="form-select" lay-ignore>
                        <option value="">请选择楼层</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>所属房型<i class="layui-icon layui-icon-tips field-tips" data-tips="房间的房型（单间/双人间等），选择后自动带出可住人数与默认租金押金"></i></label>
                <div class="layui-input-block">
                    <select name="room_type_id" id="roomTypeSelect" class="form-select" lay-ignore>
                        <option value="">请选择房型</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>房间号<i class="layui-icon layui-icon-tips field-tips" data-tips="房间编号，如 101、A201；同一楼层内不可重复"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="room_no" class="layui-input" lay-verify="required" placeholder="请输入房间号，如 101" autocomplete="off" maxlength="50" style="width:100%;max-width:300px;">
                </div>
            </div>
        </div>
        {{-- 第二行：房间名称 / 可住人数 / 性别限制 --}}
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">房间名称<i class="layui-icon layui-icon-tips field-tips" data-tips="房间显示别名（选填），如「向阳单间」「VIP 套房」"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="name" class="layui-input" placeholder="请输入房间名称（选填）" autocomplete="off" maxlength="100" style="width:100%;max-width:300px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">可住人数<i class="layui-icon layui-icon-tips field-tips" data-tips="该房间最多可住人数（1-100），办理入住时按此校验是否满员"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="capacity" class="layui-input" value="1" min="1" max="100" placeholder="可住人数" autocomplete="off" style="width:100%;max-width:300px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">性别限制<i class="layui-icon layui-icon-tips field-tips" data-tips="限制入住人员性别，办理入住时校验入住人性别是否匹配；不限则不做校验"></i></label>
                <div class="layui-input-block">
                    <select name="gender">
                        <option value="0">不限</option>
                        <option value="1">男生</option>
                        <option value="2">女生</option>
                    </select>
                </div>
            </div>
        </div>
        {{-- 第三行：房态 / 排序 --}}
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">房态<i class="layui-icon layui-icon-tips field-tips" data-tips="空闲/在住由入住退宿自动联动（需开启「联动房态」设置）；手工可设为维修或停用，维修/停用房间不可办理入住"></i></label>
                <div class="layui-input-block">
                    <select name="status">
                        <option value="0">空闲</option>
                        <option value="1">在住</option>
                        <option value="2">维修</option>
                        <option value="3">停用</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">排序<i class="layui-icon layui-icon-tips field-tips" data-tips="数值越小越靠前，影响房间列表与下拉选项顺序"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="sort" class="layui-input" value="0" min="0" placeholder="数值越小越靠前" autocomplete="off" style="width:100%;max-width:300px;">
                </div>
            </div>
        </div>
        {{-- 第四行：面积 / 租金 / 押金 --}}
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">面积<i class="layui-icon layui-icon-tips field-tips" data-tips="房间面积，单位平方米（选填）"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="area" class="layui-input" value="0" min="0" step="0.01" placeholder="㎡" autocomplete="off" style="width:100%;max-width:300px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">租金<i class="layui-icon layui-icon-tips field-tips" data-tips="该房间默认月租金（元），办理入住时可带出作为租金参考"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="rent" class="layui-input" value="0" min="0" step="0.01" placeholder="元/月" autocomplete="off" style="width:100%;max-width:300px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md4 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">押金<i class="layui-icon layui-icon-tips field-tips" data-tips="该房间默认押金（元），办理入住时可带出作为押金参考"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="deposit" class="layui-input" value="0" min="0" step="0.01" placeholder="元" autocomplete="off" style="width:100%;max-width:300px;">
                </div>
            </div>
        </div>
        {{-- 备注 --}}
        <div class="layui-col-md12 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">备注<i class="layui-icon layui-icon-tips field-tips" data-tips="房间补充说明，如朝向、设施情况等"></i></label>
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
    var roomTypes = [];
    var detailLoaded = false;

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
    }

    // 加载楼层、房型下拉，并在编辑模式下回填
    var loaded = 0;
    function tryFillDetail() {
        loaded++;
        if (loaded < 2 || recordId <= 0) { return; }
        $.get('/admin/cmspro/dormitory/api/rooms/' + recordId, function (res) {
            if (res.code !== 0 || !res.data) {
                layer.msg(res.message || '数据加载失败', { icon: 2 });
                return;
            }
            var d = res.data;
            $('#floorSelect').val(String(d.floor_id));
            $('#roomTypeSelect').val(String(d.room_type_id));
            form.val('roomForm', {
                room_no: d.room_no,
                name: d.name,
                capacity: d.capacity,
                gender: String(d.gender),
                area: d.area,
                rent: d.rent,
                deposit: d.deposit,
                status: String(d.status),
                sort: d.sort,
                remark: d.remark
            });
            form.render();
            detailLoaded = true;
        });
    }

    $.get('/admin/cmspro/dormitory/api/floors/options', function (res) {
        if (res.code === 0) { fillSelect('#floorSelect', res.data, '请选择楼层'); }
        tryFillDetail();
    });
    $.get('/admin/cmspro/dormitory/api/room-types/options', function (res) {
        if (res.code === 0) {
            roomTypes = res.data || [];
            fillSelect('#roomTypeSelect', roomTypes, '请选择房型');
        }
        tryFillDetail();
    });

    // 选择房型时带出默认容量与租金押金（编辑回填期间不覆盖）
    $('#roomTypeSelect').on('change', function () {
        if (detailLoaded) { return; }
        var tid = String($(this).val());
        for (var i = 0; i < roomTypes.length; i++) {
            if (String(roomTypes[i].id) === tid) {
                var rt = roomTypes[i];
                if (rt.capacity) { $('input[name="capacity"]').val(rt.capacity); }
                $('input[name="rent"]').val(rt.default_rent || 0);
                $('input[name="deposit"]').val(rt.default_deposit || 0);
                break;
            }
        }
    });

    form.on('submit(submitForm)', function (data) {
        var $submitBtn = $('#btnSubmit');
        if ($submitBtn.hasClass('layui-btn-disabled')) { return false; }
        var f = data.field;
        if (!f.floor_id) { layer.msg('请选择所属楼层', { icon: 2 }); return false; }
        if (!f.room_type_id) { layer.msg('请选择所属房型', { icon: 2 }); return false; }
        f.capacity = parseInt(f.capacity || 1, 10);
        f.gender = parseInt(f.gender || 0, 10);
        f.status = parseInt(f.status || 0, 10);
        f.area = parseFloat(f.area || 0);
        f.rent = parseFloat(f.rent || 0);
        f.deposit = parseFloat(f.deposit || 0);
        f.sort = parseInt(f.sort || 0, 10);

        var url = '/admin/cmspro/dormitory/api/rooms';
        var method = 'POST';
        if (recordId > 0) {
            url = '/admin/cmspro/dormitory/api/rooms/' + recordId;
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
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('roomTable'); }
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
                layer.msg(res.message || res.msg || '保存失败', { icon: 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>