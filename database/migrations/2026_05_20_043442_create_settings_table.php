<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('settings')->insert([
            ['key' => 'hospital_db_host',     'value' => '127.0.0.1',           'created_at' => $now, 'updated_at' => $now],
            ['key' => 'hospital_db_port',     'value' => '3306',                'created_at' => $now, 'updated_at' => $now],
            ['key' => 'hospital_db_database', 'value' => 'hosoffice',           'created_at' => $now, 'updated_at' => $now],
            ['key' => 'hospital_db_username', 'value' => 'root',                'created_at' => $now, 'updated_at' => $now],
            ['key' => 'hospital_db_password', 'value' => '',                    'created_at' => $now, 'updated_at' => $now],
            ['key' => 'hospital_db_table',    'value' => 'supplies_order',      'created_at' => $now, 'updated_at' => $now],
            ['key' => 'hospital_name',        'value' => 'โรงพยาบาล',          'created_at' => $now, 'updated_at' => $now],
            ['key' => 'mophalert_endpoint',   'value' => '',                    'created_at' => $now, 'updated_at' => $now],
            ['key' => 'mophalert_token',      'value' => '',                    'created_at' => $now, 'updated_at' => $now],
            ['key' => 'polling_interval',     'value' => '60',                  'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
