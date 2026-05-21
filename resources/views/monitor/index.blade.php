@extends('layouts.app')

@section('title', 'Monitor การเบิกจ่าย')
@section('page-title', 'Monitor การเบิกจ่ายพัสดุ')
@section('page-subtitle', 'ติดตามสถานะออเดอร์และส่งการแจ้งเตือนซ้ำ')

@section('content')

@php
$statusConfig = [
    'SUCCESS' => ['dot'=>'var(--dot-success)','icon'=>'ph-check-circle','label'=>'เบิกจ่ายสำเร็จ'],
    'ORDER'   => ['dot'=>'var(--dot-order)',  'icon'=>'ph-clock',       'label'=>'กำลังจัดออเดอร์'],
    'CANCEL'  => ['dot'=>'var(--dot-cancel)', 'icon'=>'ph-x-circle',    'label'=>'ยกเลิกแล้ว'],
];
@endphp

{{-- Status Summary Cards --}}
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px;">
    @foreach($statusConfig as $s => $cfg)
    @php $isActive = $filterStatus === $s; @endphp
    <a href="{{ route('monitor.index', ['status' => $s]) }}"
       style="background:#fff;border-radius:12px;border:1.5px solid {{ $isActive ? 'var(--z-900)' : 'var(--z-200)' }};box-shadow:{{ $isActive ? '0 0 0 3px rgba(10,36,89,.08)' : '0 1px 2px rgba(0,0,0,.04)' }};padding:16px 18px;display:flex;align-items:center;gap:14px;text-decoration:none;transition:all .12s;"
       onmouseover="this.style.boxShadow='0 4px 12px rgba(0,0,0,.08)'" onmouseout="this.style.boxShadow='{{ $isActive ? '0 0 0 3px rgba(10,36,89,.08)' : '0 1px 2px rgba(0,0,0,.04)' }}'">
        <div style="width:44px;height:44px;border-radius:10px;background:{{ $isActive ? 'var(--z-900)' : 'var(--z-100)' }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="ph-bold {{ $cfg['icon'] }}" style="font-size:22px;color:{{ $isActive ? '#fff' : 'var(--z-500)' }};"></i>
        </div>
        <div style="flex:1;">
            <div style="font-size:26px;font-weight:800;color:{{ $isActive ? 'var(--z-900)' : 'var(--z-700)' }};">{{ number_format($statusCounts[$s]) }}</div>
            <div style="font-size:11px;color:var(--z-500);margin-top:1px;display:flex;align-items:center;gap:5px;">
                <span style="width:6px;height:6px;border-radius:50%;background:{{ $cfg['dot'] }};display:inline-block;flex-shrink:0;"></span>
                {{ $cfg['label'] }}
            </div>
        </div>
        @if($isActive)
        <i class="ph-bold ph-funnel" style="font-size:14px;color:var(--z-400);"></i>
        @endif
    </a>
    @endforeach
</div>

{{-- Filter Bar --}}
<div class="card" style="padding:12px 18px;margin-bottom:14px;">
    <form method="GET" action="{{ route('monitor.index') }}" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <div style="flex:1;min-width:200px;position:relative;">
            <i class="ph ph-magnifying-glass" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);font-size:15px;color:var(--z-400);"></i>
            <input type="text" name="search" value="{{ $filterSearch }}"
                   placeholder="ค้นหา ORDER ID, ชื่อผู้เบิก, กลุ่มงาน..."
                   class="fi-input" style="padding-left:34px;">
        </div>
        <select name="status" class="fi-input" style="width:auto;padding:8px 12px;cursor:pointer;">
            <option value="">ทุกสถานะ</option>
            <option value="SUCCESS" {{ $filterStatus==='SUCCESS'?'selected':'' }}>SUCCESS</option>
            <option value="ORDER"   {{ $filterStatus==='ORDER'  ?'selected':'' }}>ORDER</option>
            <option value="CANCEL"  {{ $filterStatus==='CANCEL' ?'selected':'' }}>CANCEL</option>
        </select>
        <button type="submit" class="btn-primary" style="padding:8px 16px;font-size:12px;">
            <i class="ph ph-funnel" style="font-size:13px;"></i> กรอง
        </button>
        @if($filterStatus || $filterSearch)
        <a href="{{ route('monitor.index') }}" class="btn-outline" style="padding:8px 14px;font-size:12px;text-decoration:none;">
            <i class="ph ph-x" style="font-size:13px;"></i> ล้าง
        </a>
        @endif
    </form>
</div>

{{-- Orders Table --}}
<div class="card overflow-hidden">
    <div style="padding:13px 18px;border-bottom:1px solid var(--z-100);display:flex;align-items:center;justify-content:space-between;">
        <h3 style="font-size:13px;font-weight:700;color:var(--z-900);display:flex;align-items:center;gap:7px;margin:0;">
            <i class="ph ph-list-bullets" style="font-size:17px;color:var(--z-400);"></i>
            รายการออเดอร์ทั้งหมด
        </h3>
        <span style="font-size:11px;color:var(--z-500);background:var(--z-100);padding:3px 10px;border-radius:20px;border:1px solid var(--z-200);">
            พบ {{ number_format($orders->total()) }} รายการ
        </span>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
            <thead>
                <tr style="background:var(--z-50);">
                    <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 16px;letter-spacing:.06em;white-space:nowrap;">ORDER ID</th>
                    <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">ผู้เบิก</th>
                    <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">กลุ่มงาน</th>
                    <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">วันที่เบิก</th>
                    <th style="text-align:center;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">รายการ</th>
                    <th style="text-align:center;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">สถานะ</th>
                    <th style="text-align:right;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 16px;letter-spacing:.06em;white-space:nowrap;">แจ้งเตือนล่าสุด</th>
                    <th style="text-align:center;color:var(--z-400);font-size:10px;font-weight:700;padding:10px 8px;letter-spacing:.06em;white-space:nowrap;">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                @php
                    $sc = $statusConfig[$order->last_status] ?? $statusConfig['CANCEL'];
                    $txtDim = $order->last_status === 'CANCEL';
                @endphp
                <tr style="border-bottom:1px solid var(--z-100);transition:background .1s;"
                    onmouseover="this.style.background='var(--z-50)'" onmouseout="this.style.background=''">
                    <td style="padding:10px 16px;">
                        <span style="font-family:monospace;font-size:11px;font-weight:700;color:var(--z-800);">{{ $order->order_id }}</span>
                    </td>
                    <td style="padding:10px 8px;">
                        <span style="font-size:12px;font-weight:500;color:{{ $txtDim?'var(--z-400)':'var(--z-700)' }};">{{ $order->order_by_name ?? '—' }}</span>
                    </td>
                    <td style="padding:10px 8px;">
                        <span style="font-size:11px;color:var(--z-500);">{{ $order->order_from_depart ?? '—' }}</span>
                    </td>
                    <td style="padding:10px 8px;white-space:nowrap;">
                        @if($order->order_date_time)
                            <span style="font-size:11px;color:var(--z-600);display:flex;align-items:center;gap:4px;">
                                <i class="ph ph-calendar-blank" style="font-size:12px;color:var(--z-400);"></i>
                                {{ \Carbon\Carbon::parse($order->order_date_time)->format('d/m/y H:i') }}
                            </span>
                        @else
                            <span style="font-size:11px;color:var(--z-300);">—</span>
                        @endif
                    </td>
                    <td style="padding:10px 8px;text-align:center;">
                        <span style="font-size:12px;font-weight:600;color:var(--z-700);display:inline-flex;align-items:center;gap:3px;">
                            <i class="ph ph-package" style="font-size:13px;color:var(--z-400);"></i>
                            {{ $order->items_count }}
                        </span>
                    </td>
                    <td style="padding:10px 8px;text-align:center;">
                        <span style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:600;background:var(--z-100);color:{{ $txtDim?'var(--z-400)':'var(--z-700)' }};border:1px solid var(--z-200);">
                            <span style="width:5px;height:5px;border-radius:50%;background:{{ $sc['dot'] }};flex-shrink:0;"></span>
                            {{ $order->last_status }}
                        </span>
                    </td>
                    <td style="padding:10px 16px;text-align:right;font-size:10px;color:var(--z-400);white-space:nowrap;">
                        {{ $order->notified_at ? \Carbon\Carbon::parse($order->notified_at)->format('d/m/y H:i') : 'ยังไม่แจ้ง' }}
                    </td>
                    <td style="padding:10px 8px;text-align:center;">
                        <button type="button"
                                onclick="confirmResend('{{ $order->order_id }}', '{{ route('monitor.resend', $order->order_id) }}')"
                                class="btn-primary" style="padding:5px 12px;font-size:11px;"
                                title="ส่งแจ้งเตือนซ้ำ">
                            <i class="ph ph-paper-plane-tilt" style="font-size:12px;"></i> ส่งซ้ำ
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="padding:60px;text-align:center;color:var(--z-400);">
                        <i class="ph ph-tray" style="font-size:40px;display:block;margin-bottom:10px;"></i>
                        <p style="font-size:12px;margin:0;">ไม่พบรายการ{{ $filterStatus || $filterSearch ? 'ที่ตรงกับเงื่อนไข' : '' }}</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orders->hasPages())
    <div style="padding:12px 18px;border-top:1px solid var(--z-100);">
        {{ $orders->links() }}
    </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
function confirmResend(orderId, actionUrl) {
    Swal.fire({
        title: 'ยืนยันการส่งซ้ำ',
        html: `ส่ง Flex Message ซ้ำสำหรับ<br><strong style="font-family:monospace;font-size:15px;">${orderId}</strong>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0a2459',
        cancelButtonColor: '#7aaae6',
        confirmButtonText: '<i class="ph ph-paper-plane-tilt"></i> ส่งซ้ำ',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true,
    }).then(r => {
        if (!r.isConfirmed) return;

        // แสดง loading ขณะส่ง
        Swal.fire({
            title: 'กำลังส่ง...',
            html: `<span style="font-family:monospace;">${orderId}</span>`,
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: () => Swal.showLoading(),
        });

        fetch(actionUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept':       'application/json',
                'Content-Type': 'application/json',
            },
        })
        .then(res => {
            if (!res.ok && res.status !== 200) {
                throw new Error('HTTP ' + res.status);
            }
            return res.json();
        })
        .then(data => {
            Swal.fire({
                icon:             data.success ? 'success' : 'error',
                title:            data.success ? 'ส่งสำเร็จ!' : 'ส่งไม่สำเร็จ',
                text:             data.message,
                confirmButtonColor: '#0a2459',
                timer:            data.success ? 4000 : undefined,
                timerProgressBar: data.success,
            }).then(() => {
                if (data.success) location.reload();
            });
        })
        .catch(err => {
            Swal.fire({
                icon:  'error',
                title: 'เกิดข้อผิดพลาด',
                html:  `<p>ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์</p>
                        <p style="font-size:11px;color:#94a3b8;">${err.message || ''}</p>`,
                confirmButtonColor: '#0a2459',
            });
        });
    });
}
</script>
@endpush
