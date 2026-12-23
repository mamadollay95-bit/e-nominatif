<?php

namespace Tests\Feature;

use App\Models\MasterItem;
use App\Models\Submission;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\CsvService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ENominatifTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_and_demo_authentication_work(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('E-Nominatif')
            ->assertSee('Verifikasi Biaya Promosi & Entertainment dalam Satu Alur Terkendali')
            ->assertSee('Masuk ke E-Nominatif')
            ->assertSee('user@example.test')
            ->assertSee('pic@example.test')
            ->assertDontSee('approver@example.test')
            ->assertDontSee('admin@example.test');

        $this->post('/login', [
            'email' => 'pic@example.test',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Sari Wulandari')
            ->assertSee('Draft')
            ->assertSee('Menunggu Approval')
            ->assertSee('Terverifikasi')
            ->assertSee('Revisi')
            ->assertSee('Nominal Terverifikasi vs Nilai TB')
            ->assertDontSee('Aktivitas Terbaru')
            ->assertDontSee('Buat Pengajuan');

        // PIC CTXD cannot access submission creation routes
        $this->get('/submissions/create')->assertStatus(403);
        $this->post('/submissions', [])->assertStatus(403);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::query()->where('email', 'user@example.test')->firstOrFail();
        $user->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'user@example.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_single_account_pic_workflow_and_void_guard(): void
    {
        $submitter = User::query()->where('email', 'user@example.test')->firstOrFail();
        $pic = User::query()->where('email', 'pic@example.test')->firstOrFail();

        $pdf = UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf');

        // 1. User creates and submits Promosi submission with No. Invoice
        $this->actingAs($submitter)->post('/submissions', [
            'category' => 'promosi',
            'department' => $submitter->department,
            'activity_date' => '2026-12-20',
            'kas_merah_no' => 'KM-TEST-9001',
            'invoice_no' => 'INV/TEST/9001',
            'description' => 'Pengujian workflow',
            'submit_immediately' => '1',
            'attachment_types' => [0 => 'invoice'],
            'attachments' => [0 => $pdf],
            'recipients' => [
                [
                    'identitas' => '0123456789012345',
                    'nama_penerima' => 'PT Media Tes',
                    'alamat' => 'Jakarta',
                    'tanggal' => '2026-12-20',
                    'bentuk_jenis_biaya' => 'JASA PERIKLANAN DIGITAL',
                    'nominal' => 12500000,
                    'pph_dipotong' => 250000,
                    'nomor_bupot' => 'BP-901',
                    'keterangan' => 'Biaya iklan',
                ],
            ],
        ])->assertRedirect();

        $submission = Submission::query()->where('kas_merah_no', 'KM-TEST-9001')->firstOrFail();
        $this->assertSame(Submission::STATUS_MENUNGGU_VALIDASI, $submission->status);
        $this->assertSame('INV/TEST/9001', $submission->invoice_no);
        $this->assertSame(12500000, $submission->total_amount);

        // Verify detail page has No. Invoice, No. Voucher / BPH, and does not show removed No. Ref / BPH
        $this->actingAs($pic)->get("/submissions/{$submission->id}")
            ->assertStatus(200)
            ->assertSee('No. Invoice')
            ->assertSee('INV/TEST/9001')
            ->assertSee('No. Voucher / BPH (Opsional)')
            ->assertDontSee('No. Ref / BPH');

        // 2. PIC CTXD runs 1-click Validate, Approve & Terbitkan NVP WITHOUT No. Voucher / BPH (optional)
        $this->actingAs($pic)->post("/submissions/{$submission->id}/validate", [
            'approve_and_issue' => '1',
        ])->assertRedirect();

        $submission->refresh();
        $this->assertSame(Submission::STATUS_TERVERIFIKASI, $submission->status);
        $this->assertNull($submission->voucher_mdax_no);
        $this->assertNotNull($submission->verification_number);
        $this->assertStringStartsWith('NVP/CTL/', $submission->verification_number);

        // 3. Final step: PIC CTXD inputs No. Voucher / BPH at the end -> status becomes Selesai
        $this->actingAs($pic)->get("/submissions/{$submission->id}")
            ->assertStatus(200)
            ->assertSee('Penyelesaian Akhir (No. Voucher / BPH)');

        $this->actingAs($pic)->post("/submissions/{$submission->id}/complete", [
            'voucher_mdax_no' => 'VCR/BPH-2026-9999',
        ])->assertRedirect();

        $submission->refresh();
        $this->assertSame(Submission::STATUS_SELESAI, $submission->status);
        $this->assertSame('VCR/BPH-2026-9999', $submission->voucher_mdax_no);
        $this->assertNotNull($submission->completed_at);

        // 4. Void completed submission
        $this->actingAs($pic)->post("/submissions/{$submission->id}/void", [
            'reason' => 'Koreksi uji coba',
        ])->assertRedirect();

        $submission->refresh();
        $this->assertSame(Submission::STATUS_DIBATALKAN, $submission->status);
    }

    public function test_compliance_guards_block_locked_period_duplicate_key_and_bad_tax_id(): void
    {
        $submitter = User::query()->where('email', 'user@example.test')->firstOrFail();
        SystemSetting::current()->update([
            'locked_before_date' => '2026-12-01',
            'duplicate_key_guard' => true,
            'strict_tax_id_validation' => true,
        ]);

        // Locked period blocked
        $this->actingAs($submitter)->post('/submissions', [
            'category' => 'entertainment',
            'title' => 'Jamuan Periode Terkunci',
            'activity_date' => '2026-11-30',
            'kas_merah_no' => 'KM-LOCK-001',
            'submit_immediately' => '0',
            'recipients' => [
                [
                    'tanggal' => '2026-11-30',
                    'tempat' => 'Resto A',
                    'alamat' => 'Jakarta',
                    'jenis' => 'JAMUAN MAKAN',
                    'nominal' => 1000000,
                    'nama_relasi' => 'Budi',
                    'nama_perusahaan' => 'PT Mitra',
                ],
            ],
        ])->assertSessionHasErrors('activity_date');

        // Bad NPWP (< 15 digits) blocked on promosi
        $this->actingAs($submitter)->post('/submissions', [
            'category' => 'promosi',
            'title' => 'NPWP Invalid',
            'activity_date' => '2026-12-21',
            'kas_merah_no' => 'KM-NPWP-001',
            'submit_immediately' => '0',
            'recipients' => [
                [
                    'identitas' => '12345',
                    'nama_penerima' => 'Vendor X',
                    'alamat' => 'Jakarta',
                    'tanggal' => '2026-12-21',
                    'bentuk_jenis_biaya' => 'JASA PERIKLANAN DIGITAL',
                    'nominal' => 1000000,
                ],
            ],
        ])->assertSessionHasErrors('recipients');

        // Duplicate Kas Merah blocked
        $existingKm = Submission::query()->whereNotIn('status', ['ditolak', 'dibatalkan'])->firstOrFail()->kas_merah_no;
        $this->actingAs($submitter)->post('/submissions', [
            'category' => 'entertainment',
            'title' => 'Duplikat KM',
            'activity_date' => '2026-12-21',
            'kas_merah_no' => $existingKm,
            'submit_immediately' => '0',
            'recipients' => [
                [
                    'tanggal' => '2026-12-21',
                    'tempat' => 'Resto A',
                    'alamat' => 'Jakarta',
                    'jenis' => 'JAMUAN MAKAN',
                    'nominal' => 1000000,
                    'nama_relasi' => 'Budi',
                    'nama_perusahaan' => 'PT Mitra',
                ],
            ],
        ])->assertSessionHasErrors('kas_merah_no');
    }

    public function test_csv_export_and_import_preserve_tax_template_order_and_guard_formulas(): void
    {
        $pic = User::query()->where('email', 'pic@example.test')->firstOrFail();

        $res = $this->actingAs($pic)->get('/submissions/export?type=promosi');
        $res->assertStatus(200);
        $content = $res->getContent();
        $this->assertStringStartsWith(CsvService::UTF8_BOM, $content);
        $this->assertStringContainsString('Nomor,Identitas,"Nama Penerima",Alamat,Tanggal,"Bentuk & Jenis Biaya",Nilai,"PPh Dipotong/Dipungut","Nomor Bupot",Keterangan,"Kode Pengajuan"', $content);
        $this->assertStringContainsString('"=""0123456789012345"""', $content);

        // Single promosi export & template preserve leading zeros and round-trip cleanly
        $promosiSub = Submission::query()->where('category', 'promosi')->whereHas('recipients', fn ($q) => $q->where('identitas', 'like', '0%'))->firstOrFail();
        $singleCsv = $this->actingAs($pic)->get("/submissions/{$promosiSub->code}/export")->assertStatus(200)->getContent();
        $this->assertStringContainsString('"=""0', $singleCsv);

        $csvService = new CsvService();
        $roundTrip = $csvService->parseNominatifCsv($singleCsv, 'promosi');
        $this->assertStringStartsWith('0', $roundTrip[0]['identitas']);

        // Formula injection guard & semicolon CSV import
        $this->assertSame("'=SUM(A1)", $csvService->guardFormula('=SUM(A1)'));

        $sampleCsv = "Nomor;Identitas;Nama Penerima;Alamat;Tanggal;Bentuk & Jenis Biaya;Nilai;PPh Dipotong/Dipungut;Nomor Bupot;Keterangan\n"
            ."1;0123456789012345;PT Impor Jaya;Bandung;2026-12-20;JASA PERIKLANAN DIGITAL;5000000;100000;BP-1;Test\n";
        $parsed = $csvService->parseNominatifCsv($sampleCsv, 'promosi');
        $this->assertCount(1, $parsed);
        $this->assertSame('PT Impor Jaya', $parsed[0]['nama_penerima']);
        $this->assertSame(5000000, $parsed[0]['nominal']);
    }

    public function test_admin_routes_and_master_data_guards(): void
    {
        $user = User::query()->where('email', 'user@example.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();

        $this->actingAs($user)->get('/admin')->assertStatus(403);
        $this->actingAs($admin)->get('/admin')->assertStatus(200)->assertSee('Daftar Pengguna');
        $this->actingAs($admin)->get('/admin?tab=compliance')->assertStatus(200)->assertSee('Pengaturan Kepatuhan');

        // Cannot deactivate own admin account
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'role' => 'admin',
            'department' => $admin->department,
            'is_active' => '0',
        ])->assertSessionHasErrors('user');

        // Add master item
        $this->actingAs($admin)->post('/admin/master-items', [
            'type' => MasterItem::TYPE_PROMOSI,
            'name' => 'Promosi Digital Baru',
        ])->assertRedirect();

        $this->assertDatabaseHas('master_items', [
            'type' => MasterItem::TYPE_PROMOSI,
            'name' => 'PROMOSI DIGITAL BARU',
        ]);
    }

    public function test_all_pages_and_templates_render_cleanly(): void
    {
        $user = User::query()->where('email', 'user@example.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $draft = Submission::query()->where('status', Submission::STATUS_DRAFT)->where('submitter_id', $user->id)->firstOrFail();

        $this->actingAs($user)->get('/submissions')->assertStatus(200)->assertSee('Daftar Pengajuan');
        $this->actingAs($user)->get('/submissions/create')->assertStatus(200)->assertSee('Buat Pengajuan E-Nominatif Baru');
        $this->actingAs($user)->get("/submissions/{$draft->id}")->assertStatus(200)->assertSee($draft->code);
        $this->actingAs($user)->get("/submissions/{$draft->id}/edit")->assertStatus(200)->assertSee('Kesiapan Pengajuan');
        $this->actingAs($user)->get('/submissions/template/promosi')->assertStatus(200);
        $this->actingAs($user)->get('/submissions/template/entertainment')->assertStatus(200);
        $this->actingAs($admin)->get('/admin?tab=master')->assertStatus(200)->assertSee('Jenis Biaya Promosi');
    }

    public function test_can_import_both_temp_data_l11a_xlsx_templates_and_export_coretax_xml(): void
    {
        $csvService = new CsvService();

        $promosiXlsx = base_path('temp data/Copy of L11A_DaftarBiayaPromosi_Template.xlsx');
        $entXlsx = base_path('temp data/Copy of L11A_DaftarBiayaEntertainment_Template.xlsx');

        $promosiRows = $csvService->parseNominatifXlsx($promosiXlsx, 'promosi');
        $this->assertCount(9, $promosiRows);
        $this->assertSame('A1234JH', $promosiRows[0]['identitas']);
        $this->assertSame('MARTEEN', $promosiRows[0]['nama_penerima']);
        $this->assertSame('2023-03-21', $promosiRows[0]['tanggal']);
        $this->assertSame('EXHIBITION', $promosiRows[0]['bentuk_jenis_biaya']);
        $this->assertSame(5603838, $promosiRows[0]['nominal']); // 5603837.5 rounded commercially

        $entRows = $csvService->parseNominatifXlsx($entXlsx, 'entertainment');
        $this->assertCount(5, $entRows);
        $this->assertSame('2023-03-21', $entRows[0]['tanggal']);
        $this->assertSame('Jakarta', $entRows[0]['tempat']);
        $this->assertSame('JAMUAN MAKAN MALAM', $entRows[0]['jenis']);
        $this->assertSame(2400001, $entRows[0]['nominal']); // 2400000.5 rounded commercially
        $this->assertSame('PT Abal abal Jaya', $entRows[0]['nama_perusahaan']);

        // Verify seeded L11A samples & Coretax XML export
        $pic = User::query()->where('email', 'pic@example.test')->firstOrFail();
        $promoSub = Submission::query()->where('code', 'ENM-00033')->firstOrFail();
        $entSub = Submission::query()->where('code', 'ENM-00034')->firstOrFail();

        $this->actingAs($pic)->get("/submissions/{$promoSub->code}/export-xml")
            ->assertStatus(200)
            ->assertSee('<TIN>0010695997058000</TIN>', false)
            ->assertSee('<FormAndType>EXHIBITION</FormAndType>', false);

        $this->actingAs($pic)->get("/submissions/{$entSub->code}/export-xml")
            ->assertStatus(200)
            ->assertSee('<TypeOfEntertainment>JAMUAN MAKAN MALAM</TypeOfEntertainment>', false)
            ->assertSee('<CompanyName>PT Abal abal Jaya</CompanyName>', false);
    }

    public function test_pic_can_update_tb_and_unit_head_has_read_only_monitoring_access(): void
    {
        $pic = User::query()->where('email', 'pic@example.test')->firstOrFail();
        $unitHead = User::query()->where('email', 'unithead@example.test')->firstOrFail();
        $draft = Submission::query()->where('status', Submission::STATUS_DRAFT)->firstOrFail();

        // PIC CTXD manually inputs Trial Balance (TB) values
        $this->actingAs($pic)->post('/dashboard/tb', [
            'tb_label' => 'CGK',
            'tb_promosi_amount' => 100000000,
            'tb_entertainment_amount' => 337393872,
        ])->assertRedirect('/dashboard');

        $this->actingAs($pic)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('337.393.872')
            ->assertSee('Biaya Entertainment')
            ->assertSee('Biaya Promotion')
            ->assertSee('Collected (%)');

        // Unit Head can view Dashboard, Submissions list, and Submission detail
        $this->actingAs($unitHead)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Mode Pantau / Mengetahui')
            ->assertDontSee('+ Buat Pengajuan')
            ->assertDontSee('Input Nilai TB');
        $this->actingAs($unitHead)->get('/submissions')->assertStatus(200)->assertDontSee('+ Buat Pengajuan');
        $this->actingAs($unitHead)->get("/submissions/{$draft->code}")->assertStatus(200);

        // Unit Head is strictly blocked from creating, editing, deleting, submitting, approving, TB update, or admin
        $this->actingAs($unitHead)->get('/submissions/create')->assertStatus(403);
        $this->actingAs($unitHead)->post('/submissions', [])->assertStatus(403);
        $this->actingAs($unitHead)->get("/submissions/{$draft->id}/edit")->assertStatus(403);
        $this->actingAs($unitHead)->delete("/submissions/{$draft->id}")->assertStatus(403);
        $this->actingAs($unitHead)->post('/dashboard/tb', [
            'tb_promosi_amount' => 1,
            'tb_entertainment_amount' => 1,
        ])->assertStatus(403);
        $this->actingAs($unitHead)->get('/admin')->assertStatus(403);
    }
}
