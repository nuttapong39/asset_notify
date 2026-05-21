@extends('layouts.app')

@section('title', 'ประชาสัมพันธ์')
@section('page-title', 'ประชาสัมพันธ์ข่าวสารพัสดุ')
@section('page-subtitle', 'ส่ง Flex Message แจ้งข่าวสารผ่าน MOPHAlert / LINE OA')

@push('styles')
<style>
.icon-btn {
    width: 50px; height: 50px;
    border-radius: 9px;
    border: 1.5px solid var(--z-200);
    background: var(--z-50);
    font-size: 21px; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: all .12s;
    line-height: 1;
}
.icon-btn:hover  { border-color: var(--z-400); background: var(--z-100); transform: scale(1.06); }
.icon-btn.active { border-color: var(--z-900); background: var(--z-100); box-shadow: 0 0 0 2px rgba(10,36,89,.12); }
@keyframes spin  { to { transform: rotate(360deg); } }
</style>
@endpush

@section('content')
<div style="max-width:720px;margin:0 auto;">

    {{-- Header Banner --}}
    <div style="background:var(--z-900);border-radius:12px;padding:24px 28px;margin-bottom:18px;display:flex;align-items:center;gap:16px;">
        <div style="width:50px;height:50px;background:rgba(255,255,255,.1);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="ph-bold ph-megaphone" style="font-size:26px;color:#fff;"></i>
        </div>
        <div>
            <h2 style="font-size:17px;font-weight:700;color:#fff;margin:0 0 3px;">ประชาสัมพันธ์ข่าวสาร</h2>
            <p style="font-size:12px;color:rgba(255,255,255,.55);margin:0;">ส่งข้อความแจ้งเตือนไปยังสมาชิกทุกคนใน LINE OA ของโรงพยาบาล</p>
        </div>
    </div>

    {{-- Form Card --}}
    <div class="card" style="padding:24px 28px;">

        {{-- Icon Selector --}}
        <div style="margin-bottom:20px;">
            <label class="fi-label">
                <i class="ph ph-smiley"></i> เลือกไอคอน
            </label>
            <div id="icon-grid" style="display:flex;flex-wrap:wrap;gap:6px;">
                @php
                $icons = [
                    ['emoji'=>'📦','label'=>'พัสดุ'],
                    ['emoji'=>'🏥','label'=>'โรงพยาบาล'],
                    ['emoji'=>'💊','label'=>'ยา/เวชภัณฑ์'],
                    ['emoji'=>'🖥️','label'=>'คอมพิวเตอร์'],
                    ['emoji'=>'🔧','label'=>'ซ่อมบำรุง'],
                    ['emoji'=>'📋','label'=>'เอกสาร'],
                    ['emoji'=>'📢','label'=>'ประกาศ'],
                    ['emoji'=>'⚠️','label'=>'แจ้งเตือน'],
                    ['emoji'=>'🔔','label'=>'แจ้งเตือน'],
                    ['emoji'=>'📊','label'=>'รายงาน'],
                    ['emoji'=>'🏨','label'=>'อาคาร'],
                    ['emoji'=>'💡','label'=>'ข้อแนะนำ'],
                    ['emoji'=>'🛒','label'=>'จัดซื้อ'],
                    ['emoji'=>'✅','label'=>'สำเร็จ'],
                    ['emoji'=>'🗂️','label'=>'แฟ้มงาน'],
                    ['emoji'=>'🚑','label'=>'รถพยาบาล'],
                ];
                @endphp
                @foreach($icons as $ic)
                <button type="button" class="icon-btn {{ $ic['emoji']==='📢' ? 'active' : '' }}"
                        data-icon="{{ $ic['emoji'] }}" onclick="selectIcon(this)"
                        title="{{ $ic['label'] }}">{{ $ic['emoji'] }}</button>
                @endforeach
            </div>
            <input type="hidden" id="selected-icon" value="📢">
            <p style="font-size:11px;color:var(--z-400);margin-top:7px;">
                ไอคอนที่เลือก: <span id="icon-preview" style="font-size:17px;vertical-align:middle;">📢</span>
            </p>
        </div>

        {{-- Category --}}
        <div style="margin-bottom:16px;">
            <label class="fi-label" for="category">
                <i class="ph ph-tag"></i> หมวดหมู่
            </label>
            <select id="category" name="category" class="fi-input" style="cursor:pointer;">
                <option value="ข่าวประชาสัมพันธ์">📢 ข่าวประชาสัมพันธ์</option>
                <option value="แจ้งเตือนพัสดุ">📦 แจ้งเตือนพัสดุ</option>
                <option value="ประกาศจัดซื้อจัดจ้าง">🛒 ประกาศจัดซื้อจัดจ้าง</option>
                <option value="แจ้งรับพัสดุ">✅ แจ้งรับพัสดุ</option>
                <option value="ข้อมูลคลังพัสดุ">📊 ข้อมูลคลังพัสดุ</option>
                <option value="แจ้งซ่อมบำรุง">🔧 แจ้งซ่อมบำรุง</option>
                <option value="ประกาศทั่วไป">🔔 ประกาศทั่วไป</option>
            </select>
        </div>

        {{-- Message --}}
        <div style="margin-bottom:20px;">
            <label class="fi-label" for="message">
                <i class="ph ph-chat-text"></i>
                ข้อความประชาสัมพันธ์ <span style="color:#ef4444;">*</span>
            </label>
            <textarea id="message" name="message" rows="5"
                      placeholder="พิมพ์ข้อความที่ต้องการประชาสัมพันธ์..."
                      maxlength="1000"
                      class="fi-input" style="resize:vertical;line-height:1.7;"
                      oninput="updateCharCount(this)"></textarea>
            <div style="display:flex;justify-content:space-between;margin-top:4px;">
                <p class="fi-hint">รองรับข้อความภาษาไทยและอักขระพิเศษ</p>
                <p id="char-count" style="font-size:11px;color:var(--z-400);margin:0;">0 / 1000</p>
            </div>
        </div>

        {{-- Preview --}}
        <div style="background:var(--z-50);border:1px solid var(--z-200);border-radius:10px;padding:12px 16px;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
            <i class="ph ph-eye" style="font-size:16px;color:var(--z-400);flex-shrink:0;"></i>
            <div style="font-size:12px;color:var(--z-600);">
                ตัวอย่าง: <strong id="preview-icon">📢</strong>
                <strong id="preview-category">ข่าวประชาสัมพันธ์</strong>
                — {{ \App\Models\Setting::get('hospital_name', 'โรงพยาบาล') }}
            </div>
        </div>

        {{-- Buttons --}}
        <div style="display:flex;gap:10px;">
            <button type="button" id="send-btn" onclick="sendBroadcast()"
                    class="btn-primary" style="flex:1;justify-content:center;padding:12px 20px;font-size:14px;">
                <i class="ph-bold ph-paper-plane-tilt" style="font-size:17px;"></i>
                ส่งข่าวประชาสัมพันธ์
            </button>
            <button type="button" onclick="resetForm()" class="btn-outline" style="padding:12px 16px;" title="ล้างฟอร์ม">
                <i class="ph ph-arrow-counter-clockwise" style="font-size:16px;"></i>
            </button>
        </div>
    </div>

    <p style="text-align:center;padding:14px;font-size:11px;color:var(--z-400);margin:0;">
        <i class="ph ph-shield-check" style="font-size:13px;vertical-align:middle;"></i>
        ข้อความจะถูกส่งไปยังสมาชิกทุกคนในช่อง MOPHAlert / LINE OA ทันที
    </p>
</div>
@endsection

@push('scripts')
<script>
function selectIcon(btn) {
    document.querySelectorAll('.icon-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const icon = btn.dataset.icon;
    document.getElementById('selected-icon').value = icon;
    document.getElementById('icon-preview').textContent = icon;
    document.getElementById('preview-icon').textContent = icon + ' ';
}

function updateCharCount(el) {
    document.getElementById('char-count').textContent = el.value.length + ' / 1000';
}

document.getElementById('category').addEventListener('change', function() {
    document.getElementById('preview-category').textContent = this.value;
});

function resetForm() {
    document.getElementById('message').value = '';
    document.getElementById('char-count').textContent = '0 / 1000';
}

function sendBroadcast() {
    const message  = document.getElementById('message').value.trim();
    const icon     = document.getElementById('selected-icon').value;
    const category = document.getElementById('category').value;

    if (!message) {
        Swal.fire({ icon:'warning', title:'กรุณากรอกข้อความ', text:'โปรดพิมพ์ข้อความก่อนส่ง', confirmButtonColor:'#18181b' });
        return;
    }

    Swal.fire({
        title: 'ยืนยันการส่ง',
        html: `<div style="font-size:13px;text-align:left;">
                 <p style="margin:0 0 4px;">หมวด: <strong>${category}</strong></p>
                 <p style="color:#71717a;margin:0;">"${message.substring(0,80)}${message.length>80?'...':''}"</p>
               </div>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0a2459',
        cancelButtonColor: '#7aaae6',
        confirmButtonText: `${icon} ส่งเลย!`,
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true,
    }).then(result => {
        if (!result.isConfirmed) return;

        const btn = document.getElementById('send-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="ph ph-circle-notch" style="font-size:17px;animation:spin .8s linear infinite;"></i> กำลังส่ง...';

        fetch('{{ route('broadcast.send') }}', {
            method: 'POST',
            headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ message, icon, category }),
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'ส่งสำเร็จ!',
                    html: `<div style="text-align:left;font-size:13px;">
                             <p style="margin:0 0 8px;">${data.message}</p>
                             <div style="background:#fafafa;border:1px solid #e4e4e7;border-radius:8px;padding:10px 12px;">
                               <p style="margin:0 0 3px;font-size:10px;color:#71717a;font-weight:700;letter-spacing:.06em;">API RESPONSE</p>
                               <code style="font-size:11px;color:#18181b;">${data.api_body ?? ''}</code>
                               <p style="margin:4px 0 0;font-size:10px;color:#a1a1aa;">ส่งเมื่อ: ${data.sent_at ?? ''}</p>
                             </div>
                           </div>`,
                    confirmButtonColor: '#18181b',
                    timer: 5000, timerProgressBar: true,
                });
                resetForm();
            } else {
                Swal.fire({
                    icon: 'error', title: 'ส่งไม่สำเร็จ',
                    html: `<div style="text-align:left;font-size:13px;">
                             <p style="margin:0 0 6px;">${data.message}</p>
                             ${data.api_body ? `<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:8px 12px;margin-top:6px;">
                               <code style="font-size:11px;color:#991b1b;">${data.api_body}</code></div>` : ''}
                           </div>`,
                    confirmButtonColor: '#18181b',
                });
            }
        })
        .catch(err => {
            Swal.fire({ icon:'error', title:'เกิดข้อผิดพลาด',
                html:`<p>ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้</p><p style="font-size:11px;color:#a1a1aa;">${err.message||''}</p>`,
                confirmButtonColor:'#18181b' });
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph-bold ph-paper-plane-tilt" style="font-size:17px;"></i> ส่งข่าวประชาสัมพันธ์';
        });
    });
}
</script>
@endpush
