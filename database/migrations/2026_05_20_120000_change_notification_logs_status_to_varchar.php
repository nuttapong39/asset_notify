<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // เปลี่ยน ENUM → VARCHAR เพื่อรองรับ status ประเภทใหม่ เช่น BROADCAST
        DB::statement("ALTER TABLE notification_logs MODIFY status VARCHAR(20) NOT NULL DEFAULT 'ORDER'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE notification_logs MODIFY status ENUM('SUCCESS','ORDER','CANCEL') NOT NULL");
    }
};
