<?php

namespace Database\Seeders;

use App\Models\MasterItem;
use App\Models\NominatifRecipient;
use App\Models\Submission;
use App\Models\SubmissionAttachment;
use App\Models\SubmissionHistory;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $usersData = [
            [
                'email' => 'user@example.test',
                'name' => 'Budi Santoso',
                'role' => User::ROLE_USER,
                'department' => 'Commercial & Channel',
                'is_active' => true,
            ],
            [
                'email' => 'pic@example.test',
                'name' => 'Sari Wulandari',
                'role' => User::ROLE_PIC,
                'department' => 'Corporate Tax & Compliance',
                'is_active' => true,
            ],
            [
                'email' => 'approver@example.test',
                'name' => 'Hendra Wijaya',
                'role' => User::ROLE_APPROVER,
                'department' => 'Corporate Tax & Compliance',
                'is_active' => true,
            ],
            [
                'email' => 'unithead@example.test',
                'name' => 'Agus Prasetyo',
                'role' => User::ROLE_UNIT_HEAD,
                'department' => 'Commercial & Channel',
                'is_active' => true,
            ],
            [
                'email' => 'admin@example.test',
                'name' => 'Rina Kartika',
                'role' => User::ROLE_ADMIN,
                'department' => 'IT & Tax Governance',
                'is_active' => true,
            ],
        ];

        $users = [];
        foreach ($usersData as $u) {
            $users[$u['role']] = User::query()->updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'password' => $password,
                    'role' => $u['role'],
                    'department' => $u['department'],
                    'is_active' => $u['is_active'],
                ]
            );
        }

        // Seed Master Items
        foreach (MasterItem::DEFAULT_PROMOSI_TYPES as $idx => $name) {
            MasterItem::query()->firstOrCreate(
                ['type' => MasterItem::TYPE_PROMOSI, 'name' => $name],
                ['sort_order' => $idx + 1]
            );
        }
        foreach (MasterItem::DEFAULT_ENTERTAINMENT_TYPES as $idx => $name) {
            MasterItem::query()->firstOrCreate(
                ['type' => MasterItem::TYPE_ENTERTAINMENT, 'name' => $name],
                ['sort_order' => $idx + 1]
            );
        }
        foreach (MasterItem::DEFAULT_DEPARTMENTS as $idx => $name) {
            MasterItem::query()->firstOrCreate(
                ['type' => MasterItem::TYPE_DEPARTMENT, 'name' => $name],
                ['sort_order' => $idx + 1]
            );
        }

        // System Settings
        SystemSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'company_npwp' => '0010695997058000',
                'tb_label' => 'CGK',
                'tb_promosi_amount' => 85000000,
                'tb_entertainment_amount' => 65000000,
                'locked_before_date' => null,
                'duplicate_key_guard' => true,
                'strict_tax_id_validation' => true,
                'approval_threshold_amount' => 50000000,
                'nvp_format' => 'NVP/CTL/{YYYY}/{MM}/{SEQ}',
                'next_nvp_seq' => 15,
            ]
        );

        if (Submission::query()->exists()) {
            return;
        }

        $samplePdfBase64 = base64_encode($this->minimalSamplePdf('Dokumen Lampiran E-Nominatif'));

        $promosiTypes = MasterItem::DEFAULT_PROMOSI_TYPES;
        $entTypes = MasterItem::DEFAULT_ENTERTAINMENT_TYPES;

        $statuses = [
            // 8 completed (Selesai: NVP + No. Voucher / BPH) + 6 verified (Terverifikasi: NVP issued, awaiting final BPH)
            Submission::STATUS_SELESAI,
            Submission::STATUS_SELESAI,
            Submission::STATUS_SELESAI,
            Submission::STATUS_SELESAI,
            Submission::STATUS_SELESAI,
            Submission::STATUS_SELESAI,
            Submission::STATUS_SELESAI,
            Submission::STATUS_SELESAI,
            Submission::STATUS_TERVERIFIKASI,
            Submission::STATUS_TERVERIFIKASI,
            Submission::STATUS_TERVERIFIKASI,
            Submission::STATUS_TERVERIFIKASI,
            Submission::STATUS_TERVERIFIKASI,
            Submission::STATUS_TERVERIFIKASI,
            // Other statuses
            Submission::STATUS_DISETUJUI,
            Submission::STATUS_DISETUJUI,
            Submission::STATUS_MENUNGGU_APPROVAL,
            Submission::STATUS_MENUNGGU_APPROVAL,
            Submission::STATUS_MENUNGGU_APPROVAL,
            Submission::STATUS_MENUNGGU_VALIDASI,
            Submission::STATUS_MENUNGGU_VALIDASI,
            Submission::STATUS_MENUNGGU_VALIDASI,
            Submission::STATUS_MENUNGGU_VALIDASI,
            Submission::STATUS_PERLU_REVISI,
            Submission::STATUS_PERLU_REVISI,
            Submission::STATUS_PERLU_REVISI,
            Submission::STATUS_DRAFT,
            Submission::STATUS_DRAFT,
            Submission::STATUS_DRAFT,
            Submission::STATUS_DITOLAK,
            Submission::STATUS_DITOLAK,
            Submission::STATUS_DIBATALKAN,
        ];

        $titlesPromosi = [
            'Kampanye Iklan Digital Q1 Regional Jawa',
            'Pameran Produk & Sewa Booth Jakarta Expo',
            'Sponsorship Turnamen Logistik Nasional',
            'Produksi Video & Konten Peluncuran Layanan',
            'Cetak Banner & Brosur Cabang Sumatera',
            'Branding Armada Truk Distribusi Utama',
            'Iklan Media Cetak Bisnis Nasional',
            'Penyelenggaraan Customer Gathering Surabaya',
            'Pengadaan Merchandise & Kit Promosi Mitra',
            'Promosi Media Luar Ruang Tol Dalam Kota',
            'Aktivasi Pengenalan Produk Baru Bandung',
            'Konsumsi Acara Roadshow Kanal Ritel',
            'Iklan Media Elektronik Radio Bisnis',
            'Sponsorship Konferensi Supply Chain',
            'Kampanye Media Sosial & KOL B2B',
            'Sewa Booth Pameran Industri Manufaktur',
        ];

        $titlesEnt = [
            'Jamuan Makan Relasi Klien Strategis',
            'Konsumsi Meeting Evaluasi Kontrak Tahunan',
            'Pengadaan Hampers Lebaran Mitra Utama',
            'Bunga Papan Peresmian Gudang Mitra',
            'Jamuan Makan Malam Direksi Klien BUMN',
            'Bingkisan Cendramata Kunjungan Vendor',
            'Pembelian Tiket Acara Gala Bisnis Mitra',
            'Konsumsi Rapat Teknis Integrasi Sistem',
            'Jamuan Makan Siang Prospek Enterprise',
            'Voucher Belanja Apresiasi Dealer Terbaik',
            'Bingkisan Akhir Tahun Rekanan Logistik',
            'Jamuan Relasi Perbankan & Pembiayaan',
            'Snack & Konsumsi Workshop Klien Korporat',
            'Jamuan Makan Mitra Ekspedisi Kalimantan',
            'Pembelian Tiket Perjalanan Kunjungan Klien',
            'Karangan Papan Bunga Mitra Industri',
        ];

        $companies = [
            'PT Nusantara Logistik Sejahtera',
            'PT Mitra Niaga Utama',
            'CV Sinar Harapan Jaya',
            'PT Karya Mandiri Sentosa',
            'PT Cipta Media Digital',
            'PT Anugerah Distribusi Raya',
            'PT Surya Prima Perkasa',
            'PT Wahana Transindo',
        ];

        $vendors = [
            ['PT Kreasi Media Nusantara', '0123456789012345', 'Jl. Jend. Sudirman Kav. 52, Jakarta Selatan'],
            ['CV Grafika Prima Mandiri', '0234567890123456', 'Jl. Asia Afrika No. 112, Bandung'],
            ['PT Digital AdTech Indonesia', '0345678901234567', 'Jl. HR Rasuna Said Blok X-5, Jakarta'],
            ['PT Event Expo Kreasi', '0456789012345678', 'Jl. Basuki Rahmat No. 88, Surabaya'],
            ['PT Warna Armada Indonesia', '0567890123456789', 'Jl. Pemuda No. 45, Semarang'],
        ];

        $nvpSeq = 1;
        $baseDate = Carbon::now()->subDays(45);

        for ($i = 1; $i <= 32; $i++) {
            $isPromosi = ($i % 2 === 1);
            $category = $isPromosi ? Submission::CATEGORY_PROMOSI : Submission::CATEGORY_ENTERTAINMENT;
            $status = $statuses[$i - 1];
            $code = 'ENM-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT);
            $actDate = (clone $baseDate)->addDays($i);
            $submitter = ($i % 5 === 0) ? $users[User::ROLE_ADMIN] : $users[User::ROLE_USER];

            $title = $isPromosi
                ? $titlesPromosi[($i - 1) % count($titlesPromosi)]
                : $titlesEnt[($i - 1) % count($titlesEnt)];

            $kasMerah = sprintf('KM-%s-%04d', $actDate->format('Ym'), $i);
            $invoiceNo = sprintf('INV/%s/%04d', $actDate->format('Ym'), $i);
            $hasValidation = in_array($status, [
                Submission::STATUS_MENUNGGU_APPROVAL,
                Submission::STATUS_DISETUJUI,
                Submission::STATUS_TERVERIFIKASI,
                Submission::STATUS_DIBATALKAN,
            ], true);

            $voucherMdax = in_array($status, [
                Submission::STATUS_SELESAI,
                Submission::STATUS_DIBATALKAN,
            ], true) ? sprintf('VCR/BPH-%s-%04d', $actDate->format('Y'), 100 + $i) : null;
            $refBph = null;

            $nvp = null;
            if (in_array($status, [Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI, Submission::STATUS_DIBATALKAN], true)) {
                $nvp = sprintf('NVP/CTL/%s/%s/%04d', $actDate->format('Y'), $actDate->format('m'), $nvpSeq++);
            }

            // High value example on index 20 (menunggu_validasi) and 17 (menunggu_approval)
            $isHighValue = in_array($i, [17, 20], true);

            $submittedAt = $status !== Submission::STATUS_DRAFT ? (clone $actDate)->addHours(9) : null;
            $validatedAt = $hasValidation || $status === Submission::STATUS_SELESAI ? (clone $actDate)->addDays(1)->addHours(11) : null;
            $approvedAt = in_array($status, [Submission::STATUS_DISETUJUI, Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI, Submission::STATUS_DIBATALKAN], true)
                ? (clone $actDate)->addDays(2)->addHours(14)
                : null;
            $verifiedAt = in_array($status, [Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI, Submission::STATUS_DIBATALKAN], true)
                ? (clone $actDate)->addDays(2)->addHours(15)
                : null;
            $completedAt = $status === Submission::STATUS_SELESAI ? (clone $actDate)->addDays(3)->addHours(9) : null;
            $voidedAt = $status === Submission::STATUS_DIBATALKAN ? (clone $actDate)->addDays(3)->addHours(10) : null;

            $submission = Submission::query()->create([
                'code' => $code,
                'category' => $category,
                'title' => $title,
                'activity_date' => $actDate->format('Y-m-d'),
                'kas_merah_no' => $kasMerah,
                'invoice_no' => $invoiceNo,
                'description' => $isPromosi
                    ? 'Pengajuan daftar nominatif biaya promosi sesuai PMK-02/PMK.03/2010 untuk mendukung penetrasi pasar.'
                    : 'Pengajuan daftar nominatif biaya entertainment relasi bisnis sesuai SE-27/PJ.22/1986.',
                'submitter_id' => $submitter->id,
                'submitter_name' => $submitter->name,
                'department' => $submitter->department,
                'total_amount' => 0,
                'status' => $status,
                'voucher_mdax_no' => $voucherMdax,
                'ref_bph_no' => $refBph,
                'verification_number' => $nvp,
                'revision_note' => $status === Submission::STATUS_PERLU_REVISI
                    ? 'Mohon lengkapi nomor NPWP penerima dan unggah ulang lampiran invoice yang terbaca jelas.'
                    : null,
                'reject_reason' => $status === Submission::STATUS_DITOLAK
                    ? 'Pengeluaran tidak memenuhi kriteria biaya yang dapat dibiayakan secara fiskal.'
                    : null,
                'void_reason' => $status === Submission::STATUS_DIBATALKAN
                    ? 'Koreksi pembatalan transaksi karena duplikasi pencatatan periode.'
                    : null,
                'submitted_at' => $submittedAt,
                'validated_at' => $validatedAt,
                'approved_at' => $approvedAt,
                'verified_at' => $verifiedAt,
                'completed_at' => $completedAt,
                'voided_at' => $voidedAt,
                'created_at' => $actDate,
                'updated_at' => $voidedAt ?? $completedAt ?? $verifiedAt ?? $approvedAt ?? $validatedAt ?? $submittedAt ?? $actDate,
            ]);

            $total = 0;
            $rowCount = ($i % 3) + 1;
            for ($r = 1; $r <= $rowCount; $r++) {
                $nominal = $isHighValue ? (28000000 * $r) : (2500000 + (($i * $r) % 7) * 1250000);
                $total += $nominal;

                if ($isPromosi) {
                    $vendor = $vendors[($i + $r) % count($vendors)];
                    $pph = (int) round($nominal * 0.02);
                    NominatifRecipient::query()->create([
                        'submission_id' => $submission->id,
                        'row_order' => $r,
                        'tanggal' => $actDate->format('Y-m-d'),
                        'alamat' => $vendor[2],
                        'nominal' => $nominal,
                        'keterangan' => 'Pembayaran '.$promosiTypes[($i + $r) % count($promosiTypes)],
                        'identitas' => $vendor[1],
                        'nama_penerima' => $vendor[0],
                        'bentuk_jenis_biaya' => $promosiTypes[($i + $r) % count($promosiTypes)],
                        'pph_dipotong' => $pph,
                        'nomor_bupot' => sprintf('BUPOT-%s-%03d%d', $actDate->format('Ym'), $i, $r),
                    ]);
                } else {
                    $company = $companies[($i + $r) % count($companies)];
                    NominatifRecipient::query()->create([
                        'submission_id' => $submission->id,
                        'row_order' => $r,
                        'tanggal' => $actDate->format('Y-m-d'),
                        'alamat' => 'Jl. MH Thamrin No. '.(10 + $i).', Jakarta Pusat',
                        'nominal' => $nominal,
                        'keterangan' => 'Pertemuan bisnis terkait kerja sama distribusi dan layanan tahunan',
                        'tempat' => 'Restoran Nusantara Jakarta',
                        'jenis' => $entTypes[($i + $r) % count($entTypes)],
                        'nama_relasi' => 'Bpk. Ahmad Fauzi '.($r > 1 ? '('.$r.')' : ''),
                        'jabatan' => $r === 1 ? 'Direktur Operasional' : 'Manajer Pengadaan',
                        'nama_perusahaan' => $company,
                        'jenis_usaha' => 'Logistik & Distribusi',
                    ]);
                }
            }

            $submission->update(['total_amount' => $total]);

            // Attach invoice PDF for all non-draft (and some drafts)
            if ($status !== Submission::STATUS_DRAFT || $i % 2 === 0) {
                SubmissionAttachment::query()->create([
                    'submission_id' => $submission->id,
                    'type' => SubmissionAttachment::TYPE_INVOICE,
                    'original_name' => "Invoice_{$code}.pdf",
                    'mime_type' => 'application/pdf',
                    'size_bytes' => strlen(base64_decode($samplePdfBase64)),
                    'content_base64' => $samplePdfBase64,
                ]);
            }

            // Audit history
            SubmissionHistory::query()->create([
                'submission_id' => $submission->id,
                'user_id' => $submitter->id,
                'actor_name' => $submitter->name,
                'actor_role' => $submitter->roleLabel(),
                'action' => 'Membuat pengajuan',
                'from_status' => null,
                'to_status' => Submission::STATUS_DRAFT,
                'note' => 'Pengajuan dibuat oleh pemohon.',
                'created_at' => $actDate,
            ]);

            if ($submittedAt) {
                SubmissionHistory::query()->create([
                    'submission_id' => $submission->id,
                    'user_id' => $submitter->id,
                    'actor_name' => $submitter->name,
                    'actor_role' => $submitter->roleLabel(),
                    'action' => 'Mengajukan ke CTXD',
                    'from_status' => Submission::STATUS_DRAFT,
                    'to_status' => Submission::STATUS_MENUNGGU_VALIDASI,
                    'note' => 'Diajukan beserta dokumen invoice.',
                    'created_at' => $submittedAt,
                ]);
            }

            if ($status === Submission::STATUS_PERLU_REVISI) {
                SubmissionHistory::query()->create([
                    'submission_id' => $submission->id,
                    'user_id' => $users[User::ROLE_PIC]->id,
                    'actor_name' => $users[User::ROLE_PIC]->name,
                    'actor_role' => $users[User::ROLE_PIC]->roleLabel(),
                    'action' => 'Meminta revisi',
                    'from_status' => Submission::STATUS_MENUNGGU_VALIDASI,
                    'to_status' => Submission::STATUS_PERLU_REVISI,
                    'note' => $submission->revision_note,
                    'created_at' => (clone $actDate)->addDay(),
                ]);
            }

            if ($status === Submission::STATUS_DITOLAK) {
                SubmissionHistory::query()->create([
                    'submission_id' => $submission->id,
                    'user_id' => $users[User::ROLE_PIC]->id,
                    'actor_name' => $users[User::ROLE_PIC]->name,
                    'actor_role' => $users[User::ROLE_PIC]->roleLabel(),
                    'action' => 'Menolak pengajuan',
                    'from_status' => Submission::STATUS_MENUNGGU_VALIDASI,
                    'to_status' => Submission::STATUS_DITOLAK,
                    'note' => $submission->reject_reason,
                    'created_at' => (clone $actDate)->addDay(),
                ]);
            }

            if ($validatedAt) {
                SubmissionHistory::query()->create([
                    'submission_id' => $submission->id,
                    'user_id' => $users[User::ROLE_PIC]->id,
                    'actor_name' => $users[User::ROLE_PIC]->name,
                    'actor_role' => $users[User::ROLE_PIC]->roleLabel(),
                    'action' => 'Validasi lampiran & key rekonsiliasi',
                    'from_status' => Submission::STATUS_MENUNGGU_VALIDASI,
                    'to_status' => Submission::STATUS_MENUNGGU_APPROVAL,
                    'note' => "No. Voucher / BPH: {$voucherMdax}",
                    'created_at' => $validatedAt,
                ]);
            }

            if ($approvedAt) {
                SubmissionHistory::query()->create([
                    'submission_id' => $submission->id,
                    'user_id' => $users[User::ROLE_PIC]->id,
                    'actor_name' => $users[User::ROLE_PIC]->name,
                    'actor_role' => $users[User::ROLE_PIC]->roleLabel(),
                    'action' => 'Menyetujui pengajuan',
                    'from_status' => Submission::STATUS_MENUNGGU_APPROVAL,
                    'to_status' => Submission::STATUS_DISETUJUI,
                    'note' => 'Disetujui oleh PIC CTXD.',
                    'created_at' => $approvedAt,
                ]);
            }

            if ($verifiedAt) {
                SubmissionHistory::query()->create([
                    'submission_id' => $submission->id,
                    'user_id' => $users[User::ROLE_PIC]->id,
                    'actor_name' => $users[User::ROLE_PIC]->name,
                    'actor_role' => $users[User::ROLE_PIC]->roleLabel(),
                    'action' => 'Menerbitkan Nomor Verifikasi Pajak',
                    'from_status' => Submission::STATUS_DISETUJUI,
                    'to_status' => Submission::STATUS_TERVERIFIKASI,
                    'note' => "NVP diterbitkan: {$nvp}",
                    'created_at' => $verifiedAt,
                ]);
            }

            if ($completedAt) {
                SubmissionHistory::query()->create([
                    'submission_id' => $submission->id,
                    'user_id' => $users[User::ROLE_PIC]->id,
                    'actor_name' => $users[User::ROLE_PIC]->name,
                    'actor_role' => $users[User::ROLE_PIC]->roleLabel(),
                    'action' => 'Menyelesaikan pengajuan (Input No. Voucher / BPH)',
                    'from_status' => Submission::STATUS_TERVERIFIKASI,
                    'to_status' => Submission::STATUS_SELESAI,
                    'note' => "No. Voucher / BPH: {$voucherMdax}",
                    'created_at' => $completedAt,
                ]);
            }

            if ($voidedAt) {
                SubmissionHistory::query()->create([
                    'submission_id' => $submission->id,
                    'user_id' => $users[User::ROLE_PIC]->id,
                    'actor_name' => $users[User::ROLE_PIC]->name,
                    'actor_role' => $users[User::ROLE_PIC]->roleLabel(),
                    'action' => 'Membatalkan (Void) NVP',
                    'from_status' => Submission::STATUS_TERVERIFIKASI,
                    'to_status' => Submission::STATUS_DIBATALKAN,
                    'note' => $submission->void_reason,
                    'created_at' => $voidedAt,
                ]);
            }
        }

        // Seed 2 concrete sample submissions from Coretax L11A templates
        $this->seedL11aSamples($users[User::ROLE_USER], $samplePdfBase64);
    }

    private function seedL11aSamples(User $submitter, string $samplePdfBase64): void
    {
        // Sample 1: L11A Daftar Biaya Promosi (9 rows)
        $promoSub = Submission::query()->create([
            'code' => 'ENM-00033',
            'category' => Submission::CATEGORY_PROMOSI,
            'title' => 'Contoh Input L11A — Daftar Biaya Promosi (Coretax)',
            'activity_date' => '2023-03-21',
            'kas_merah_no' => 'KM-L11A-PROMO-01',
            'invoice_no' => 'INV/2023/03/0033',
            'description' => 'Data contoh sesuai template resmi DJP Coretax L11A Biaya Promosi (NPWP SPT 0010695997058000, Tahun Pajak 2023).',
            'submitter_id' => $submitter->id,
            'submitter_name' => $submitter->name,
            'department' => $submitter->department,
            'total_amount' => 0,
            'status' => Submission::STATUS_MENUNGGU_VALIDASI,
            'submitted_at' => now()->subHours(3),
        ]);

        $promoRows = [
            ['A1234JH', 'MARTEEN', 'DK TENGAH RT 001 RW 007 KAB. BREBES 52273', '2023-03-21', 'EXHIBITION', 5603838, 7438100, '2000000P4', 'Sample Product'],
            ['A1234JH', 'ACHMAD SAHRI', 'BRUNEI DARUSSALAM', '2023-03-21', 'ADVERTISING', 2040499, 100000, 'A123', 'Iklan'],
            ['A1234JH', 'ACHMAD SAHRI', 'BRUNEI DARUSSALAM', '2023-03-21', 'BENEFIT', 6796807, 1137615, 'A231', 'sponsor'],
            ['3302190406850001', 'ACHMAD SAHRI', 'DK TENGAH RT 001 RW 007 KAB. BREBES 52273', '2023-03-21', 'INTRODUCTION', 2458263, 914269, 'A123', 'AA'],
            ['A1234JH', 'MARTEEN', 'BRUNEI DARUSSALAM', '2023-03-21', 'SPONSORSHIP', 3131436, 1740355, 'A123', 'BB'],
            ['3302190406850001', 'david', 'DK TENGAH RT 001 RW 007 KAB. BREBES 52273', '2023-03-21', 'BENEFIT', 2458263, 914270, 'A123', 'AA'],
            ['A1234JH', 'pirri', 'BRUNEI DARUSSALAM', '2023-03-21', 'SPONSORSHIP', 6796806, 1137615, 'A231', 'CC'],
            ['3302190406850001', 'nofi', 'DK TENGAH RT 001 RW 007 KAB. BREBES 52273', '2023-03-21', 'SPONSORSHIP', 2458263, 914269, 'A123', 'AA'],
            ['A1234JH', 'dea', 'BRUNEI DARUSSALAM', '2023-03-21', 'SPONSORSHIP', 3131436, 1740354, 'A123', 'BB'],
        ];

        $promoTotal = 0;
        foreach ($promoRows as $idx => $r) {
            $promoTotal += $r[5];
            NominatifRecipient::query()->create([
                'submission_id' => $promoSub->id,
                'row_order' => $idx + 1,
                'identitas' => $r[0],
                'nama_penerima' => $r[1],
                'alamat' => $r[2],
                'tanggal' => $r[3],
                'bentuk_jenis_biaya' => $r[4],
                'nominal' => $r[5],
                'pph_dipotong' => $r[6],
                'nomor_bupot' => $r[7],
                'keterangan' => $r[8],
            ]);
        }
        $promoSub->update(['total_amount' => $promoTotal]);
        SubmissionAttachment::query()->create([
            'submission_id' => $promoSub->id,
            'type' => SubmissionAttachment::TYPE_INVOICE,
            'original_name' => 'Invoice_ENM-00033_L11A_Promosi.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen(base64_decode($samplePdfBase64)),
            'content_base64' => $samplePdfBase64,
        ]);
        SubmissionHistory::query()->create([
            'submission_id' => $promoSub->id,
            'user_id' => $submitter->id,
            'actor_name' => $submitter->name,
            'actor_role' => $submitter->roleLabel(),
            'action' => 'Mengajukan contoh template L11A Promosi',
            'from_status' => Submission::STATUS_DRAFT,
            'to_status' => Submission::STATUS_MENUNGGU_VALIDASI,
            'note' => '9 baris data template L11A Promosi siap divalidasi PIC CTXD.',
            'created_at' => now()->subHours(3),
        ]);

        // Sample 2: L11A Daftar Biaya Entertainment (5 rows)
        $entSub = Submission::query()->create([
            'code' => 'ENM-00034',
            'category' => Submission::CATEGORY_ENTERTAINMENT,
            'title' => 'Contoh Input L11A — Daftar Biaya Entertainment (Coretax)',
            'activity_date' => '2023-03-21',
            'kas_merah_no' => 'KM-L11A-ENT-01',
            'invoice_no' => 'INV/2023/03/0034',
            'description' => 'Data contoh sesuai template resmi DJP Coretax L11A Biaya Entertainment (NPWP SPT 0010695997058000).',
            'submitter_id' => $submitter->id,
            'submitter_name' => $submitter->name,
            'department' => $submitter->department,
            'total_amount' => 0,
            'status' => Submission::STATUS_MENUNGGU_VALIDASI,
            'submitted_at' => now()->subHours(2),
        ]);

        $entRows = [
            ['2023-03-21', 'Jakarta', 'DK TENGAH RT 001 RW 007 KOTA JAKARTA SELATAN 52273', 'JAMUAN MAKAN MALAM', 2400001, 'Davied', 'Direktur', 'PT Abal abal Jaya', 'Pertambangan Minyak Bumi', 'Bill 123/12/2024'],
            ['2023-01-12', 'PLACE', 'JALAN JALAN YUK', 'KARAOKE', 1500000, 'Zuhud', '-', '-', 'Energi Listrik', null],
            ['2023-01-12', 'JAKARTA', 'JALAN KEMANA KITA', 'JAMUAN MAKAN MALAM', 2100001, 'Dea', 'CEO', 'CV Maju Mundur Cantik', 'Kosmetik', 'Kwitansi No 234'],
            ['2023-01-12', 'JAKARTA', 'JALAN KEMANA AJA', 'JAMUAN MAKAN MALAM', 2100001, 'Beni', 'Manager', 'PT Kertas Putih', 'Percetakan', 'INV 987'],
            ['2023-01-12', 'JAKARTA', 'JALAN KEMANA MANA', 'JAMUAN MAKAN MALAM', 2100000, 'Nofi', 'Komisaris', 'PT  Minyak Angin', 'Kesehatan', 'Catatan'],
        ];

        $entTotal = 0;
        foreach ($entRows as $idx => $r) {
            $entTotal += $r[4];
            NominatifRecipient::query()->create([
                'submission_id' => $entSub->id,
                'row_order' => $idx + 1,
                'tanggal' => $r[0],
                'tempat' => $r[1],
                'alamat' => $r[2],
                'jenis' => $r[3],
                'nominal' => $r[4],
                'nama_relasi' => $r[5],
                'jabatan' => $r[6],
                'nama_perusahaan' => $r[7],
                'jenis_usaha' => $r[8],
                'keterangan' => $r[9],
            ]);
        }
        $entSub->update(['total_amount' => $entTotal]);
        SubmissionAttachment::query()->create([
            'submission_id' => $entSub->id,
            'type' => SubmissionAttachment::TYPE_INVOICE,
            'original_name' => 'Invoice_ENM-00034_L11A_Entertainment.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen(base64_decode($samplePdfBase64)),
            'content_base64' => $samplePdfBase64,
        ]);
        SubmissionHistory::query()->create([
            'submission_id' => $entSub->id,
            'user_id' => $submitter->id,
            'actor_name' => $submitter->name,
            'actor_role' => $submitter->roleLabel(),
            'action' => 'Mengajukan contoh template L11A Entertainment',
            'from_status' => Submission::STATUS_DRAFT,
            'to_status' => Submission::STATUS_MENUNGGU_VALIDASI,
            'note' => '5 baris data template L11A Entertainment siap divalidasi PIC CTXD.',
            'created_at' => now()->subHours(2),
        ]);
    }

    private function minimalSamplePdf(string $title): string
    {
        $escaped = str_replace(['(', ')', '\\'], ['\\(', '\\)', '\\\\'], $title);
        $stream = "BT /F1 14 Tf 50 750 Td ({$escaped}) Tj 0 -24 Td /F1 10 Tf (Dokumen contoh verifikasi pajak E-Nominatif.) Tj ET";
        $len = strlen($stream);

        return "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            ."4 0 obj << /Length {$len} >> stream\n{$stream}\nendstream endobj\n"
            ."5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            ."xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000380 00000 n \n"
            ."trailer << /Size 6 /Root 1 0 R >>\nstartxref\n448\n%%EOF";
    }
}
