<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>宿舍管理 - 应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .layui-form-label { width: 130px; margin-right: 15px; box-sizing: border-box; text-align: left; white-space: nowrap; }
        .layui-input-block { margin-left: 145px; }
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        /* 底部固定保存栏：始终贴底，内容区留出底部间距（U57） */
        .bottom-bar {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 999;
            height: 52px; background: #fff; border-top: 1px solid #e6e6e6;
            text-align: right; line-height: 52px; padding-right: 20px;
            box-shadow: 0 -2px 8px rgba(0, 0, 0, .04);
        }
        .bottom-bar .layui-btn { margin-left: 10px; }
        .bottom-bar .save-scope-tip { float: left; margin-left: 20px; color: #5f5f5f; font-size: 13px; }
        .pear-container { padding-bottom: 70px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">宿舍管理 · 应用设置</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="settingForm" id="settingForm" onsubmit="return false;">
                <div class="layui-tab layui-tab-brief" lay-filter="settingsTab">
                    <ul class="layui-tab-title">
                        <li class="layui-this">基础设置</li>
                        <li>入住设置</li>
                        <li>物品设置</li>
                    </ul>
                    <div class="layui-tab-content">

                        {{-- Tab 1：基础设置 --}}
                        <div class="layui-tab-item layui-show">
                            <div class="layui-row layui-col-space10">
                                <div class="layui-col-md6 layui-col-sm12">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">每页条数<i class="layui-icon layui-icon-tips field-tips" data-tips="后台列表每页显示的记录条数，建议 10-50，接口未指定每页条数时按此值分页"></i></label>
                                        <div class="layui-input-block">
                                            <input type="number" name="per_page" min="1" max="100" placeholder="1-100" class="layui-input" autocomplete="off" style="width:150px;">
                                        </div>
                                    </div>
                                </div>
                                <div class="layui-col-md6 layui-col-sm12">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">令牌有效期<i class="layui-icon layui-icon-tips field-tips" data-tips="开放 API 登录令牌的有效时长（小时），默认 168 小时（7 天），0 表示永不过期"></i></label>
                                        <div class="layui-input-block">
                                            <input type="number" name="token_expire_hours" min="0" max="87600" placeholder="小时" class="layui-input" autocomplete="off" style="width:150px;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 2：入住设置 --}}
                        <div class="layui-tab-item">
                            <div class="layui-row layui-col-space10">
                                <div class="layui-col-md6 layui-col-sm12">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">联动房态<i class="layui-icon layui-icon-tips field-tips" data-tips="开启后入住登记自动把房间置为在住、退宿后无在住人员自动置为空闲；关闭后房态仅手工维护"></i></label>
                                        <div class="layui-input-block">
                                            <input type="checkbox" name="auto_room_status" lay-skin="switch" lay-text="开启|关闭">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tab 3：物品设置 --}}
                        <div class="layui-tab-item">
                            <div class="layui-row layui-col-space10">
                                <div class="layui-col-md6 layui-col-sm12">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">库存预警值<i class="layui-icon layui-icon-tips field-tips" data-tips="仓库库存低于该值时列表标红预警，0 表示不预警"></i></label>
                                        <div class="layui-input-block">
                                            <input type="number" name="low_stock_warn" min="0" max="999999" placeholder="0 表示不预警" class="layui-input" autocomplete="off" style="width:150px;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 固定底部保存栏 --}}
<div class="bottom-bar">
    <span class="save-scope-tip">提示：保存将对「基础设置 / 入住设置 / 物品设置」全部分页的配置统一生效</span>
    <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="saveBtn">
        <i class="layui-icon layui-icon-ok"></i> 保存设置
    </button>
    <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="resetBtn">
        <i class="layui-icon layui-icon-refresh"></i> 重置
    </button>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'element', 'jquery'], function () {
    var form = layui.form;
    var layer = layui.layer;
    var element = layui.element;
    var $ = layui.jquery;

    $(document).on('mouseenter', '.field-tips', function () {
        var $icon = $(this);
        if (!$icon.attr('data-tips')) { return; }
        layer.tips($icon.attr('data-tips'), $icon, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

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

    if (!hasPermission('cmspro.dormitory.setting.edit')) {
        $('#saveBtn').addClass('layui-btn-disabled').attr('disabled', true);
    }

    var switchFields = ['auto_room_status'];
    var originalData = {};

    function loadSettings() {
        $.get('/admin/cmspro/dormitory/api/settings', function (res) {
            if (res.code !== 0 || !res.data) {
                layer.msg(res.message || '配置加载失败', { icon: 2 });
                return;
            }
            var d = res.data;
            originalData = d;
            form.val('settingForm', {
                per_page: d.per_page,
                token_expire_hours: d.token_expire_hours,
                low_stock_warn: d.low_stock_warn,
                auto_room_status: String(d.auto_room_status) === '1'
            });
            form.render();
        });
    }

    loadSettings();

    $('#saveBtn').on('click', function () {
        if ($(this).hasClass('layui-btn-disabled')) { return; }
        var perPage = parseInt($('input[name="per_page"]').val(), 10);
        var expire = parseInt($('input[name="token_expire_hours"]').val(), 10);
        var warn = parseInt($('input[name="low_stock_warn"]').val(), 10);

        if (isNaN(perPage) || perPage < 1 || perPage > 100) { layer.msg('每页条数需为 1-100 的整数', { icon: 2 }); return; }
        if (isNaN(expire) || expire < 0) { layer.msg('令牌有效期不能为负数', { icon: 2 }); return; }
        if (isNaN(warn) || warn < 0) { layer.msg('库存预警值不能为负数', { icon: 2 }); return; }

        var payload = {
            per_page: perPage,
            token_expire_hours: expire,
            low_stock_warn: warn
        };
        switchFields.forEach(function (field) {
            payload[field] = $('input[name="' + field + '"]').is(':checked') ? 1 : 0;
        });

        var $btn = $(this);
        $btn.addClass('layui-btn-disabled').prop('disabled', true);
        var loadIdx = layer.load(1);
        $.ajax({
            url: '/admin/cmspro/dormitory/api/settings',
            method: 'PUT',
            data: payload,
            success: function (res) {
                layer.close(loadIdx);
                $btn.removeClass('layui-btn-disabled').prop('disabled', false);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1200 }, function () {
                        loadSettings();
                    });
                } else {
                    layer.msg(res.message || res.msg || '保存失败', { icon: 2, time: 2500 });
                }
            },
            error: function (xhr) {
                layer.close(loadIdx);
                $btn.removeClass('layui-btn-disabled').prop('disabled', false);
                if (xhr.status === 401) { return; }
                var res = xhr.responseJSON || {};
                if (!res.message && !res.msg && xhr.responseText) {
                    try { res = JSON.parse(xhr.responseText) || res; } catch (e) {}
                }
                var err = res.message || res.msg || '保存失败';
                if (res.errors) {
                    var first = Object.keys(res.errors)[0];
                    if (first) { err = res.errors[first][0]; }
                }
                layer.msg(err, { icon: 2, time: 2500 });
            }
        });
    });

    $('#resetBtn').on('click', function () {
        if (!originalData.per_page && originalData.per_page !== '0') { return; }
        form.val('settingForm', {
            per_page: originalData.per_page,
            token_expire_hours: originalData.token_expire_hours,
            low_stock_warn: originalData.low_stock_warn,
            auto_room_status: String(originalData.auto_room_status) === '1'
        });
        form.render();
    });
});
</script>
</body>
</html>