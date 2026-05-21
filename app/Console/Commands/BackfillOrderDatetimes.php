<?php

namespace App\Console\Commands;

use App\Models\OrderSnapshot;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillOrderDatetimes extends Command
{
    protected $signature = 'order:backfill-datetimes';
    protected $description = 'เติม order_date_time ให้ order_snapshots ที่ยังเป็น NULL จาก hospital DB';

    public function handle(): void
    {
        $snapshots = OrderSnapshot::whereNull('order_date_time')->get();

        if ($snapshots->isEmpty()) {
            $this->info('ทุก record มี order_date_time แล้ว ไม่มีอะไรต้องอัปเดต');
            return;
        }

        $this->info("พบ {$snapshots->count()} record ที่ยังไม่มีวันที่เบิก กำลังดึงจาก hospital DB...");

        // Connect hospital DB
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

        $table   = Setting::get('hospital_db_table', 'sup_order');
        $orderIds = $snapshots->pluck('order_id')->toArray();

        $rows = DB::connection('hospital')
            ->table($table)
            ->select(['ORDER_ID', 'ORDER_DATE_TIME'])
            ->whereIn('ORDER_ID', $orderIds)
            ->get()
            ->keyBy('ORDER_ID');

        $updated = 0;
        $missing = 0;

        foreach ($snapshots as $snapshot) {
            $row = $rows->get($snapshot->order_id);
            if ($row && !empty($row->ORDER_DATE_TIME)) {
                $snapshot->update(['order_date_time' => $row->ORDER_DATE_TIME]);
                $updated++;
                $this->line("  ✓ {$snapshot->order_id} → {$row->ORDER_DATE_TIME}");
            } else {
                $missing++;
                $this->warn("  - {$snapshot->order_id} → ไม่พบข้อมูลใน hospital DB");
            }
        }

        $this->newLine();
        $this->info("เสร็จสิ้น: อัปเดต {$updated} record, ไม่พบข้อมูล {$missing} record");
    }
}
