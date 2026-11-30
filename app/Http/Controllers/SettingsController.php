<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Models\Setting;
use App\Services\FlexMessageBuilder;
use App\Services\MophAlertService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        if (!session('settings_unlocked')) {
            return view('settings.unlock');
        }

        $settings = Setting::allAsArray();
        return view('settings.index', compact('settings'));
    }

    public function unlock(Request $request)
    {
        // รหัสผ่านอยู่ใน .env (SETTINGS_PASSWORD) เท่านั้น ถ้ายังไม่ได้ตั้งค่า จะปลดล็อกไม่ได้
        $expected = (string) config('services.settings.password');
        if ($expected !== '' && hash_equals($expected, (string) $request->input('password'))) {
            session(['settings_unlocked' => true]);
            return redirect()->route('settings.index');
        }
        return back()->with('error', 'รหัสผ่านไม่ถูกต้อง');
    }

    public function lock(Request $request)
    {
        session()->forget('settings_unlocked');
        return redirect()->route('settings.index');
    }

    public function update(Request $request)
    {
        if (!session('settings_unlocked')) {
            return redirect()->route('settings.index');
        }

        $fields = [
            'hospital_db_host', 'hospital_db_port', 'hospital_db_database',
            'hospital_db_username', 'hospital_db_password',
            'hospital_db_table', 'hospital_db_detail_table',
            'hospital_name', 'hospital_logo_url',
            'mophalert_endpoint', 'mophalert_client_key', 'mophalert_secret_key',
            'polling_interval', 'notify_since',
        ];

        foreach ($fields as $field) {
            // ไม่บันทึก empty string ลงทับค่าเดิมสำหรับ key fields ที่สำคัญ
            $value = $request->input($field);
            if ($request->has($field)) {
                // อนุญาตให้บันทึก empty เฉพาะ field ที่ไม่ใช่ key หลัก
                $criticalFields = ['hospital_db_table', 'hospital_db_host', 'hospital_db_database'];
                if (in_array($field, $criticalFields) && $value === '') {
                    continue; // ข้ามไปถ้า field สำคัญถูก submit ว่าง
                }
                Setting::set($field, $value);
            }
        }

        // ─── notification_statuses (checkbox group) ────────────────────
        // ใช้ hidden flag เพื่อให้รู้ว่า form นี้มีการส่ง field นี้มา (กันกรณี form อื่น submit)
        // ถ้าไม่ติ๊กเลย $request->input('notification_statuses') จะเป็น null/[]
        // — ต้องบันทึกเป็น empty string เพื่อให้ "ไม่ส่งสถานะใดเลย" ทำงานได้
        if ($request->has('notification_statuses_submitted')) {
            $statuses = (array) $request->input('notification_statuses', []);
            // sanitize: เก็บเฉพาะ ORDER / SUCCESS / CANCEL ป้องกัน injection
            $allowed = array_values(array_intersect($statuses, ['ORDER', 'SUCCESS', 'CANCEL']));
            Setting::setArray('notification_statuses', $allowed);
        }

        return back()->with('success', 'บันทึกการตั้งค่าเรียบร้อยแล้ว');
    }

    /**
     * ทดสอบการเชื่อมต่อ Database โรงพยาบาล
     */
    public function testConnection(Request $request)
    {
        $config = [
            'driver'    => 'mysql',
            'host'      => $request->input('hospital_db_host', '127.0.0.1'),
            'port'      => $request->input('hospital_db_port', '3306'),
            'database'  => $request->input('hospital_db_database', 'hosoffice'),
            'username'  => $request->input('hospital_db_username', 'root'),
            'password'  => $request->input('hospital_db_password', ''),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
            'strict'    => false,
        ];

        try {
            config(['database.connections.hospital_test' => $config]);
            DB::purge('hospital_test');

            $table       = $request->input('hospital_db_table', 'sup_order');
            $detailTable = $request->input('hospital_db_detail_table', $table . '_detail');

            $orderCount  = DB::connection('hospital_test')->table($table)->count();
            $detailCount = DB::connection('hospital_test')->table($detailTable)->count();

            return response()->json([
                'success' => true,
                'message' => "เชื่อมต่อสำเร็จ! {$table}: {$orderCount} แถว | {$detailTable}: {$detailCount} แถว",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'เชื่อมต่อไม่สำเร็จ: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * ทดสอบ MOPHAlert API โดยส่ง Flex Message จริง
     */
    public function testMophAlert(Request $request)
    {
        // บันทึก keys จาก request ก่อน test (เฉพาะที่ไม่ว่าง)
        $keyFields = ['mophalert_client_key', 'mophalert_secret_key', 'mophalert_endpoint'];
        foreach ($keyFields as $field) {
            if ($request->filled($field)) {
                Setting::set($field, $request->input($field));
            }
        }

        // สร้าง Test Flex Message ด้วยข้อมูลจำลอง
        $flex    = new FlexMessageBuilder();
        $testId  = 'TEST-' . now()->format('Ymd-His');

        $testOrderData = [
            'order_id'          => $testId,
            'header_id'         => 0,
            'status'            => 'ORDER',
            'order_by_name'     => 'ทดสอบระบบ Asset Notify',
            'order_by_position' => 'ผู้ดูแลระบบ (Admin)',
            'order_from_depart' => 'กลุ่มงาน IT / ระบบสารสนเทศ',
            'order_date_time'   => now()->format('Y-m-d H:i:s'),
            'order_for'         => 'ทดสอบการส่ง Flex Message จากระบบ Asset Notify',
            'receive_hr_name'   => '',
        ];

        $testItems = [
            ['sup_name' => 'ครุภัณฑ์ทดสอบ รายการที่ 1',   'unit_name' => '1 ชิ้น'],
            ['sup_name' => 'วัสดุสำนักงาน (ทดสอบ)',        'unit_name' => '2 กล่อง'],
            ['sup_name' => 'อุปกรณ์คอมพิวเตอร์ (ทดสอบ)',  'unit_name' => '1 ชุด'],
        ];

        $bubbleJson = $flex->build('ORDER', $testOrderData, $testItems);
        $altText    = '⏳ [TEST] ทดสอบระบบ Asset Notify — ' . Setting::get('hospital_name', 'โรงพยาบาล');
        // Rich text เต็มรูปแบบ (MOPHAlert ส่งต่อให้ LINE ได้แค่ text)
        $textMsg    = $flex->getRichText('ORDER', $testOrderData, $testItems);

        $moph    = new MophAlertService();
        $success = $moph->sendFlex(
            altText: $altText,
            bubbleContents: $bubbleJson,
            textMessage: $textMsg,
            orderData: array_merge($testOrderData, ['status' => 'ORDER']),
            isResend: false,
            recipientName: 'Test from Settings'
        );

        // ดึง api_response จาก log ล่าสุด
        $log     = NotificationLog::where('order_id', $testId)->latest('sent_at')->first();
        $apiBody = $log?->api_response ?? '';

        return response()->json([
            'success'  => $success,
            'message'  => $success
                ? 'ส่ง Test Flex Message สำเร็จแล้ว! กรุณาตรวจสอบใน LINE OA'
                : 'ส่งไม่สำเร็จ — กรุณาตรวจสอบ Client Key / Secret Key และ Endpoint URL',
            'api_body' => $apiBody,
            'sent_at'  => now()->format('d/m/Y H:i:s'),
        ]);
    }

    /**
     * ทดสอบโดยส่ง TEXT เรียบง่าย (ไม่มี Flex) — ช่วยแยกปัญหา Format vs LINE OA
     */
    public function testTextOnly(Request $request)
    {
        // บันทึก keys จาก request ถ้ามีการส่งมา
        foreach (['mophalert_client_key', 'mophalert_secret_key', 'mophalert_endpoint'] as $f) {
            if ($request->filled($f)) Setting::set($f, $request->input($f));
        }

        $endpoint  = Setting::get('mophalert_endpoint', 'https://morpromt2f.moph.go.th/api/notify/send?messages=yes');
        $clientKey = Setting::get('mophalert_client_key', '');
        $secretKey = Setting::get('mophalert_secret_key', '');

        $payload = [
            'messages' => [
                ['type' => 'text', 'text' => '🔔 ทดสอบ Text-Only จากระบบ Asset Notify — ' . now()->format('d/m/Y H:i:s')],
            ],
        ];

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        Log::info('MOPHAlert TEXT-ONLY TEST payload', ['payload' => $payloadJson]);

        try {
            // ใช้ ->asJson() เพื่อให้ส่ง JSON body จริง
            $response = Http::withHeaders([
                'client-key' => $clientKey,
                'secret-key' => $secretKey,
            ])->asJson()->timeout(15)->post($endpoint, $payload);

            $body       = $response->body();
            $bodyData   = json_decode($body, true) ?? [];
            $bodyStatus = (int) ($bodyData['status'] ?? 0);
            $success    = $response->successful() && ($bodyStatus === 200);
            Log::info('MOPHAlert TEXT-ONLY TEST response', ['http' => $response->status(), 'body_status' => $bodyStatus, 'body' => $body]);

            return response()->json([
                'success'      => $success,
                'api_status'   => $response->status(),
                'body_status'  => $bodyStatus,
                'api_body'     => $body,
                'payload'      => $payloadJson,
                'message'      => $success
                    ? "✅ API ตอบ {$bodyStatus} ({$bodyData['message']}) — ตรวจสอบ LINE OA ว่ามีข้อความ \"ทดสอบ Text-Only\" หรือไม่"
                    : "❌ API ตอบ body_status={$bodyStatus} — " . ($bodyData['message'] ?? $body) . " (ตรวจสอบ Client Key / Secret Key)",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success'    => false,
                'api_status' => 0,
                'api_body'   => $e->getMessage(),
                'payload'    => $payloadJson,
                'message'    => 'Connection error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * ทดสอบโดยส่ง Flex Message เดี่ยว (ไม่มี text prefix) — ใช้ asJson() ให้ส่ง JSON body จริง
     */
    public function testFlexOnly(Request $request)
    {
        // บันทึก keys จาก request ถ้ามีการส่งมา
        foreach (['mophalert_client_key', 'mophalert_secret_key', 'mophalert_endpoint'] as $f) {
            if ($request->filled($f)) Setting::set($f, $request->input($f));
        }

        $endpoint  = Setting::get('mophalert_endpoint', 'https://morpromt2f.moph.go.th/api/notify/send?messages=yes');
        $clientKey = Setting::get('mophalert_client_key', '');
        $secretKey = Setting::get('mophalert_secret_key', '');
        $testId    = 'FLEX-TEST-' . now()->format('Ymd-His');

        $flex          = new \App\Services\FlexMessageBuilder();
        $testOrderData = [
            'order_id'          => $testId,
            'header_id'         => 0,
            'status'            => 'ORDER',
            'order_by_name'     => 'ทดสอบ Flex Message',
            'order_by_position' => 'ผู้ดูแลระบบ (Admin)',
            'order_from_depart' => 'กลุ่มงาน IT',
            'order_date_time'   => now()->format('Y-m-d H:i:s'),
            'order_for'         => 'ทดสอบ Flex-Only (ไม่มี text prefix)',
            'receive_hr_name'   => '',
        ];
        $testItems = [
            ['sup_name' => 'รายการทดสอบ Flex 1', 'unit_name' => '1 ชิ้น'],
            ['sup_name' => 'รายการทดสอบ Flex 2', 'unit_name' => '2 ชิ้น'],
        ];

        $bubbleJson = $flex->build('ORDER', $testOrderData, $testItems);
        $altText    = '⏳ [FLEX TEST] ทดสอบ Flex Message — ' . Setting::get('hospital_name', 'โรงพยาบาล');

        $payload = [
            'messages' => [
                [
                    'type'     => 'flex',
                    'altText'  => $altText,
                    'contents' => $bubbleJson,
                ],
            ],
        ];

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        Log::info('MOPHAlert FLEX-ONLY TEST payload', ['size' => strlen($payloadJson)]);

        try {
            // ใช้ ->asJson() เพื่อให้ส่ง JSON body จริง (ไม่ใช่ form-encoded)
            $response = Http::withHeaders([
                'client-key' => $clientKey,
                'secret-key' => $secretKey,
            ])->asJson()->timeout(15)->post($endpoint, $payload);

            $body       = $response->body();
            $bodyData   = json_decode($body, true) ?? [];
            $bodyStatus = (int) ($bodyData['status'] ?? 0);
            $success    = $response->successful() && ($bodyStatus === 200);
            Log::info('MOPHAlert FLEX-ONLY TEST response', ['http' => $response->status(), 'body_status' => $bodyStatus, 'body' => $body]);

            return response()->json([
                'success'     => $success,
                'api_status'  => $response->status(),
                'body_status' => $bodyStatus,
                'api_body'    => $body,
                'payload'     => $payloadJson,
                'message'     => $success
                    ? "✅ API ตอบ {$bodyStatus} ({$bodyData['message']}) — ตรวจสอบ LINE OA ว่ามีการ์ด Flex หรือไม่"
                    : "❌ API ตอบ body_status={$bodyStatus} — " . ($bodyData['message'] ?? $body) . " (ตรวจสอบ Client Key / Secret Key)",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success'    => false,
                'api_status' => 0,
                'api_body'   => $e->getMessage(),
                'payload'    => $payloadJson,
                'message'    => 'Connection error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * แสดง payload ที่จะส่งจริง (ไม่ส่งจริง) เพื่อ debug
     */
    public function testPayload(Request $request)
    {
        $endpoint  = Setting::get('mophalert_endpoint', 'https://morpromt2f.moph.go.th/api/notify/send?messages=yes');
        $clientKey = Setting::get('mophalert_client_key', '');

        return response()->json([
            'endpoint'   => $endpoint,
            'client_key' => $clientKey ? substr($clientKey, 0, 10) . '...' . substr($clientKey, -4) : '(ไม่ได้ตั้งค่า)',
            'has_secret' => !empty(Setting::get('mophalert_secret_key')),
        ]);
    }
}
