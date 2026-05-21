<?php

namespace App\Services;

use App\Models\NotificationLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MophAlertService
{
    /**
     * อ่าน API keys จาก DB ใหม่ทุกครั้งที่ส่ง
     * (ป้องกัน keys stale ใน Daemon เมื่อ admin เปลี่ยน keys ใน Settings)
     */
    private function getCredentials(): array
    {
        return [
            'endpoint'  => Setting::get('mophalert_endpoint', 'https://morpromt2f.moph.go.th/api/notify/send?messages=yes'),
            'clientKey' => Setting::get('mophalert_client_key', ''),
            'secretKey' => Setting::get('mophalert_secret_key', ''),
        ];
    }

    /**
     * ส่ง Flex Message ผ่าน MOPHAlert API
     *
     * ส่ง text message ก่อนเสมอ (รับประกันว่าถึง LINE — ยืนยันแล้ว)
     * ตามด้วย Flex bubble (ถ้า MOPHAlert รองรับ Flex ในอนาคตจะแสดงการ์ดสวย)
     *
     * หมายเหตุ: MOPHAlert API คืน HTTP 200 ทุกกรณี แต่ Flex ยังไม่ถูกส่งต่อถึง LINE
     * — ต้องส่ง text ด้วยเสมอเพื่อให้ผู้ใช้ได้รับแจ้งเตือน
     *
     * ใช้ ->asJson() เพื่อให้ Laravel Http client ส่ง JSON body จริง
     * (->post($url, $array) โดยไม่มี asJson() จะใช้ form-encoding ซึ่ง
     *  nested array ลึกอย่าง Flex bubble จะพัง — MOPHAlert return 200 แต่ไม่ส่งถึง LINE)
     */
    public function sendFlex(
        string $altText,
        array  $bubbleContents,
        string $textMessage  = '',
        array  $orderData    = [],
        bool   $isResend     = false,
        string $recipientName = ''
    ): bool {
        // อ่าน keys สดจาก DB ทุกครั้ง — รองรับการอัปเดต keys ใน Settings ระหว่าง Daemon รันอยู่
        $creds     = $this->getCredentials();
        $endpoint  = $creds['endpoint'];
        $clientKey = $creds['clientKey'];
        $secretKey = $creds['secretKey'];

        // ─── FLEX MODE (Production) ──────────────────────────────────────
        // ผ่านการทดสอบแล้วว่า Simple Flex (flat structure, ~2KB) ส่งถึง LINE
        // — ส่ง Flex อย่างเดียว ใช้ altText เป็น preview ใน notification/chat list
        // — ถ้า bubble ว่าง fallback ไปใช้ text (รับประกัน notification ถึง LINE)
        $messages = [];

        if (!empty($bubbleContents)) {
            $messages[] = [
                'type'     => 'flex',
                'altText'  => $altText ?: ($textMessage ?: 'แจ้งเตือนระบบ Asset Notify'),
                'contents' => $bubbleContents,
            ];
        } else {
            // fallback: text เมื่อไม่มี bubble (กันกรณีไม่คาดคิด)
            $messages[] = ['type' => 'text', 'text' => $textMessage ?: $altText];
        }

        $payload = ['messages' => $messages];

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        Log::debug('MophAlert sendFlex payload', ['payload' => $payloadJson]);

        $apiResponse = null;
        $isSuccess   = false;

        try {
            // ใช้ ->asJson() เพื่อให้ส่ง JSON body จริง (ไม่ใช่ form-encoded)
            $response = Http::withHeaders([
                'client-key' => $clientKey,
                'secret-key' => $secretKey,
            ])
            ->asJson()
            ->timeout(15)
            ->post($endpoint, $payload);

            $apiResponse = $response->body();

            // MOPHAlert คืน HTTP 200 ทุกกรณี — ต้องตรวจ JSON body status จริงๆ
            // {"status":200,"message":"Succesfully"} = accepted for LINE delivery
            // {"status":401,"message":"Unauthorized"} = keys ผิด → ไม่ส่งถึง LINE
            $bodyData  = json_decode($apiResponse, true) ?? [];
            $bodyStatus = (int) ($bodyData['status'] ?? 0);
            $isSuccess  = $response->successful() && ($bodyStatus === 200);

            Log::info('MophAlert sendFlex response', [
                'http_status'  => $response->status(),
                'body_status'  => $bodyStatus,
                'body'         => $apiResponse,
                'is_success'   => $isSuccess,
                'order_id'     => $orderData['order_id'] ?? '',
            ]);

            if (!$isSuccess) {
                Log::warning('MophAlert send failed', [
                    'http_status' => $response->status(),
                    'body_status' => $bodyStatus,
                    'body'        => $response->body(),
                    'client'      => substr($clientKey, 0, 8) . '...',
                ]);
            }
        } catch (\Throwable $e) {
            $apiResponse = $e->getMessage();
            Log::error('MophAlert exception', ['error' => $e->getMessage()]);
        }

        // บันทึก log — แยก try/catch เพื่อไม่ให้ log failure กลบ API success
        try {
            NotificationLog::create([
                'order_id'            => $orderData['order_id']          ?? '',
                'header_id'           => $orderData['header_id']         ?? null,
                'status'              => $orderData['status']            ?? '',
                'order_by_name'       => $orderData['order_by_name']     ?? null,
                'order_from_depart'   => $orderData['order_from_depart'] ?? null,
                'recipient_target_id' => 'mophalert',
                'recipient_name'      => $recipientName ?: 'MOPHAlert Broadcast',
                'flex_json'           => json_encode($bubbleContents, JSON_UNESCAPED_UNICODE),
                'api_response'        => $apiResponse,
                'is_success'          => $isSuccess,
                'is_resend'           => $isResend,
                'sent_at'             => now(),
            ]);
        } catch (\Throwable $logEx) {
            // log เขียนไม่ได้ไม่ควรกระทบ return value
            Log::error('NotificationLog create failed', ['error' => $logEx->getMessage()]);
        }

        return $isSuccess;
    }

    /**
     * ทดสอบ API connection
     */
    public function testConnection(): array
    {
        $creds = $this->getCredentials();
        try {
            $response = Http::withHeaders([
                'client-key' => $creds['clientKey'],
                'secret-key' => $creds['secretKey'],
            ])
            ->asJson()
            ->timeout(10)
            ->post($creds['endpoint'], [
                'messages' => [
                    ['type' => 'text', 'text' => '✅ ทดสอบการเชื่อมต่อ MOPHAlert จากระบบ Asset Notify'],
                ],
            ]);

            $body     = $response->body();
            $bodyData = json_decode($body, true) ?? [];
            return [
                'success'     => $response->successful() && (($bodyData['status'] ?? 0) === 200),
                'http_status' => $response->status(),
                'body_status' => (int) ($bodyData['status'] ?? 0),
                'body'        => $body,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status'  => 0,
                'body'    => $e->getMessage(),
            ];
        }
    }
}
