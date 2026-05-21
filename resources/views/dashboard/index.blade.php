@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard ภาพรวมระบบ')
@section('page-subtitle', 'ติดตามสถานะการเบิกจ่ายพัสดุโรงพยาบาล')

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
.period-btn {
    padding: 4px 12px;
    border: 1px solid var(--z-200);
    border-radius: 6px;
    background: #fff;
    font-size: 11px; font-weight: 600; color: var(--z-500);
    cursor: pointer; font-family: 'Sarabun', sans-serif;
    transition: all .12s;
}
.period-btn.active { background: var(--z-900); border-color: var(--z-900); color: #fff; }
.period-btn:hover:not(.active) { background: var(--z-100); color: var(--z-900); }

.dash-card {
    background: #fff; border-radius: 12px;
    border: 1px solid var(--z-200);
    box-shadow: 0 1px 2px rgba(0,0,0,.04);
}
.dash-card-header {
    padding: 13px 18px;
    border-bottom: 1px solid var(--z-100);
    display: flex; align-items: center; justify-content: space-between;
}
.dash-card-title {
    font-size: 13px; font-weight: 700; color: var(--z-900);
    display: flex; align-items: center; gap: 7px; margin: 0;
}

/* KPI card mini progress */
.kpi-bar-track { height: 3px; background: var(--z-100); border-radius: 3px; margin-top: 8px; overflow: hidden; }
.kpi-bar-fill  { height: 3px; border-radius: 3px; background: var(--z-900); }

/* Ring SVG */
.ring-wrap { position: relative; width: 64px; height: 64px; flex-shrink: 0; }
.ring-wrap svg { transform: rotate(-90deg); }
</style>
@endpush

@section('content')

{{-- ── Date Filter ─────────────────────────────────────────────── --}}
<div class="dash-card" style="padding:12px 18px;margin-bottom:18px;">
    <form method="GET" action="{{ route('dashboard') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <span style="font-size:12px;font-weight:600;color:var(--z-700);display:flex;align-items:center;gap:5px;">
            <i class="ph ph-calendar-blank" style="font-size:15px;color:var(--z-400);"></i> ช่วงวันที่ (Top 5)
        </span>
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="fi-input" style="width:auto;padding:6px 12px;">
        <span style="font-size:12px;color:var(--z-400);">—</span>
        <input type="date" name="date_to"   value="{{ $dateTo }}"   class="fi-input" style="width:auto;padding:6px 12px;">
        <button type="submit" class="btn-primary" style="padding:7px 16px;font-size:12px;">
            <i class="ph ph-magnifying-glass" style="font-size:13px;"></i> ค้นหา
        </button>
        <a href="{{ route('dashboard') }}" class="btn-outline" style="padding:7px 14px;font-size:12px;text-decoration:none;">
            <i class="ph ph-arrows-clockwise" style="font-size:13px;"></i> รีเซ็ต
        </a>
        <span style="margin-left:auto;font-size:10px;color:var(--z-400);">กราฟ / Peak Hour ใช้ข้อมูล Real-time</span>
    </form>
</div>

{{-- ── KPI Cards (5 cards) ──────────────────────────────────────── --}}
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:16px;">

    @php
        $kpiCards = [
            ['label'=>'ทั้งหมด',         'value'=>$totalOrders,  'sub'=>'ORDER ในระบบ',    'icon'=>'ph-package'],
            ['label'=>'เบิกจ่ายสำเร็จ',   'value'=>$successCount, 'sub'=>'SUCCESS',          'icon'=>'ph-check-circle', 'pct'=>$totalOrders > 0 ? round($successCount/$totalOrders*100) : 0],
            ['label'=>'กำลังดำเนินการ',   'value'=>$orderCount,   'sub'=>'ORDER (pending)',   'icon'=>'ph-clock',        'pct'=>$totalOrders > 0 ? round($orderCount/$totalOrders*100) : 0],
            ['label'=>'ยกเลิก',           'value'=>$cancelCount,  'sub'=>'CANCEL',           'icon'=>'ph-x-circle',     'pct'=>$totalOrders > 0 ? round($cancelCount/$totalOrders*100) : 0],
        ];
    @endphp

    @foreach($kpiCards as $card)
    <div class="dash-card" style="padding:16px 18px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
            <div style="width:38px;height:38px;border-radius:9px;background:var(--z-100);display:flex;align-items:center;justify-content:center;">
                <i class="ph-bold {{ $card['icon'] }}" style="font-size:18px;color:var(--z-700);"></i>
            </div>
            <span style="font-size:9px;color:var(--z-400);font-weight:700;text-transform:uppercase;letter-spacing:.08em;">{{ $card['label'] }}</span>
        </div>
        <div style="font-size:26px;font-weight:800;color:var(--z-900);line-height:1;">{{ number_format($card['value']) }}</div>
        <div style="font-size:11px;color:var(--z-500);margin-top:3px;">{{ $card['sub'] }}</div>
        @if(isset($card['pct']))
        <div class="kpi-bar-track">
            <div class="kpi-bar-fill" style="width:{{ $card['pct'] }}%;"></div>
        </div>
        <div style="font-size:10px;color:var(--z-400);margin-top:3px;font-weight:600;">{{ $card['pct'] }}%</div>
        @endif
    </div>
    @endforeach

    {{-- Success Rate ──────────────────────────────────── --}}
    @php
        $rateCirc = 2 * pi() * 26;
        $rateDash = $rateCirc * ($successRate / 100);
    @endphp
    <div class="dash-card" style="padding:16px 18px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
            <div style="width:38px;height:38px;border-radius:9px;background:var(--z-100);display:flex;align-items:center;justify-content:center;">
                <i class="ph-bold ph-paper-plane-tilt" style="font-size:18px;color:var(--z-700);"></i>
            </div>
            <span style="font-size:9px;color:var(--z-400);font-weight:700;text-transform:uppercase;letter-spacing:.08em;">แจ้งเตือน</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="ring-wrap">
                <svg viewBox="0 0 64 64" width="64" height="64">
                    <circle fill="none" stroke="var(--z-100)" stroke-width="5" cx="32" cy="32" r="26"/>
                    <circle fill="none" stroke="var(--z-900)" stroke-width="5" stroke-linecap="round"
                            cx="32" cy="32" r="26"
                            stroke-dasharray="{{ $rateDash }} {{ $rateCirc }}"/>
                </svg>
                <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:var(--z-900);">
                    {{ $successRate }}%
                </div>
            </div>
            <div>
                <div style="font-size:22px;font-weight:800;color:var(--z-900);line-height:1;">{{ $successRate }}<span style="font-size:12px;color:var(--z-400);font-weight:400;">%</span></div>
                <div style="font-size:10px;color:var(--z-500);margin-top:2px;">ส่งสำเร็จ</div>
                <div style="font-size:10px;color:var(--z-400);margin-top:1px;">{{ number_format($notifSuccess) }} / {{ number_format($notifTotal) }}</div>
            </div>
        </div>
    </div>
</div>

{{-- ── Row 2: Daily Bar + Doughnut ──────────────────────────────── --}}
<div style="display:grid;grid-template-columns:2fr 1fr;gap:14px;margin-bottom:14px;">

    <div class="dash-card">
        <div class="dash-card-header">
            <h3 class="dash-card-title">
                <i class="ph ph-chart-bar" style="font-size:17px;color:var(--z-500);"></i>
                ORDER รายวัน
            </h3>
            <div style="display:flex;gap:5px;">
                <button class="period-btn active" data-period="7"  onclick="switchPeriod(7)">7 วัน</button>
                <button class="period-btn"         data-period="30" onclick="switchPeriod(30)">30 วัน</button>
                <button class="period-btn"         data-period="m"  onclick="switchPeriod('m')">6 เดือน</button>
            </div>
        </div>
        <div style="padding:14px 18px;">
            <canvas id="dailyChart" height="108"></canvas>
        </div>
    </div>

    <div class="dash-card">
        <div class="dash-card-header">
            <h3 class="dash-card-title">
                <i class="ph ph-chart-pie-slice" style="font-size:17px;color:var(--z-500);"></i>
                สัดส่วนสถานะ
            </h3>
        </div>
        <div style="padding:14px 18px;">
            <div style="position:relative;width:164px;margin:0 auto;">
                <canvas id="pieChart" width="164" height="164"></canvas>
                <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;">
                    <div style="font-size:20px;font-weight:800;color:var(--z-900);">{{ number_format($totalOrders) }}</div>
                    <div style="font-size:9px;color:var(--z-400);font-weight:600;letter-spacing:.04em;">รายการ</div>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:7px;margin-top:12px;">
                @php $pieRows = [
                    ['label'=>'SUCCESS','count'=>$successCount,'dot'=>'var(--dot-success)'],
                    ['label'=>'ORDER',  'count'=>$orderCount,  'dot'=>'var(--dot-order)'],
                    ['label'=>'CANCEL', 'count'=>$cancelCount, 'dot'=>'var(--dot-cancel)'],
                ]; @endphp
                @foreach($pieRows as $row)
                <div style="display:flex;align-items:center;gap:7px;">
                    <span style="width:7px;height:7px;border-radius:50%;background:{{ $row['dot'] }};flex-shrink:0;"></span>
                    <span style="font-size:11px;color:var(--z-600);flex:1;">{{ $row['label'] }}</span>
                    <span style="font-size:11px;font-weight:700;color:var(--z-900);">{{ number_format($row['count']) }}</span>
                    <span style="font-size:10px;color:var(--z-400);width:28px;text-align:right;">{{ $totalOrders > 0 ? round($row['count']/$totalOrders*100) : 0 }}%</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- ── Row 3: Peak Hour + Top Departments ───────────────────────── --}}
<div style="display:grid;grid-template-columns:2fr 1fr;gap:14px;margin-bottom:14px;">

    <div class="dash-card">
        <div class="dash-card-header">
            <h3 class="dash-card-title">
                <i class="ph ph-flame" style="font-size:17px;color:var(--z-500);"></i>
                Peak Hour — ชั่วโมงที่เบิกพัสดุมากที่สุด
            </h3>
            <span style="font-size:10px;color:var(--z-400);">30 วันล่าสุด</span>
        </div>
        <div style="padding:14px 18px 18px;">
            @php
                $maxPeak = max(array_merge(array_values($peakHours), [1]));
                $graySteps = ['#f5f9ff','#d0e1f9','#a8c4f0','#7aaae6','#4f85c8','#2f64a8','#1e4f8e','#0a2459'];
            @endphp
            {{-- Bar grid --}}
            <div style="display:grid;grid-template-columns:repeat(24,1fr);gap:2px;align-items:flex-end;height:56px;">
                @for($h = 0; $h < 24; $h++)
                    @php
                        $v    = $peakHours[$h] ?? 0;
                        $r    = $maxPeak > 0 ? $v / $maxPeak : 0;
                        $si   = min((int)floor($r * (count($graySteps)-1)), count($graySteps)-1);
                        $bg   = $v > 0 ? $graySteps[$si] : '#f4f4f5';
                        $ht   = max(4, (int)($r * 52));
                    @endphp
                    <div style="height:{{ $ht }}px;background:{{ $bg }};border-radius:3px 3px 0 0;"
                         title="{{ sprintf('%02d',$h) }}:00 — {{ $v }} รายการ"></div>
                @endfor
            </div>
            {{-- Hour labels --}}
            <div style="display:grid;grid-template-columns:repeat(24,1fr);gap:2px;margin-top:3px;">
                @for($h = 0; $h < 24; $h++)
                <div style="text-align:center;font-size:8px;color:var(--z-400);">{{ sprintf('%02d',$h) }}</div>
                @endfor
            </div>
            {{-- Legend --}}
            <div style="display:flex;align-items:center;gap:4px;margin-top:10px;justify-content:flex-end;">
                <span style="font-size:9px;color:var(--z-400);">น้อย</span>
                @foreach($graySteps as $c)
                <div style="width:12px;height:6px;border-radius:2px;background:{{ $c }};"></div>
                @endforeach
                <span style="font-size:9px;color:var(--z-400);">มาก</span>
            </div>
            {{-- Annotation --}}
            @php
                $peakH = count($peakHours) ? array_search(max($peakHours), $peakHours) : null;
                $peakV = $peakH !== null ? ($peakHours[$peakH] ?? 0) : 0;
            @endphp
            @if($peakV > 0)
            <div style="margin-top:10px;background:var(--z-50);border:1px solid var(--z-200);border-radius:8px;padding:7px 12px;font-size:11px;color:var(--z-700);display:flex;align-items:center;gap:7px;">
                <i class="ph ph-star" style="font-size:14px;color:var(--z-400);"></i>
                <span>ช่วงเวลายอดนิยม <strong>{{ sprintf('%02d',$peakH) }}:00–{{ sprintf('%02d',$peakH) }}:59</strong> ({{ $peakV }} รายการ / 30 วัน)</span>
            </div>
            @endif
        </div>
    </div>

    <div class="dash-card">
        <div class="dash-card-header">
            <h3 class="dash-card-title">
                <i class="ph ph-ranking" style="font-size:17px;color:var(--z-500);"></i>
                Top 5 กลุ่มงาน
            </h3>
            <span style="font-size:10px;color:var(--z-400);">{{ $dateFrom }} – {{ $dateTo }}</span>
        </div>
        <div style="padding:14px 18px;">
            @if($topDepartments->count() > 0)
                @foreach($topDepartments as $i => $dept)
                <div style="margin-bottom:12px;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                        <span style="width:18px;height:18px;border-radius:4px;background:var(--z-{{ $i===0?'900':($i===1?'700':($i===2?'500':($i===3?'400':'300'))) }});display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:800;color:#fff;flex-shrink:0;">{{ $i+1 }}</span>
                        <span style="font-size:11px;color:var(--z-700);flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $dept->ORDER_FROM_DEPART }}">{{ Str::limit($dept->ORDER_FROM_DEPART,22) }}</span>
                        <span style="font-size:12px;font-weight:700;color:var(--z-900);flex-shrink:0;">{{ $dept->total }}</span>
                    </div>
                    <div style="height:4px;background:var(--z-100);border-radius:4px;overflow:hidden;margin-left:26px;">
                        <div style="height:4px;background:var(--z-900);border-radius:4px;width:{{ $topDepartments->first()->total > 0 ? round($dept->total/$topDepartments->first()->total*100) : 0 }}%;opacity:{{ 1 - $i*0.15 }};"></div>
                    </div>
                </div>
                @endforeach
            @else
                <div style="text-align:center;padding:36px 0;color:var(--z-400);">
                    <i class="ph ph-ranking" style="font-size:30px;display:block;margin-bottom:8px;"></i>
                    <p style="font-size:12px;margin:0;">ยังไม่มีข้อมูล</p>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ── Row 4: Recent 10 + Top Items ─────────────────────────────── --}}
<div style="display:grid;grid-template-columns:2fr 1fr;gap:14px;">

    <div class="dash-card" style="overflow:hidden;">
        <div class="dash-card-header">
            <h3 class="dash-card-title">
                <i class="ph ph-clock-countdown" style="font-size:17px;color:var(--z-500);"></i>
                แจ้งเตือนล่าสุด 10 รายการ
            </h3>
            <a href="{{ route('monitor.index') }}"
               style="font-size:11px;color:var(--z-500);text-decoration:none;display:flex;align-items:center;gap:3px;font-weight:600;">
                ดูทั้งหมด <i class="ph ph-arrow-right" style="font-size:12px;"></i>
            </a>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:12px;">
                <thead>
                    <tr style="background:var(--z-50);">
                        <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:9px 16px;letter-spacing:.06em;">ORDER ID</th>
                        <th style="text-align:left;color:var(--z-400);font-size:10px;font-weight:700;padding:9px 8px;letter-spacing:.06em;">กลุ่มงาน</th>
                        <th style="text-align:center;color:var(--z-400);font-size:10px;font-weight:700;padding:9px 8px;letter-spacing:.06em;">สถานะ</th>
                        <th style="text-align:right;color:var(--z-400);font-size:10px;font-weight:700;padding:9px 16px;letter-spacing:.06em;">เวลา</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLogs as $log)
                    @php
                        $dotColor = ['SUCCESS'=>'var(--dot-success)','ORDER'=>'var(--dot-order)','CANCEL'=>'var(--dot-cancel)'][$log->status] ?? 'var(--dot-cancel)';
                        $txtColor = $log->status === 'CANCEL' ? 'var(--z-400)' : 'var(--z-700)';
                    @endphp
                    <tr style="border-bottom:1px solid var(--z-100);" onmouseover="this.style.background='var(--z-50)'" onmouseout="this.style.background=''">
                        <td style="padding:9px 16px;font-family:monospace;font-size:11px;color:var(--z-700);font-weight:700;">{{ $log->order_id }}</td>
                        <td style="padding:9px 8px;font-size:11px;color:var(--z-500);max-width:130px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ Str::limit($log->order_from_depart ?? '—', 22) }}</td>
                        <td style="padding:9px 8px;text-align:center;">
                            <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:20px;background:var(--z-100);border:1px solid var(--z-200);font-size:10px;font-weight:600;color:{{ $txtColor }};">
                                <span style="width:5px;height:5px;border-radius:50%;background:{{ $dotColor }};flex-shrink:0;"></span>
                                {{ $log->status }}
                            </span>
                        </td>
                        <td style="padding:9px 16px;text-align:right;font-size:10px;color:var(--z-400);">
                            {{ $log->sent_at ? \Carbon\Carbon::parse($log->sent_at)->format('d/m H:i') : '—' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" style="padding:50px;text-align:center;color:var(--z-400);">
                            <i class="ph ph-inbox" style="font-size:30px;display:block;margin-bottom:8px;"></i>
                            <p style="font-size:12px;margin:0;">ยังไม่มีข้อมูลการแจ้งเตือน</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="dash-card">
        <div class="dash-card-header">
            <h3 class="dash-card-title">
                <i class="ph ph-medal" style="font-size:17px;color:var(--z-500);"></i>
                Top 5 พัสดุที่เบิกบ่อย
            </h3>
        </div>
        <div style="padding:14px 18px;">
            @if($topItems->count() > 0)
                @foreach($topItems as $i => $item)
                <div style="margin-bottom:12px;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                        <span style="width:18px;height:18px;border-radius:4px;background:var(--z-{{ $i===0?'900':($i===1?'700':($i===2?'500':($i===3?'400':'300'))) }});display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:800;color:#fff;flex-shrink:0;">{{ $i+1 }}</span>
                        <span style="font-size:11px;color:var(--z-700);flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $item->SUP_NAME }}">{{ Str::limit($item->SUP_NAME,22) }}</span>
                        <span style="font-size:12px;font-weight:700;color:var(--z-900);flex-shrink:0;">{{ $item->total }}</span>
                    </div>
                    <div style="height:4px;background:var(--z-100);border-radius:4px;overflow:hidden;margin-left:26px;">
                        <div style="height:4px;background:var(--z-900);border-radius:4px;width:{{ $topItems->first()->total > 0 ? round($item->total/$topItems->first()->total*100) : 0 }}%;opacity:{{ 1 - $i*0.15 }};"></div>
                    </div>
                </div>
                @endforeach
            @else
                <div style="text-align:center;padding:36px 0;color:var(--z-400);">
                    <i class="ph ph-package" style="font-size:30px;display:block;margin-bottom:8px;"></i>
                    <p style="font-size:12px;margin:0;">ยังไม่มีข้อมูล</p>
                </div>
            @endif
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const daily7Data  = @json($daily7->values());
const daily30Data = @json($daily30->values());
const monthlyData = @json($monthly);

function dayLabel(s) {
    if (!s) return '';
    const p = s.split('-');
    return new Date(+p[0], +p[1]-1, +p[2]).toLocaleDateString('th-TH',{month:'short',day:'numeric'});
}
function monthLabel(m) {
    if (!m) return '';
    const [y,mo] = m.split('-');
    return new Date(+y,+mo-1,1).toLocaleDateString('th-TH',{month:'short',year:'2-digit'});
}

/* ─── Navy blue chart colors ─── */
const C1 = '#0a2459', C2 = '#4f85c8', C3 = '#a8c4f0';

function mkDatasets(data, keyFn) {
    return [
        {label:'SUCCESS', data:data.map(d=>d.success), backgroundColor:C1, borderRadius:4, borderSkipped:false},
        {label:'ORDER',   data:data.map(d=>d.order),   backgroundColor:C2, borderRadius:4, borderSkipped:false},
        {label:'CANCEL',  data:data.map(d=>d.cancel),  backgroundColor:C3, borderRadius:4, borderSkipped:false},
    ];
}

const chartDefaults = {
    responsive:true,
    plugins:{
        legend:{position:'top',labels:{font:{family:'Sarabun',size:11},usePointStyle:true,padding:16,color:'#2f64a8'}},
        tooltip:{callbacks:{label:ctx=>` ${ctx.dataset.label}: ${ctx.parsed.y} รายการ`}}
    },
    scales:{
        x:{stacked:false,grid:{display:false},ticks:{font:{size:10},color:'#7aaae6'}},
        y:{beginAtZero:true,ticks:{precision:0,font:{size:11},color:'#7aaae6'},grid:{color:'#e8f0fc'}}
    }
};

const dailyChart = new Chart(document.getElementById('dailyChart'),{
    type:'bar',
    data:{labels:daily7Data.map(d=>dayLabel(d.day)),datasets:mkDatasets(daily7Data)},
    options:{...chartDefaults}
});

function switchPeriod(p) {
    let labels, data;
    if (p===7)   { data=daily7Data;  labels=data.map(d=>dayLabel(d.day)); }
    else if (p===30) { data=daily30Data; labels=data.map(d=>dayLabel(d.day)); }
    else { data=monthlyData; labels=data.map(m=>monthLabel(m.month)); }
    dailyChart.data.labels   = labels;
    dailyChart.data.datasets = mkDatasets(data);
    dailyChart.update('active');
    document.querySelectorAll('.period-btn').forEach(b=>b.classList.remove('active'));
    document.querySelector(`[data-period="${p}"]`).classList.add('active');
}

/* ─── Doughnut ─── */
new Chart(document.getElementById('pieChart'),{
    type:'doughnut',
    data:{
        labels:['SUCCESS','ORDER','CANCEL'],
        datasets:[{
            data:[{{ $successCount }},{{ $orderCount }},{{ $cancelCount }}],
            backgroundColor:[C1, C2, C3],
            borderWidth:0, hoverOffset:6
        }]
    },
    options:{
        responsive:false, cutout:'74%',
        plugins:{
            legend:{display:false},
            tooltip:{callbacks:{label:ctx=>` ${ctx.label}: ${ctx.parsed.toLocaleString()} รายการ`}}
        }
    }
});
</script>
@endpush
