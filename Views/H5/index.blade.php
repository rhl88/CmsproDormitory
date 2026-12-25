@php
    $webosMobile = $webosMobile ?? false;
    $webosAdmin = $webosAdmin ?? null;
    $wmAsset = $webosMobile
        ? (string) (@filemtime(base_path('public/apps/cmspro.webos/js/webos-mobile.js')) ?: '2.3.85')
        : '';
    $wmIcons = $webosMobile ? asset('apps/cmspro.webos/images/webos-mobile-icons.svg') : '';
@endphp
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1677ff">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>宿舍管理 · 移动端</title>
    @if($webosMobile)
    <script src="{{ asset('apps/cmspro.webos/js/webos-theme-init.js') }}?v={{ $wmAsset }}"></script>
    <link rel="stylesheet" href="{{ asset('apps/cmspro.webos/css/webos-mobile.css') }}?v={{ $wmAsset }}">
    @endif
    <link rel="stylesheet" href="/CmsProUi/component/layui/css/layui.css">
    <style>
        :root {
            --primary: #1677ff;
            --primary-dark: #0f5fd6;
            --primary-light: #eaf3ff;
            --success: #16a34a;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gray: #64748b;
            --text: #1e293b;
            --text-2: #64748b;
            --text-3: #64748b;
            --bg: #f3f5f9;
            --card: #ffffff;
            --line: #e8edf5;
            --radius: 14px;
            --safe-bottom: env(safe-area-inset-bottom, 0px);
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body { margin: 0; padding: 0; height: 100%; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Helvetica Neue", "Microsoft YaHei", sans-serif;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .hidden { display: none !important; }
        input, select, textarea { font-family: inherit; font-size: 16px; color: var(--text); }
        button { font-family: inherit; font-size: 14px; color: var(--text); cursor: pointer; }

        /* 登录页 */
        .login-view {
            min-height: 100vh;
            background: linear-gradient(160deg, #1677ff 0%, #4f8cff 45%, #eaf3ff 45.1%, #eaf3ff 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 22px calc(24px + var(--safe-bottom));
        }
        .login-brand { width: 100%; max-width: 460px; padding: 56px 6px 34px; color: #fff; }
        .login-logo {
            width: 52px; height: 52px; border-radius: 15px; background: rgba(255,255,255,.2);
            display: flex; align-items: center; justify-content: center; font-size: 26px; margin-bottom: 16px;
            border: 1px solid rgba(255,255,255,.35);
        }
        .login-brand h1 { margin: 0 0 6px; font-size: 24px; font-weight: 700; letter-spacing: .5px; }
        .login-brand p { margin: 0; font-size: 13px; opacity: .88; }
        .login-card {
            width: 100%; max-width: 460px; background: #fff; border-radius: 18px;
            box-shadow: 0 14px 40px rgba(22, 119, 255, .16); padding: 24px 20px 22px;
        }
        .login-card h2 { margin: 0 0 4px; font-size: 18px; font-weight: 600; }
        .login-card .login-sub { margin: 0 0 20px; color: var(--text-2); font-size: 13px; }
        .field { margin-bottom: 14px; }
        .field label { display: block; font-size: 13px; color: var(--text-2); margin-bottom: 6px; }
        .field .req { color: var(--danger); margin-right: 2px; }
        .input, .select, .textarea {
            width: 100%; border: 1px solid var(--line); background: #fff; border-radius: 10px;
            padding: 0 12px; height: 42px; transition: border-color .15s, box-shadow .15s;
        }
        .textarea { height: auto; padding: 10px 12px; resize: vertical; min-height: 68px; line-height: 1.5; }
        .input:focus, .select:focus, .textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(22,119,255,.12); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            border: none; border-radius: 10px; height: 44px; padding: 0 16px; font-size: 15px; font-weight: 600;
            transition: opacity .15s, transform .05s;
        }
        .btn:active { transform: scale(.99); }
        .btn[disabled] { opacity: .55; pointer-events: none; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-ghost { background: #fff; color: var(--text); border: 1px solid var(--line); }
        .btn-soft { background: var(--primary-light); color: var(--primary); }
        .btn-block { width: 100%; }
        .btn-sm { height: 34px; padding: 0 12px; font-size: 13px; border-radius: 8px; }
        .login-tip { margin: 14px 0 0; font-size: 12px; color: var(--text-3); text-align: center; }
        .login-error {
            background: #fef2f2; color: #b91c1c; border-radius: 10px; padding: 9px 12px;
            font-size: 13px; margin-bottom: 14px;
        }

        /* 主框架 */
        .app { min-height: 100vh; padding-bottom: calc(64px + var(--safe-bottom)); }
        .app-header {
            position: sticky; top: 0; z-index: 20;
            background: linear-gradient(135deg, #1677ff, #3f86ff);
            color: #fff; padding: 14px 18px 13px;
            box-shadow: 0 4px 16px rgba(22, 119, 255, .2);
        }
        .app-header .header-row { display: flex; align-items: center; justify-content: space-between; max-width: 640px; margin: 0 auto; }
        .app-header h1 { margin: 0; font-size: 18px; font-weight: 600; letter-spacing: .3px; }
        .app-header .header-sub { font-size: 12px; opacity: .85; }
        .app-main { max-width: 640px; margin: 0 auto; padding: 14px 14px 8px; }
        .panel { display: none; }
        .panel.active { display: block; }

        /* 通用卡片 */
        .card {
            background: var(--card); border-radius: var(--radius); padding: 16px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .04); margin-bottom: 12px;
        }
        .card-title { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .card-title h3 { margin: 0; font-size: 15px; font-weight: 600; }
        .card-title .link { color: var(--primary); font-size: 13px; background: none; border: none; padding: 0; }
        .section-label { font-size: 12px; color: var(--text-3); margin: 14px 2px 8px; }

        /* 首页 */
        .welcome-card {
            background: linear-gradient(135deg, #1677ff 0%, #4f8cff 100%);
            color: #fff; border: none; position: relative; overflow: hidden;
        }
        .welcome-card::after {
            content: ""; position: absolute; right: -30px; top: -40px; width: 140px; height: 140px;
            border-radius: 50%; background: rgba(255,255,255,.12);
        }
        .welcome-card .welcome-hi { font-size: 18px; font-weight: 600; margin-bottom: 4px; }
        .welcome-card .welcome-sub { font-size: 12px; opacity: .88; }
        .stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
        .stat-card { background: #fff; border-radius: var(--radius); padding: 13px 14px; box-shadow: 0 2px 10px rgba(15,23,42,.04); }
        .stat-card .stat-label { font-size: 12px; color: var(--text-2); margin-bottom: 4px; }
        .stat-card .stat-value { font-size: 22px; font-weight: 700; line-height: 1.2; }
        .stat-card .stat-unit { font-size: 12px; font-weight: 400; color: var(--text-3); margin-left: 3px; }
        .stat-card .stat-foot { font-size: 11px; color: var(--text-3); margin-top: 3px; }
        .quick-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .quick-item {
            background: #f8fafd; border: 1px solid var(--line); border-radius: 12px;
            padding: 10px 4px; display: flex; flex-direction: column; align-items: center; gap: 6px;
            font-size: 12px; color: var(--text);
        }
        .quick-item .q-icon {
            width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center;
            background: var(--primary-light); color: var(--primary);
        }
        .quick-item .q-icon svg { width: 18px; height: 18px; fill: currentColor; }
        .quick-item.warm .q-icon { background: #fff7e6; color: #ea8a00; }
        .quick-item.green .q-icon { background: #e8f9ef; color: #16a34a; }
        .quick-item.purple .q-icon { background: #f3ecff; color: #7c3aed; }

        /* 住宿动态 */
        .living-item { display: flex; align-items: center; gap: 10px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; }
        .living-item:last-child { border-bottom: none; padding-bottom: 0; }
        .avatar {
            width: 34px; height: 34px; border-radius: 50%; background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 13px; flex: none;
        }
        .living-item .li-name { font-size: 14px; font-weight: 500; }
        .living-item .li-sub { font-size: 12px; color: var(--text-3); margin-top: 1px; }
        .living-item .li-right { margin-left: auto; font-size: 12px; color: var(--text-2); text-align: right; }
        .empty { text-align: center; color: var(--text-3); font-size: 13px; padding: 22px 0; }

        /* 办理入住 */
        .picker-btn {
            width: 100%; min-height: 42px; border: 1px solid var(--line); background: #fff; border-radius: 10px;
            padding: 8px 34px 8px 12px; text-align: left; position: relative; display: flex; align-items: center;
        }
        .picker-btn::after {
            content: ""; position: absolute; right: 14px; top: 50%; width: 7px; height: 7px;
            border-right: 1.5px solid var(--text-3); border-bottom: 1.5px solid var(--text-3);
            transform: translateY(-70%) rotate(45deg);
        }
        .picker-btn .placeholder { color: var(--text-3); }
        .picker-btn .picked-main { font-weight: 500; }
        .picker-btn .picked-sub { font-size: 12px; color: var(--text-3); margin-left: 6px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .field-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
        .field-head label { margin-bottom: 0; }
        .link-btn { background: none; border: none; padding: 0; color: var(--primary); font-size: 13px; }
        .room-hint { font-size: 12px; color: var(--text-2); background: #f8fafd; border-radius: 8px; padding: 8px 10px; margin-top: 8px; }
        .checkin-actions { margin-top: 4px; margin-bottom: 10px; }

        /* 记录 */
        .seg-tabs { display: flex; background: #e9edf4; border-radius: 11px; padding: 3px; margin-bottom: 12px; }
        .seg-tabs button {
            flex: 1; border: none; background: transparent; height: 34px; border-radius: 9px;
            font-size: 13px; color: var(--text-2); font-weight: 500;
        }
        .seg-tabs button.active { background: #fff; color: var(--primary); font-weight: 600; box-shadow: 0 1px 4px rgba(15,23,42,.08); }
        .search-row { display: flex; gap: 8px; margin-bottom: 10px; }
        .search-row .input { height: 40px; }
        .chips { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 10px; -webkit-overflow-scrolling: touch; }
        .chip {
            flex: none; border: 1px solid var(--line); background: #fff; color: var(--text-2);
            border-radius: 999px; padding: 5px 13px; font-size: 12px;
        }
        .chip.active { background: var(--primary); border-color: var(--primary); color: #fff; font-weight: 500; }
        .rec-card {
            background: #fff; border-radius: var(--radius); padding: 13px 14px; margin-bottom: 10px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .04);
        }
        .rec-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
        .rec-person { display: flex; align-items: center; gap: 9px; min-width: 0; }
        .rec-person .name { font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 6px; }
        .rec-person .sub { font-size: 12px; color: var(--text-3); margin-top: 1px; word-break: break-all; }
        .badge { display: inline-flex; align-items: center; border-radius: 999px; padding: 1px 8px; font-size: 11px; font-weight: 500; white-space: nowrap; }
        .badge.blue { background: var(--primary-light); color: var(--primary); }
        .badge.green { background: #e8f9ef; color: #15803d; }
        .badge.gray { background: #f1f5f9; color: var(--text-2); }
        .badge.orange { background: #fff7e6; color: #b45309; }
        .badge.red { background: #fee2e2; color: #b91c1c; }
        .badge.purple { background: #f3ecff; color: #6d28d9; }
        .rec-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 7px 10px; margin-top: 11px; padding-top: 10px; border-top: 1px dashed #e8edf5; }
        .rec-grid .cell label { display: block; font-size: 11px; color: var(--text-3); margin-bottom: 1px; }
        .rec-grid .cell span { font-size: 13px; color: var(--text); word-break: break-all; }
        .rec-amount { font-size: 17px; font-weight: 700; color: var(--text); }
        .rec-amount .unit { font-size: 12px; font-weight: 400; color: var(--text-2); margin-left: 2px; }
        .rec-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 10px; }
        .more-btn { width: 100%; height: 40px; border-radius: 10px; border: 1px solid var(--line); background: #fff; color: var(--text-2); font-size: 13px; margin-top: 2px; }
        .room-card { display: flex; flex-direction: column; gap: 6px; }
        .room-card .rc-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .room-card .rc-name { font-size: 15px; font-weight: 600; }
        .room-card .rc-meta { font-size: 12px; color: var(--text-2); }
        .room-card .rc-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 2px; }

        /* 我的 */
        .me-card { display: flex; align-items: center; gap: 12px; }
        .me-card .avatar-lg {
            width: 48px; height: 48px; border-radius: 50%; background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 600;
        }
        .me-card .me-name { font-size: 16px; font-weight: 600; }
        .me-card .me-sub { font-size: 12px; color: var(--text-3); margin-top: 2px; }
        .list-row { display: flex; align-items: center; justify-content: space-between; padding: 13px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .list-row:last-child { border-bottom: none; }
        .list-row .value { color: var(--text-2); font-size: 13px; }

        /* 底部导航 */
        .tabbar {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 30;
            background: rgba(255, 255, 255, .96); border-top: 1px solid var(--line);
            backdrop-filter: blur(10px);
            display: flex; padding: 6px 8px calc(6px + var(--safe-bottom));
            max-width: 640px; margin: 0 auto;
        }
        .tabbar button {
            flex: 1; border: none; background: transparent; display: flex; flex-direction: column;
            align-items: center; gap: 2px; padding: 3px 0; color: var(--text-3); font-size: 11px;
        }
        .tabbar button svg { width: 22px; height: 22px; fill: currentColor; }
        .tabbar button.active { color: var(--primary); font-weight: 600; }

        /* 底部弹出层 */
        .sheet-mask {
            position: fixed; inset: 0; z-index: 60; background: rgba(15, 23, 42, .45);
            display: flex; align-items: flex-end; justify-content: center;
        }
        .sheet {
            width: 100%; max-width: 640px; background: #fff; border-radius: 18px 18px 0 0;
            max-height: 82vh; display: flex; flex-direction: column;
            animation: sheetUp .22s ease-out;
        }
        @keyframes sheetUp { from { transform: translateY(40px); opacity: .6; } to { transform: translateY(0); opacity: 1; } }
        .sheet-head {
            display: flex; align-items: center; justify-content: space-between;
            padding: 15px 16px 11px; border-bottom: 1px solid var(--line); flex: none;
        }
        .sheet-head h3 { margin: 0; font-size: 16px; font-weight: 600; }
        .sheet-close { width: 30px; height: 30px; border-radius: 50%; border: none; background: #f1f5f9; color: var(--text-2); font-size: 17px; line-height: 1; }
        .sheet-body { padding: 12px 16px calc(16px + var(--safe-bottom)); overflow-y: auto; -webkit-overflow-scrolling: touch; }
        .pick-item {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 11px 10px; border-radius: 11px; border: 1px solid var(--line); margin-bottom: 8px; background: #fff;
        }
        .pick-item:active { background: var(--primary-light); border-color: #bfdbfe; }
        .pick-item .pi-name { font-size: 14px; font-weight: 500; }
        .pick-item .pi-sub { font-size: 12px; color: var(--text-3); margin-top: 2px; }
        .pick-item .pi-right { text-align: right; font-size: 12px; color: var(--text-2); flex: none; }
        .pick-item.disabled { opacity: .45; }
        .sheet-list-note { font-size: 12px; color: var(--text-3); margin: 2px 0 10px; }
        .detail-block { margin-bottom: 14px; }
        .detail-block h4 { margin: 0 0 8px; font-size: 14px; font-weight: 600; }
        .detail-line { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        .detail-line .k { color: var(--text-2); }
        .person-row { display: flex; align-items: center; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid #f1f5f9; }
        .person-row:last-child { border-bottom: none; }
        .person-row .pr-name { font-weight: 500; }
        .person-row .pr-sub { font-size: 12px; color: var(--text-3); margin-top: 1px; }
        .person-row a { color: var(--primary); text-decoration: none; font-size: 13px; }

        /* 对话框 */
        .dialog-mask {
            position: fixed; inset: 0; z-index: 80; background: rgba(15, 23, 42, .5);
            display: flex; align-items: center; justify-content: center; padding: 22px;
        }
        .dialog {
            width: 100%; max-width: 380px; background: #fff; border-radius: 16px; padding: 18px 16px 14px;
            animation: dialogIn .16s ease-out;
        }
        @keyframes dialogIn { from { transform: scale(.96); opacity: .5; } to { transform: scale(1); opacity: 1; } }
        .dialog h3 { margin: 0 0 12px; font-size: 16px; font-weight: 600; }
        .dialog-body { margin-bottom: 14px; max-height: 56vh; overflow-y: auto; }
        .dialog-foot { display: flex; gap: 9px; }
        .dialog-foot .btn { flex: 1; height: 40px; font-size: 14px; }

        /* 轻提示 / 加载 */
        .toast {
            position: fixed; left: 50%; top: 50%; transform: translate(-50%, -50%);
            background: rgba(15, 23, 42, .86); color: #fff; padding: 10px 16px; border-radius: 10px;
            font-size: 13px; z-index: 120; max-width: 78vw; text-align: center; pointer-events: none;
        }
        .loading {
            position: fixed; inset: 0; z-index: 110; background: rgba(255,255,255,.35);
            display: flex; align-items: center; justify-content: center;
        }
        .spinner {
            width: 30px; height: 30px; border-radius: 50%; border: 3px solid #cfe1ff;
            border-top-color: var(--primary); animation: spin .8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* 设计 Token 补充与移动端可访问性整改 */
        :root { --gray: #64748b; --text-3: #64748b; --touch: 44px; }
        body { overflow-x: hidden; }
        :focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .input, .select, .textarea { font-size: 16px; }
        .input, .select { height: 44px; min-height: var(--touch); }
        .search-row .input { height: 44px; min-height: var(--touch); }
        .btn, .btn-sm, .picker-btn, .chip, .more-btn, .sheet-close, .dialog-foot .btn { min-height: var(--touch); }
        .btn-sm { height: var(--touch); padding: 0 14px; font-size: 14px; }
        .seg-tabs { gap: 8px; }
        .seg-tabs button { height: var(--touch); min-height: var(--touch); }
        .chip { display: inline-flex; align-items: center; justify-content: center; padding: 0 14px; font-size: 12px; }
        .more-btn { height: var(--touch); }
        .tabbar { gap: 8px; }
        .tabbar button { min-height: 48px; padding: 4px 0; gap: 3px; }
        .tabbar button i { font-size: 21px; line-height: 1; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; }
        .sheet-close { width: var(--touch); height: var(--touch); display: inline-flex; align-items: center; justify-content: center; font-size: 18px; }
        .sheet-close .layui-icon { font-size: 16px; line-height: 1; }
        .dialog-foot .btn { height: var(--touch); padding-top: 8px; padding-bottom: 8px; }
        .card-title .link { min-height: var(--touch); display: inline-flex; align-items: center; padding: 0 2px; }
        .link-btn { min-height: var(--touch); display: inline-flex; align-items: center; padding: 0 2px; }
        .person-row a { display: inline-flex; align-items: center; min-height: var(--touch); padding: 0 4px; }
        .pick-item { min-height: var(--touch); width: 100%; text-align: left; }
        .login-submit { margin-top: 6px; }
        .login-logo .layui-icon { font-size: 26px; line-height: 1; }
        .quick-item .q-icon i { font-size: 19px; line-height: 1; }
        .living-more { text-align: center; padding-top: 10px; }
        .field-last { margin-bottom: 0; }
        .field-value { font-size: 14px; }
        .field .field-label { display: block; font-size: 13px; color: var(--text-2); margin-bottom: 6px; }
        .rec-grid .cell .cell-label { display: block; font-size: 11px; color: var(--text-3); margin-bottom: 1px; }
        .rec-grid .cell .cell-value { font-size: 13px; color: var(--text); word-break: break-all; }
        .rec-grid .cell-full { grid-column: 1 / -1; }
        .room-card { width: 100%; text-align: left; border: none; }
        .room-card .rc-view { margin-left: auto; font-size: 12px; color: var(--primary); }
        .fee-title { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .fee-sub { font-size: 12px; color: var(--text-3); margin-top: 4px; }
        .detail-block .detail-title { display: flex; align-items: center; gap: 8px; }
        .sheet-search { margin-bottom: 10px; }
        .empty-sm { padding: 12px 0; }
        .pr-phone-empty { color: var(--text-3); font-size: 12px; }
        .search-row .search-btn { flex: none; }
        .mb-10 { margin-bottom: 10px; }

        /* 骨架屏 */
        .skeleton-list { display: flex; flex-direction: column; gap: 12px; padding: 4px 0; }
        .skel-row { display: flex; align-items: center; gap: 10px; }
        .skel-body { flex: 1; display: flex; flex-direction: column; gap: 7px; }
        .skel { display: block; border-radius: 6px; background: linear-gradient(90deg, #e8edf5 25%, #f3f5f9 37%, #e8edf5 63%); background-size: 400% 100%; animation: shimmer 1.4s ease infinite; }
        .skel-avatar { width: 34px; height: 34px; border-radius: 50%; flex: none; }
        .skel-line { height: 12px; }
        .skel-card { padding: 4px 0; display: flex; flex-direction: column; gap: 10px; }
        .skel-card .skel-line { height: 14px; }
        .w40 { width: 40%; } .w60 { width: 60%; } .w80 { width: 80%; } .w100 { width: 100%; }
        @keyframes shimmer { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }

        /* Toast 语义样式 */
        .toast { display: flex; align-items: center; justify-content: center; gap: 7px; }
        .toast .layui-icon { font-size: 16px; line-height: 1; }
        .toast.success { background: rgba(22, 163, 74, .94); }
        .toast.error { background: rgba(220, 38, 38, .94); }
        .toast.info { background: rgba(15, 23, 42, .86); }

        /* 响应式断点：360–767 双列，≥768 三列，≥1024 四列；容器最大宽度 640px 居中 */
        .stat-grid { grid-template-columns: repeat(2, 1fr); }
        .quick-grid { grid-template-columns: repeat(2, 1fr); }
        @media (max-width: 359px) {
            .login-view { padding-left: 14px; padding-right: 14px; }
            .login-brand { padding-top: 40px; padding-bottom: 24px; }
            .app-main { padding: 10px 10px 8px; }
            .card { padding: 12px; }
            .stat-grid { gap: 8px; }
            .quick-item { padding: 9px 2px; font-size: 11px; }
            .form-row { gap: 8px; }
        }
        @media (min-width: 360px) and (max-width: 767px) {
            .stat-grid { grid-template-columns: repeat(2, 1fr); }
            .quick-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (min-width: 768px) {
            .stat-grid { grid-template-columns: repeat(3, 1fr); }
            .quick-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media (min-width: 1024px) {
            .stat-grid { grid-template-columns: repeat(4, 1fr); }
            .quick-grid { grid-template-columns: repeat(4, 1fr); }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }
        @if($webosMobile)
        /* WebOS 移动端外壳适配：沿用 wm-* 设计令牌，隐藏重复的应用头部，导航由 wm-navbar 承载 */
        body.webos-mobile { background: var(--wm-canvas, #f4f7fa); }
        body.webos-mobile .app-header { display: none; }
        body.webos-mobile .app { min-height: calc(100vh - 56px); }
        body.webos-mobile .tabbar { background: rgba(255, 255, 255, .96); }
        @endif
    </style>
</head>
<body class="{{ $webosMobile ? 'webos-mobile' : '' }}">
@if($webosMobile)
<div class="wm-page">
    <div class="wm-navbar">
        <button type="button" class="wm-navbar__btn" id="btnExit" aria-label="返回桌面">
            <svg class="wm-ico" aria-hidden="true"><use href="{{ $wmIcons }}#wm-i-back"/></svg>
        </button>
        <div class="wm-navbar__title">宿舍管理</div>
        <a class="wm-navbar__btn" href="{{ url('/admin/cmspro/dormitory/checkins') }}" target="_blank" rel="noopener" aria-label="桌面版">
            <svg class="wm-ico" aria-hidden="true"><use href="{{ $wmIcons }}#wm-i-monitor"/></svg>
        </a>
    </div>
@endif

<!-- 登录页 -->
<section id="loginView" class="login-view {{ $webosMobile ? 'hidden' : '' }}">
    <div class="login-brand">
        <div class="login-logo" aria-hidden="true"><i class="layui-icon layui-icon-home"></i></div>
        <h1>宿舍管理</h1>
        <p>移动端 · 入住登记与记录查询</p>
    </div>
    <div class="login-card">
        <h2>管理员登录</h2>
        <p class="login-sub">使用 CMSPro 后台管理员账号登录</p>
        <div id="loginError" class="login-error hidden"></div>
        <form id="loginForm" autocomplete="off">
            <div class="field">
                <label for="loginUsername">账号</label>
                <input type="text" id="loginUsername" class="input" placeholder="请输入管理员账号" autocapitalize="off" autocomplete="username">
            </div>
            <div class="field">
                <label for="loginPassword">密码</label>
                <input type="password" id="loginPassword" class="input" placeholder="请输入密码" autocomplete="current-password">
            </div>
            <button type="submit" id="loginBtn" class="btn btn-primary btn-block login-submit">登 录</button>
        </form>
        <p class="login-tip">登录后即可办理入住、查看入住与费用记录</p>
    </div>
</section>

<!-- 主应用 -->
<div id="mainApp" class="app {{ $webosMobile ? '' : 'hidden' }}">
    <header class="app-header">
        <div class="header-row">
            <div>
                <h1 id="pageTitle">宿舍管理</h1>
                <div class="header-sub" id="headerSub">移动端</div>
            </div>
        </div>
    </header>

    <main class="app-main">
        <!-- 首页 -->
        <section id="panel-home" class="panel active">
            <div class="card welcome-card">
                <div class="welcome-hi" id="welcomeHi">你好</div>
                <div class="welcome-sub" id="welcomeSub">今日宿舍运行概况</div>
            </div>
            <div class="stat-grid" id="statGrid">
                <div class="stat-card"><div class="stat-label">在住人员</div><div class="stat-value">-<span class="stat-unit">人</span></div></div>
                <div class="stat-card"><div class="stat-label">空闲床位</div><div class="stat-value">-<span class="stat-unit">个</span></div></div>
                <div class="stat-card"><div class="stat-label">空闲房间</div><div class="stat-value">-<span class="stat-unit">间</span></div></div>
                <div class="stat-card"><div class="stat-label">未收费用</div><div class="stat-value">-<span class="stat-unit">笔</span></div></div>
            </div>
            <div class="card">
                <div class="card-title"><h3>快捷操作</h3></div>
                <div class="quick-grid">
                    <button type="button" class="quick-item" data-quick="checkin">
                        <span class="q-icon"><i class="layui-icon layui-icon-add-1" aria-hidden="true"></i></span>
                        <span>办理入住</span>
                    </button>
                    <button type="button" class="quick-item green" data-quick="records-checkins">
                        <span class="q-icon"><i class="layui-icon layui-icon-list" aria-hidden="true"></i></span>
                        <span>入住记录</span>
                    </button>
                    <button type="button" class="quick-item warm" data-quick="records-fees">
                        <span class="q-icon"><i class="layui-icon layui-icon-rmb" aria-hidden="true"></i></span>
                        <span>费用记录</span>
                    </button>
                    <button type="button" class="quick-item purple" data-quick="records-rooms">
                        <span class="q-icon"><i class="layui-icon layui-icon-template-1" aria-hidden="true"></i></span>
                        <span>房间在住</span>
                    </button>
                </div>
            </div>
            <div class="card">
                <div class="card-title">
                    <h3>当前在住</h3>
                    <button type="button" class="link" data-quick="records-checkins">全部记录</button>
                </div>
                <div id="homeLivingList">
                    <div class="skeleton-list" role="status" aria-label="正在加载">
                        <div class="skel-row"><span class="skel skel-avatar"></span><span class="skel-body"><span class="skel skel-line w60"></span><span class="skel skel-line w40"></span></span></div>
                        <div class="skel-row"><span class="skel skel-avatar"></span><span class="skel-body"><span class="skel skel-line w60"></span><span class="skel skel-line w40"></span></span></div>
                        <div class="skel-row"><span class="skel skel-avatar"></span><span class="skel-body"><span class="skel skel-line w60"></span><span class="skel skel-line w40"></span></span></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 办理入住 -->
        <section id="panel-checkin" class="panel">
            <div class="card">
                <div class="card-title"><h3>办理入住</h3></div>
                <div class="field">
                    <div class="field-head">
                        <label for="pickResidentBtn"><span class="req">*</span>入住人员</label>
                        <button type="button" class="link-btn" id="btnQuickResident">+ 新增人员</button>
                    </div>
                    <button type="button" class="picker-btn" id="pickResidentBtn"><span class="placeholder">请选择入住人员</span></button>
                </div>
                <div class="field">
                    <div class="field-head"><label for="pickRoomBtn"><span class="req">*</span>入住房间</label></div>
                    <button type="button" class="picker-btn" id="pickRoomBtn"><span class="placeholder">请选择可入住房间</span></button>
                    <div id="roomHint" class="room-hint hidden"></div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="ciDate"><span class="req">*</span>入住日期</label>
                        <input type="date" id="ciDate" class="input">
                    </div>
                    <div class="field">
                        <label for="ciExpected">预计退宿</label>
                        <input type="date" id="ciExpected" class="input">
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="ciBedNo">床位号</label>
                        <input type="text" id="ciBedNo" class="input" maxlength="20" placeholder="如 1号床">
                    </div>
                    <div class="field">
                        <label for="ciDepositStatus">押金状态</label>
                        <select id="ciDepositStatus" class="select">
                            <option value="0">未收</option>
                            <option value="1">已收</option>
                            <option value="2">已退</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="ciRent">租金（元）</label>
                        <input type="number" id="ciRent" class="input" min="0" step="0.01" value="0">
                    </div>
                    <div class="field">
                        <label for="ciDeposit">押金（元）</label>
                        <input type="number" id="ciDeposit" class="input" min="0" step="0.01" value="0">
                    </div>
                </div>
                <div class="field">
                    <label for="ciRemark">备注</label>
                    <textarea id="ciRemark" class="textarea" maxlength="255" placeholder="入住补充说明（选填）"></textarea>
                </div>
                <div class="checkin-actions">
                    <button type="button" id="btnSubmitCheckin" class="btn btn-primary btn-block">确认办理入住</button>
                </div>
            </div>
        </section>

        <!-- 记录 -->
        <section id="panel-records" class="panel">
            <div class="seg-tabs" id="recordSegs">
                <button type="button" data-seg="checkins" class="active">入住记录</button>
                <button type="button" data-seg="fees">费用记录</button>
                <button type="button" data-seg="rooms">房间</button>
            </div>

            <div id="seg-checkins">
                <div class="search-row">
                    <input type="search" id="ciKeyword" class="input" placeholder="搜索姓名 / 电话 / 房间号" autocomplete="off">
                    <button type="button" id="ciSearchBtn" class="btn btn-primary btn-sm search-btn">搜索</button>
                </div>
                <div class="chips" id="ciStatusChips">
                    <button type="button" class="chip active" data-status="">全部</button>
                    <button type="button" class="chip" data-status="1">在住</button>
                    <button type="button" class="chip" data-status="2">已退宿</button>
                </div>
                <div id="ciList"></div>
                <button type="button" id="ciMoreBtn" class="more-btn hidden">加载更多</button>
            </div>

            <div id="seg-fees" class="hidden">
                <div class="search-row">
                    <input type="search" id="feeKeyword" class="input" placeholder="搜索姓名 / 房间号 / 周期" autocomplete="off">
                    <button type="button" id="feeSearchBtn" class="btn btn-primary btn-sm search-btn">搜索</button>
                </div>
                <div class="chips" id="feeStatusChips">
                    <button type="button" class="chip active" data-status="">全部</button>
                    <button type="button" class="chip" data-status="0">未缴</button>
                    <button type="button" class="chip" data-status="1">已缴</button>
                    <button type="button" class="chip" data-status="2">已退</button>
                </div>
                <div id="feeList"></div>
                <button type="button" id="feeMoreBtn" class="more-btn hidden">加载更多</button>
            </div>

            <div id="seg-rooms" class="hidden">
                <div class="search-row">
                    <input type="search" id="roomKeyword" class="input" placeholder="搜索房间号 / 房间名称" autocomplete="off">
                    <button type="button" id="roomSearchBtn" class="btn btn-primary btn-sm search-btn">搜索</button>
                </div>
                <div id="roomList"></div>
                <button type="button" id="roomMoreBtn" class="more-btn hidden">加载更多</button>
            </div>
        </section>

        <!-- 我的 -->
        <section id="panel-me" class="panel">
            <div class="card me-card">
                <div class="avatar-lg" id="meAvatar">管</div>
                <div>
                    <div class="me-name" id="meName">管理员</div>
                    <div class="me-sub" id="meAccount">-</div>
                </div>
            </div>
            <div class="card">
                <div class="list-row"><span>应用</span><span class="value">宿舍管理</span></div>
                <div class="list-row"><span>终端</span><span class="value">{{ $webosMobile ? 'WebOS 移动端' : 'H5 移动端' }}</span></div>
                <div class="list-row"><span>版本</span><span class="value">v1.0.0</span></div>
            </div>
            <div class="card">
                <button type="button" id="btnRefreshAll" class="btn btn-ghost btn-block mb-10">刷新数据</button>
                <button type="button" id="btnLogout" class="btn btn-danger btn-block {{ $webosMobile ? 'hidden' : '' }}">退出登录</button>
            </div>
        </section>
    </main>

    <nav class="tabbar" id="tabbar" aria-label="主导航">
        <button type="button" data-tab="home" class="active" aria-label="首页" aria-current="page">
            <i class="layui-icon layui-icon-home" aria-hidden="true"></i>
            <span>首页</span>
        </button>
        <button type="button" data-tab="checkin" aria-label="办理入住">
            <i class="layui-icon layui-icon-add-1" aria-hidden="true"></i>
            <span>入住</span>
        </button>
        <button type="button" data-tab="records" aria-label="记录查询">
            <i class="layui-icon layui-icon-list" aria-hidden="true"></i>
            <span>记录</span>
        </button>
        <button type="button" data-tab="me" aria-label="我的">
            <i class="layui-icon layui-icon-user" aria-hidden="true"></i>
            <span>我的</span>
        </button>
    </nav>
</div>

<!-- 底部弹出层 -->
<div id="sheetMask" class="sheet-mask hidden">
    <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheetTitle">
        <div class="sheet-head">
            <h3 id="sheetTitle">选择</h3>
            <button type="button" class="sheet-close" id="sheetClose" aria-label="关闭"><i class="layui-icon layui-icon-close" aria-hidden="true"></i></button>
        </div>
        <div class="sheet-body" id="sheetBody"></div>
    </div>
</div>

<!-- 对话框 -->
<div id="dialogMask" class="dialog-mask hidden">
    <div class="dialog" role="dialog" aria-modal="true" aria-labelledby="dialogTitle">
        <h3 id="dialogTitle">提示</h3>
        <div class="dialog-body" id="dialogBody"></div>
        <div class="dialog-foot">
            <button type="button" id="dialogCancel" class="btn btn-ghost">取消</button>
            <button type="button" id="dialogOk" class="btn btn-primary">确定</button>
        </div>
    </div>
</div>

<div id="toast" class="toast hidden" role="status" aria-live="polite"></div>
<div id="loading" class="loading hidden" aria-hidden="true"><span class="spinner"></span></div>

@if($webosMobile)
</div>
<script src="{{ asset('apps/cmspro.webos/js/webos-mobile.js') }}?v={{ $wmAsset }}"></script>
@endif
<script>
(function () {
    'use strict';

    var TOKEN_KEY = 'dormitory_h5_token';
    var ADMIN_KEY = 'dormitory_h5_admin';
    var WEBOS_MOBILE = @json($webosMobile);
    var WEBOS_ADMIN = @json($webosAdmin);
    var CSRF_TOKEN = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    var state = {
        token: WEBOS_MOBILE ? '' : (localStorage.getItem(TOKEN_KEY) || ''),
        admin: WEBOS_MOBILE ? (WEBOS_ADMIN || { name: '管理员', username: '' }) : null,
        tab: 'home',
        resident: null,
        room: null,
        recordSeg: 'checkins',
        checkin: { page: 1, total: 0, items: [], keyword: '', status: '' },
        fee: { page: 1, total: 0, items: [], keyword: '', status: '' },
        roomList: { page: 1, total: 0, items: [], keyword: '' },
        checkinMap: {},
        feeMap: {},
        roomMap: {}
    };

    if (!WEBOS_MOBILE) {
        try { state.admin = JSON.parse(localStorage.getItem(ADMIN_KEY) || 'null'); } catch (e) { state.admin = null; }
    }

    var $ = function (id) { return document.getElementById(id); };

    function esc(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function fmtDate(v) {
        if (!v) { return ''; }
        var s = String(v);
        return s.length >= 10 ? s.substring(0, 10) : s;
    }

    function today() {
        var d = new Date();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + m + '-' + day;
    }

    function money(v) {
        var n = parseFloat(v || 0);
        if (isNaN(n)) { n = 0; }
        return n.toFixed(2);
    }

    function roomLabel(room) {
        if (!room) { return '-'; }
        var floor = room.floor || {};
        var f = floor.building ? (floor.building + ' ' + (floor.name || '')) : (floor.name || '');
        return (f ? f + ' ' : '') + (room.room_no || '');
    }

    function floorText(floor) {
        if (!floor) { return ''; }
        return (floor.building ? floor.building + ' ' : '') + (floor.name || '');
    }

    function genderName(g) {
        g = parseInt(g, 10);
        return g === 1 ? '男生' : (g === 2 ? '女生' : '不限');
    }

    function residentGenderName(g) {
        g = parseInt(g, 10);
        return g === 1 ? '男' : (g === 2 ? '女' : '未知');
    }

    function roomStatusBadge(status) {
        status = parseInt(status, 10);
        if (status === 0) { return '<span class="badge green">空闲</span>'; }
        if (status === 1) { return '<span class="badge blue">在住</span>'; }
        if (status === 2) { return '<span class="badge orange">维修</span>'; }
        return '<span class="badge gray">停用</span>';
    }

    var FEE_TYPES = { 1: '押金', 2: '租金', 3: '水电', 4: '其他' };
    var FEE_TYPES_BADGE = { 1: 'purple', 2: 'blue', 3: 'orange', 4: 'gray' };
    var FEE_STATUS = { 0: { text: '未缴', cls: 'orange' }, 1: { text: '已缴', cls: 'green' }, 2: { text: '已退', cls: 'gray' } };
    var DEPOSIT_STATUS = { 0: '未收', 1: '已收', 2: '已退' };

    function skeletonList(rows) {
        rows = rows || 3;
        var html = '<div class="skeleton-list" role="status" aria-label="正在加载">';
        for (var i = 0; i < rows; i++) {
            html += '<div class="skel-row"><span class="skel skel-avatar"></span><span class="skel-body"><span class="skel skel-line w60"></span><span class="skel skel-line w40"></span></span></div>';
        }
        return html + '</div>';
    }

    function skeletonBlock(lines) {
        lines = lines || 4;
        var html = '<div class="skel-card" role="status" aria-label="正在加载">';
        for (var i = 0; i < lines; i++) {
            var cls = i === 0 ? 'w60' : (i === lines - 1 ? 'w80' : 'w100');
            html += '<span class="skel skel-line ' + cls + '"></span>';
        }
        return html + '</div>';
    }

    function toast(msg, type, duration) {
        if (typeof type === 'number') { duration = type; type = 'info'; }
        type = (type === 'success' || type === 'error') ? type : 'info';
        var el = $('toast');
        var now = Date.now();
        if (toast._msg === msg && now - (toast._at || 0) < 800) { return; }
        toast._msg = msg;
        toast._at = now;
        var icon = type === 'success' ? 'layui-icon-ok' : (type === 'error' ? 'layui-icon-close' : 'layui-icon-about');
        el.innerHTML = '<i class="layui-icon ' + icon + '" aria-hidden="true"></i><span></span>';
        el.querySelector('span').textContent = msg;
        el.className = 'toast ' + type;
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { el.classList.add('hidden'); }, duration || 1800);
    }

    var loadingCount = 0;
    function showLoading() {
        loadingCount++;
        $('loading').classList.remove('hidden');
    }
    function hideLoading() {
        loadingCount = Math.max(0, loadingCount - 1);
        if (loadingCount === 0) { $('loading').classList.add('hidden'); }
    }

    function api(method, path, data, opts) {
        opts = opts || {};
        var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        var base = '/api/dormitory';
        if (WEBOS_MOBILE) {
            base = '/admin/cmspro/dormitory/api';
            headers['X-CSRF-TOKEN'] = CSRF_TOKEN;
        } else if (state.token && !opts.noAuth) {
            headers['Authorization'] = 'Bearer ' + state.token;
        }
        var init = { method: method, headers: headers, credentials: 'same-origin' };
        var url = base + path;
        if (data && method !== 'GET') {
            headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(data);
        } else if (data && method === 'GET') {
            var parts = [];
            Object.keys(data).forEach(function (k) {
                var v = data[k];
                if (v !== '' && v !== null && v !== undefined) {
                    parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
                }
            });
            if (parts.length) { url += (url.indexOf('?') === -1 ? '?' : '&') + parts.join('&'); }
        }
        return fetch(url, init).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                if (res.status === 401) {
                    if (WEBOS_MOBILE) {
                        location.href = '/admin/login?redirect=' + encodeURIComponent(location.pathname + location.search);
                        throw new Error('登录已过期，请重新登录');
                    }
                    clearAuth();
                    showLogin();
                    throw new Error(json.message || '登录已过期，请重新登录');
                }
                if (!res.ok || json.code !== 0) {
                    var msg = json.message || json.msg || '请求失败';
                    if (json.data && typeof json.data === 'object') {
                        var keys = Object.keys(json.data);
                        if (keys.length) {
                            var first = json.data[keys[0]];
                            if (Array.isArray(first) && first.length) { msg = first[0]; }
                        }
                    }
                    if (json.errors && typeof json.errors === 'object') {
                        var errKeys = Object.keys(json.errors);
                        if (errKeys.length && Array.isArray(json.errors[errKeys[0]]) && json.errors[errKeys[0]].length) {
                            msg = json.errors[errKeys[0]][0];
                        }
                    }
                    throw new Error(msg);
                }
                var payload = json.data;
                if (WEBOS_MOBILE && Array.isArray(payload)) {
                    return { items: payload, total: parseInt(json.count || payload.length, 10) };
                }
                return payload;
            });
        });
    }

    /* ========== 登录 / 退出 ========== */
    function clearAuth() {
        state.token = '';
        state.admin = null;
        localStorage.removeItem(TOKEN_KEY);
        localStorage.removeItem(ADMIN_KEY);
    }

    function showLogin() {
        if (WEBOS_MOBILE) {
            location.href = '/admin/login?redirect=' + encodeURIComponent(location.pathname + location.search);
            return;
        }
        $('mainApp').classList.add('hidden');
        $('loginView').classList.remove('hidden');
        closeSheet();
        closeDialog();
    }

    function showMain() {
        $('loginView').classList.add('hidden');
        $('mainApp').classList.remove('hidden');
        var admin = state.admin || {};
        var name = admin.name || admin.username || '管理员';
        $('headerSub').textContent = name + ' · 移动端';
        $('meName').textContent = name;
        $('meAvatar').textContent = name.substring(0, 1);
        $('meAccount').textContent = '账号：' + (admin.username || '-');
        $('welcomeHi').textContent = '你好，' + name;
        switchTab('home');
        loadOverview();
    }

    $('loginForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var username = $('loginUsername').value.trim();
        var password = $('loginPassword').value;
        var errEl = $('loginError');
        errEl.classList.add('hidden');
        if (!username) { errEl.textContent = '请输入账号'; errEl.classList.remove('hidden'); return; }
        if (!password) { errEl.textContent = '请输入密码'; errEl.classList.remove('hidden'); return; }
        var btn = $('loginBtn');
        btn.disabled = true;
        btn.textContent = '登录中...';
        api('POST', '/login', { username: username, password: password, name: 'H5移动端' }, { noAuth: true })
            .then(function (data) {
                state.token = data.token;
                state.admin = data.admin || { username: username, name: username };
                localStorage.setItem(TOKEN_KEY, state.token);
                localStorage.setItem(ADMIN_KEY, JSON.stringify(state.admin));
                $('loginPassword').value = '';
                showMain();
                toast('登录成功', 'success');
            })
            .catch(function (err) {
                errEl.textContent = err.message || '登录失败';
                errEl.classList.remove('hidden');
            })
            .then(function () {
                btn.disabled = false;
                btn.textContent = '登 录';
            });
    });

    $('btnLogout').addEventListener('click', function () {
        showDialog({
            title: '退出登录',
            body: '<div class="field-value">确定退出当前账号吗？</div>',
            okText: '退出',
            danger: true,
            onOk: function () {
                showLoading();
                return api('POST', '/logout', {}).catch(function () { return null; }).then(function () {
                    hideLoading();
                    clearAuth();
                    showLogin();
                    toast('已退出登录', 'success');
                });
            }
        });
    });

    $('btnRefreshAll').addEventListener('click', function () {
        loadOverview();
        loadRecordSeg(true);
        toast('已刷新', 'success');
    });

    /* ========== 底部导航 ========== */
    var TITLES = { home: '宿舍管理', checkin: '办理入住', records: '记录查询', me: '我的' };

    function switchTab(tab) {
        state.tab = tab;
        $('pageTitle').textContent = TITLES[tab] || '宿舍管理';
        Array.prototype.forEach.call(document.querySelectorAll('#tabbar button'), function (b) {
            var active = b.getAttribute('data-tab') === tab;
            b.classList.toggle('active', active);
            if (active) { b.setAttribute('aria-current', 'page'); } else { b.removeAttribute('aria-current'); }
        });
        Array.prototype.forEach.call(document.querySelectorAll('.panel'), function (p) {
            p.classList.toggle('active', p.id === 'panel-' + tab);
        });
        if (tab === 'home') { loadOverview(); }
        if (tab === 'records') { loadRecordSeg(true); }
    }

    $('tabbar').addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-tab]');
        if (btn) { switchTab(btn.getAttribute('data-tab')); }
    });

    document.querySelectorAll('[data-quick]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var q = btn.getAttribute('data-quick');
            if (q === 'checkin') { switchTab('checkin'); }
            else if (q === 'records-checkins') { switchTab('records'); switchRecordSeg('checkins'); }
            else if (q === 'records-fees') { switchTab('records'); switchRecordSeg('fees'); }
            else if (q === 'records-rooms') { switchTab('records'); switchRecordSeg('rooms'); }
        });
    });

    /* ========== 首页概览 ========== */
    function loadOverview() {
        if (!WEBOS_MOBILE && !state.token) { return; }
        api('GET', '/overview').then(function (d) {
            var rooms = d.rooms || {};
            var beds = d.beds || {};
            var residents = d.residents || {};
            var fees = d.fees || {};
            $('statGrid').innerHTML =
                '<div class="stat-card"><div class="stat-label">在住人员</div><div class="stat-value">' + (residents.living || 0) + '<span class="stat-unit">人</span></div><div class="stat-foot">人员总数 ' + (residents.total || 0) + ' 人</div></div>' +
                '<div class="stat-card"><div class="stat-label">空闲床位</div><div class="stat-value">' + (beds.available || 0) + '<span class="stat-unit">个</span></div><div class="stat-foot">床位总数 ' + (beds.total || 0) + ' 个</div></div>' +
                '<div class="stat-card"><div class="stat-label">空闲房间</div><div class="stat-value">' + (rooms.free || 0) + '<span class="stat-unit">间</span></div><div class="stat-foot">房间总数 ' + (rooms.total || 0) + ' 间</div></div>' +
                '<div class="stat-card"><div class="stat-label">未收费用</div><div class="stat-value">' + (fees.unpaid_count || 0) + '<span class="stat-unit">笔</span></div><div class="stat-foot">合计 ¥' + money(fees.unpaid_amount || 0) + '</div></div>';
            $('welcomeSub').textContent = today() + ' · 房间 ' + (rooms.total || 0) + ' 间，在住 ' + (rooms.occupied || 0) + ' 间，维修 ' + (rooms.repair || 0) + ' 间';
        }).catch(function (err) {
            toast(err.message || '概览加载失败', 'error');
        });

        api('GET', '/checkins', { status: 1, per_page: 5 }).then(function (d) {
            var items = (d && d.items) || [];
            if (!items.length) {
                $('homeLivingList').innerHTML = '<div class="empty">暂无在住人员</div>';
                return;
            }
            var html = '';
            items.forEach(function (c) {
                var name = c.resident ? c.resident.name : ('人员#' + c.resident_id);
                var phone = c.resident && c.resident.phone ? c.resident.phone : '未登记电话';
                html += '<div class="living-item">' +
                    '<div class="avatar">' + esc(name.substring(0, 1)) + '</div>' +
                    '<div><div class="li-name">' + esc(name) + '</div><div class="li-sub">' + esc(phone) + '</div></div>' +
                    '<div class="li-right">' + esc(roomLabel(c.room)) + '<br>' + esc(c.bed_no || '未分床位') + '</div>' +
                    '</div>';
            });
            var total = parseInt(d.total || items.length, 10);
            if (total > items.length) {
                html += '<div class="living-more"><button type="button" class="link-btn" data-quick="records-checkins">查看全部 ' + total + ' 条在住记录</button></div>';
            }
            $('homeLivingList').innerHTML = html;
            bindQuickButtons($('homeLivingList'));
        }).catch(function () {
            $('homeLivingList').innerHTML = '<div class="empty">加载失败</div>';
        });
    }

    function bindQuickButtons(scope) {
        scope.querySelectorAll('[data-quick]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var q = btn.getAttribute('data-quick');
                switchTab('records');
                if (q === 'records-checkins') { switchRecordSeg('checkins'); }
            });
        });
    }

    /* ========== 底部弹出层 / 对话框 ========== */
    function openSheet(title, html) {
        $('sheetTitle').textContent = title;
        $('sheetBody').innerHTML = html;
        $('sheetMask').classList.remove('hidden');
        $('sheetBody').scrollTop = 0;
    }
    function closeSheet() {
        $('sheetMask').classList.add('hidden');
    }
    $('sheetClose').addEventListener('click', closeSheet);
    $('sheetMask').addEventListener('click', function (e) {
        if (e.target === $('sheetMask')) { closeSheet(); }
    });

    function showDialog(opts) {
        $('dialogTitle').textContent = opts.title || '提示';
        $('dialogBody').innerHTML = opts.body || '';
        var okBtn = $('dialogOk');
        var cancelBtn = $('dialogCancel');
        okBtn.textContent = opts.okText || '确定';
        okBtn.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
        okBtn.disabled = false;
        cancelBtn.classList.toggle('hidden', !!opts.hideCancel);
        cancelBtn.textContent = opts.cancelText || '取消';
        cancelBtn.onclick = closeDialog;
        $('dialogMask').classList.remove('hidden');
        okBtn.onclick = function () {
            if (!opts.onOk) { closeDialog(); return; }
            var ret;
            try { ret = opts.onOk($('dialogBody')); } catch (err) { toast(err.message || '操作失败', 'error'); return; }
            if (ret && typeof ret.then === 'function') {
                okBtn.disabled = true;
                ret.then(function (keepOpen) {
                    okBtn.disabled = false;
                    if (keepOpen !== true) { closeDialog(); }
                }).catch(function (err) {
                    okBtn.disabled = false;
                    toast(err.message || '操作失败', 'error');
                });
            } else if (ret !== true) {
                closeDialog();
            }
        };
        if (opts.onMount) { opts.onMount($('dialogBody')); }
    }
    function closeDialog() {
        $('dialogMask').classList.add('hidden');
    }
    $('dialogMask').addEventListener('click', function (e) {
        if (e.target === $('dialogMask')) { closeDialog(); }
    });

    /* ========== 办理入住 ========== */
    function resetCheckinForm() {
        state.resident = null;
        state.room = null;
        $('pickResidentBtn').innerHTML = '<span class="placeholder">请选择入住人员</span>';
        $('pickRoomBtn').innerHTML = '<span class="placeholder">请选择可入住房间</span>';
        $('roomHint').classList.add('hidden');
        $('ciDate').value = today();
        $('ciExpected').value = '';
        $('ciBedNo').value = '';
        $('ciRent').value = '0';
        $('ciDeposit').value = '0';
        $('ciDepositStatus').value = '0';
        $('ciRemark').value = '';
    }

    function setResident(resident) {
        state.resident = resident;
        var btn = $('pickResidentBtn');
        var sub = resident.phone ? ' · ' + resident.phone : '';
        btn.innerHTML = '<span><span class="picked-main">' + esc(resident.name) + '</span><span class="picked-sub">' + esc(residentGenderName(resident.gender) + sub) + '</span></span>';
    }

    function setRoom(room) {
        state.room = room;
        var btn = $('pickRoomBtn');
        var floor = room.floor || {};
        var sub = (room.room_type ? room.room_type.name : '') + ' · 可住 ' + Math.max(0, (parseInt(room.capacity || 0, 10) - parseInt(room.occupied || 0, 10))) + ' 人';
        btn.innerHTML = '<span><span class="picked-main">' + esc(roomLabel(room)) + '</span><span class="picked-sub">' + esc(sub) + '</span></span>';
        $('ciRent').value = room.rent !== undefined && room.rent !== null ? parseFloat(room.rent) : 0;
        $('ciDeposit').value = room.deposit !== undefined && room.deposit !== null ? parseFloat(room.deposit) : 0;
        var hint = $('roomHint');
        hint.classList.remove('hidden');
        hint.innerHTML = '楼层：' + esc(floorText(floor) || '-') + ' · 房型：' + esc(room.room_type ? room.room_type.name : '-') +
            ' · 性别限制：' + esc(genderName(room.gender)) + ' · 租金 ¥' + money(room.rent) + ' / 押金 ¥' + money(room.deposit) +
            '（已自动带出，可手工调整）';
    }

    function openResidentPicker() {
        var html = '<input type="search" id="residentSearch" class="input sheet-search" placeholder="搜索姓名 / 电话 / 证件号" autocomplete="off" aria-label="搜索入住人员">' +
            '<div class="sheet-list-note">仅显示状态正常且未在住的人员</div>' +
            '<div id="residentPickList">' + skeletonList(4) + '</div>';
        openSheet('选择入住人员', html);
        var timer = null;
        var load = function (kw) {
            var box = $('residentPickList');
            if (!box) { return; }
            box.innerHTML = skeletonList(4);
            api('GET', '/residents', { keyword: kw || '', status: 1, in_room: 0, per_page: 50 }).then(function (d) {
                if (!$('residentPickList')) { return; }
                var items = (d.items || []).filter(function (r) { return parseInt(r.in_room || 0, 10) !== 1; });
                if (!items.length) {
                    box.innerHTML = '<div class="empty">没有可选人员，可点击「+ 新增人员」现场登记</div>';
                    return;
                }
                var listHtml = '';
                items.forEach(function (r, idx) {
                    listHtml += '<button type="button" class="pick-item" data-pick-resident="' + idx + '">' +
                        '<div><div class="pi-name">' + esc(r.name) + ' <span class="badge gray">' + esc(residentGenderName(r.gender)) + '</span></div>' +
                        '<div class="pi-sub">' + esc(r.phone || '未登记电话') + (r.org ? ' · ' + esc(r.org) : '') + '</div></div>' +
                        '<div class="pi-right">选择 ›</div></button>';
                });
                box.innerHTML = listHtml;
                box.querySelectorAll('[data-pick-resident]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var r = items[parseInt(btn.getAttribute('data-pick-resident'), 10)];
                        setResident(r);
                        closeSheet();
                        // 已选房间若与新人员性别不符，提示并清空
                        if (state.room) {
                            var rg = parseInt(state.room.gender || 0, 10);
                            var pg = parseInt(r.gender || 0, 10);
                            if (rg !== 0 && pg !== 0 && rg !== pg) {
                                state.room = null;
                                $('pickRoomBtn').innerHTML = '<span class="placeholder">请选择可入住房间</span>';
                                $('roomHint').classList.add('hidden');
                                toast('已选房间性别限制不匹配，请重新选择房间', 'error');
                            }
                        }
                    });
                });
            }).catch(function (err) {
                if ($('residentPickList')) { box.innerHTML = '<div class="empty">' + esc(err.message || '加载失败') + '</div>'; }
            });
        };
        load('');
        $('residentSearch').addEventListener('input', function () {
            var kw = this.value.trim();
            clearTimeout(timer);
            timer = setTimeout(function () { load(kw); }, 300);
        });
    }

    function openRoomPicker() {
        var html = '<input type="search" id="roomSearchInput" class="input sheet-search" placeholder="搜索房间号 / 楼层" autocomplete="off" aria-label="搜索房间">' +
            '<div class="sheet-list-note" id="roomPickNote">仅显示可入住房间</div>' +
            '<div id="roomPickList">' + skeletonList(4) + '</div>';
        openSheet('选择入住房间', html);
        var allRooms = [];
        var timer = null;
        function availableRooms() {
            var kw = ($('roomSearchInput') && $('roomSearchInput').value.trim()) || '';
            var res = state.resident;
            return allRooms.filter(function (r) {
                if (!(parseInt(r.status, 10) === 0 || parseInt(r.status, 10) === 1)) { return false; }
                if (parseInt(r.occupied || 0, 10) >= parseInt(r.capacity || 0, 10)) { return false; }
                if (res) {
                    var rg = parseInt(r.gender || 0, 10);
                    var pg = parseInt(res.gender || 0, 10);
                    if (rg !== 0 && pg !== 0 && rg !== pg) { return false; }
                }
                if (kw) {
                    var text = roomLabel(r) + ' ' + (r.room_type ? r.room_type.name : '') + ' ' + (r.name || '');
                    if (text.indexOf(kw) === -1) { return false; }
                }
                return true;
            });
        }
        function renderRoomPick() {
            var box = $('roomPickList');
            if (!box) { return; }
            var list = availableRooms();
            var note = $('roomPickNote');
            if (note) {
                note.textContent = '仅显示可入住房间' + (state.resident ? '（已按人员性别过滤：' + residentGenderName(state.resident.gender) + '）' : '');
            }
            if (!list.length) {
                box.innerHTML = '<div class="empty">暂无可入住房间</div>';
                return;
            }
            var html = '';
            list.forEach(function (r, idx) {
                var avail = Math.max(0, parseInt(r.capacity || 0, 10) - parseInt(r.occupied || 0, 10));
                html += '<button type="button" class="pick-item" data-pick-room="' + idx + '">' +
                    '<div><div class="pi-name">' + esc(roomLabel(r)) + ' <span class="badge ' + (parseInt(r.status, 10) === 0 ? 'green' : 'blue') + '">' + (parseInt(r.status, 10) === 0 ? '空闲' : '在住') + '</span></div>' +
                    '<div class="pi-sub">' + esc(r.room_type ? r.room_type.name : '未设房型') + ' · 可住 ' + avail + ' 人 · ' + esc(genderName(r.gender)) + '</div></div>' +
                    '<div class="pi-right">¥' + money(r.rent) + '<br><span class="pi-sub">押金 ¥' + money(r.deposit) + '</span></div></button>';
            });
            box.innerHTML = html;
            box.querySelectorAll('[data-pick-room]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setRoom(list[parseInt(btn.getAttribute('data-pick-room'), 10)]);
                    closeSheet();
                });
            });
        }
        loadShow();
        function loadShow() {
            api('GET', '/rooms', { per_page: 100 }).then(function (d) {
                allRooms = d.items || [];
                renderRoomPick();
            }).catch(function (err) {
                var box = $('roomPickList');
                if (box) { box.innerHTML = '<div class="empty">' + esc(err.message || '加载失败') + '</div>'; }
            });
        }
        $('roomSearchInput').addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(renderRoomPick, 200);
        });
    }

    function openQuickResidentDialog() {
        var body = '<div class="field"><label for="newResName"><span class="req">*</span>姓名</label><input type="text" id="newResName" class="input" maxlength="50" placeholder="请输入姓名"></div>' +
            '<div class="form-row">' +
            '<div class="field"><label for="newResGender">性别</label><select id="newResGender" class="select"><option value="0">未知</option><option value="1">男</option><option value="2">女</option></select></div>' +
            '<div class="field"><label for="newResPhone">联系电话</label><input type="tel" id="newResPhone" class="input" maxlength="30" placeholder="选填"></div>' +
            '</div>' +
            '<div class="field field-last"><label for="newResOrg">所属单位</label><input type="text" id="newResOrg" class="input" maxlength="100" placeholder="选填"></div>';
        showDialog({
            title: '新增入住人员',
            body: body,
            okText: '保存并选中',
            onMount: function () {
                setTimeout(function () { if ($('newResName')) { $('newResName').focus(); } }, 60);
            },
            onOk: function () {
                var name = $('newResName').value.trim();
                var phone = $('newResPhone').value.trim();
                var org = $('newResOrg').value.trim();
                var gender = parseInt($('newResGender').value, 10);
                if (!name) { toast('请填写姓名', 'error'); return true; }
                showLoading();
                return api('POST', '/residents', { name: name, gender: gender, phone: phone || null, org: org || null })
                    .then(function (resident) {
                        hideLoading();
                        setResident(resident);
                        toast('人员已新增并选中', 'success');
                    })
                    .catch(function (err) {
                        hideLoading();
                        throw err;
                    });
            }
        });
    }

    $('pickResidentBtn').addEventListener('click', openResidentPicker);
    $('btnQuickResident').addEventListener('click', openQuickResidentDialog);
    $('pickRoomBtn').addEventListener('click', openRoomPicker);

    $('btnSubmitCheckin').addEventListener('click', function () {
        if (!state.resident) { toast('请选择入住人员', 'error'); return; }
        if (!state.room) { toast('请选择入住房间', 'error'); return; }
        var checkinDate = $('ciDate').value;
        if (!checkinDate) { toast('请选择入住日期', 'error'); return; }
        var expected = $('ciExpected').value;
        if (expected && expected < checkinDate) { toast('预计退宿日期不能早于入住日期', 'error'); return; }
        var payload = {
            resident_id: parseInt(state.resident.id, 10),
            room_id: parseInt(state.room.id, 10),
            bed_no: $('ciBedNo').value.trim() || null,
            checkin_date: checkinDate,
            expected_checkout_date: expected || null,
            rent: parseFloat($('ciRent').value || 0),
            deposit: parseFloat($('ciDeposit').value || 0),
            deposit_status: parseInt($('ciDepositStatus').value || 0, 10),
            remark: $('ciRemark').value.trim() || null
        };
        if (isNaN(payload.rent) || payload.rent < 0) { toast('请填写正确的租金', 'error'); return; }
        if (isNaN(payload.deposit) || payload.deposit < 0) { toast('请填写正确的押金', 'error'); return; }
        var btn = $('btnSubmitCheckin');
        btn.disabled = true;
        btn.textContent = '提交中...';
        showLoading();
        api('POST', '/checkins', payload).then(function () {
            hideLoading();
            var name = state.resident.name;
            var roomTxt = roomLabel(state.room);
            resetCheckinForm();
            loadOverview();
            state.checkin.page = 1;
            if (state.tab === 'records') { loadRecordSeg(true); }
            toast('已为 ' + name + ' 办理 ' + roomTxt + ' 入住', 'success', 2200);
        }).catch(function (err) {
            hideLoading();
            toast(err.message || '办理入住失败', 'error', 2600);
        }).then(function () {
            btn.disabled = false;
            btn.textContent = '确认办理入住';
        });
    });

    /* ========== 记录：分段切换 ========== */
    function switchRecordSeg(seg) {
        state.recordSeg = seg;
        document.querySelectorAll('#recordSegs button').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-seg') === seg);
        });
        $('seg-checkins').classList.toggle('hidden', seg !== 'checkins');
        $('seg-fees').classList.toggle('hidden', seg !== 'fees');
        $('seg-rooms').classList.toggle('hidden', seg !== 'rooms');
        if (seg === 'checkins') { loadCheckins(true); }
        if (seg === 'fees') { loadFees(true); }
        if (seg === 'rooms') { loadRooms(true); }
    }

    $('recordSegs').addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-seg]');
        if (btn) { switchRecordSeg(btn.getAttribute('data-seg')); }
    });

    function loadRecordSeg(reset) {
        if (state.recordSeg === 'checkins') { loadCheckins(reset); }
        else if (state.recordSeg === 'fees') { loadFees(reset); }
        else { loadRooms(reset); }
    }

    /* ========== 入住记录 ========== */
    function loadCheckins(reset) {
        var box = $('ciList');
        if (reset) {
            state.checkin.page = 1;
            state.checkin.renderedCount = 0;
            state.checkin.items = [];
            state.checkinMap = {};
            box.innerHTML = skeletonList(4);
        } else {
            state.checkin.page++;
        }
        var params = { keyword: state.checkin.keyword, status: state.checkin.status, page: state.checkin.page, per_page: 10 };
        api('GET', '/checkins', params).then(function (d) {
            var items = (d && d.items) || [];
            state.checkin.total = parseInt(d.total || 0, 10);
            if (reset) { state.checkin.items = []; }
            items.forEach(function (c) { state.checkin.items.push(c); state.checkinMap[c.id] = c; });
            renderCheckins(reset);
        }).catch(function (err) {
            if (reset) { box.innerHTML = '<div class="empty">' + esc(err.message || '加载失败') + '</div>'; }
            toast(err.message || '加载失败', 'error');
        });
    }

    function renderCheckins(reset) {
        var box = $('ciList');
        if (reset) { box.innerHTML = ''; }
        var items = state.checkin.items;
        if (!items.length) {
            box.innerHTML = '<div class="empty">暂无入住记录</div>';
            $('ciMoreBtn').classList.add('hidden');
            return;
        }
        var html = '';
        items.slice(reset ? 0 : state.checkin.renderedCount || 0).forEach(function (c) {
            var name = c.resident ? c.resident.name : ('人员#' + c.resident_id);
            var phone = c.resident && c.resident.phone ? c.resident.phone : '未登记电话';
            var living = parseInt(c.status, 10) === 1;
            var depositTxt = DEPOSIT_STATUS[parseInt(c.deposit_status, 10)] || '未收';
            html += '<div class="rec-card">' +
                '<div class="rec-head">' +
                    '<div class="rec-person"><div class="avatar">' + esc(name.substring(0, 1)) + '</div>' +
                    '<div><div class="name">' + esc(name) + ' <span class="badge ' + (living ? 'blue' : 'gray') + '">' + (living ? '在住' : '已退宿') + '</span></div>' +
                    '<div class="sub">' + esc(phone) + ' · ' + esc(roomLabel(c.room)) + ' · ' + esc(c.bed_no || '未分床位') + '</div></div></div>' +
                    (living ? '<button type="button" class="btn btn-soft btn-sm" data-act="checkout" data-id="' + c.id + '">退宿</button>' : '') +
                '</div>' +
                '<div class="rec-grid">' +
                    '<div class="cell"><span class="cell-label">入住日期</span><span class="cell-value">' + esc(fmtDate(c.checkin_date) || '-') + '</span></div>' +
                    '<div class="cell"><span class="cell-label">预计退宿</span><span class="cell-value">' + esc(fmtDate(c.expected_checkout_date) || '-') + '</span></div>' +
                    '<div class="cell"><span class="cell-label">租金</span><span class="cell-value">¥' + money(c.rent) + '</span></div>' +
                    '<div class="cell"><span class="cell-label">押金</span><span class="cell-value">¥' + money(c.deposit) + '（' + esc(depositTxt) + '）</span></div>' +
                    (c.checkout_date ? '<div class="cell"><span class="cell-label">实际退宿</span><span class="cell-value">' + esc(fmtDate(c.checkout_date)) + '</span></div>' : '') +
                    (c.remark ? '<div class="cell cell-full"><span class="cell-label">备注</span><span class="cell-value">' + esc(c.remark) + '</span></div>' : '') +
                '</div>' +
            '</div>';
        });
        box.insertAdjacentHTML('beforeend', html);
        state.checkin.renderedCount = items.length;
        $('ciMoreBtn').classList.toggle('hidden', items.length >= state.checkin.total);
    }

    $('ciMoreBtn').addEventListener('click', function () { loadCheckins(false); });

    $('ciSearchBtn').addEventListener('click', function () {
        state.checkin.keyword = $('ciKeyword').value.trim();
        state.checkin.renderedCount = 0;
        loadCheckins(true);
    });
    $('ciKeyword').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); $('ciSearchBtn').click(); }
    });
    $('ciStatusChips').addEventListener('click', function (e) {
        var chip = e.target.closest('.chip');
        if (!chip) { return; }
        document.querySelectorAll('#ciStatusChips .chip').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        state.checkin.status = chip.getAttribute('data-status');
        state.checkin.renderedCount = 0;
        loadCheckins(true);
    });

    $('ciList').addEventListener('click', function (e) {
        var btn = e.target.closest('[data-act="checkout"]');
        if (!btn) { return; }
        var item = state.checkinMap[btn.getAttribute('data-id')];
        if (item) { openCheckoutDialog(item); }
    });

    function openCheckoutDialog(c) {
        var name = c.resident ? c.resident.name : ('人员#' + c.resident_id);
        var body = '<div class="field"><div class="field-label">退宿人员</div><div class="field-value">' + esc(name) + '（' + esc(roomLabel(c.room)) + '）</div></div>' +
            '<div class="field"><label for="coDate"><span class="req">*</span>退宿日期</label><input type="date" id="coDate" class="input" value="' + today() + '"></div>' +
            '<div class="field"><label for="coDepositStatus">押金状态</label><select id="coDepositStatus" class="select">' +
            '<option value="0"' + (parseInt(c.deposit_status, 10) === 0 ? ' selected' : '') + '>未收</option>' +
            '<option value="1"' + (parseInt(c.deposit_status, 10) === 1 ? ' selected' : '') + '>已收</option>' +
            '<option value="2"' + (parseInt(c.deposit_status, 10) === 2 ? ' selected' : '') + '>已退</option>' +
            '</select></div>' +
            '<div class="field field-last"><label for="coRemark">备注</label><textarea id="coRemark" class="textarea" maxlength="255" placeholder="退宿备注（选填）"></textarea></div>';
        showDialog({
            title: '办理退宿',
            body: body,
            okText: '确认退宿',
            onOk: function () {
                var date = $('coDate').value;
                if (!date) { toast('请选择退宿日期', 'error'); return true; }
                if (fmtDate(c.checkin_date) && date < fmtDate(c.checkin_date)) { toast('退宿日期不能早于入住日期', 'error'); return true; }
                showLoading();
                return api('POST', '/checkins/' + c.id + '/checkout', {
                    checkout_date: date,
                    deposit_status: parseInt($('coDepositStatus').value || 0, 10),
                    remark: $('coRemark').value.trim() || null
                }).then(function () {
                    hideLoading();
                    toast('已办理退宿', 'success');
                    state.checkin.renderedCount = 0;
                    loadCheckins(true);
                    loadOverview();
                }).catch(function (err) {
                    hideLoading();
                    throw err;
                });
            }
        });
    }

    /* ========== 费用记录 ========== */
    function loadFees(reset) {
        var box = $('feeList');
        if (reset) {
            state.fee.page = 1;
            state.fee.renderedCount = 0;
            state.fee.items = [];
            state.feeMap = {};
            box.innerHTML = skeletonList(4);
        } else {
            state.fee.page++;
        }
        var params = { keyword: state.fee.keyword, status: state.fee.status, page: state.fee.page, per_page: 10 };
        api('GET', '/fees', params).then(function (d) {
            var items = (d && d.items) || [];
            state.fee.total = parseInt(d.total || 0, 10);
            items.forEach(function (f) { state.fee.items.push(f); state.feeMap[f.id] = f; });
            renderFees(reset);
        }).catch(function (err) {
            if (reset) { box.innerHTML = '<div class="empty">' + esc(err.message || '加载失败') + '</div>'; }
            toast(err.message || '加载失败', 'error');
        });
    }

    function renderFees(reset) {
        var box = $('feeList');
        if (reset) { box.innerHTML = ''; }
        var items = state.fee.items;
        if (!items.length) {
            box.innerHTML = '<div class="empty">暂无费用记录</div>';
            $('feeMoreBtn').classList.add('hidden');
            return;
        }
        var html = '';
        items.slice(reset ? 0 : state.fee.renderedCount || 0).forEach(function (f) {
            var typeId = parseInt(f.type, 10);
            var statusId = parseInt(f.status, 10);
            var st = FEE_STATUS[statusId] || { text: '未知', cls: 'gray' };
            var residentName = f.resident ? f.resident.name : (f.resident_id ? ('人员#' + f.resident_id) : '-');
            var roomNo = f.room ? roomLabel(f.room) : (f.room_id ? ('房间#' + f.room_id) : '-');
            html += '<div class="rec-card">' +
                '<div class="rec-head">' +
                    '<div><div class="name fee-title"><span class="badge ' + (FEE_TYPES_BADGE[typeId] || 'gray') + '">' + esc(FEE_TYPES[typeId] || '其他') + '</span><span class="rec-amount">¥' + money(f.amount) + '<span class="unit">元</span></span> <span class="badge ' + st.cls + '">' + st.text + '</span></div>' +
                    '<div class="sub fee-sub">' + esc(residentName) + ' · ' + esc(roomNo) + (f.period ? ' · 周期 ' + esc(f.period) : '') + '</div></div>' +
                '</div>' +
                '<div class="rec-grid">' +
                    '<div class="cell"><span class="cell-label">应缴日期</span><span class="cell-value">' + esc(fmtDate(f.due_date) || '-') + '</span></div>' +
                    '<div class="cell"><span class="cell-label">实缴日期</span><span class="cell-value">' + esc(fmtDate(f.paid_date) || '-') + '</span></div>' +
                    (f.remark ? '<div class="cell cell-full"><span class="cell-label">备注</span><span class="cell-value">' + esc(f.remark) + '</span></div>' : '') +
                '</div>' +
                (statusId === 0 ? '<div class="rec-actions"><button type="button" class="btn btn-soft btn-sm" data-act="payFee" data-id="' + f.id + '">标记已缴</button></div>' : '') +
            '</div>';
        });
        box.insertAdjacentHTML('beforeend', html);
        state.fee.renderedCount = items.length;
        $('feeMoreBtn').classList.toggle('hidden', items.length >= state.fee.total);
    }

    $('feeMoreBtn').addEventListener('click', function () { loadFees(false); });
    $('feeSearchBtn').addEventListener('click', function () {
        state.fee.keyword = $('feeKeyword').value.trim();
        state.fee.renderedCount = 0;
        loadFees(true);
    });
    $('feeKeyword').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); $('feeSearchBtn').click(); }
    });
    $('feeStatusChips').addEventListener('click', function (e) {
        var chip = e.target.closest('.chip');
        if (!chip) { return; }
        document.querySelectorAll('#feeStatusChips .chip').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        state.fee.status = chip.getAttribute('data-status');
        state.fee.renderedCount = 0;
        loadFees(true);
    });

    $('feeList').addEventListener('click', function (e) {
        var btn = e.target.closest('[data-act="payFee"]');
        if (!btn) { return; }
        var f = state.feeMap[btn.getAttribute('data-id')];
        if (f) { openPayDialog(f); }
    });

    function openPayDialog(f) {
        var residentName = f.resident ? f.resident.name : '';
        var body = '<div class="field"><div class="field-label">费用信息</div><div class="field-value">' + esc(FEE_TYPES[parseInt(f.type, 10)] || '费用') + ' ¥' + money(f.amount) + (residentName ? ' · ' + esc(residentName) : '') + '</div></div>' +
            '<div class="field"><label for="payDate">实缴日期</label><input type="date" id="payDate" class="input" value="' + today() + '"></div>' +
            '<div class="field field-last"><label for="payRemark">备注</label><textarea id="payRemark" class="textarea" maxlength="255" placeholder="收款备注（选填）"></textarea></div>';
        showDialog({
            title: '标记已缴',
            body: body,
            okText: '确认收款',
            onOk: function () {
                var date = $('payDate').value;
                if (!date) { toast('请选择实缴日期', 'error'); return true; }
                showLoading();
                return api('POST', '/fees/' + f.id + '/status', {
                    status: 1,
                    paid_date: date,
                    remark: $('payRemark').value.trim() || f.remark || null
                }).then(function () {
                    hideLoading();
                    toast('已标记为已缴', 'success');
                    state.fee.renderedCount = 0;
                    loadFees(true);
                    loadOverview();
                }).catch(function (err) {
                    hideLoading();
                    throw err;
                });
            }
        });
    }

    /* ========== 房间列表 / 房间详情 ========== */
    function loadRooms(reset) {
        var box = $('roomList');
        if (reset) {
            state.roomList.page = 1;
            state.roomList.renderedCount = 0;
            state.roomList.items = [];
            state.roomMap = {};
            box.innerHTML = skeletonList(4);
        } else {
            state.roomList.page++;
        }
        api('GET', '/rooms', { keyword: state.roomList.keyword, page: state.roomList.page, per_page: 10 }).then(function (d) {
            var items = (d && d.items) || [];
            state.roomList.total = parseInt(d.total || 0, 10);
            items.forEach(function (r) { state.roomList.items.push(r); state.roomMap[r.id] = r; });
            renderRooms(reset);
        }).catch(function (err) {
            if (reset) { box.innerHTML = '<div class="empty">' + esc(err.message || '加载失败') + '</div>'; }
            toast(err.message || '加载失败', 'error');
        });
    }

    function renderRooms(reset) {
        var box = $('roomList');
        if (reset) { box.innerHTML = ''; }
        var items = state.roomList.items;
        if (!items.length) {
            box.innerHTML = '<div class="empty">暂无房间</div>';
            $('roomMoreBtn').classList.add('hidden');
            return;
        }
        var html = '';
        items.slice(reset ? 0 : state.roomList.renderedCount || 0).forEach(function (r) {
            var occupied = parseInt(r.occupied || 0, 10);
            var capacity = parseInt(r.capacity || 0, 10);
            html += '<button type="button" class="rec-card room-card" data-room-id="' + r.id + '">' +
                '<div class="rc-top"><span class="rc-name">' + esc(roomLabel(r)) + (r.name ? ' · ' + esc(r.name) : '') + '</span>' + roomStatusBadge(r.status) + '</div>' +
                '<div class="rc-meta">' + esc(r.room_type ? r.room_type.name : '未设房型') + ' · 在住 ' + occupied + ' / ' + capacity + ' 人 · ' + esc(genderName(r.gender)) + '</div>' +
                '<div class="rc-tags"><span class="badge blue">租金 ¥' + money(r.rent) + '</span><span class="badge gray">押金 ¥' + money(r.deposit) + '</span>' +
                '<span class="rc-view">查看在住 ›</span></div>' +
            '</button>';
        });
        box.insertAdjacentHTML('beforeend', html);
        state.roomList.renderedCount = items.length;
        $('roomMoreBtn').classList.toggle('hidden', items.length >= state.roomList.total);
    }

    $('roomMoreBtn').addEventListener('click', function () { loadRooms(false); });
    $('roomSearchBtn').addEventListener('click', function () {
        state.roomList.keyword = $('roomKeyword').value.trim();
        state.roomList.renderedCount = 0;
        loadRooms(true);
    });
    $('roomKeyword').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); $('roomSearchBtn').click(); }
    });
    $('roomList').addEventListener('click', function (e) {
        var card = e.target.closest('[data-room-id]');
        if (!card) { return; }
        openRoomDetail(card.getAttribute('data-room-id'));
    });

    function openRoomDetail(roomId) {
        openSheet('房间详情', skeletonBlock(6));
        api('GET', '/rooms/' + roomId).then(function (r) {
            var active = r.active_checkins || [];
            var roomItems = r.room_items || [];
            var html = '<div class="detail-block">' +
                '<h4 class="detail-title">' + esc(roomLabel(r)) + roomStatusBadge(r.status) + '</h4>' +
                '<div class="detail-line"><span class="k">所属楼层</span><span>' + esc(floorText(r.floor) || '-') + '</span></div>' +
                '<div class="detail-line"><span class="k">房型</span><span>' + esc(r.room_type ? r.room_type.name : '-') + '</span></div>' +
                '<div class="detail-line"><span class="k">在住 / 容量</span><span>' + parseInt(r.occupied || 0, 10) + ' / ' + parseInt(r.capacity || 0, 10) + ' 人' + (r.available_beds !== undefined ? '（空床 ' + parseInt(r.available_beds, 10) + '）' : '') + '</span></div>' +
                '<div class="detail-line"><span class="k">性别限制</span><span>' + esc(genderName(r.gender)) + '</span></div>' +
                '<div class="detail-line"><span class="k">租金 / 押金</span><span>¥' + money(r.rent) + ' / ¥' + money(r.deposit) + '</span></div>' +
                '</div>' +
                '<div class="detail-block"><h4>在住人员（' + active.length + '）</h4>';
            if (!active.length) {
                html += '<div class="empty empty-sm">暂无在住人员</div>';
            } else {
                active.forEach(function (c) {
                    var res = c.resident || {};
                    var nm = res.name || ('人员#' + c.resident_id);
                    var phone = res.phone || '';
                    html += '<div class="person-row"><div><div class="pr-name">' + esc(nm) + (c.bed_no ? ' <span class="badge blue">' + esc(c.bed_no) + '</span>' : '') + '</div>' +
                        '<div class="pr-sub">入住 ' + esc(fmtDate(c.checkin_date) || '-') + ' · 租金 ¥' + money(c.rent) + '</div></div>' +
                        (phone ? '<a href="tel:' + esc(phone) + '">' + esc(phone) + '</a>' : '<span class="pr-phone-empty">未登记电话</span>') + '</div>';
                });
            }
            html += '</div><div class="detail-block"><h4>房间物品（' + roomItems.length + '）</h4>';
            if (!roomItems.length) {
                html += '<div class="empty empty-sm">暂无房间物品记录</div>';
            } else {
                roomItems.forEach(function (ri) {
                    var item = ri.item || {};
                    html += '<div class="detail-line"><span class="k">' + esc(item.name || ('物品#' + ri.item_id)) + (item.spec ? '（' + esc(item.spec) + '）' : '') + '</span><span>' + parseInt(ri.quantity || 0, 10) + ' ' + esc(item.unit || '') + '</span></div>';
                });
            }
            html += '</div>';
            openSheet('房间详情', html);
        }).catch(function (err) {
            openSheet('房间详情', '<div class="empty">' + esc(err.message || '加载失败') + '</div>');
        });
    }

    /* ========== WebOS 移动端壳集成 ========== */
    function initWebosShell() {
        if ($('btnExit')) {
            $('btnExit').addEventListener('click', function () {
                if (window.WM && WM.shell) { WM.shell.exit('/admin/cmspro/webos/mobile'); return; }
                location.href = @json(url('/admin/cmspro/dormitory/checkins'));
            });
        }
        if (window.WM && WM.viewportGuard) {
            WM.viewportGuard({ url: @json(url('/admin/cmspro/dormitory/checkins')) });
        }
        if (window.WM && WM.shell && WM.shell.active && WM.shell.active()) {
            WM.shell.navbar(true, '宿舍管理');
            WM.shell.title('宿舍管理');
        }
    }

    /* ========== 初始化 ========== */
    function boot() {
        resetCheckinForm();
        if (WEBOS_MOBILE) {
            state.admin = WEBOS_ADMIN || { name: '管理员', username: '' };
            showMain();
            initWebosShell();
            return;
        }
        if (state.token) {
            api('GET', '/me').then(function (admin) {
                state.admin = admin;
                localStorage.setItem(ADMIN_KEY, JSON.stringify(admin));
                showMain();
            }).catch(function () {
                clearAuth();
                showLogin();
            });
        } else {
            showLogin();
        }
    }

    boot();
})();
</script>
</body>
</html>