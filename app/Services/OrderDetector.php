<?php

namespace App\Services;

use App\Models\OrderSnapshot;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderDetector
{
    private MophAlertService $moph;
    private FlexMessageBuilder $flex;

    public function __construct(MophAlertService $moph, FlexMessageBuilder $flex)
    {
        $this->moph = $moph;
        $this->flex = $flex;
    }

    public function run(): void
    {
        try {
            $this->syncHospitalDbConfig();
            $orders = $this->fetchLatestOrders();
            Log::info('OrderDetector: fetched ' . $orders->count() . ' orders');
            $this->processOrders($orders);
        } catch (\Throwable $e) {
            Log::error('OrderDetector error', [
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ]);
        }
    }

    private function syncHospitalDbConfig(): void
    {
        $config = [
            'driver'    => 'mysql',
            'host'      => Setting::get('hospital_db_host', '127.0.0.1'),
            'port'      => Setting::get('hospital_db_port', '3306'),
            'database'  => Setting::get('hospital_db_database', 'hosoffice'),
            'username'  => Setting::get('hospital_db_username', 'root'),
            'password'  => Setting::get('hospital_db_password', ''),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
            'strict'    => false,
        ];

        config(['database.connections.hospital' => $config]);
        DB::purge('hospital');
    }

    /**
     * ดึงคำสั่งเบิกล่าสุด โดย JOIN sup_order กับ sup_order_detail
     * ตาม SQL ที่ใช้งานจริง:
     *   SELECT so.*, sod.SUP_NAME, CONCAT(sod.SUP_UNIT_ID,' ',sod.SUP_UNIT_NAME) AS UNIT_NAME
     *   FROM sup_order so
     *   LEFT JOIN sup_order_detail sod ON sod.ORDER_ID = so.ORDER_ID
     *   ORDER BY so.id DESC LIMIT 500
     */
    private function fetchLatestOrders(): \Illuminate\Support\Collection
    {
        $table       = Setting::get('hospital_db_table', 'sup_order');
        $detailTable = Setting::get('hospital_db_detail_table', $table . '_detail');

        return DB::connection('hospital')
            ->table("{$table} as so")
            ->leftJoin("{$detailTable} as sod", 'sod.ORDER_ID', '=', 'so.ORDER_ID')
            ->select([
                'so.id',
                'so.ORDER_ID',
                'so.ORDER_STATUS',
                'so.ORDER_BY_HR_NAME',
                'so.ORDER_BY_HR_POSITION',
                'so.ORDER_FROM_DEPART',
                'so.ORDER_DATE_TIME',
                'so.ORDER_FOR',
                'so.RECEIVE_HR_NAME',
            ])
            ->selectRaw("GROUP_CONCAT(sod.SUP_NAME ORDER BY sod.id SEPARATOR '|||') as items_names")
            ->selectRaw("GROUP_CONCAT(CONCAT(IFNULL(sod.SUP_UNIT_ID,''),' ',IFNULL(sod.SUP_UNIT_NAME,'')) ORDER BY sod.id SEPARATOR '|||') as items_units")
            ->selectRaw('COUNT(sod.id) as items_count')
            ->groupBy(
                'so.id', 'so.ORDER_ID', 'so.ORDER_STATUS',
                'so.ORDER_BY_HR_NAME', 'so.ORDER_BY_HR_POSITION',
                'so.ORDER_FROM_DEPART', 'so.ORDER_DATE_TIME',
                'so.ORDER_FOR', 'so.RECEIVE_HR_NAME'
            )
            ->orderByDesc('so.id')
            ->limit(500)
            ->get();
    }

    private function processOrders(\Illuminate\Support\Collection $orders): void
    {
        // ตัวกรอง: แจ้งเตือนเฉพาะ ORDER ที่สร้างหลังวันนี้ (ป้องกัน Flood ตอน daemon restart)
        // ถ้าไม่ตั้งค่า notify_since ไว้ ระบบจะแจ้งเตือนทุก ORDER ใหม่ที่พบ
        $rawSince    = Setting::get('notify_since', '');
        $notifySince = $rawSince
            ? \Carbon\Carbon::parse($rawSince)
            : null;

        // ตัวกรอง: สถานะที่ admin เลือกให้แจ้งเตือน (default: ทั้ง 3 สถานะ)
        // เก็บใน DB เป็น comma-separated เช่น "ORDER,SUCCESS" แปลว่าแจ้งเฉพาะ 2 อันนี้
        $enabledStatuses = Setting::getArray('notification_statuses', ['ORDER', 'SUCCESS', 'CANCEL']);

        foreach ($orders as $order) {
            $orderId = $order->ORDER_ID;
            $status  = $order->ORDER_STATUS;

            $snapshot = OrderSnapshot::find($orderId);

            $isNew         = ($snapshot === null);
            $statusChanged = ($snapshot && $snapshot->last_status !== $status);

            if (!$isNew && !$statusChanged) {
                continue;
            }

            // ─── ตรวจสอบว่าควรส่งแจ้งเตือนหรือแค่ Snapshot เงียบๆ ───────────
            // หากเป็น ORDER ใหม่ (isNew) และ ORDER_DATE_TIME ก่อน notify_since
            // → สร้าง Snapshot ไว้ แต่ไม่ส่ง Flex Message (ป้องกัน flood)
            // หาก STATUS เปลี่ยน → แจ้งเตือนเสมอ (ไม่ว่า order จะเก่าแค่ไหน)
            $shouldNotify = true;
            if ($isNew && $notifySince && !empty($order->ORDER_DATE_TIME)) {
                $orderDate = \Carbon\Carbon::parse($order->ORDER_DATE_TIME);
                if ($orderDate->lt($notifySince)) {
                    $shouldNotify = false;
                }
            }

            // ─── Filter: ส่งเฉพาะสถานะที่ admin เลือกในหน้า Settings ──────
            if ($shouldNotify && !in_array($status, $enabledStatuses, true)) {
                $shouldNotify = false;
                Log::debug('OrderDetector: status filtered out by notification_statuses setting', [
                    'order_id' => $orderId,
                    'status'   => $status,
                    'enabled'  => $enabledStatuses,
                ]);
            }

            $orderData = [
                'order_id'           => $orderId,
                'header_id'          => $order->id,
                'status'             => $status,
                'order_by_name'      => $order->ORDER_BY_HR_NAME,
                'order_by_position'  => $order->ORDER_BY_HR_POSITION,
                'order_from_depart'  => $order->ORDER_FROM_DEPART,
                'order_date_time'    => $order->ORDER_DATE_TIME,
                'order_for'          => $order->ORDER_FOR,
                'receive_hr_name'    => $order->RECEIVE_HR_NAME,
            ];

            if ($shouldNotify) {
                $items      = $this->buildItems($order);
                $bubbleJson = $this->flex->build($status, $orderData, $items);
                $altText    = $this->flex->getAltText($status, $orderId);
                // ใช้ rich text เป็นหลัก — MOPHAlert ไม่ส่ง Flex ต่อให้ LINE OA
                $textMsg    = $this->flex->getRichText($status, $orderData, $items);

                // Broadcast ผ่าน Default System Key (client-key/secret-key ใน Settings)
                $this->moph->sendFlex(
                    altText: $altText,
                    bubbleContents: $bubbleJson,
                    textMessage: $textMsg,
                    orderData: $orderData,
                    isResend: false,
                    recipientName: 'MOPHAlert Broadcast'
                );
            }

            // บันทึก/อัปเดต Snapshot เสมอ (ไม่ว่าจะส่งแจ้งเตือนหรือเปล่า)
            OrderSnapshot::updateOrCreate(
                ['order_id' => $orderId],
                [
                    'header_id'         => $order->id,
                    'last_status'       => $status,
                    'order_by_name'     => $order->ORDER_BY_HR_NAME,
                    'order_from_depart' => $order->ORDER_FROM_DEPART,
                    'order_date_time'   => $order->ORDER_DATE_TIME,
                    'items_count'       => $order->items_count ?? 0,
                    'notified_at'       => now(),
                ]
            );

            $action = $isNew ? 'NEW' : 'STATUS_CHANGED';
            if ($shouldNotify) {
                Log::info("OrderDetector [{$action}] ✅ ส่งแจ้งเตือน", compact('orderId', 'status'));
            } else {
                Log::debug("OrderDetector [{$action}] ⏭ Snapshot เงียบ (ก่อน notify_since)", compact('orderId', 'status'));
            }
        }
    }

    private function buildItems(object $order): array
    {
        $names = explode('|||', $order->items_names ?? '');
        $units = explode('|||', $order->items_units ?? '');
        $items = [];

        foreach ($names as $i => $name) {
            $name = trim($name);
            if ($name === '') continue;
            $items[] = [
                'sup_name'  => $name,
                'unit_name' => trim($units[$i] ?? ''),
            ];
        }

        return $items;
    }
}
