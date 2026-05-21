<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_snapshots', function (Blueprint $table) {
            $table->string('order_date_time')->nullable()->after('order_from_depart');
        });
    }

    public function down(): void
    {
        Schema::table('order_snapshots', function (Blueprint $table) {
            $table->dropColumn('order_date_time');
        });
    }
};
