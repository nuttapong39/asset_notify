<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Models\Setting;
use App\Services\FlexMessageBuilder;
use App\Services\MophAlertService;
use Illuminate\Http\Request;

class BroadcastController extends Controller
{
    /** แสดงหน้า Broadcast */
    public function index()
    {
        return view('broadcast.index');
    }

    /** ส่ง Broadcast Flex Message */
    public function send(Request $request)
    {
        $request->validate([
            'message'  => 'required|string|max:1000',
            'icon'     => 'required|string|max:10',
            'category' => 'nullable|string|max:100',
        ]);

        $flex     = new FlexMessageBuilder();
        $moph     = new MophAlertService();
        $hospital = Setting::get('hospital_name', 'โรงพยาบาล');
        $icon     = $request->input('icon', '📢');
        $message  = $request->input('message');
        $category = $request->input('category', 'ข่าวประชาสัมพันธ์');

        $bubbleJson = $flex->buildBroadcast($icon, $message, $category);
        $altText    = "{$icon} [{$category}] — {$hospital}";
        $textMsg    = "{$icon} {$category}\n{$message}\n{$hospital}";

        $orderId = 'BROADCAST-' . now()->format('YmdHis');

        $success = $moph->sendFlex(
            altText: $altText,
            bubbleContents: $bubbleJson,
            textMessage: $textMsg,
            orderData: [
                'order_id'          => $orderId,
                'header_id'         => 0,
                'status'            => 'BROADCAST',
                'order_by_name'     => 'ผู้ดูแลระบบ',
                'order_by_position' => '',
                'order_from_depart' => '',
                'order_date_time'   => now()->format('Y-m-d H:i:s'),
                'order_for'         => $message,
                'receive_hr_name'   => '',
            ],
            isResend: false,
            recipientName: 'Broadcast PR'
        );

        // ดึง api_response ล่าสุดจาก notification_logs เพื่อแสดงผล
        $log        = NotificationLog::where('order_id', $orderId)->latest('sent_at')->first();
        $apiResp    = $log?->api_response ?? '';
        $apiDecoded = json_decode($apiResp, true);
        $apiStatus  = $apiDecoded['status'] ?? null;
        $apiMsg     = $apiDecoded['message'] ?? $apiResp;

        return response()->json([
            'success'    => $success,
            'message'    => $success
                ? "ส่งข่าวประชาสัมพันธ์เรียบร้อยแล้ว! (API: {$apiMsg})"
                : "ส่งไม่สำเร็จ — API ตอบกลับ: {$apiMsg} | กรุณาตรวจสอบ Client Key / Secret Key",
            'api_status' => $apiStatus,
            'api_body'   => $apiResp,
            'sent_at'    => now()->format('d/m/Y H:i:s'),
        ]);
    }
}
