<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Models\OrderSnapshot;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // ★ Sync hospital DB config ก่อนทุก query
        $this->syncHospitalDbConfig();

        $dateFrom = $request->input('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo   = $request->input('date_to',   now()->format('Y-m-d'));

        /* ── Hero cards ─────────────────────────────────────────────── */
        $totalOrders  = OrderSnapshot::count();
        $successCount = OrderSnapshot::where('last_status', 'SUCCESS')->count();
        $orderCount   = OrderSnapshot::where('last_status', 'ORDER')->count();
        $cancelCount  = OrderSnapshot::where('last_status', 'CANCEL')->count();

        if ($totalOrders === 0) {
            $counts       = $this->getLiveCountsFromHospital($dateFrom, $dateTo);
            $totalOrders  = $counts['total'];
            $successCount = $counts['success'];
            $orderCount   = $counts['order'];
            $cancelCount  = $counts['cancel'];
        }

        /* ── Notification Success Rate ───────────────────────────────── */
        $notifTotal   = NotificationLog::where('is_resend', false)->count();
        $notifSuccess = NotificationLog::where('is_resend', false)->where('is_success', true)->count();
        $successRate  = $notifTotal > 0 ? round($notifSuccess / $notifTotal * 100, 1) : 0;

        /* ── Daily Orders — 7 and 30 days ───────────────────────────── */
        $daily7  = $this->getDailyOrders(7);
        $daily30 = $this->getDailyOrders(30);

        /* ── Monthly chart — 6 เดือน ────────────────────────────────── */
        $monthly = NotificationLog::select(
            DB::raw("DATE_FORMAT(sent_at, '%Y-%m') as month"),
            DB::raw("SUM(CASE WHEN status='SUCCESS' THEN 1 ELSE 0 END) as success"),
            DB::raw("SUM(CASE WHEN status='ORDER'   THEN 1 ELSE 0 END) as `order`"),
            DB::raw("SUM(CASE WHEN status='CANCEL'  THEN 1 ELSE 0 END) as cancel"),
        )
        ->where('is_resend', false)
        ->where('sent_at', '>=', now()->subMonths(5)->startOfMonth())
        ->groupBy('month')
        ->orderBy('month')
        ->get();

        if ($monthly->isEmpty()) {
            $monthly = $this->getLiveMonthlyFromHospital();
        }

        /* ── Peak hours (30 วันล่าสุด) ──────────────────────────────── */
        $peakHoursRaw = $this->getPeakHours();
        // เติม 0 สำหรับชั่วโมงที่ไม่มีข้อมูล (0–23)
        $peakHours = [];
        for ($h = 0; $h < 24; $h++) {
            $peakHours[$h] = $peakHoursRaw->get($h)?->total ?? 0;
        }

        /* ── Recent 10 ───────────────────────────────────────────────── */
        $recentLogs = NotificationLog::where('is_resend', false)
            ->latest('sent_at')
            ->limit(10)
            ->get();

        if ($recentLogs->isEmpty()) {
            $recentLogs = OrderSnapshot::orderByDesc('notified_at')->limit(10)->get()
                ->map(fn ($s) => (object)[
                    'order_id'          => $s->order_id,
                    'status'            => $s->last_status,
                    'order_from_depart' => $s->order_from_depart,
                    'sent_at'           => $s->notified_at,
                ]);
        }

        /* ── Top 5 ───────────────────────────────────────────────────── */
        $topItems       = $this->getTopItems($dateFrom, $dateTo);
        $topDepartments = $this->getTopDepartments($dateFrom, $dateTo);

        return view('dashboard.index', compact(
            'dateFrom', 'dateTo',
            'totalOrders', 'successCount', 'orderCount', 'cancelCount',
            'notifTotal', 'notifSuccess', 'successRate',
            'daily7', 'daily30', 'monthly',
            'peakHours',
            'recentLogs', 'topItems', 'topDepartments'
        ));
    }

    /* ==================================================================
     | Private helpers
     | ================================================================== */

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

    private function getLiveCountsFromHospital(string $from, string $to): array
    {
        try {
            $table = Setting::get('hospital_db_table', 'sup_order');
            $rows  = DB::connection('hospital')
                ->table($table)
                ->select('ORDER_STATUS', DB::raw('COUNT(DISTINCT ORDER_ID) as cnt'))
                ->whereBetween('ORDER_DATE_TIME', [$from . ' 00:00:00', $to . ' 23:59:59'])
                ->groupBy('ORDER_STATUS')
                ->get()->keyBy('ORDER_STATUS');

            $success = $rows->get('SUCCESS')->cnt ?? 0;
            $order   = $rows->get('ORDER')->cnt   ?? 0;
            $cancel  = $rows->get('CANCEL')->cnt  ?? 0;
            return ['total' => $success + $order + $cancel, 'success' => $success, 'order' => $order, 'cancel' => $cancel];
        } catch (\Throwable $e) {
            Log::warning('Dashboard getLiveCounts: ' . $e->getMessage());
            return ['total' => 0, 'success' => 0, 'order' => 0, 'cancel' => 0];
        }
    }

    private function getLiveMonthlyFromHospital(): \Illuminate\Support\Collection
    {
        try {
            $table = Setting::get('hospital_db_table', 'sup_order');
            return DB::connection('hospital')
                ->table($table)
                ->select(
                    DB::raw("DATE_FORMAT(ORDER_DATE_TIME, '%Y-%m') as month"),
                    DB::raw("SUM(CASE WHEN ORDER_STATUS='SUCCESS' THEN 1 ELSE 0 END) as success"),
                    DB::raw("SUM(CASE WHEN ORDER_STATUS='ORDER'   THEN 1 ELSE 0 END) as `order`"),
                    DB::raw("SUM(CASE WHEN ORDER_STATUS='CANCEL'  THEN 1 ELSE 0 END) as cancel"),
                )
                ->where('ORDER_DATE_TIME', '>=', now()->subMonths(5)->startOfMonth()->format('Y-m-d'))
                ->groupBy('month')->orderBy('month')->get();
        } catch (\Throwable $e) {
            Log::warning('Dashboard getLiveMonthly: ' . $e->getMessage());
            return collect();
        }
    }

    /** ORDER รายวัน N วันล่าสุด จาก hospital DB */
    private function getDailyOrders(int $days): \Illuminate\Support\Collection
    {
        try {
            $table = Setting::get('hospital_db_table', 'sup_order');
            $since = now()->subDays($days - 1)->startOfDay()->format('Y-m-d H:i:s');
            return DB::connection('hospital')
                ->table($table)
                ->select(
                    DB::raw('DATE(ORDER_DATE_TIME) as day'),
                    DB::raw("SUM(CASE WHEN ORDER_STATUS='ORDER'   THEN 1 ELSE 0 END) as `order`"),
                    DB::raw("SUM(CASE WHEN ORDER_STATUS='SUCCESS' THEN 1 ELSE 0 END) as success"),
                    DB::raw("SUM(CASE WHEN ORDER_STATUS='CANCEL'  THEN 1 ELSE 0 END) as cancel"),
                )
                ->where('ORDER_DATE_TIME', '>=', $since)
                ->groupBy(DB::raw('DATE(ORDER_DATE_TIME)'))
                ->orderBy('day')
                ->get();
        } catch (\Throwable $e) {
            Log::warning('Dashboard getDailyOrders: ' . $e->getMessage());
            return collect();
        }
    }

    /** นับ ORDER ตามชั่วโมง (0-23) สำหรับ Peak Hour chart — 30 วันล่าสุด */
    private function getPeakHours(): \Illuminate\Support\Collection
    {
        try {
            $table = Setting::get('hospital_db_table', 'sup_order');
            $since = now()->subDays(30)->format('Y-m-d');
            return DB::connection('hospital')
                ->table($table)
                ->select(
                    DB::raw('HOUR(ORDER_DATE_TIME) as hour'),
                    DB::raw('COUNT(DISTINCT ORDER_ID) as total'),
                )
                ->where('ORDER_DATE_TIME', '>=', $since)
                ->groupBy(DB::raw('HOUR(ORDER_DATE_TIME)'))
                ->orderBy('hour')
                ->get()
                ->keyBy('hour');
        } catch (\Throwable $e) {
            Log::warning('Dashboard getPeakHours: ' . $e->getMessage());
            return collect();
        }
    }

    /** Top 5 พัสดุที่เบิกบ่อย */
    private function getTopItems(string $from, string $to): \Illuminate\Support\Collection
    {
        try {
            $table       = Setting::get('hospital_db_table', 'sup_order');
            $detailTable = Setting::get('hospital_db_detail_table', $table . '_detail');
            return DB::connection('hospital')
                ->table("{$detailTable} as sod")
                ->join("{$table} as so", 'so.ORDER_ID', '=', 'sod.ORDER_ID')
                ->select('sod.SUP_NAME', DB::raw('COUNT(sod.id) as total'))
                ->whereBetween('so.ORDER_DATE_TIME', [$from . ' 00:00:00', $to . ' 23:59:59'])
                ->groupBy('sod.SUP_NAME')
                ->orderByDesc('total')
                ->limit(5)
                ->get();
        } catch (\Throwable $e) {
            Log::warning('Dashboard getTopItems: ' . $e->getMessage());
            return collect();
        }
    }

    /** Top 5 กลุ่มงาน */
    private function getTopDepartments(string $from, string $to): \Illuminate\Support\Collection
    {
        try {
            $table = Setting::get('hospital_db_table', 'sup_order');
            return DB::connection('hospital')
                ->table($table)
                ->select('ORDER_FROM_DEPART', DB::raw('COUNT(DISTINCT ORDER_ID) as total'))
                ->whereBetween('ORDER_DATE_TIME', [$from . ' 00:00:00', $to . ' 23:59:59'])
                ->groupBy('ORDER_FROM_DEPART')
                ->orderByDesc('total')
                ->limit(5)
                ->get();
        } catch (\Throwable $e) {
            Log::warning('Dashboard getTopDepartments: ' . $e->getMessage());
            return collect();
        }
    }
}
