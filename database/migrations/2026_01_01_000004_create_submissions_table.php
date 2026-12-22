<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('category', 20)->index(); // promosi | entertainment
            $table->string('title', 200);
            $table->date('activity_date')->index();
            $table->string('kas_merah_no', 100)->index();
            $table->text('description')->nullable();

            $table->foreignId('submitter_id')->constrained('users')->restrictOnDelete();
            $table->string('submitter_name', 120);
            $table->string('department', 120)->nullable();

            $table->unsignedBigInteger('total_amount')->default(0);
            $table->string('status', 30)->default('draft')->index();

            $table->string('voucher_mdax_no', 100)->nullable()->index();
            $table->string('ref_bph_no', 100)->nullable()->index();
            $table->string('verification_number', 120)->nullable()->index();

            $table->text('revision_note')->nullable();
            $table->text('reject_reason')->nullable();
            $table->text('void_reason')->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('nominatif_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->unsignedInteger('row_order')->default(1);

            // Shared fields
            $table->date('tanggal');
            $table->string('alamat', 255);
            $table->unsignedBigInteger('nominal')->default(0);
            $table->text('keterangan')->nullable();

            // Promosi fields
            $table->string('identitas', 30)->nullable();
            $table->string('nama_penerima', 150)->nullable();
            $table->string('bentuk_jenis_biaya', 150)->nullable();
            $table->unsignedBigInteger('pph_dipotong')->nullable();
            $table->string('nomor_bupot', 100)->nullable();

            // Entertainment fields
            $table->string('tempat', 150)->nullable();
            $table->string('jenis', 150)->nullable();
            $table->string('nama_relasi', 150)->nullable();
            $table->string('jabatan', 120)->nullable();
            $table->string('nama_perusahaan', 150)->nullable();
            $table->string('jenis_usaha', 120)->nullable();

            $table->timestamps();
        });

        Schema::create('submission_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->string('type', 20); // invoice | surat | pendukung
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->longText('content_base64');
            $table->timestamps();
        });

        Schema::create('submission_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 120);
            $table->string('actor_role', 30);
            $table->string('action', 100);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_histories');
        Schema::dropIfExists('submission_attachments');
        Schema::dropIfExists('nominatif_recipients');
        Schema::dropIfExists('submissions');
    }
};
