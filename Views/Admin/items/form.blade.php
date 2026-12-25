<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>物品表单</title>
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
<form class="layui-form" lay-filter="itemForm" id="itemForm">
    <div class="layui-row">
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">物品分类<i class="layui-icon layui-icon-tips field-tips" data-tips="物品所属分类，如电器、家具、遥控器等，可在「物品分类」中自定义维护"></i></label>
                <div class="layui-input-block" style="width: 180px;">
                    <select name="category_id" id="categorySelect" lay-filter="categorySelect" lay-search>
                        <option value="">请选择物品分类（选填）</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label"><span class="required-mark">*</span>物品名称<i class="layui-icon layui-icon-tips field-tips" data-tips="物品名称，如空调、洗衣机、冰箱、遥控器等"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="name" class="layui-input" lay-verify="required" placeholder="请输入物品名称，如 空调" autocomplete="off" maxlength="100" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">物品编码<i class="layui-icon layui-icon-tips field-tips" data-tips="物品自编号或资产编号（选填），用于台账检索与盘点"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="code" class="layui-input" placeholder="请输入编码（选填）" autocomplete="off" maxlength="64" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">规格<i class="layui-icon layui-icon-tips field-tips" data-tips="规格型号（选填），如 1.5匹、8公斤、双门"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="spec" class="layui-input" placeholder="如 1.5匹" autocomplete="off" maxlength="100" style="width:100%;max-width:320px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">单位<i class="layui-icon layui-icon-tips field-tips" data-tips="计量单位（选填），如 台、个、套、张"></i></label>
                <div class="layui-input-block">
                    <input type="text" name="unit" class="layui-input" value="个" placeholder="如 台 / 个 / 套" autocomplete="off" maxlength="20" style="width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">参考单价<i class="layui-icon layui-icon-tips field-tips" data-tips="物品参考单价（元），用于台账价值统计"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="price" class="layui-input" value="0" min="0" step="0.01" placeholder="元" autocomplete="off" style="width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">仓库库存<i class="layui-icon layui-icon-tips field-tips" data-tips="物品档案创建时的仓库初始库存；创建后库存只能通过入库、调拨、退回、盘点调整等流水变化"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="stock_qty" id="stockQty" class="layui-input" value="0" min="0" placeholder="初始库存" autocomplete="off" style="width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">排序<i class="layui-icon layui-icon-tips field-tips" data-tips="数值越小越靠前，影响物品台账与下拉顺序"></i></label>
                <div class="layui-input-block">
                    <input type="number" name="sort" class="layui-input" value="0" min="0" placeholder="数值越小越靠前" autocomplete="off" style="width:150px;">
                </div>
            </div>
        </div>
        <div class="layui-col-md6 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">状态<i class="layui-icon layui-icon-tips field-tips" data-tips="停用后物品不再出现在入库与调拨选择中，已有库存和房间配置保留"></i></label>
                <div class="layui-input-block">
                    <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|停用" value="1" checked>
                </div>
            </div>
        </div>
        <div class="layui-col-md12 layui-col-sm12">
            <div class="layui-form-item">
                <label class="layui-form-label">备注<i class="layui-icon layui-icon-tips field-tips" data-tips="物品补充说明，如采购日期、保修期、存放位置等"></i></label>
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

    function escapeHtml(str) {
        return String(str === null || str === undefined ? '' : str).replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    var loaded = 0;
    function tryFillDetail() {
        loaded++;
        if (loaded < 2 || recordId <= 0) { return; }
        $.get('/admin/cmspro/dormitory/api/items/' + recordId, function (res) {
            if (res.code !== 0 || !res.data) {
                layer.msg(res.message || '数据加载失败', { icon: 2 });
                return;
            }
            var d = res.data;
            $('#categorySelect').val(d.category_id ? String(d.category_id) : '');
            form.val('itemForm', {
                name: d.name,
                code: d.code,
                spec: d.spec,
                unit: d.unit,
                price: d.price,
                sort: d.sort,
                remark: d.remark,
                status: String(d.status) === '1'
            });
            // 编辑时仓库库存只读（通过入库/盘点等流水变更）
            $('#stockQty').val(d.stock_qty).prop('disabled', true);
            form.render();
        });
    }

    $.get('/admin/cmspro/dormitory/api/item-categories/options', function (res) {
        if (res.code === 0 && res.data) {
            var html = '<option value="">请选择物品分类（选填）</option>';
            res.data.forEach(function (item) { html += '<option value="' + item.id + '">' + escapeHtml(item.label) + '</option>'; });
            $('#categorySelect').html(html);
            form.render('select', 'itemForm');
        }
        tryFillDetail();
    });
    tryFillDetail();

    form.on('submit(submitForm)', function (data) {
        var $submitBtn = $('#btnSubmit');
        if ($submitBtn.hasClass('layui-btn-disabled')) { return false; }
        var f = data.field;
        f.status = f.status ? 1 : 0;
        f.price = parseFloat(f.price || 0);
        f.sort = parseInt(f.sort || 0, 10);
        if (recordId <= 0) {
            f.stock_qty = parseInt(f.stock_qty || 0, 10);
        } else {
            delete f.stock_qty;
        }

        var url = '/admin/cmspro/dormitory/api/items';
        var method = 'POST';
        if (recordId > 0) {
            url = '/admin/cmspro/dormitory/api/items/' + recordId;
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
                        if (parent.layui && parent.layui.table) { parent.layui.table.reload('itemTable'); }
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