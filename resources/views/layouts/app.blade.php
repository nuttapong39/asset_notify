<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Asset Notify') — {{ \App\Models\Setting::get('hospital_name', 'โรงพยาบาล') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/bold/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* ═══════════════════════════════════════════════════════
           CK-MEMS Inspired — Clean Light Theme
           ═══════════════════════════════════════════════════════ */
        :root {
            --primary:       #0a2459;
            --primary-dark:  #061540;
            --primary-light: #e8f0fc;
            --sidebar-w:     250px;
            --topbar-h:      62px;

            /* Navy / Steel-Blue palette — cool, easy on eyes */
            --z-50:  #f5f9ff;
            --z-100: #eaf1fb;
            --z-200: #d6e4f6;
            --z-300: #a8c4f0;
            --z-400: #7aaae6;
            --z-500: #4f85c8;
            --z-600: #2f64a8;
            --z-700: #1e4f8e;
            --z-800: #123875;
            --z-900: #0a2459;

            /* Functional status dots */
            --dot-success: #16a34a;
            --dot-order:   #d97706;
            --dot-cancel:  #a1a1aa;
        }

        * { font-family: 'Sarabun', sans-serif; box-sizing: border-box; }
        body { background: #f3f6fb; margin: 0; color: #1f2937; }

        /* ── Sidebar (CK-MEMS style: light, grouped, simple) ─── */
        #sidebar {
            width: var(--sidebar-w);
            background: #ffffff;
            border-right: 1px solid var(--z-100);
            min-height: 100vh;
            position: fixed;
            top: 0; left: 0;
            z-index: 40;
            display: flex;
            flex-direction: column;
        }

        .sidebar-logo {
            padding: 16px 18px;
            border-bottom: 1px solid var(--z-100);
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .sidebar-logo .logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, var(--z-700), var(--z-900));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(10,36,89,.18);
        }
        .sidebar-logo .logo-name {
            font-size: 15px; font-weight: 700; color: var(--z-900); line-height: 1.15;
        }
        .sidebar-logo .logo-sub {
            font-size: 10.5px; color: var(--z-400); margin-top: 2px; font-weight: 500;
        }

        #sidebar nav { flex: 1; padding: 8px 12px 20px; overflow-y: auto; }

        .nav-group-label {
            font-size: 10px; font-weight: 700;
            color: #94a3b8;
            text-transform: none;
            letter-spacing: .04em;
            padding: 16px 8px 6px;
            margin: 0;
        }
        .nav-item {
            display: flex; align-items: center; gap: 11px;
            padding: 9px 12px; border-radius: 8px;
            color: #475569; font-size: 13px; font-weight: 500;
            text-decoration: none;
            transition: background .12s, color .12s;
            margin-bottom: 2px;
        }
        .nav-item:hover { background: var(--z-50); color: var(--z-900); }
        .nav-item.active {
            background: var(--primary-light);
            color: var(--z-900);
            font-weight: 700;
        }
        .nav-item.active .nav-icon { color: var(--z-700); }
        .nav-icon { font-size: 17px; width: 20px; text-align: center; flex-shrink: 0; line-height: 1; color: #94a3b8; }

        /* ── Top navbar (CK-MEMS: full Thai date + time + bell + admin) ─ */
        #topbar {
            position: fixed; top: 0;
            left: var(--sidebar-w); right: 0;
            height: var(--topbar-h); z-index: 30;
            background: #ffffff;
            border-bottom: 1px solid var(--z-100);
            display: flex; align-items: center;
            padding: 0 28px;
            gap: 18px;
        }
        .topbar-hamburger {
            background: none; border: none; cursor: pointer;
            color: #64748b; padding: 6px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 8px; transition: background .12s;
        }
        .topbar-hamburger:hover { background: var(--z-50); color: var(--z-900); }
        .topbar-datetime { flex: 1; line-height: 1.25; }
        .topbar-datetime .dt-date {
            font-size: 14px; font-weight: 600; color: var(--z-900);
        }
        .topbar-datetime .dt-time {
            font-size: 12px; color: #94a3b8; margin-top: 1px;
        }
        .topbar-bell {
            position: relative;
            background: var(--z-50); border: 1px solid var(--z-100);
            width: 38px; height: 38px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: background .12s, border-color .12s;
            color: #64748b; text-decoration: none;
        }
        .topbar-bell:hover { background: var(--primary-light); border-color: var(--z-200); color: var(--z-900); }
        .topbar-bell::after {
            content: ''; position: absolute; top: 8px; right: 9px;
            width: 7px; height: 7px; border-radius: 50%;
            background: #ef4444; border: 1.5px solid #fff;
        }
        .topbar-admin {
            display: flex; align-items: center; gap: 10px;
            padding: 5px 14px 5px 5px;
            background: var(--z-50);
            border: 1px solid var(--z-100);
            border-radius: 12px;
        }
        .topbar-admin .admin-avatar {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--z-700), var(--z-900));
            display: flex; align-items: center; justify-content: center;
            color: #fff;
        }
        .topbar-admin .admin-name { font-size: 12.5px; font-weight: 700; color: var(--z-900); line-height: 1.1; }
        .topbar-admin .admin-role { font-size: 9.5px; color: #94a3b8; font-weight: 600; letter-spacing: .06em; margin-top: 2px; }

        /* ── Main content ──────────────────────────────────── */
        #main-content {
            margin-left: var(--sidebar-w);
            padding-top: var(--topbar-h);
            min-height: 100vh;
        }
        #page-body { padding: 24px 28px 32px; }

        /* ── Page header (in-content style — CK-MEMS) ──────── */
        .page-header {
            display: flex; align-items: flex-end; justify-content: space-between;
            gap: 16px; margin-bottom: 18px; flex-wrap: wrap;
        }
        .page-header .page-title-block h2 {
            margin: 0; font-size: 22px; font-weight: 700; color: var(--z-900); line-height: 1.2;
        }
        .page-header .page-title-block p {
            margin: 4px 0 0; font-size: 12px; color: #94a3b8;
        }

        /* ── Cards ─────────────────────────────────────────── */
        .card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid var(--z-200);
            box-shadow: 0 1px 2px rgba(0,0,0,.04);
        }
        .card-header {
            padding: 14px 20px;
            border-bottom: 1px solid var(--z-100);
            display: flex; align-items: center; gap: 8px;
        }
        .overflow-hidden { overflow: hidden; }

        /* ── Buttons ───────────────────────────────────────── */
        .btn-primary {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 18px;
            background: var(--z-900); color: #ffffff;
            border: none; border-radius: 8px;
            font-size: 13px; font-weight: 600; cursor: pointer;
            font-family: 'Sarabun', sans-serif;
            transition: opacity .15s;
        }
        .btn-primary:hover { opacity: .85; }

        .btn-outline {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 18px;
            background: #ffffff; color: var(--z-900);
            border: 1.5px solid var(--z-300); border-radius: 8px;
            font-size: 13px; font-weight: 600; cursor: pointer;
            font-family: 'Sarabun', sans-serif;
            transition: background .12s;
        }
        .btn-outline:hover { background: var(--z-100); }

        /* ── Status badges (monochrome + tiny dot) ──────────── */
        .badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px; border-radius: 20px;
            font-size: 11px; font-weight: 600;
            background: var(--z-100); color: var(--z-700);
            border: 1px solid var(--z-200);
        }
        .badge-dot {
            width: 5px; height: 5px; border-radius: 50%; flex-shrink: 0;
        }
        .badge-success { color: var(--z-800); }
        .badge-success .badge-dot { background: var(--dot-success); }
        .badge-order   { color: var(--z-800); }
        .badge-order   .badge-dot { background: var(--dot-order); }
        .badge-cancel  { color: var(--z-500); }
        .badge-cancel  .badge-dot { background: var(--dot-cancel); }

        /* ── Form elements ─────────────────────────────────── */
        .fi-label {
            display: flex; align-items: center; gap: 6px;
            font-size: 12px; font-weight: 600; color: var(--z-700);
            margin-bottom: 6px;
        }
        .fi-label i { font-size: 14px; color: var(--z-400); }
        .fi-input {
            width: 100%;
            padding: 9px 14px;
            border: 1px solid var(--z-200);
            border-radius: 8px;
            font-size: 13px; color: var(--z-900);
            background: #ffffff;
            transition: border-color .12s, box-shadow .12s;
            font-family: 'Sarabun', sans-serif;
        }
        .fi-input:focus {
            outline: none;
            border-color: var(--z-900);
            box-shadow: 0 0 0 2px rgba(24,24,27,.08);
        }
        .fi-hint { font-size: 11px; color: var(--z-400); margin-top: 4px; display: flex; align-items: center; gap: 3px; }

        /* ── Flash messages ────────────────────────────────── */
        .flash-success {
            background: #f0f9ff; border: 1px solid #bae6fd; color: #0369a1;
        }
        .flash-error {
            background: #fef2f2; border: 1px solid #fecaca; color: #991b1b;
        }

        /* ── Scrollbar ─────────────────────────────────────── */
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--z-300); border-radius: 4px; }

        i.ph, i.ph-bold { vertical-align: middle; line-height: 1; }

        /* ── Daemon footer ─────────────────────────────────── */
        .sidebar-footer {
            padding: 12px 16px;
            border-top: 1px solid var(--z-100);
        }
    </style>
    @stack('styles')
</head>
<body>

{{-- ═════ SIDEBAR ═════ --}}
<aside id="sidebar">

    <div class="sidebar-logo">
        <div class="logo-icon">
            <i class="ph-bold ph-package" style="font-size:19px;"></i>
        </div>
        <div>
            <div class="logo-name">Asset Notify</div>
            <div class="logo-sub">ระบบแจ้งเตือนพัสดุ</div>
        </div>
    </div>

    <nav>
        <p class="nav-group-label">เมนูหลัก</p>

        <a href="{{ route('dashboard') }}"
           class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="nav-icon"><i class="ph ph-squares-four"></i></span>
            <span>หน้าแรก</span>
        </a>

        <p class="nav-group-label">การแจ้งเตือน</p>

        <a href="{{ route('monitor.index') }}"
           class="nav-item {{ request()->routeIs('monitor.*') ? 'active' : '' }}">
            <span class="nav-icon"><i class="ph ph-monitor"></i></span>
            <span>Monitor การเบิกจ่าย</span>
        </a>

        <a href="{{ route('logs.index') }}"
           class="nav-item {{ request()->routeIs('logs.*') ? 'active' : '' }}">
            <span class="nav-icon"><i class="ph ph-clock-counter-clockwise"></i></span>
            <span>ประวัติการแจ้งเตือน</span>
        </a>

        <p class="nav-group-label">ประชาสัมพันธ์</p>

        <a href="{{ route('broadcast.index') }}"
           class="nav-item {{ request()->routeIs('broadcast.*') ? 'active' : '' }}">
            <span class="nav-icon"><i class="ph ph-megaphone"></i></span>
            <span>กระจายข่าวสาร</span>
        </a>

        <p class="nav-group-label">จัดการระบบ</p>

        <a href="{{ route('settings.index') }}"
           class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <span class="nav-icon"><i class="ph ph-gear"></i></span>
            <span>ตั้งค่าระบบ</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div style="display:flex;align-items:center;gap:7px;margin-bottom:2px;">
            <span style="width:6px;height:6px;border-radius:50%;background:#16a34a;display:inline-block;flex-shrink:0;"></span>
            <span style="font-size:11px;color:var(--z-600);">Daemon พร้อมทำงาน</span>
        </div>
        <p style="font-size:10px;color:var(--z-400);padding-left:13px;margin:0;">
            Polling ทุก {{ \App\Models\Setting::get('polling_interval', 60) }}s · {{ \App\Models\Setting::get('hospital_name', 'โรงพยาบาล') }}
        </p>
    </div>
</aside>

{{-- ═════ TOP NAVBAR (CK-MEMS style: hamburger + date+time + bell + admin) ═════ --}}
<header id="topbar">
    <button class="topbar-hamburger" type="button" aria-label="Menu">
        <i class="ph ph-list" style="font-size:22px;"></i>
    </button>

    <div class="topbar-datetime">
        <div class="dt-date">{{ now()->locale('th')->isoFormat('วันddddที่ D MMMM พ.ศ.') }} {{ now()->year + 543 }}</div>
        <div class="dt-time">เวลา <span id="topbar-clock">{{ now()->format('H:i:s') }}</span> น.</div>
    </div>

    <a href="{{ route('logs.index') }}" class="topbar-bell" title="ประวัติการแจ้งเตือน">
        <i class="ph ph-bell" style="font-size:18px;"></i>
    </a>

    <div class="topbar-admin">
        <div class="admin-avatar">
            <i class="ph-bold ph-user" style="font-size:15px;"></i>
        </div>
        <div>
            <div class="admin-name">ผู้ดูแลระบบ</div>
            <div class="admin-role">ADMIN</div>
        </div>
    </div>
</header>

{{-- ═════ MAIN ═════ --}}
<div id="main-content">
    <div id="page-body">

        {{-- Page header (CK-MEMS style: title + subtitle in-content) --}}
        @hasSection('page-title')
        <div class="page-header">
            <div class="page-title-block">
                <h2>@yield('page-title')</h2>
                @hasSection('page-subtitle')
                <p>@yield('page-subtitle')</p>
                @endif
            </div>
            @hasSection('page-actions')
            <div>@yield('page-actions')</div>
            @endif
        </div>
        @endif

        @if(session('success'))
        <div class="flash-success" style="border-radius:10px;padding:10px 16px;margin-bottom:16px;display:flex;align-items:center;gap:8px;">
            <i class="ph ph-check-circle" style="font-size:17px;color:#16a34a;flex-shrink:0;"></i>
            <span style="font-size:13px;">{{ session('success') }}</span>
        </div>
        @endif
        @if(session('error'))
        <div class="flash-error" style="border-radius:10px;padding:10px 16px;margin-bottom:16px;display:flex;align-items:center;gap:8px;">
            <i class="ph ph-x-circle" style="font-size:17px;color:#dc2626;flex-shrink:0;"></i>
            <span style="font-size:13px;">{{ session('error') }}</span>
        </div>
        @endif

        @yield('content')
    </div>

    <footer style="text-align:center;padding:14px;font-size:10px;color:var(--z-400);border-top:1px solid var(--z-100);background:#fff;letter-spacing:.03em;">
        ASSET NOTIFY — ระบบแจ้งเตือนพัสดุโรงพยาบาล ผ่าน MOPHAlert
    </footer>
</div>

{{-- Live clock on topbar --}}
<script>
(function(){
    const el = document.getElementById('topbar-clock');
    if (!el) return;
    setInterval(() => {
        const d = new Date();
        const pad = n => String(n).padStart(2,'0');
        el.textContent = `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    }, 1000);
})();
</script>

@stack('scripts')
</body>
</html>
