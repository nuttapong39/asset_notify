<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยืนยันรหัสผ่าน — Asset Notify</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/bold/style.css">
    <style>
        * { font-family: 'Sarabun', sans-serif; box-sizing: border-box; }
        body {
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #1a56db 0%, #1e40af 60%, #1e3a8a 100%);
            margin: 0; padding: 16px;
        }
        .lock-card {
            width: 100%; max-width: 420px;
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,.25);
        }
        .lock-header {
            background: linear-gradient(135deg, #1a56db, #2563eb);
            padding: 36px 32px 28px;
            text-align: center;
        }
        .lock-icon {
            width: 68px; height: 68px;
            background: rgba(255,255,255,0.15);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
            color: #fff;
        }
        .lock-body { padding: 28px 32px 32px; }
        .form-input {
            width: 100%;
            padding: 11px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            color: #111827;
            transition: border-color .15s, box-shadow .15s;
        }
        .form-input:focus {
            outline: none;
            border-color: #1a56db;
            box-shadow: 0 0 0 3px rgba(26,86,219,.12);
        }
        .btn-unlock {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #1a56db, #2563eb);
            color: #fff;
            border: none; border-radius: 10px;
            font-size: 14px; font-weight: 700;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: opacity .15s, transform .1s;
        }
        .btn-unlock:hover { opacity: .9; }
        .btn-unlock:active { transform: scale(0.98); }
        .error-box {
            background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
            border-radius: 10px; padding: 10px 14px;
            font-size: 13px; text-align: center; margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px; justify-content: center;
        }
    </style>
</head>
<body>

<div class="lock-card">

    {{-- Header --}}
    <div class="lock-header">
        <div class="lock-icon">
            <i class="ph-bold ph-lock-key" style="font-size:34px;"></i>
        </div>
        <h1 style="color:#fff;font-size:18px;font-weight:700;margin:0 0 6px;">การตั้งค่าระบบ</h1>
        <p style="color:rgba(255,255,255,0.7);font-size:12px;margin:0;">Asset Notify — ระบบแจ้งเตือนพัสดุโรงพยาบาล</p>
    </div>

    {{-- Body --}}
    <div class="lock-body">
        @if(session('error'))
            <div class="error-box">
                <i class="ph ph-x-circle" style="font-size:16px;flex-shrink:0;"></i>
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('settings.unlock') }}" method="POST">
            @csrf
            <div style="margin-bottom:20px;">
                <label style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#374151;margin-bottom:8px;">
                    <i class="ph ph-key" style="font-size:14px;color:#6b7280;"></i>
                    รหัสผ่านสำหรับเข้าถึงการตั้งค่า
                </label>
                <input type="password" name="password" class="form-input"
                       placeholder="กรอกรหัสผ่าน" autofocus>
            </div>
            <button type="submit" class="btn-unlock">
                <i class="ph-bold ph-lock-open" style="font-size:18px;"></i>
                ยืนยันรหัสผ่าน
            </button>
        </form>

        <div style="text-align:center;margin-top:20px;">
            <a href="{{ route('dashboard') }}"
               style="font-size:12px;color:#94a3b8;text-decoration:none;display:inline-flex;align-items:center;gap:4px;"
               onmouseover="this.style.color='#64748b'" onmouseout="this.style.color='#94a3b8'">
                <i class="ph ph-arrow-left" style="font-size:13px;"></i>
                กลับหน้า Dashboard
            </a>
        </div>
    </div>

</div>

</body>
</html>
