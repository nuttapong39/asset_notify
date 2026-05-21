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
        Schema::create('order_snapshots', function (Blueprint $table) {
            $table->string('order_id')->primary();
            $table->unsignedBigInteger('header_id');
            $table->enum('last_status', ['SUCCESS', 'ORDER', 'CANCEL']);
            $table->string('order_by_name')->nullable();
            $table->string('order_from_depart')->nullable();
            $table->integer('items_count')->default(1);
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_snapshots');
    }
};
