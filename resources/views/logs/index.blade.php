@extends('layouts.app')

@section('title', 'ประวัติการแจ้งเตือน')
@section('page-title', 'ประวัติการแจ้งเตือน')
@section('page-subtitle', 'บันทึกการส่ง Flex Message ทุกครั้ง — ตรวจสอบสถานะจาก MOPHAlert API')

@section('content')

{{-- Summary Cards --}}
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px;">

    {{-- Total --}}
    <div class="card" style="padding:16px 18px;display:flex;align-items:center;gap:14px;">
        <div style="width:40px;height:40px;border-radius:10px;background:var(--z-100);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="ph-bold ph-paper-plane-tilt" style="font-size:19px;color:var(--z-500);"></i>
        </div>
        <div>
            <div style="font-size:22px;font-weight:800;color:var(--z-900);">{{ number_format($totalSent) }}</div>
            <div style="font-size:11px;color:var(--z-500);">ส่งทั้งหมด</div>
        </div>
    </div>

    {{-- Success --}}
    <div class="card" style="padding:16px 18px;display:flex;align-items:center;gap:14px;">
        <div style="width:40px;height:40px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="ph-bold ph-check-circle" style="font-size:19px;color:#16a34a;"></i>
        </div>
        <div>
            <div style="font-size:22px;font-weight:800;color:var(--z-900);">{{ number_format($totalSuccess) }}</div>
            <div style="font-size:11px;color:var(--z-500);">API ตอบ 200 ✓</div>
        </div>
    </div>

    {{-- Failed --}}
    <div class="card" style="padding:16px 18px;display:flex;align-items:center;gap:14px;">
        <div style="width:40px;height:40px;border-radius:10px;background:#fef2f2;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="ph-bold ph-x-circle" style="font-size:19px;color:#dc2626;"></i>
        </div>
        <div>
            <div style="font-size:22px;font-weight:800;color:var(--z-900);">{{ number_format($totalFail) }}</div>
            <div style="font-size:11px;color:var(--z-500);">API ตอบผิดพลาด</div>
        </div>
    </div>

    {{-- Resend --}}
    <div class="card" style="padding:16px 18px;display:flex;align-items:center;gap:14px;">
        <div style="width:40px;height:40px;border-radius:10px;background:var(--z-100);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="ph-bold ph-arrow-clockwise" style="font-size:19px;color:var(--z-500);"></i>
        </div>
        <div>
            <div style="font-size:22px;font-weight:800;color:var(--z-900);">{{ number_format($totalResend) }}</div>
            <div style="font-size:11px;color:var(--z-500);">ส่งซ้ำ (Resend)</div>
        </div>
    </div>
</div>

{{-- MOPHAlert Diagnostic Banner --}}
@if($totalFail === 0 && $totalSuccess > 0)
<div style="background:#fef9c3;border:1px solid #fde68a;border-radius:12px;padding:12px 18px;margin-bottom:16px;display:flex;align-items:flex-start;gap:12px;">
    <i class="ph ph-warning" style="font-size:20px;color:#d97706;flex-shrink:0;margin-top:1px;"></i>
    <div>
        <div style="font-size:13px;font-weight:700;color:#92400e;">API ตอบ 200 ทุกครั้ง แต่อาจไม่ถึง LINE</div>
        <div style="font-size:12px;color:#78350f;margin-top:4px;line-height:1.6;">
            MOPHAlert ยืนยัน key ถูกต้อง แต่ถ้า LINE ยังไม่ได้รับข้อความ ให้ตรวจสอบ:
            <strong>(1)</strong> เข้า MOPHAlert Portal → ตรวจ LINE Group ที่ผูกกับ Client Key นี้
            <strong>(2)</strong> ตรวจว่า LINE OA Bot ยังอยู่ใน LINE Group ของโรงพยาบาลหรือไม่
            <strong>(3)</strong> ลองเชิญ Bot กลับเข้า Group แล้วทดสอบใหม่
        </div>
    </div>
</div>
@endif

{{-- Filter Bar --}}
<div class="card" style="padding:12px 18px;margin-bottom:14px;">
    <form method="GET" action="{{ route('logs.index') }}" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <div style="position:relative;flex:1;min-width:160px;">
            <i class="ph ph-magnifying-glass" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);font-size:14px;color:var(--z-400);"></i>
            <input type="text" name="order" value="{{ $filterOrder }}" placeholder="ORDER ID..." class="fi-input" style="padding-left:32px;">
        </div>
        <select name="status" class="fi-input" style="width:auto;padding:8px 12px;cursor:pointer;">
            <option value="">ทุกสถานะ</option>
            <option value="SUCCESS" {{ $filterStatus==='SUCCESS'?'selected':'' }}>SUCCESS</option>
            <option value="ORDER"   {{ $filterStatus==='ORDER'  ?'selected':'' }}>ORDER</option>
            <option value="CANCEL"  {{ $filterStatus==='CANCEL' ?'selected':'' }}>CANCEL</option>
        </select>
        <select name="success" class="fi-input" style="width:auto;padding:8px 12px;cursor:pointer;">
            <option value="">API ทุกผล</option>
            <option value="1" {{ $filterSuccess==='1'?'selected':'' }}>API สำเร็จ (200)</option>
            <option value="0" {{ $filterSuccess==='0'?'selected':'' }}>API ล้มเหลว</option>
        </select>
        <select name="resend" class="fi-input" style="width:auto;padding:8px 12px;cursor:pointer;">
            <option value="">ทุกประเภท</option>
            <option value="0" {{ $filterResend==='0'?'selected':'' }}>Auto (daemon)</option>
            <option value="1" {{ $filterResend==='1'?'selected':'' }}>Resend</option>
        </select>
        <button type="submit" class="btn-primary" style="padding:8px 16px;font-size:12px;">
            <i class="ph ph-funnel" style="font-size:13px;"></i> กรอง
        </button>
        @if($filterSuccess !== '' || $filterResend !== '' || $filterOrder || $filterStatus)
        <a href="{{ route('logs.index') }}" class="btn-outline" style="padding:8px 14px;font-size:12px;text-decoration:none;">
            <i class="ph ph-x" style="font-size:13px;"></i> ล้าง
        </a>
        @endif
    </form>
</div>

{{-- Logs Table --}}
<div class="card overflow-hidden">
    <div style="padding:13px 18px;border-bottom:1px solid var(--z-100);display:flex;align-items:center;justify-content:space-between;">
        <h3 style="font-size:13px;font-weight:700;color:var(--z-900);display:flex;align-items:center;gap:7px;margin:0;">
            <i class="ph ph-clock-counter-clockwise" style="font-size:17px;color:var(--z-400);"></i>
            ประวัติการส่งแจ้งเตือน
        </h3>
        <span style="font-size:11px;color:var(--z-500);background:var(--z-100);padding:3px 10px;border-radius:20px;border:1px solid var(--z-200);">
            พบ {{ number_format($logs->total()) }} รายการ
        </span>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
            <thead>
                <tr style="background:var(--z-50);">
                    <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 16px;letter-spacing:.06em;white-space:nowrap;">เวลาส่ง</th>
                    <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">ORDER ID</th>
                    <th style="text-align:center;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">สถานะ</th>
                    <th style="text-align:center;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">ประเภท</th>
                    <th style="text-align:center;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">ผล API</th>
                    <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;">Response Body</th>
                    <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;">ผู้ส่ง</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                @php
                    $apiBody = $log->api_response ?? '';
                    $apiData = json_decode($apiBody, true) ?? [];
                    $bodyStatus = (int) ($apiData['status'] ?? 0);
                    $bodyMsg    = $apiData['message'] ?? $apiBody;
                    $apiOk  = $log->is_success;
                    $statusColors = [
                        'SUCCESS' => ['bg'=>'#f0fdf4','dot'=>'#16a34a','text'=>'var(--z-700)'],
                        'ORDER'   => ['bg'=>'#fff7ed','dot'=>'#d97706','text'=>'var(--z-700)'],
                        'CANCEL'  => ['bg'=>'var(--z-100)','dot'=>'#a1a1aa','text'=>'var(--z-500)'],
                    ];
                    $sc = $statusColors[$log->status] ?? $statusColors['CANCEL'];
                @endphp
                <tr style="border-bottom:1px solid var(--z-100);transition:background .1s;"
                    onmouseover="this.style.background='var(--z-50)'" onmouseout="this.style.background=''">

                    {{-- เวลาส่ง --}}
                    <td style="padding:10px 16px;white-space:nowrap;">
                        <span style="font-size:11px;color:var(--z-600);">
                            {{ $log->sent_at ? \Carbon\Carbon::parse($log->sent_at)->format('d/m/y') : '—' }}
                        </span><br>
                        <span style="font-size:11px;font-weight:600;color:var(--z-800);">
                            {{ $log->sent_at ? \Carbon\Carbon::parse($log->sent_at)->format('H:i:s') : '' }}
                        </span>
                    </td>

                    {{-- ORDER ID --}}
                    <td style="padding:10px 8px;">
                        <span style="font-family:monospace;font-size:11px;font-weight:700;color:var(--z-800);">{{ $log->order_id }}</span>
                        @if($log->order_by_name)
                        <div style="font-size:10px;color:var(--z-400);margin-top:2px;">{{ Str::limit($log->order_by_name, 20) }}</div>
                        @endif
                    </td>

                    {{-- สถานะ --}}
                    <td style="padding:10px 8px;text-align:center;">
                        <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:600;background:{{ $sc['bg'] }};color:{{ $sc['text'] }};border:1px solid var(--z-200);">
                            <span style="width:5px;height:5px;border-radius:50%;background:{{ $sc['dot'] }};flex-shrink:0;"></span>
                            {{ $log->status ?? '—' }}
                        </span>
                    </td>

                    {{-- ประเภท --}}
                    <td style="padding:10px 8px;text-align:center;">
                        @if($log->is_resend)
                        <span style="font-size:10px;font-weight:600;color:#854d0e;background:#fef9c3;padding:2px 8px;border-radius:20px;border:1px solid #fde68a;">
                            🔄 ส่งซ้ำ
                        </span>
                        @else
                        <span style="font-size:10px;color:var(--z-400);background:var(--z-100);padding:2px 8px;border-radius:20px;border:1px solid var(--z-200);">
                            Auto
                        </span>
                        @endif
                    </td>

                    {{-- ผล API --}}
                    <td style="padding:10px 8px;text-align:center;">
                        @if($apiOk)
                        <span style="display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:700;color:#15803d;background:#f0fdf4;padding:3px 10px;border-radius:20px;border:1px solid #bbf7d0;">
                            <i class="ph-bold ph-check" style="font-size:11px;"></i> 200 OK
                        </span>
                        @else
                        <span style="display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:700;color:#991b1b;background:#fef2f2;padding:3px 10px;border-radius:20px;border:1px solid #fecaca;">
                            <i class="ph-bold ph-x" style="font-size:11px;"></i>
                            {{ $bodyStatus ?: 'Error' }}
                        </span>
                        @endif
                    </td>

                    {{-- Response Body --}}
                    <td style="padding:10px 8px;max-width:220px;">
                        <span style="font-family:monospace;font-size:10px;color:{{ $apiOk ? 'var(--z-600)' : '#991b1b' }};word-break:break-all;">
                            {{ Str::limit($bodyMsg, 60) }}
                        </span>
                    </td>

                    {{-- ผู้ส่ง --}}
                    <td style="padding:10px 8px;">
                        <span style="font-size:10px;color:var(--z-400);">{{ $log->recipient_name ?? '—' }}</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="padding:60px;text-align:center;color:var(--z-400);">
                        <i class="ph ph-tray" style="font-size:40px;display:block;margin-bottom:10px;"></i>
                        <p style="font-size:12px;margin:0;">ยังไม่มีประวัติการส่งแจ้งเตือน</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
    <div style="padding:12px 18px;border-top:1px solid var(--z-100);">
        {{ $logs->links() }}
    </div>
    @endif
</div>

{{-- LINE Delivery Guide --}}
<div class="card" style="margin-top:16px;padding:18px 20px;">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px;">
        <i class="ph ph-info" style="font-size:18px;color:var(--z-400);"></i>
        <span style="font-size:13px;font-weight:700;color:var(--z-900);">วิธีตรวจสอบ LINE Delivery</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:14px;">
            <div style="font-size:20px;margin-bottom:8px;">1️⃣</div>
            <div style="font-size:12px;font-weight:700;color:var(--z-800);margin-bottom:4px;">ตรวจ MOPHAlert Portal</div>
            <div style="font-size:11px;color:var(--z-500);line-height:1.6;">เข้า portal.mophalert.go.th → ตรวจ LINE Group ที่ผูกกับ Client Key ของโรงพยาบาล</div>
        </div>
        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:14px;">
            <div style="font-size:20px;margin-bottom:8px;">2️⃣</div>
            <div style="font-size:12px;font-weight:700;color:var(--z-800);margin-bottom:4px;">ตรวจ LINE Group</div>
            <div style="font-size:11px;color:var(--z-500);line-height:1.6;">ตรวจว่า MOPHAlert LINE OA Bot ยังอยู่ใน Group ที่ต้องการรับข้อความหรือไม่</div>
        </div>
        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:14px;">
            <div style="font-size:20px;margin-bottom:8px;">3️⃣</div>
            <div style="font-size:12px;font-weight:700;color:var(--z-800);margin-bottom:4px;">ทดสอบ Text-Only ก่อน</div>
            <div style="font-size:11px;color:var(--z-500);line-height:1.6;">ไปที่ Settings → กด "ทดสอบ Text" ถ้าไม่ได้รับ → ปัญหา MOPHAlert configuration (ไม่ใช่ Flex)</div>
        </div>
    </div>
</div>

@endsection
