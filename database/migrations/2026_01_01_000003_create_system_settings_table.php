<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->date('locked_before_date')->nullable();
            $table->boolean('duplicate_key_guard')->default(true);
            $table->boolean('strict_tax_id_validation')->default(true);
            $table->unsignedBigInteger('approval_threshold_amount')->default(50000000);
            $table->string('nvp_format', 100)->default('NVP/CTL/{YYYY}/{MM}/{SEQ}');
            $table->unsignedInteger('next_nvp_seq')->default(15);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
