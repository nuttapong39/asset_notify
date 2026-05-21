<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\FlexMessageBuilder;
use App\Services\MophAlertService;
use App\Services\OrderDetector;
use Illuminate\Console\Command;

class NotifyWatch extends Command
{
    protected $signature = 'notify:watch {--interval=60 : Polling interval in seconds}';
    protected $description = 'Daemon: ตรวจจับ ORDER ใหม่และส่ง Flex Message ผ่าน MOPHAlert';

    public function handle(): void
    {
        $this->info('🚀 Asset Notify Daemon เริ่มทำงาน...');
        $this->info('กด Ctrl+C เพื่อหยุด');

        $detector = new OrderDetector(
            new MophAlertService(),
            new FlexMessageBuilder()
        );

        while (true) {
            $interval = (int) Setting::get('polling_interval', $this->option('interval'));

            $this->line('[' . now()->format('Y-m-d H:i:s') . '] 🔍 ตรวจสอบ ORDER ใหม่...');

            try {
                $detector->run();
                $this->line('[' . now()->format('H:i:s') . '] ✅ เสร็จสิ้น (รอ ' . $interval . 's)');
            } catch (\Throwable $e) {
                $this->error('[' . now()->format('H:i:s') . '] ❌ Error: ' . $e->getMessage());
            }

            sleep($interval);
        }
    }
}
