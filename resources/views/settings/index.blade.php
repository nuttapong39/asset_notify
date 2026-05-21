@extends('layouts.app')

@section('title', 'ตั้งค่าระบบ')
@section('page-title', 'ตั้งค่าระบบ')
@section('page-subtitle', 'จัดการการเชื่อมต่อฐานข้อมูลและ MOPHAlert API')

@push('styles')
<style>
.pwd-eye {
    position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer;
    color: var(--z-400); font-size: 16px;
    display: flex; align-items: center;
}
.pwd-eye:hover { color: var(--z-700); }

/* Result boxes */
.result-box {
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 13px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
}
.result-loading { background: var(--z-50);  color: var(--z-600); border: 1px solid var(--z-200); }
.result-success  { background: #f0fdf4;       color: #15803d;       border: 1px solid #bbf7d0; }
.result-error    { background: #fef2f2;       color: #b91c1c;       border: 1px solid #fecaca; }

/* Step number badges */
.step-num {
    background: var(--z-900); color: #fff;
    border-radius: 50%; width: 20px; height: 20px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 800; flex-shrink: 0;
}

/* ===== Status Filter Checkboxes ===== */
.status-filter-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}
.status-card {
    position: relative;
    border: 2px solid var(--z-200);
    border-radius: 12px;
    padding: 16px;
    cursor: pointer;
    transition: all .15s;
    background: #fff;
    display: flex;
    align-items: flex-start;
    gap: 10px;
}
.status-card:hover { border-color: var(--z-400); background: var(--z-50); }
.status-card input[type="checkbox"] { display: none; }
.status-card .check-mark {
    width: 22px; height: 22px;
    border: 2px solid var(--z-300);
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; transition: all .15s;
    background: #fff;
}
.status-card .check-mark i {
    font-size: 14px; color: #fff;
    opacity: 0; transition: opacity .15s;
}
.status-card.checked { background: #f0fdf4; border-color: #22c55e; }
.status-card.checked .check-mark { background: #22c55e; border-color: #22c55e; }
.status-card.checked .check-mark i { opacity: 1; }
.status-card .status-icon {
    width: 36px; height: 36px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
}
.status-card .status-info { flex: 1; min-width: 0; }
.status-card .status-info .status-title { font-weight: 700; font-size: 13px; color: var(--z-900); margin-bottom: 2px; }
.status-card .status-info .status-desc  { font-size: 11px; color: var(--z-500); line-height: 1.4; }

.status-color-ORDER  { background: #ffedd5; color: #ea580c; }
.status-color-SUCCESS{ background: #dcfce7; color: #16a34a; }
.status-color-CANCEL { background: #f1f5f9; color: #4b5563; }
</style>
@endpush

@section('content')
<div style="max-width:840px;">

    {{-- ===== DB Connection Card ===== --}}
    <div class="card overflow-hidden" style="margin-bottom:20px;">
        <div class="card-header justify-between" style="background:var(--z-900);border-bottom:none;">
            <div style="display:flex;align-items:center;gap:8px;">
                <i class="ph-bold ph-database" style="font-size:18px;color:#fff;"></i>
                <span style="font-weight:600;color:#fff;font-size:14px;">การเชื่อมต่อฐานข้อมูล MySQL / MariaDB (โรงพยาบาล)</span>
            </div>
            <form action="{{ route('settings.lock') }}" method="POST">
                @csrf @method('DELETE')
                <button type="submit"
                        style="display:flex;align-items:center;gap:5px;font-size:11px;color:rgba(255,255,255,0.6);background:none;border:none;cursor:pointer;"
                        onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,0.6)'">
                    <i class="ph ph-lock-simple" style="font-size:13px;"></i> ล็อก
                </button>
            </form>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" id="dbForm" style="padding:24px;">
            @csrf @method('PUT')

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                <div>
                    <label class="fi-label">
                        <i class="ph ph-desktop-tower"></i> Host / IP Address
                    </label>
                    <input type="text" name="hospital_db_host"
                           value="{{ $settings['hospital_db_host'] ?? '127.0.0.1' }}"
                           class="fi-input">
                </div>
                <div>
                    <label class="fi-label">
                        <i class="ph ph-plugs-connected"></i> Port
                    </label>
                    <input type="text" name="hospital_db_port"
                           value="{{ $settings['hospital_db_port'] ?? '3306' }}"
                           class="fi-input">
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label class="fi-label">
                    <i class="ph ph-database"></i> ชื่อฐานข้อมูล (Database Name)
                </label>
                <input type="text" name="hospital_db_database"
                       value="{{ $settings['hospital_db_database'] ?? 'hosoffice' }}"
                       class="fi-input">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                <div>
                    <label class="fi-label"><i class="ph ph-user"></i> Username</label>
                    <input type="text" name="hospital_db_username"
                           value="{{ $settings['hospital_db_username'] ?? 'root' }}"
                           class="fi-input">
                </div>
                <div>
                    <label class="fi-label"><i class="ph ph-lock-simple"></i> Password</label>
                    <div style="position:relative;">
                        <input type="password" name="hospital_db_password" id="dbPassword"
                               value="{{ $settings['hospital_db_password'] ?? '' }}"
                               class="fi-input" style="padding-right:40px;">
                        <button type="button" onclick="togglePwd('dbPassword',this)" class="pwd-eye">
                            <i class="ph ph-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                <div>
                    <label class="fi-label"><i class="ph ph-table"></i> ตารางหลัก (Order Table)</label>
                    <input type="text" name="hospital_db_table"
                           value="{{ $settings['hospital_db_table'] ?? 'sup_order' }}"
                           placeholder="เช่น sup_order"
                           class="fi-input">
                </div>
                <div>
                    <label class="fi-label"><i class="ph ph-list-bullets"></i> ตารางรายละเอียด (Detail Table)</label>
                    <input type="text" name="hospital_db_detail_table"
                           value="{{ $settings['hospital_db_detail_table'] ?? 'sup_order_detail' }}"
                           placeholder="เช่น sup_order_detail"
                           class="fi-input">
                    <p class="fi-hint">JOIN เพื่อดึง SUP_NAME จากตารางนี้</p>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
                <div>
                    <label class="fi-label"><i class="ph ph-hospital"></i> ชื่อโรงพยาบาล</label>
                    <input type="text" name="hospital_name"
                           value="{{ $settings['hospital_name'] ?? 'โรงพยาบาล' }}"
                           class="fi-input">
                </div>
                <div>
                    <label class="fi-label"><i class="ph ph-image"></i> URL โลโก้ (Flex Header)</label>
                    <input type="text" name="hospital_logo_url"
                           value="{{ $settings['hospital_logo_url'] ?? '' }}"
                           placeholder="https://..."
                           class="fi-input">
                </div>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="button" onclick="testDbConnection()" class="btn-outline">
                    <i class="ph ph-plugs-connected" style="font-size:15px;"></i> ทดสอบ DB
                </button>
                <button type="submit" class="btn-primary">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> บันทึก
                </button>
            </div>
        </form>

        <div id="dbTestResult" style="margin:0 24px 24px;display:none;"></div>
    </div>

    {{-- ===== Notification Status Filter Card ===== --}}
    @php
        $enabledStatuses = \App\Models\Setting::getArray('notification_statuses', ['ORDER', 'SUCCESS', 'CANCEL']);
        $statusOptions = [
            'ORDER'   => ['icon' => '⏳', 'title' => 'ORDER — รอการจัดเบิก',    'desc' => 'แจ้งเตือนเมื่อมีใบเบิกใหม่เข้ามาในระบบ'],
            'SUCCESS' => ['icon' => '✅', 'title' => 'SUCCESS — เบิกจ่ายสำเร็จ', 'desc' => 'แจ้งเตือนเมื่อสถานะเปลี่ยนเป็นจ่ายเรียบร้อย'],
            'CANCEL'  => ['icon' => '❌', 'title' => 'CANCEL — ยกเลิกการเบิก',  'desc' => 'แจ้งเตือนเมื่อมีการยกเลิกใบเบิก'],
        ];
    @endphp
    <div class="card overflow-hidden" style="margin-bottom:20px;">
        <div style="background:var(--z-900);padding:16px 20px;display:flex;align-items:center;gap:12px;">
            <div style="width:40px;height:40px;background:rgba(255,255,255,0.1);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="ph-bold ph-funnel" style="font-size:20px;color:#fff;"></i>
            </div>
            <div style="flex:1;">
                <div style="font-weight:700;color:#fff;font-size:14px;">ตัวกรองสถานะการแจ้งเตือน (ORDER_STATUS Filter)</div>
                <div style="font-size:11px;color:rgba(255,255,255,0.5);margin-top:1px;">เลือกสถานะที่ต้องการให้ระบบส่งแจ้งเตือนเข้า LINE OA — ถูกบันทึกระบบจำค่าไว้ เปลี่ยนได้ตลอด</div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;background:rgba(255,255,255,0.08);padding:5px 12px;border-radius:20px;border:1px solid rgba(255,255,255,0.15);flex-shrink:0;">
                <span style="font-size:11px;font-weight:600;color:#fff;">
                    เปิด {{ count($enabledStatuses) }}/3 สถานะ
                </span>
            </div>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" id="statusForm" style="padding:24px;">
            @csrf @method('PUT')
            {{-- hidden flag เพื่อแยกว่า form นี้ส่ง notification_statuses มา (กันสับสนกับ form อื่น) --}}
            <input type="hidden" name="notification_statuses_submitted" value="1">

            <div class="status-filter-grid">
                @foreach($statusOptions as $statusKey => $opt)
                    @php $isChecked = in_array($statusKey, $enabledStatuses, true); @endphp
                    <label class="status-card {{ $isChecked ? 'checked' : '' }}" data-status="{{ $statusKey }}">
                        <input type="checkbox"
                               name="notification_statuses[]"
                               value="{{ $statusKey }}"
                               {{ $isChecked ? 'checked' : '' }}
                               onchange="this.closest('.status-card').classList.toggle('checked', this.checked); updateStatusCount();">
                        <div class="check-mark"><i class="ph-bold ph-check"></i></div>
                        <div class="status-icon status-color-{{ $statusKey }}">{{ $opt['icon'] }}</div>
                        <div class="status-info">
                            <div class="status-title">{{ $opt['title'] }}</div>
                            <div class="status-desc">{{ $opt['desc'] }}</div>
                        </div>
                    </label>
                @endforeach
            </div>

            <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:12px 14px;margin-top:16px;display:flex;gap:10px;align-items:flex-start;">
                <i class="ph ph-info" style="font-size:18px;color:var(--z-500);flex-shrink:0;margin-top:1px;"></i>
                <div style="font-size:12px;color:var(--z-600);">
                    <div style="font-weight:600;margin-bottom:4px;color:var(--z-800);">วิธีการทำงาน</div>
                    <div>เมื่อ daemon ตรวจพบ ORDER ใหม่ หรือสถานะเปลี่ยน ระบบจะ <strong>ส่งเฉพาะสถานะที่ติ๊กไว้</strong> เข้า LINE OA — สถานะที่ไม่ติ๊กจะถูก snapshot เงียบๆ ไม่ส่ง Flex Message ตัวกรองนี้มีผลทันทีหลังกด "บันทึก" ไม่ต้องรีสตาร์ท daemon</div>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:16px;">
                <button type="submit" class="btn-primary">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> บันทึกตัวกรองสถานะ
                </button>
                <button type="button" onclick="selectAllStatuses(true)" class="btn-outline">
                    <i class="ph ph-check-square" style="font-size:15px;"></i> เลือกทั้งหมด
                </button>
                <button type="button" onclick="selectAllStatuses(false)" class="btn-outline">
                    <i class="ph ph-square" style="font-size:15px;"></i> ยกเลิกทั้งหมด
                </button>
            </div>
        </form>
    </div>

    {{-- ===== MOPHAlert API Card ===== --}}
    <div class="card overflow-hidden" style="margin-bottom:20px;">

        {{-- Card header --}}
        <div style="background:var(--z-900);padding:16px 20px;display:flex;align-items:center;gap:12px;">
            <div style="width:40px;height:40px;background:rgba(255,255,255,0.1);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="ph-bold ph-broadcast" style="font-size:20px;color:#fff;"></i>
            </div>
            <div style="flex:1;">
                <div style="font-weight:700;color:#fff;font-size:14px;">MOPHAlert API — Default System Key</div>
                <div style="font-size:11px;color:rgba(255,255,255,0.5);margin-top:1px;">ทุกการแจ้งเตือนจะ Broadcast ผ่าน Key นี้ไปยัง MOPHAlert / LINE OA</div>
            </div>
            {{-- Status indicator --}}
            @php
                $hasKeys = !empty($settings['mophalert_client_key']) && !empty($settings['mophalert_secret_key']);
            @endphp
            <div style="display:flex;align-items:center;gap:6px;background:rgba(255,255,255,0.08);padding:5px 12px;border-radius:20px;border:1px solid rgba(255,255,255,0.15);flex-shrink:0;">
                <span style="width:6px;height:6px;border-radius:50%;background:{{ $hasKeys ? 'var(--dot-success)' : 'var(--dot-cancel)' }};display:inline-block;flex-shrink:0;"></span>
                <span style="font-size:11px;font-weight:600;color:{{ $hasKeys ? '#fff' : 'rgba(255,255,255,0.5)' }};">
                    {{ $hasKeys ? 'KEY ตั้งค่าแล้ว' : 'ยังไม่มี KEY' }}
                </span>
            </div>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" id="mophForm" style="padding:24px;">
            @csrf @method('PUT')

            {{-- Endpoint --}}
            <div style="margin-bottom:16px;">
                <label class="fi-label"><i class="ph ph-link-simple"></i> Endpoint URL</label>
                <input type="text" name="mophalert_endpoint"
                       value="{{ $settings['mophalert_endpoint'] ?? 'https://morpromt2f.moph.go.th/api/notify/send?messages=yes' }}"
                       class="fi-input" style="font-family:monospace;font-size:12px;">
            </div>

            {{-- Client Key + Secret Key --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
                <div>
                    <label class="fi-label">
                        <i class="ph ph-key"></i> Client Key
                        <span style="font-size:10px;font-weight:400;color:var(--z-400);">(Header: client-key)</span>
                    </label>
                    <div style="position:relative;">
                        <input type="password" name="mophalert_client_key" id="clientKey"
                               value="{{ $settings['mophalert_client_key'] ?? '' }}"
                               placeholder="5f9f001dbabc..."
                               class="fi-input" style="padding-right:40px;font-family:monospace;font-size:12px;">
                        <button type="button" onclick="togglePwd('clientKey',this)" class="pwd-eye">
                            <i class="ph ph-eye"></i>
                        </button>
                    </div>
                    @if(!empty($settings['mophalert_client_key']))
                    <p class="fi-hint" style="color:var(--dot-success);">
                        <i class="ph ph-check-circle" style="font-size:12px;"></i>
                        ตั้งค่าแล้ว: {{ substr($settings['mophalert_client_key'], 0, 8) }}...
                    </p>
                    @endif
                </div>
                <div>
                    <label class="fi-label">
                        <i class="ph ph-key-return"></i> Secret Key
                        <span style="font-size:10px;font-weight:400;color:var(--z-400);">(Header: secret-key)</span>
                    </label>
                    <div style="position:relative;">
                        <input type="password" name="mophalert_secret_key" id="secretKey"
                               value="{{ $settings['mophalert_secret_key'] ?? '' }}"
                               placeholder="YLNQE2A65P..."
                               class="fi-input" style="padding-right:40px;font-family:monospace;font-size:12px;">
                        <button type="button" onclick="togglePwd('secretKey',this)" class="pwd-eye">
                            <i class="ph ph-eye"></i>
                        </button>
                    </div>
                    @if(!empty($settings['mophalert_secret_key']))
                    <p class="fi-hint" style="color:var(--dot-success);">
                        <i class="ph ph-check-circle" style="font-size:12px;"></i>
                        ตั้งค่าแล้ว: {{ substr($settings['mophalert_secret_key'], 0, 6) }}...
                    </p>
                    @endif
                </div>
            </div>

            {{-- API Info box --}}
            <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:12px 14px;margin-bottom:16px;display:flex;gap:10px;align-items:flex-start;">
                <i class="ph ph-info" style="font-size:18px;color:var(--z-500);flex-shrink:0;margin-top:1px;"></i>
                <div style="font-size:12px;color:var(--z-600);">
                    <div style="font-weight:600;margin-bottom:4px;color:var(--z-800);">วิธีการทำงาน</div>
                    <div>ระบบจะ <strong>Broadcast</strong> ทุกการแจ้งเตือนไปยัง MOPHAlert โดยใช้ Key ชุดนี้เป็น Default</div>
                    <div style="margin-top:4px;font-family:monospace;font-size:11px;background:var(--z-100);padding:4px 8px;border-radius:6px;color:var(--z-700);">
                        POST [endpoint] | client-key | secret-key | {"messages":[{"type":"flex",...}]}
                    </div>
                </div>
            </div>

            {{-- Polling Interval + Notify Since --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
                <div>
                    <label class="fi-label"><i class="ph ph-timer"></i> Polling Interval (วินาที)</label>
                    <input type="number" name="polling_interval"
                           value="{{ $settings['polling_interval'] ?? 60 }}"
                           min="10" max="3600"
                           class="fi-input">
                    <p class="fi-hint">Daemon จะ poll ฐานข้อมูลโรงพยาบาลทุก N วินาที</p>
                </div>
                <div>
                    <label class="fi-label">
                        <i class="ph ph-calendar-check"></i> แจ้งเตือนตั้งแต่วันที่
                        <span style="font-size:10px;font-weight:500;color:var(--z-500);">⚠ สำคัญ</span>
                    </label>
                    <input type="datetime-local" name="notify_since"
                           value="{{ isset($settings['notify_since']) ? \Carbon\Carbon::parse($settings['notify_since'])->format('Y-m-d\TH:i') : '' }}"
                           class="fi-input">
                    <p class="fi-hint">
                        <i class="ph ph-warning" style="font-size:12px;"></i>
                        ORDER ก่อนวันนี้จะถูก Snapshot เงียบ ไม่ส่ง Flex
                    </p>
                </div>
            </div>

            {{-- notify_since info box --}}
            <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:12px 14px;margin-bottom:20px;display:flex;gap:10px;align-items:flex-start;">
                <i class="ph ph-warning-octagon" style="font-size:18px;color:var(--z-500);flex-shrink:0;margin-top:1px;"></i>
                <div style="font-size:12px;color:var(--z-600);">
                    <div style="font-weight:700;margin-bottom:4px;color:var(--z-800);">ป้องกัน Notification Flood เมื่อ Daemon เริ่มใหม่</div>
                    <div>เมื่อ Daemon รีสตาร์ทหรือเริ่มใหม่ ระบบจะพบ ORDER เก่าที่ไม่มี Snapshot แล้วส่งแจ้งเตือนทีเดียวหลายร้อยรายการ
                    การตั้งค่า "แจ้งเตือนตั้งแต่วันที่" จะให้ระบบ Snapshot ORDER เก่าเงียบๆ โดยไม่ส่ง Flex Message</div>
                    <div style="margin-top:6px;font-weight:600;color:var(--z-700);">
                        แนะนำ: ตั้งเป็นวันที่เริ่มใช้งานระบบจริง เช่น
                        <code style="background:var(--z-100);padding:1px 6px;border-radius:4px;font-family:monospace;color:var(--z-800);">{{ now()->format('Y-m-d') }} 00:00</code>
                    </div>
                </div>
            </div>

            {{-- Action buttons --}}
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="button" onclick="testMophAlert()" class="btn-primary">
                    <i class="ph ph-paper-plane-tilt" style="font-size:15px;"></i>
                    ส่ง Test Flex
                </button>
                <button type="button" onclick="testFlexOnly()" class="btn-primary">
                    <i class="ph ph-squares-four" style="font-size:15px;"></i>
                    ทดสอบ Flex เดี่ยว
                </button>
                <button type="button" onclick="testTextOnly()" class="btn-outline">
                    <i class="ph ph-chat-text" style="font-size:15px;"></i>
                    ส่ง Text ทดสอบ
                </button>
                <button type="submit" class="btn-primary" style="margin-left:auto;">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> บันทึกการตั้งค่า
                </button>
            </div>

            {{-- Button legend --}}
            <div style="margin-top:10px;display:flex;gap:12px;flex-wrap:wrap;font-size:11px;color:var(--z-400);">
                <span style="display:flex;align-items:center;gap:5px;">
                    <span style="background:var(--z-900);width:8px;height:8px;border-radius:2px;display:inline-block;flex-shrink:0;"></span>
                    ส่ง Test Flex — ส่งผ่าน FlexMessageBuilder (asJson)
                </span>
                <span style="display:flex;align-items:center;gap:5px;">
                    <span style="background:var(--z-600);width:8px;height:8px;border-radius:2px;display:inline-block;flex-shrink:0;"></span>
                    Flex เดี่ยว — raw asJson เพื่อ diagnose
                </span>
                <span style="display:flex;align-items:center;gap:5px;">
                    <span style="background:var(--z-300);width:8px;height:8px;border-radius:2px;display:inline-block;flex-shrink:0;"></span>
                    Text Only — ยืนยัน API key / connectivity
                </span>
            </div>
        </form>

        <div id="mophTestResult" style="margin:0 24px 16px;display:none;"></div>
        <div id="flexTestResult" style="margin:0 24px 16px;display:none;"></div>
        <div id="textTestResult" style="margin:0 24px 24px;display:none;"></div>

        {{-- Troubleshooting accordion --}}
        <div style="margin:0 24px 24px;">
            <details style="border:1px solid var(--z-200);border-radius:12px;overflow:hidden;">
                <summary style="background:var(--z-50);padding:14px 18px;cursor:pointer;font-size:13px;font-weight:600;color:var(--z-700);display:flex;align-items:center;gap:8px;list-style:none;">
                    <i class="ph ph-warning-octagon" style="font-size:18px;color:var(--z-500);"></i>
                    API ตอบ 200 แต่ไม่มีแจ้งเตือนใน LINE — แนวทางแก้ไข
                    <i class="ph ph-caret-down" style="font-size:14px;margin-left:auto;color:var(--z-400);"></i>
                </summary>
                <div style="padding:18px 20px;background:#fff;font-size:13px;color:var(--z-700);">

                    <p style="font-weight:600;color:var(--z-800);margin:0 0 8px;display:flex;align-items:center;gap:6px;">
                        <i class="ph ph-info" style="font-size:16px;color:var(--z-500);"></i>
                        เมื่อ API ตอบ {"status":200,"message":"Succesfully"} แต่ LINE ไม่มีข้อความ หมายถึง:
                    </p>
                    <p style="margin:0 0 14px;color:var(--z-500);">
                        MOPHAlert <strong>รับข้อความแล้ว</strong> แต่ LINE ไม่ได้รับ — สาเหตุส่วนใหญ่อยู่ที่การตั้งค่า LINE OA ฝั่ง MOPHAlert
                    </p>

                    <div style="display:flex;flex-direction:column;gap:10px;">

                        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:14px 16px;">
                            <div style="font-weight:700;color:var(--z-900);margin-bottom:6px;display:flex;align-items:center;gap:8px;">
                                <span class="step-num">1</span>
                                ตรวจสอบ Client Key / Secret Key ให้ถูกต้อง
                            </div>
                            <p style="margin:0;color:var(--z-500);font-size:12px;">
                                ไปที่ <strong>portal.moph.go.th</strong> หรือ MOPHAlert Dashboard ของโรงพยาบาล
                                แล้วคัดลอก Client Key และ Secret Key ที่ถูกต้องมาใส่ในฟอร์มด้านบน
                                จากนั้นกด <strong>"บันทึกการตั้งค่า"</strong> ก่อนทดสอบ
                            </p>
                        </div>

                        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:14px 16px;">
                            <div style="font-weight:700;color:var(--z-900);margin-bottom:6px;display:flex;align-items:center;gap:8px;">
                                <span class="step-num">2</span>
                                ทดสอบตามลำดับ: Text → Flex เดี่ยว → Flex (Test)
                            </div>
                            <p style="margin:0;color:var(--z-500);font-size:12px;">
                                <strong>ขั้นที่ 1:</strong> กดปุ่ม <strong>"ส่ง Text ทดสอบ"</strong> — ถ้าไม่ขึ้น แสดงว่าปัญหาที่ keys<br>
                                <strong>ขั้นที่ 2:</strong> ถ้า Text ขึ้นแล้ว กดปุ่ม <strong>"ทดสอบ Flex เดี่ยว"</strong> — ส่ง Flex แบบ asJson<br>
                                <strong>ขั้นที่ 3:</strong> ถ้า Flex เดี่ยวขึ้น ระบบแจ้งเตือน ORDER จะทำงานปกติ ✅
                            </p>
                        </div>

                        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:14px 16px;">
                            <div style="font-weight:700;color:var(--z-900);margin-bottom:6px;display:flex;align-items:center;gap:8px;">
                                <span class="step-num">3</span>
                                ตรวจสอบว่ามีสมาชิกใน LINE OA หรือไม่
                            </div>
                            <p style="margin:0;color:var(--z-500);font-size:12px;">
                                ถ้า LINE Official Account ของโรงพยาบาลยังไม่มีผู้ติดตาม (Followers) การ Broadcast จะไม่มีใครรับ
                                ให้ Add Friend LINE OA ของโรงพยาบาลก่อน
                            </p>
                        </div>

                        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:14px 16px;">
                            <div style="font-weight:700;color:var(--z-900);margin-bottom:6px;display:flex;align-items:center;gap:8px;">
                                <span class="step-num">4</span>
                                ตรวจสอบ LINE OA Mode
                            </div>
                            <p style="margin:0;color:var(--z-500);font-size:12px;">
                                ใน LINE Official Account Manager ให้ตรวจสอบว่า <strong>Response mode = Bot</strong>
                                (ไม่ใช่ Chat mode) เพราะ Bot mode เท่านั้นที่รองรับ API Broadcast
                            </p>
                        </div>

                        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:14px 16px;">
                            <div style="font-weight:700;color:var(--z-900);margin-bottom:6px;display:flex;align-items:center;gap:8px;">
                                <span class="step-num">5</span>
                                ข้อความอาจมีใน Chat แต่ไม่ Push Notification
                            </div>
                            <p style="margin:0;color:var(--z-500);font-size:12px;">
                                เปิด LINE แล้วเช็ค Chat ใน LINE OA โดยตรง อย่าดูเฉพาะ Push Notification
                                บางอุปกรณ์ปิด Push Notification สำหรับ LINE OA ไว้
                            </p>
                        </div>
                    </div>

                    <div style="margin-top:14px;background:var(--z-50);border:1px solid var(--z-200);border-radius:8px;padding:10px 14px;font-size:12px;color:var(--z-600);display:flex;align-items:flex-start;gap:6px;">
                        <i class="ph ph-lightbulb" style="font-size:14px;flex-shrink:0;margin-top:1px;"></i>
                        <span><strong>Tip:</strong> กดปุ่ม "ส่ง Text ทดสอบ" แล้วดูที่ payload ที่แสดง — ตรวจสอบว่า endpoint และ client_key ตรงกับที่ MOPHAlert กำหนดให้หรือไม่</span>
                    </div>
                </div>
            </details>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
/* ---------- Status filter checkboxes ---------- */
function selectAllStatuses(checkAll) {
    document.querySelectorAll('#statusForm input[name="notification_statuses[]"]').forEach(cb => {
        cb.checked = checkAll;
        cb.closest('.status-card').classList.toggle('checked', checkAll);
    });
    updateStatusCount();
}

function updateStatusCount() {
    const total = document.querySelectorAll('#statusForm input[name="notification_statuses[]"]:checked').length;
    const badge = document.querySelector('#statusForm').closest('.card').querySelector('[style*="border-radius:20px"] span');
    if (badge) badge.textContent = `เปิด ${total}/3 สถานะ`;
}

/* ---------- Toggle password ---------- */
function togglePwd(fieldId, btn) {
    const el  = document.getElementById(fieldId);
    const ico = btn.querySelector('i');
    el.type = el.type === 'password' ? 'text' : 'password';
    ico.className = el.type === 'password' ? 'ph ph-eye' : 'ph ph-eye-slash';
}

/* ---------- Show result ---------- */
function showResult(id, state, msg) {
    const el  = document.getElementById(id);
    const ico = { loading: 'ph-spinner', success: 'ph-check-circle', error: 'ph-warning-circle' };
    el.className  = 'result-box result-' + state;
    el.style.display = 'flex';
    el.innerHTML  = `<i class="ph ${ico[state]}" style="font-size:20px;flex-shrink:0;"></i><span>${msg}</span>`;
}

/* ---------- Test DB ---------- */
function testDbConnection() {
    const form = document.getElementById('dbForm');
    const data = new FormData(form);
    data.delete('_method');
    showResult('dbTestResult', 'loading', 'กำลังทดสอบการเชื่อมต่อฐานข้อมูล...');
    fetch('{{ route("settings.test") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
        body: data,
    })
    .then(r => r.json())
    .then(res => showResult('dbTestResult', res.success ? 'success' : 'error', res.message))
    .catch(() => showResult('dbTestResult', 'error', 'เกิดข้อผิดพลาดในการส่งคำขอ'));
}

/* ---------- Test MOPHAlert (Flex via FlexMessageBuilder) ---------- */
function testMophAlert() {
    const form = document.getElementById('mophForm');
    const data = new FormData(form);
    data.delete('_method');
    showResult('mophTestResult', 'loading', 'กำลังส่ง Test Flex Message ไปยัง MOPHAlert...');
    fetch('{{ route("settings.test-moph") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
        body: data,
    })
    .then(r => r.json())
    .then(res => {
        const detail = res.api_body
            ? `<br><small style="font-family:monospace;color:var(--z-400);">API: ${res.api_body} | ${res.sent_at||''}</small>` : '';
        showResult('mophTestResult', res.success ? 'success' : 'error', res.message + detail);
    })
    .catch(() => showResult('mophTestResult', 'error', 'เกิดข้อผิดพลาดในการส่งคำขอ'));
}

/* ---------- Test FLEX ONLY (raw asJson, no text prefix) ---------- */
function testFlexOnly() {
    const form = document.getElementById('mophForm');
    const data = new FormData(form);
    data.delete('_method');
    showResult('flexTestResult', 'loading', 'กำลังส่ง Flex เดี่ยว (asJson) ไปยัง MOPHAlert...');
    fetch('{{ route("settings.test-flex") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
        body: data,
    })
    .then(r => r.json())
    .then(res => {
        const payloadHtml = res.payload
            ? `<div style="margin-top:8px;background:#061540;border-radius:8px;padding:10px 12px;overflow-x:auto;">
                 <p style="margin:0 0 4px;font-size:10px;color:#71717a;font-weight:600;letter-spacing:.06em;">FLEX PAYLOAD (JSON body — ตัดมาแค่บางส่วน)</p>
                 <pre style="margin:0;font-size:10px;color:#fbbf24;white-space:pre-wrap;">${res.payload.substring(0, 1200)}${res.payload.length > 1200 ? '\n...(truncated)' : ''}</pre>
               </div>` : '';
        const apiHtml = `<div style="margin-top:6px;font-size:12px;color:inherit;">API Status: <strong>${res.api_status}</strong> | Response: <code style="font-size:11px;">${res.api_body||''}</code></div>`;
        const el = document.getElementById('flexTestResult');
        el.className = 'result-box result-' + (res.success ? 'success' : 'error');
        el.style.display = 'flex';
        el.innerHTML = `<div style="width:100%;">
            <div style="display:flex;align-items:center;gap:8px;">
                <i class="ph ph-${res.success ? 'check-circle' : 'warning-circle'}" style="font-size:20px;flex-shrink:0;"></i>
                <span>${res.message}</span>
            </div>
            ${apiHtml}
            ${payloadHtml}
        </div>`;
    })
    .catch(e => showResult('flexTestResult', 'error', 'เกิดข้อผิดพลาด: ' + e.message));
}

/* ---------- Test TEXT ONLY ---------- */
function testTextOnly() {
    const form = document.getElementById('mophForm');
    const data = new FormData(form);
    data.delete('_method');
    showResult('textTestResult', 'loading', 'กำลังส่ง Text-Only ไปยัง MOPHAlert...');
    fetch('{{ route("settings.test-text") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
        body: data,
    })
    .then(r => r.json())
    .then(res => {
        const payloadHtml = res.payload
            ? `<div style="margin-top:8px;background:#061540;border-radius:8px;padding:10px 12px;overflow-x:auto;">
                 <p style="margin:0 0 4px;font-size:10px;color:#71717a;font-weight:600;letter-spacing:.06em;">PAYLOAD ที่ส่งจริง</p>
                 <pre style="margin:0;font-size:11px;color:#86efac;white-space:pre-wrap;">${res.payload}</pre>
               </div>` : '';
        const apiHtml = `<div style="margin-top:6px;font-size:12px;color:inherit;">API Status: <strong>${res.api_status}</strong> | Response: <code style="font-size:11px;">${res.api_body||''}</code></div>`;
        const el = document.getElementById('textTestResult');
        el.className = 'result-box result-' + (res.success ? 'success' : 'error');
        el.style.display = 'flex';
        el.innerHTML = `<div style="width:100%;">
            <div style="display:flex;align-items:center;gap:8px;">
                <i class="ph ph-${res.success ? 'check-circle' : 'warning-circle'}" style="font-size:20px;flex-shrink:0;"></i>
                <span>${res.message}</span>
            </div>
            ${apiHtml}
            ${payloadHtml}
        </div>`;
    })
    .catch(e => showResult('textTestResult', 'error', 'เกิดข้อผิดพลาด: ' + e.message));
}
</script>
@endpush
