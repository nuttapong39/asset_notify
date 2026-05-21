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
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->index();
            $table->string('header_id')->nullable();
            $table->enum('status', ['SUCCESS', 'ORDER', 'CANCEL']);
            $table->string('order_by_name')->nullable();
            $table->string('order_from_depart')->nullable();
            $table->string('recipient_target_id')->nullable();
            $table->string('recipient_name')->nullable();
            $table->longText('flex_json')->nullable();
            $table->text('api_response')->nullable();
            $table->boolean('is_success')->default(false);
            $table->boolean('is_resend')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
