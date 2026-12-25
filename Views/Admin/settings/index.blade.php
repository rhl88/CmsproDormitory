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
        .h5-preview-link {
            display: inline-flex; align-items: center; gap: 8px;
            max-width: 720px; padding: 8px 14px; box-sizing: border-box;
            border: 1px solid #cfe6ff; border-radius: 6px;
            background: #f4f9ff; color: #1677ff;
            font-size: 13px; line-height: 20px; text-decoration: none;
            word-break: break-all; transition: background .2s, border-color .2s, color .2s;
        }
        .h5-preview-link:hover { background: #eaf4ff; border-color: #9dccff; color: #0b63ce; }
        .h5-preview-link i { flex: none; font-size: 14px; }
        .h5-preview-link span { min-width: 0; }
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
                        <li>H5设置</li>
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

                        {{-- Tab 4：H5设置 --}}
                        <div class="layui-tab-item">
                            <div class="layui-form-item">
                                <label class="layui-form-label">H5预览<i class="layui-icon layui-icon-tips field-tips" data-tips="点击地址在新窗口打开宿舍 H5 首页；访问模式与路径/域名变化后地址自动更新"></i></label>
                                <div class="layui-input-block">
                                    <a class="h5-preview-link" id="h5-preview-link"
                                       data-default-base="{{ rtrim(url('/'), '/') }}/"
                                       data-default-path="{{ $defaultH5Path }}"
                                       href="{{ $h5BaseUrl }}" target="_blank" rel="noopener noreferrer">
                                        <i class="fa fa-external-link"></i>
                                        <span id="h5-preview-url">{{ $h5BaseUrl }}</span>
                                    </a>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">访问模式<i class="layui-icon layui-icon-tips field-tips" data-tips="路径访问：通过站点下的访问路径打开 H5；域名绑定：通过独立域名直接打开 H5。切换并保存后，H5 链接立即按新地址生效"></i></label>
                                <div class="layui-input-block">
                                    <input type="radio" name="access_mode" value="path" title="路径访问" lay-filter="accessMode" checked>
                                    <input type="radio" name="access_mode" value="domain" title="域名绑定" lay-filter="accessMode">
                                </div>
                            </div>
                            <div class="layui-form-item" id="accessModePathRow">
                                <label class="layui-form-label">访问路径<i class="layui-icon layui-icon-tips field-tips" data-tips="路径访问模式下的 H5 路径前缀，默认 h5/dormitory；只填相对路径，不带域名、协议与首尾斜杠；不能以 admin 或 api 开头"></i></label>
                                <div class="layui-input-block">
                                    <input type="text" id="access_path" class="layui-input" autocomplete="off" placeholder="如 h5/dormitory" style="max-width:420px;">
                                </div>
                            </div>
                            <div class="layui-form-item" id="accessModeDomainRow" style="display:none;">
                                <label class="layui-form-label">绑定域名<i class="layui-icon layui-icon-tips field-tips" data-tips="域名绑定模式下填写后可用该域名直接访问 H5 首页；只填域名，不带 http:// 和路径，多个域名用英文逗号分隔"></i></label>
                                <div class="layui-input-block">
                                    <input type="text" id="access_domain" class="layui-input" autocomplete="off" placeholder="例如 h5.example.com，多个域名用逗号分隔" style="max-width:420px;">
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
    <span class="save-scope-tip">提示：保存将对「基础设置 / 入住设置 / 物品设置 / H5设置」全部分页的配置统一生效</span>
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
    var defaultH5Base = @json(rtrim(url('/'), '/') . '/');
    var defaultH5Path = @json($defaultH5Path);

    function normalizePath(value) {
        var path = String(value || '').trim();
        if (/^[a-z][a-z0-9+.-]*:\/\//i.test(path)) {
            try {
                path = new URL(path).pathname;
            } catch (e) {
                path = path.replace(/^[a-z][a-z0-9+.-]*:\/\//i, '');
            }
        }
        path = path.split('?')[0].split('#')[0].replace(/\\/g, '/');
        path = path.replace(/\/+/g, '/').replace(/^\/+|\/+$/g, '');
        return path.replace(/[^A-Za-z0-9._~\-/]/g, '').replace(/^\/+|\/+$/g, '');
    }

    function normalizeDomain(value) {
        var parts = String(value || '').trim().split(/[\s,，;；]+/);
        var list = [];
        parts.forEach(function (part) {
            var host = String(part || '').trim().toLowerCase()
                .replace(/^[a-z][a-z0-9+.-]*:\/\//i, '')
                .replace(/[/?#].*$/, '')
                .replace(/^\.+|\.+$/g, '');
            if (!host || !/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?(:\d+)?$/i.test(host)) { return; }
            if (list.indexOf(host) === -1) { list.push(host); }
        });
        return list.join(',');
    }

    function currentAccessMode() {
        return $('input[name="access_mode"]:checked').val() || 'path';
    }

    function updateH5Preview() {
        var link = $('#h5-preview-link');
        var text = $('#h5-preview-url');
        var mode = currentAccessMode();
        var domain = normalizeDomain($('#access_domain').val());

        if (mode === 'domain' && domain) {
            var domainUrl = 'https://' + domain.split(',')[0] + '/';
            link.attr('href', domainUrl);
            text.text(domainUrl);
            return;
        }

        var path = normalizePath($('#access_path').val()) || defaultH5Path;
        var origin = window.location.origin;
        try { origin = new URL(defaultH5Base, window.location.origin).origin; } catch (e) {}
        var pathUrl = origin + '/' + path;
        link.attr('href', pathUrl);
        text.text(pathUrl);
    }

    function applyAccessMode() {
        var mode = currentAccessMode();
        $('#accessModePathRow').toggle(mode === 'path');
        $('#accessModeDomainRow').toggle(mode === 'domain');
        updateH5Preview();
    }

    form.on('radio(accessMode)', applyAccessMode);
    $('#access_domain').on('input', updateH5Preview);
    $('#access_path').on('input', updateH5Preview);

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
            var accessMode = d.access_mode === 'domain' ? 'domain' : 'path';
            $('input[name="access_mode"][value="' + accessMode + '"]').prop('checked', true);
            $('#access_path').val(d.access_path || defaultH5Path);
            $('#access_domain').val(d.access_domain || '');
            form.render();
            applyAccessMode();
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

        var accessMode = currentAccessMode();
        var accessPath = normalizePath($('#access_path').val());
        var accessDomain = normalizeDomain($('#access_domain').val());
        $('#access_path').val(accessPath || defaultH5Path);
        $('#access_domain').val(accessDomain);
        updateH5Preview();
        if (accessMode === 'domain' && !accessDomain) { layer.msg('域名绑定模式下请填写绑定域名', { icon: 2 }); return; }
        if (accessMode === 'path' && !accessPath) { layer.msg('路径访问模式下请填写访问路径', { icon: 2 }); return; }
        if (accessMode === 'path' && /^(admin|api)(\/|$)/i.test(accessPath)) { layer.msg('访问路径不能以 admin 或 api 开头', { icon: 2 }); return; }

        var payload = {
            per_page: perPage,
            token_expire_hours: expire,
            low_stock_warn: warn,
            access_mode: accessMode,
            access_path: accessPath || defaultH5Path,
            access_domain: accessDomain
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
        var accessMode = originalData.access_mode === 'domain' ? 'domain' : 'path';
        $('input[name="access_mode"][value="' + accessMode + '"]').prop('checked', true);
        $('#access_path').val(originalData.access_path || defaultH5Path);
        $('#access_domain').val(originalData.access_domain || '');
        form.render();
        applyAccessMode();
    });
});
</script>
</body>
</html>