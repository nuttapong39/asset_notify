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
        Schema::create('recipients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('target_id');
            $table->enum('notify_on', ['ALL', 'SUCCESS', 'ORDER', 'CANCEL'])->default('ALL');
            $table->string('department_filter')->nullable()->comment('ถ้าว่าง = ทุกกลุ่มงาน, ถ้าระบุ = เฉพาะกลุ่มงานนั้น');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipients');
    }
};
