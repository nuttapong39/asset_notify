<?php

namespace App\Http\Controllers;

use App\Models\OrderSnapshot;
use App\Services\FlexMessageBuilder;
use App\Services\MophAlertService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class MonitorController extends Controller
{
    public function index(Request $request)
    {
        $filterStatus = $request->input('status', '');
        $filterSearch = $request->input('search', '');

        $query = OrderSnapshot::query()
            ->orderByDesc('notified_at');

        if ($filterStatus) {
            $query->where('last_status', $filterStatus);
        }
        if ($filterSearch) {
            $query->where(function ($q) use ($filterSearch) {
                $q->where('order_id', 'like', "%{$filterSearch}%")
                  ->orWhere('order_by_name', 'like', "%{$filterSearch}%")
                  ->orWhere('order_from_depart', 'like', "%{$filterSearch}%");
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        $statusCounts = [
            'SUCCESS' => OrderSnapshot::where('last_status', 'SUCCESS')->count(),
            'ORDER'   => OrderSnapshot::where('last_status', 'ORDER')->count(),
            'CANCEL'  => OrderSnapshot::where('last_status', 'CANCEL')->count(),
        ];

        return view('monitor.index', compact('orders', 'statusCounts', 'filterStatus', 'filterSearch'));
    }

    public function resend(Request $request, string $orderId)
    {
        $snapshot = OrderSnapshot::where('order_id', $orderId)->firstOrFail();

        try {
            $this->syncHospitalDbConfig();

            $table       = Setting::get('hospital_db_table', 'sup_order');
            $detailTable = Setting::get('hospital_db_detail_table', $table . '_detail');

            // ── ใช้ GROUP_CONCAT เหมือน daemon (1 row ต่อ 1 order) ──────
            $order = DB::connection('hospital')
                ->table("{$table} as so")
                ->leftJoin("{$detailTable} as sod", 'sod.ORDER_ID', '=', 'so.ORDER_ID')
                ->select([
                    'so.id',
                    'so.ORDER_ID',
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
                    'so.id', 'so.ORDER_ID',
                    'so.ORDER_BY_HR_NAME', 'so.ORDER_BY_HR_POSITION',
                    'so.ORDER_FROM_DEPART', 'so.ORDER_DATE_TIME',
                    'so.ORDER_FOR', 'so.RECEIVE_HR_NAME'
                )
                ->where('so.ORDER_ID', $orderId)
                ->first();

            if (!$order) {
                $msg = "ไม่พบข้อมูลออเดอร์ {$orderId} ในฐานข้อมูลโรงพยาบาล";
                Log::warning('Monitor resend: order not found in hospital DB', compact('orderId'));
                return response()->json(['success' => false, 'message' => $msg]);
            }

            $orderData = [
                'order_id'          => $orderId,
                'header_id'         => $order->id,
                'status'            => $snapshot->last_status,
                'order_by_name'     => $order->ORDER_BY_HR_NAME,
                'order_by_position' => $order->ORDER_BY_HR_POSITION,
                'order_from_depart' => $order->ORDER_FROM_DEPART,
                'order_date_time'   => $order->ORDER_DATE_TIME,
                'order_for'         => $order->ORDER_FOR,
                'receive_hr_name'   => $order->RECEIVE_HR_NAME,
            ];

            // Build items แบบเดียวกับ daemon
            $items = $this->buildItemsFromOrder($order);

            $flex = new FlexMessageBuilder();
            $moph = new MophAlertService();

            // สร้าง timestamp เพื่อทำให้ altText และ payload ต่างจากการส่งครั้งก่อน
            // (ป้องกัน MOPHAlert / LINE ตัด message ซ้ำออก — deduplication bypass)
            $resendAt = now()->format('d/m/Y H:i:s');

            $bubbleJson = $flex->build($snapshot->last_status, $orderData, $items, $resendAt);
            $altText    = $flex->getAltText($snapshot->last_status, $orderId, $resendAt);
            // Rich text เป็นหลัก — MOPHAlert ส่งต่อให้ LINE OA ได้แค่ text
            $textMsg    = $flex->getRichText($snapshot->last_status, $orderData, $items, $resendAt);

            $success = $moph->sendFlex(
                altText: $altText,
                bubbleContents: $bubbleJson,
                textMessage: $textMsg,
                orderData: $orderData,
                isResend: true,
                recipientName: 'Resend by Admin'
            );

            // อัปเดต timestamp เฉพาะเมื่อส่งสำเร็จ (Bug 3 fix)
            if ($success) {
                $snapshot->update(['notified_at' => now()]);
            }

            $msg = $success
                ? "ส่งซ้ำเรียบร้อยแล้ว [{$orderId}] — ตรวจสอบ LINE OA ว่าได้รับข้อความหรือไม่"
                : 'API ตอบรับแล้วแต่ส่งไม่สำเร็จ — ตรวจสอบ API Key ใน Settings';

            Log::info('Monitor resend result', compact('orderId', 'success', 'msg'));

            return response()->json(['success' => $success, 'message' => $msg, 'order_id' => $orderId]);

        } catch (\Throwable $e) {
            Log::error('Monitor resend exception', [
                'order_id' => $orderId,
                'error'    => $e->getMessage(),
                'file'     => $e->getFile(),
                'line'     => $e->getLine(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ]);
        }
    }

    /** Build items array จาก GROUP_CONCAT string (เหมือน OrderDetector::buildItems) */
    private function buildItemsFromOrder(object $order): array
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
}
