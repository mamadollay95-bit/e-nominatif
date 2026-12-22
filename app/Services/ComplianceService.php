<?php

namespace App\Services;

use App\Models\Submission;
use App\Models\SubmissionHistory;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ComplianceService
{
    public function assertPeriodNotLocked(string $activityDate, SystemSetting $settings): void
    {
        if (! $settings->locked_before_date) {
            return;
        }

        $lockDate = $settings->locked_before_date->format('Y-m-d');
        if ($activityDate <= $lockDate) {
            throw ValidationException::withMessages([
                'activity_date' => "Periode pajak hingga {$lockDate} telah dikunci. Tanggal kegiatan harus setelah {$lockDate}.",
            ]);
        }
    }

    public function assertNoDuplicateKey(
        string $column,
        ?string $value,
        ?int $ignoreSubmissionId,
        SystemSetting $settings,
        string $label,
        string $errorField
    ): void {
        if (! $settings->duplicate_key_guard) {
            return;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return;
        }

        $query = Submission::query()
            ->whereNotIn('status', [Submission::STATUS_DITOLAK, Submission::STATUS_DIBATALKAN])
            ->whereRaw("LOWER(TRIM({$column})) = ?", [mb_strtolower($trimmed)]);

        if ($ignoreSubmissionId) {
            $query->where('id', '!=', $ignoreSubmissionId);
        }

        $existing = $query->first(['id', 'code']);
        if ($existing) {
            throw ValidationException::withMessages([
                $errorField => "{$label} '{$trimmed}' sudah digunakan pada pengajuan aktif {$existing->code}.",
            ]);
        }
    }

    public function assertUniqueNvp(?string $nvp, ?int $ignoreSubmissionId = null): void
    {
        $trimmed = trim((string) $nvp);
        if ($trimmed === '') {
            return;
        }

        $query = Submission::query()
            ->where('status', '!=', Submission::STATUS_DIBATALKAN)
            ->whereRaw('LOWER(TRIM(verification_number)) = ?', [mb_strtolower($trimmed)]);

        if ($ignoreSubmissionId) {
            $query->where('id', '!=', $ignoreSubmissionId);
        }

        $existing = $query->first(['id', 'code']);
        if ($existing) {
            throw ValidationException::withMessages([
                'custom_verification_number' => "Nomor Verifikasi Pajak '{$trimmed}' sudah digunakan pada pengajuan {$existing->code}.",
            ]);
        }
    }

    public function validateRecipients(string $category, array $recipients, SystemSetting $settings): array
    {
        if (count($recipients) === 0) {
            throw ValidationException::withMessages([
                'recipients' => 'Minimal harus terdapat 1 baris penerima pada daftar nominatif.',
            ]);
        }

        $normalized = [];
        foreach ($recipients as $index => $row) {
            $rowNum = $index + 1;
            $tanggal = trim((string) ($row['tanggal'] ?? ''));
            $alamat = trim((string) ($row['alamat'] ?? ''));
            $nominal = (int) preg_replace('/[^\d]/', '', (string) ($row['nominal'] ?? '0'));
            $keterangan = trim((string) ($row['keterangan'] ?? ''));

            if ($tanggal === '' || strtotime($tanggal) === false) {
                throw ValidationException::withMessages([
                    'recipients' => "Baris nominatif #{$rowNum}: tanggal wajib diisi dengan format valid.",
                ]);
            }
            if ($alamat === '') {
                throw ValidationException::withMessages([
                    'recipients' => "Baris nominatif #{$rowNum}: alamat wajib diisi.",
                ]);
            }
            if ($nominal <= 0) {
                throw ValidationException::withMessages([
                    'recipients' => "Baris nominatif #{$rowNum}: nilai (Rp) harus lebih dari 0.",
                ]);
            }

            if ($category === Submission::CATEGORY_PROMOSI) {
                $identitasRaw = trim((string) ($row['identitas'] ?? ''));
                $identitasDigits = preg_replace('/\D/', '', $identitasRaw);
                $namaPenerima = trim((string) ($row['nama_penerima'] ?? ''));
                $bentukJenis = trim((string) ($row['bentuk_jenis_biaya'] ?? ''));
                $pphDipotong = (int) preg_replace('/[^\d]/', '', (string) ($row['pph_dipotong'] ?? '0'));
                $nomorBupot = trim((string) ($row['nomor_bupot'] ?? ''));

                if ($settings->strict_tax_id_validation && ! preg_match('/^\d{15,16}$/', $identitasDigits)) {
                    throw ValidationException::withMessages([
                        'recipients' => "Baris nominatif #{$rowNum}: Identitas (NPWP/NIK) wajib berisi 15–16 digit angka.",
                    ]);
                }
                if ($identitasRaw === '') {
                    throw ValidationException::withMessages([
                        'recipients' => "Baris nominatif #{$rowNum}: Identitas (NPWP/NIK) wajib diisi.",
                    ]);
                }
                if ($namaPenerima === '') {
                    throw ValidationException::withMessages([
                        'recipients' => "Baris nominatif #{$rowNum}: Nama Penerima wajib diisi.",
                    ]);
                }
                if ($bentukJenis === '') {
                    throw ValidationException::withMessages([
                        'recipients' => "Baris nominatif #{$rowNum}: Bentuk & Jenis Biaya wajib dipilih.",
                    ]);
                }

                $normalized[] = [
                    'row_order' => $rowNum,
                    'tanggal' => Carbon::parse($tanggal)->format('Y-m-d'),
                    'alamat' => $alamat,
                    'nominal' => $nominal,
                    'keterangan' => $keterangan ?: null,
                    'identitas' => $settings->strict_tax_id_validation ? $identitasDigits : $identitasRaw,
                    'nama_penerima' => $namaPenerima,
                    'bentuk_jenis_biaya' => $bentukJenis,
                    'pph_dipotong' => $pphDipotong,
                    'nomor_bupot' => $nomorBupot ?: null,
                ];
            } else {
                $tempat = trim((string) ($row['tempat'] ?? ''));
                $jenis = trim((string) ($row['jenis'] ?? ''));
                $namaRelasi = trim((string) ($row['nama_relasi'] ?? ''));
                $jabatan = trim((string) ($row['jabatan'] ?? ''));
                $namaPerusahaan = trim((string) ($row['nama_perusahaan'] ?? ''));
                $jenisUsaha = trim((string) ($row['jenis_usaha'] ?? ''));

                if ($tempat === '' || $jenis === '' || $namaRelasi === '' || $namaPerusahaan === '') {
                    throw ValidationException::withMessages([
                        'recipients' => "Baris nominatif #{$rowNum}: Tempat, Jenis, Nama Relasi, dan Nama Perusahaan wajib diisi.",
                    ]);
                }

                $normalized[] = [
                    'row_order' => $rowNum,
                    'tanggal' => Carbon::parse($tanggal)->format('Y-m-d'),
                    'alamat' => $alamat,
                    'nominal' => $nominal,
                    'keterangan' => $keterangan ?: null,
                    'tempat' => $tempat,
                    'jenis' => $jenis,
                    'nama_relasi' => $namaRelasi,
                    'jabatan' => $jabatan ?: null,
                    'nama_perusahaan' => $namaPerusahaan,
                    'jenis_usaha' => $jenisUsaha ?: null,
                ];
            }
        }

        return $normalized;
    }

    public function generateOrUseNvp(Submission $submission, ?string $customNvp = null): string
    {
        return DB::transaction(function () use ($submission, $customNvp): string {
            $settings = SystemSetting::query()->lockForUpdate()->find(1) ?? SystemSetting::current();

            $custom = trim((string) $customNvp);
            if ($custom !== '') {
                $this->assertUniqueNvp($custom, $submission->id);

                return $custom;
            }

            $seq = max(1, (int) $settings->next_nvp_seq);
            $candidate = $settings->formatNvp($seq, now());

            while (Submission::query()
                ->where('status', '!=', Submission::STATUS_DIBATALKAN)
                ->where('id', '!=', $submission->id)
                ->whereRaw('LOWER(TRIM(verification_number)) = ?', [mb_strtolower($candidate)])
                ->exists()) {
                $seq++;
                $candidate = $settings->formatNvp($seq, now());
            }

            $settings->update(['next_nvp_seq' => $seq + 1]);

            return $candidate;
        });
    }

    public function recordHistory(
        Submission $submission,
        User $actor,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $note = null
    ): void {
        SubmissionHistory::query()->create([
            'submission_id' => $submission->id,
            'user_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->roleLabel(),
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
