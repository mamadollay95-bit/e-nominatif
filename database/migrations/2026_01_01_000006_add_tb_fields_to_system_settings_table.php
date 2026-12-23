<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->string('tb_label', 80)->default('CGK')->after('company_npwp');
            $table->unsignedBigInteger('tb_promosi_amount')->default(0)->after('tb_label');
            $table->unsignedBigInteger('tb_entertainment_amount')->default(0)->after('tb_promosi_amount');
        });
    }

    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn(['tb_label', 'tb_promosi_amount', 'tb_entertainment_amount']);
        });
    }
};
