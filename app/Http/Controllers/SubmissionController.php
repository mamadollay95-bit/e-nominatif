<?php

namespace App\Http\Controllers;

use App\Models\MasterItem;
use App\Models\NominatifRecipient;
use App\Models\Submission;
use App\Models\SubmissionAttachment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ComplianceService;
use App\Services\CsvService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function __construct(
        private readonly ComplianceService $compliance,
        private readonly CsvService $csv
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $scope = $request->string('scope', 'all')->toString();
        if ($scope !== 'mine') {
            $scope = 'all';
        }

        $query = $this->buildFilteredQuery($request, $user, $scope);

        $submissions = $query
            ->withCount('recipients')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        $statuses = Submission::STATUS_META;

        return view('submissions.index', [
            'submissions' => $submissions,
            'statuses' => $statuses,
            'scope' => $scope,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
                'category' => $request->string('category')->toString(),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        if (! $request->user()->canCreateOrEdit()) {
            abort(403, 'Akun Unit Head hanya memiliki akses pantau / mengetahui.');
        }

        $category = $request->string('category', Submission::CATEGORY_PROMOSI)->toString();
        if (! in_array($category, [Submission::CATEGORY_PROMOSI, Submission::CATEGORY_ENTERTAINMENT], true)) {
            $category = Submission::CATEGORY_PROMOSI;
        }

        return view('submissions.form', [
            'submission' => null,
            'defaultCategory' => $category,
            'promosiTypes' => MasterItem::listByType(MasterItem::TYPE_PROMOSI),
            'entertainmentTypes' => MasterItem::listByType(MasterItem::TYPE_ENTERTAINMENT),
            'departments' => MasterItem::listByType(MasterItem::TYPE_DEPARTMENT),
            'settings' => SystemSetting::current(),
            'initialRecipients' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canCreateOrEdit()) {
            abort(403, 'Akun Unit Head hanya memiliki akses pantau / mengetahui.');
        }

        $settings = SystemSetting::current();

        $validated = $request->validate([
            'category' => ['required', 'in:promosi,entertainment'],
            'department' => ['nullable', 'string', 'max:120'],
            'activity_date' => ['required', 'date'],
            'kas_merah_no' => ['required', 'string', 'max:100'],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'recipients' => ['required', 'array', 'min:1'],
            'attachments.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'attachment_types.*' => ['nullable', 'in:invoice,surat,pendukung'],
        ], [
            'activity_date.required' => 'Tanggal kegiatan wajib diisi.',
            'kas_merah_no.required' => 'Nomor Kas Merah wajib diisi.',
            'recipients.required' => 'Minimal harus ada 1 baris penerima pada daftar nominatif.',
            'attachments.*.mimes' => 'Lampiran hanya mendukung format PDF, JPG, atau PNG.',
            'attachments.*.max' => 'Ukuran setiap file lampiran maksimal 5 MB.',
        ]);

        $this->compliance->assertPeriodNotLocked($validated['activity_date'], $settings);
        $this->compliance->assertNoDuplicateKey(
            'kas_merah_no',
            $validated['kas_merah_no'],
            null,
            $settings,
            'Nomor Kas Merah',
            'kas_merah_no'
        );

        $recipientsData = $this->compliance->validateRecipients(
            $validated['category'],
            $validated['recipients'],
            $settings
        );

        $submitImmediately = $request->boolean('submit_immediately');
        $uploadedFiles = $this->extractUploadedAttachments($request);

        if ($submitImmediately && ! $this->hasRequiredProofAttachment($uploadedFiles)) {
            throw ValidationException::withMessages([
                'attachments' => 'Untuk langsung mengajukan ke CTXD, minimal 1 lampiran Invoice atau Surat Pengantar wajib diunggah.',
            ]);
        }

        $submission = DB::transaction(function () use ($user, $validated, $recipientsData, $uploadedFiles, $submitImmediately) {
            $totalAmount = array_sum(array_column($recipientsData, 'nominal'));
            $status = $submitImmediately ? Submission::STATUS_MENUNGGU_VALIDASI : Submission::STATUS_DRAFT;

            $department = trim((string) ($validated['department'] ?? '')) ?: $user->department;
            $autoTitle = ($validated['category'] === Submission::CATEGORY_PROMOSI ? 'Biaya Promosi' : 'Biaya Entertainment')
                .' — '.trim($validated['kas_merah_no']);

            $submission = Submission::query()->create([
                'code' => Submission::generateNextCode(),
                'category' => $validated['category'],
                'title' => $autoTitle,
                'activity_date' => $validated['activity_date'],
                'kas_merah_no' => trim($validated['kas_merah_no']),
                'invoice_no' => trim((string) ($validated['invoice_no'] ?? '')) ?: null,
                'description' => $validated['description'] ?? null,
                'submitter_id' => $user->id,
                'submitter_name' => $user->name,
                'department' => $department,
                'total_amount' => $totalAmount,
                'status' => $status,
                'submitted_at' => $submitImmediately ? now() : null,
            ]);

            foreach ($recipientsData as $row) {
                $submission->recipients()->create($row);
            }

            foreach ($uploadedFiles as $fileMeta) {
                $submission->attachments()->create($fileMeta);
            }

            $this->compliance->recordHistory(
                $submission,
                $user,
                'Membuat pengajuan',
                null,
                Submission::STATUS_DRAFT,
                'Pengajuan dibuat.'
            );

            if ($submitImmediately) {
                $this->compliance->recordHistory(
                    $submission,
                    $user,
                    'Mengajukan ke CTXD',
                    Submission::STATUS_DRAFT,
                    Submission::STATUS_MENUNGGU_VALIDASI,
                    'Diajukan langsung saat pembuatan.'
                );
            }

            return $submission;
        });

        $msg = $submitImmediately
            ? "Pengajuan {$submission->code} berhasil dibuat dan diajukan ke PIC CTXD."
            : "Draft pengajuan {$submission->code} berhasil disimpan.";

        return redirect()->route('submissions.show', $submission)->with('status', $msg);
    }

    public function show(Request $request, Submission $submission): View
    {
        $submission->load(['submitter', 'recipients', 'attachments', 'histories']);
        $settings = SystemSetting::current();

        return view('submissions.show', [
            'submission' => $submission,
            'settings' => $settings,
            'user' => $request->user(),
            'previewNvp' => $settings->formatNvp(),
        ]);
    }

    public function edit(Request $request, Submission $submission): View
    {
        $this->authorizeEdit($request->user(), $submission);

        $submission->load(['recipients', 'attachments']);

        $initialRecipients = $submission->recipients->map(function (NominatifRecipient $r) {
            return [
                'tanggal' => $r->tanggal?->format('Y-m-d') ?? '',
                'alamat' => $r->alamat ?? '',
                'nominal' => $r->nominal,
                'keterangan' => $r->keterangan ?? '',
                'identitas' => $r->identitas ?? '',
                'nama_penerima' => $r->nama_penerima ?? '',
                'bentuk_jenis_biaya' => $r->bentuk_jenis_biaya ?? '',
                'pph_dipotong' => $r->pph_dipotong ?? 0,
                'nomor_bupot' => $r->nomor_bupot ?? '',
                'tempat' => $r->tempat ?? '',
                'jenis' => $r->jenis ?? '',
                'nama_relasi' => $r->nama_relasi ?? '',
                'jabatan' => $r->jabatan ?? '',
                'nama_perusahaan' => $r->nama_perusahaan ?? '',
                'jenis_usaha' => $r->jenis_usaha ?? '',
            ];
        })->values()->all();

        return view('submissions.form', [
            'submission' => $submission,
            'defaultCategory' => $submission->category,
            'promosiTypes' => MasterItem::listByType(MasterItem::TYPE_PROMOSI),
            'entertainmentTypes' => MasterItem::listByType(MasterItem::TYPE_ENTERTAINMENT),
            'departments' => MasterItem::listByType(MasterItem::TYPE_DEPARTMENT),
            'settings' => SystemSetting::current(),
            'initialRecipients' => $initialRecipients,
        ]);
    }

    public function update(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeEdit($user, $submission);
        $settings = SystemSetting::current();

        $validated = $request->validate([
            'category' => ['required', 'in:promosi,entertainment'],
            'department' => ['nullable', 'string', 'max:120'],
            'activity_date' => ['required', 'date'],
            'kas_merah_no' => ['required', 'string', 'max:100'],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'recipients' => ['required', 'array', 'min:1'],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
            'attachments.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'attachment_types.*' => ['nullable', 'in:invoice,surat,pendukung'],
        ]);

        $this->compliance->assertPeriodNotLocked($validated['activity_date'], $settings);
        $this->compliance->assertNoDuplicateKey(
            'kas_merah_no',
            $validated['kas_merah_no'],
            $submission->id,
            $settings,
            'Nomor Kas Merah',
            'kas_merah_no'
        );

        $recipientsData = $this->compliance->validateRecipients(
            $validated['category'],
            $validated['recipients'],
            $settings
        );

        $removeIds = array_map('intval', $validated['remove_attachment_ids'] ?? []);
        $uploadedFiles = $this->extractUploadedAttachments($request);
        $submitImmediately = $request->boolean('submit_immediately');

        if ($submitImmediately) {
            $remainingProof = $submission->attachments()
                ->whereNotIn('id', $removeIds)
                ->whereIn('type', [SubmissionAttachment::TYPE_INVOICE, SubmissionAttachment::TYPE_SURAT])
                ->exists();

            if (! $remainingProof && ! $this->hasRequiredProofAttachment($uploadedFiles)) {
                throw ValidationException::withMessages([
                    'attachments' => 'Untuk mengajukan ke CTXD, minimal 1 lampiran Invoice atau Surat Pengantar wajib tersedia.',
                ]);
            }
        }

        DB::transaction(function () use ($user, $submission, $validated, $recipientsData, $removeIds, $uploadedFiles, $submitImmediately) {
            $oldStatus = $submission->status;
            $newStatus = $submitImmediately ? Submission::STATUS_MENUNGGU_VALIDASI : $oldStatus;

            if ($removeIds !== []) {
                $submission->attachments()->whereIn('id', $removeIds)->delete();
            }

            foreach ($uploadedFiles as $fileMeta) {
                $submission->attachments()->create($fileMeta);
            }

            $submission->recipients()->delete();
            foreach ($recipientsData as $row) {
                $submission->recipients()->create($row);
            }

            $department = trim((string) ($validated['department'] ?? '')) ?: ($submission->department ?: $user->department);
            $autoTitle = ($validated['category'] === Submission::CATEGORY_PROMOSI ? 'Biaya Promosi' : 'Biaya Entertainment')
                .' — '.trim($validated['kas_merah_no']);

            $submission->update([
                'category' => $validated['category'],
                'title' => $autoTitle,
                'department' => $department,
                'activity_date' => $validated['activity_date'],
                'kas_merah_no' => trim($validated['kas_merah_no']),
                'invoice_no' => trim((string) ($validated['invoice_no'] ?? '')) ?: null,
                'description' => $validated['description'] ?? null,
                'total_amount' => array_sum(array_column($recipientsData, 'nominal')),
                'status' => $newStatus,
                'revision_note' => $submitImmediately ? null : $submission->revision_note,
                'submitted_at' => $submitImmediately ? now() : $submission->submitted_at,
            ]);

            $this->compliance->recordHistory(
                $submission,
                $user,
                'Memperbarui pengajuan',
                $oldStatus,
                $oldStatus,
                'Data pengajuan atau daftar nominatif diperbarui.'
            );

            if ($submitImmediately) {
                $this->compliance->recordHistory(
                    $submission,
                    $user,
                    $oldStatus === Submission::STATUS_PERLU_REVISI ? 'Mengajukan ulang revisi' : 'Mengajukan ke CTXD',
                    $oldStatus,
                    Submission::STATUS_MENUNGGU_VALIDASI,
                    'Diajukan untuk validasi PIC CTXD.'
                );
            }
        });

        $msg = $submitImmediately
            ? "Pengajuan {$submission->code} berhasil diperbarui dan diajukan ke CTXD."
            : "Perubahan pada {$submission->code} berhasil disimpan.";

        return redirect()->route('submissions.show', $submission)->with('status', $msg);
    }

    public function destroy(Request $request, Submission $submission): RedirectResponse
    {
        $user = $request->user();
        if (! $submission->isDeletable()) {
            abort(403, 'Hanya pengajuan berstatus Draft yang dapat dihapus.');
        }
        if ($user->role !== User::ROLE_ADMIN && $submission->submitter_id !== $user->id) {
            abort(403, 'Anda hanya dapat menghapus draft milik Anda sendiri.');
        }

        $code = $submission->code;
        $submission->delete();

        return redirect()->route('submissions.index')->with('status', "Draft {$code} berhasil dihapus.");
    }

    public function submit(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeEdit($user, $submission);
        $settings = SystemSetting::current();

        $this->compliance->assertPeriodNotLocked($submission->activity_date->format('Y-m-d'), $settings);

        if (! $submission->canBeSubmitted()) {
            return back()->withErrors([
                'attachments' => 'Minimal harus ada 1 lampiran Invoice atau Surat Pengantar sebelum diajukan ke CTXD.',
            ]);
        }

        $oldStatus = $submission->status;
        $submission->update([
            'status' => Submission::STATUS_MENUNGGU_VALIDASI,
            'revision_note' => null,
            'submitted_at' => now(),
        ]);

        $this->compliance->recordHistory(
            $submission,
            $user,
            $oldStatus === Submission::STATUS_PERLU_REVISI ? 'Mengajukan ulang revisi' : 'Mengajukan ke CTXD',
            $oldStatus,
            Submission::STATUS_MENUNGGU_VALIDASI,
            'Pengajuan dikirim ke antrean validasi PIC CTXD.'
        );

        return redirect()->route('submissions.show', $submission)
            ->with('status', "Pengajuan {$submission->code} berhasil diajukan ke CTXD.");
    }

    public function validateSubmission(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canValidate()) {
            abort(403, 'Hanya PIC CTXD atau Admin yang dapat memvalidasi pengajuan.');
        }
        if ($submission->status !== Submission::STATUS_MENUNGGU_VALIDASI) {
            return back()->withErrors(['status' => 'Pengajuan tidak berada pada status Menunggu Validasi.']);
        }

        $settings = SystemSetting::current();
        $validated = $request->validate([
            'voucher_mdax_no' => ['nullable', 'string', 'max:100'],
            'approve_and_issue' => ['nullable', 'boolean'],
            'custom_verification_number' => ['nullable', 'string', 'max:120'],
        ]);

        $voucherNo = trim((string) ($validated['voucher_mdax_no'] ?? ''));
        if ($voucherNo !== '') {
            $this->compliance->assertNoDuplicateKey('voucher_mdax_no', $voucherNo, $submission->id, $settings, 'Nomor Voucher / BPH', 'voucher_mdax_no');
        }

        $approveAndIssue = $request->boolean('approve_and_issue');
        $customNvp = $validated['custom_verification_number'] ?? null;

        DB::transaction(function () use ($user, $submission, $voucherNo, $approveAndIssue, $customNvp) {
            $submission->update([
                'voucher_mdax_no' => $voucherNo !== '' ? $voucherNo : null,
                'ref_bph_no' => null,
                'validated_at' => now(),
                'status' => Submission::STATUS_MENUNGGU_APPROVAL,
            ]);

            $this->compliance->recordHistory(
                $submission,
                $user,
                'Validasi lampiran & key rekonsiliasi',
                Submission::STATUS_MENUNGGU_VALIDASI,
                Submission::STATUS_MENUNGGU_APPROVAL,
                $voucherNo !== '' ? "No. Voucher / BPH: {$voucherNo}" : 'Validasi lampiran (tanpa No. Voucher / BPH).'
            );

            if ($approveAndIssue) {
                $nvp = $this->compliance->generateOrUseNvp($submission, $customNvp);
                $submission->update([
                    'status' => Submission::STATUS_TERVERIFIKASI,
                    'verification_number' => $nvp,
                    'approved_at' => now(),
                    'verified_at' => now(),
                ]);

                $this->compliance->recordHistory(
                    $submission,
                    $user,
                    'Approve & Terbitkan NVP (1-Klik)',
                    Submission::STATUS_MENUNGGU_APPROVAL,
                    Submission::STATUS_TERVERIFIKASI,
                    "NVP diterbitkan: {$nvp}"
                );
            }
        });

        $msg = $approveAndIssue
            ? "Pengajuan {$submission->code} divalidasi, disetujui, dan NVP {$submission->fresh()->verification_number} diterbitkan."
            : "Validasi {$submission->code} tersimpan. Status kini Menunggu Approval.";

        return redirect()->route('submissions.show', $submission)->with('status', $msg);
    }

    public function approve(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canApproveOrReject()) {
            abort(403);
        }
        if ($submission->status !== Submission::STATUS_MENUNGGU_APPROVAL) {
            return back()->withErrors(['status' => 'Pengajuan harus berstatus Menunggu Approval.']);
        }

        $issueNow = $request->boolean('issue_now');
        $customNvp = $request->string('custom_verification_number')->toString();

        DB::transaction(function () use ($user, $submission, $issueNow, $customNvp) {
            if ($issueNow) {
                $nvp = $this->compliance->generateOrUseNvp($submission, $customNvp);
                $submission->update([
                    'status' => Submission::STATUS_TERVERIFIKASI,
                    'verification_number' => $nvp,
                    'approved_at' => now(),
                    'verified_at' => now(),
                ]);

                $this->compliance->recordHistory(
                    $submission,
                    $user,
                    'Approve & Terbitkan NVP',
                    Submission::STATUS_MENUNGGU_APPROVAL,
                    Submission::STATUS_TERVERIFIKASI,
                    "NVP diterbitkan: {$nvp}"
                );
            } else {
                $submission->update([
                    'status' => Submission::STATUS_DISETUJUI,
                    'approved_at' => now(),
                ]);

                $this->compliance->recordHistory(
                    $submission,
                    $user,
                    'Menyetujui pengajuan',
                    Submission::STATUS_MENUNGGU_APPROVAL,
                    Submission::STATUS_DISETUJUI,
                    'Pengajuan disetujui; menunggu penerbitan NVP.'
                );
            }
        });

        $msg = $issueNow
            ? "Pengajuan {$submission->code} disetujui dan NVP {$submission->fresh()->verification_number} berhasil diterbitkan."
            : "Pengajuan {$submission->code} berhasil disetujui.";

        return redirect()->route('submissions.show', $submission)->with('status', $msg);
    }

    public function issueNumber(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canApproveOrReject()) {
            abort(403);
        }
        if ($submission->status !== Submission::STATUS_DISETUJUI) {
            return back()->withErrors(['status' => 'Hanya pengajuan berstatus Disetujui yang dapat diterbitkan NVP.']);
        }

        $customNvp = $request->string('custom_verification_number')->toString();
        $nvp = $this->compliance->generateOrUseNvp($submission, $customNvp);

        $submission->update([
            'status' => Submission::STATUS_TERVERIFIKASI,
            'verification_number' => $nvp,
            'verified_at' => now(),
        ]);

        $this->compliance->recordHistory(
            $submission,
            $user,
            'Menerbitkan Nomor Verifikasi Pajak',
            Submission::STATUS_DISETUJUI,
            Submission::STATUS_TERVERIFIKASI,
            "NVP diterbitkan: {$nvp}"
        );

        return redirect()->route('submissions.show', $submission)
            ->with('status', "Nomor Verifikasi Pajak {$nvp} berhasil diterbitkan.");
    }

    public function complete(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canApproveOrReject()) {
            abort(403);
        }
        if (! in_array($submission->status, [Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI], true)) {
            return back()->withErrors(['status' => 'Input akhir No. Voucher / BPH hanya dapat diproses setelah pengajuan Terverifikasi (NVP terbit).']);
        }

        $settings = SystemSetting::current();
        $validated = $request->validate([
            'voucher_mdax_no' => ['required', 'string', 'max:100'],
        ], [
            'voucher_mdax_no.required' => 'Nomor Voucher / BPH wajib diisi untuk menyelesaikan pengajuan.',
        ]);

        $voucherNo = trim($validated['voucher_mdax_no']);
        $this->compliance->assertNoDuplicateKey('voucher_mdax_no', $voucherNo, $submission->id, $settings, 'Nomor Voucher / BPH', 'voucher_mdax_no');

        $oldStatus = $submission->status;
        $submission->update([
            'voucher_mdax_no' => $voucherNo,
            'status' => Submission::STATUS_SELESAI,
            'completed_at' => $submission->completed_at ?? now(),
        ]);

        $this->compliance->recordHistory(
            $submission,
            $user,
            $oldStatus === Submission::STATUS_SELESAI ? 'Memperbarui No. Voucher / BPH' : 'Menyelesaikan pengajuan (Input No. Voucher / BPH)',
            $oldStatus,
            Submission::STATUS_SELESAI,
            "No. Voucher / BPH: {$voucherNo}"
        );

        return redirect()->route('submissions.show', $submission)
            ->with('status', "Pengajuan {$submission->code} selesai dengan No. Voucher / BPH {$voucherNo}.");
    }

    public function requestRevision(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canApproveOrReject()) {
            abort(403);
        }
        if (! in_array($submission->status, [Submission::STATUS_MENUNGGU_VALIDASI, Submission::STATUS_MENUNGGU_APPROVAL], true)) {
            return back()->withErrors(['status' => 'Status pengajuan saat ini tidak dapat diminta revisi.']);
        }

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ], [
            'note.required' => 'Catatan revisi wajib diisi.',
        ]);

        $oldStatus = $submission->status;
        $submission->update([
            'status' => Submission::STATUS_PERLU_REVISI,
            'revision_note' => trim($validated['note']),
        ]);

        $this->compliance->recordHistory(
            $submission,
            $user,
            'Meminta revisi',
            $oldStatus,
            Submission::STATUS_PERLU_REVISI,
            trim($validated['note'])
        );

        return redirect()->route('submissions.show', $submission)
            ->with('status', "Pengajuan {$submission->code} dikembalikan ke pemohon untuk revisi.");
    }

    public function reject(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canApproveOrReject()) {
            abort(403);
        }
        if (! in_array($submission->status, [Submission::STATUS_MENUNGGU_VALIDASI, Submission::STATUS_MENUNGGU_APPROVAL], true)) {
            return back()->withErrors(['status' => 'Status pengajuan saat ini tidak dapat ditolak.']);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $oldStatus = $submission->status;
        $submission->update([
            'status' => Submission::STATUS_DITOLAK,
            'reject_reason' => trim($validated['reason']),
        ]);

        $this->compliance->recordHistory(
            $submission,
            $user,
            'Menolak pengajuan',
            $oldStatus,
            Submission::STATUS_DITOLAK,
            trim($validated['reason'])
        );

        return redirect()->route('submissions.show', $submission)
            ->with('status', "Pengajuan {$submission->code} telah ditolak secara permanen.");
    }

    public function void(Request $request, Submission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canApproveOrReject()) {
            abort(403);
        }
        if (! in_array($submission->status, [Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI], true)) {
            return back()->withErrors(['status' => 'Hanya pengajuan Terverifikasi atau Selesai yang dapat di-Void.']);
        }

        $settings = SystemSetting::current();
        $this->compliance->assertPeriodNotLocked($submission->activity_date->format('Y-m-d'), $settings);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Alasan pembatalan (Void) wajib diisi.',
        ]);

        $oldStatus = $submission->status;
        $submission->update([
            'status' => Submission::STATUS_DIBATALKAN,
            'void_reason' => trim($validated['reason']),
            'voided_at' => now(),
        ]);

        $this->compliance->recordHistory(
            $submission,
            $user,
            'Membatalkan (Void) NVP',
            $oldStatus,
            Submission::STATUS_DIBATALKAN,
            trim($validated['reason'])
        );

        return redirect()->route('submissions.show', $submission)
            ->with('status', "NVP pada {$submission->code} berhasil dibatalkan (Void).");
    }

    public function previewAttachment(SubmissionAttachment $attachment): Response
    {
        $binary = base64_decode($attachment->content_base64, true);
        if ($binary === false) {
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes($attachment->original_name).'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function downloadAttachment(SubmissionAttachment $attachment): Response
    {
        $binary = base64_decode($attachment->content_base64, true);
        if ($binary === false) {
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'attachment; filename="'.addslashes($attachment->original_name).'"',
        ]);
    }

    public function export(Request $request): Response
    {
        $type = $request->string('type', 'summary')->toString();
        $scope = $request->string('scope', 'all')->toString();
        $submissions = $this->buildFilteredQuery($request, $request->user(), $scope)
            ->with('recipients')
            ->orderByDesc('created_at')
            ->get();

        $stamp = now()->format('Ymd-His');

        if ($type === Submission::CATEGORY_PROMOSI) {
            $csv = $this->csv->exportMassNominatif($submissions, Submission::CATEGORY_PROMOSI);
            $filename = "e-nominatif-promosi-{$stamp}.csv";
        } elseif ($type === Submission::CATEGORY_ENTERTAINMENT) {
            $csv = $this->csv->exportMassNominatif($submissions, Submission::CATEGORY_ENTERTAINMENT);
            $filename = "e-nominatif-entertainment-{$stamp}.csv";
        } else {
            $csv = $this->csv->exportSummary($submissions);
            $filename = "e-nominatif-ringkasan-{$stamp}.csv";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportSingle(Submission $submission): Response
    {
        $submission->load('recipients');
        $csv = $this->csv->exportSingleSubmission($submission);
        $filename = strtolower($submission->code)."-{$submission->category}.csv";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportCoretaxXml(Submission $submission): Response
    {
        $submission->load('recipients');
        $settings = SystemSetting::current();
        $xml = $this->csv->exportCoretaxXml($submission, $settings->company_npwp ?: '0010695997058000');
        $filename = strtolower($submission->code)."-l11a-{$submission->category}.xml";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function downloadTemplate(string $category): Response
    {
        if (! in_array($category, [Submission::CATEGORY_PROMOSI, Submission::CATEGORY_ENTERTAINMENT], true)) {
            abort(404);
        }

        $csv = $this->csv->exportTemplate($category);
        $filename = "template-nominatif-{$category}.csv";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function importCsv(Request $request): JsonResponse
    {
        $request->validate([
            'category' => ['required', 'in:promosi,entertainment'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:4096'],
        ]);

        $file = $request->file('csv_file');
        $category = $request->string('category')->toString();
        $ext = mb_strtolower($file->getClientOriginalExtension());

        if ($ext === 'xlsx') {
            $rows = $this->csv->parseNominatifXlsx($file->getRealPath(), $category);
        } else {
            $content = file_get_contents($file->getRealPath()) ?: '';
            $rows = $this->csv->parseNominatifCsv($content, $category);
        }

        if ($rows === []) {
            return response()->json([
                'message' => 'Tidak ada baris data yang dapat dibaca dari file CSV/Excel.',
                'rows' => [],
            ], 422);
        }

        return response()->json([
            'message' => count($rows).' baris berhasil diimpor.',
            'rows' => $rows,
        ]);
    }

    private function buildFilteredQuery(Request $request, User $user, string $scope): Builder
    {
        $query = Submission::query();

        if ($scope === 'mine') {
            $query->where('submitter_id', $user->id);
        }

        $q = trim($request->string('q')->toString());
        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function (Builder $sub) use ($like) {
                $sub->whereRaw('LOWER(code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(title) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(department, '')) LIKE ?", [$like])
                    ->orWhereRaw('LOWER(submitter_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(kas_merah_no) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(invoice_no, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(voucher_mdax_no, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(verification_number, '')) LIKE ?", [$like]);
            });
        }

        $status = trim($request->string('status')->toString());
        if ($status === 'approval_queue') {
            $query->whereIn('status', [Submission::STATUS_MENUNGGU_VALIDASI, Submission::STATUS_MENUNGGU_APPROVAL]);
        } elseif ($status !== '' && array_key_exists($status, Submission::STATUS_META)) {
            $query->where('status', $status);
        }

        $category = trim($request->string('category')->toString());
        if (in_array($category, [Submission::CATEGORY_PROMOSI, Submission::CATEGORY_ENTERTAINMENT], true)) {
            $query->where('category', $category);
        }

        $dateFrom = trim($request->string('date_from')->toString());
        if ($dateFrom !== '') {
            $query->whereDate('activity_date', '>=', $dateFrom);
        }

        $dateTo = trim($request->string('date_to')->toString());
        if ($dateTo !== '') {
            $query->whereDate('activity_date', '<=', $dateTo);
        }

        return $query;
    }

    private function authorizeEdit(User $user, Submission $submission): void
    {
        if (! $user->canCreateOrEdit()) {
            abort(403, 'Akun Unit Head hanya memiliki akses pantau / mengetahui.');
        }

        if (! $submission->isEditable()) {
            abort(403, 'Pengajuan hanya dapat diubah saat berstatus Draft atau Perlu Revisi.');
        }

        if ($user->role !== User::ROLE_ADMIN && $submission->submitter_id !== $user->id) {
            abort(403, 'Anda hanya dapat mengubah pengajuan milik Anda sendiri.');
        }
    }

    private function extractUploadedAttachments(Request $request): array
    {
        $files = $request->file('attachments', []);
        $types = $request->input('attachment_types', []);
        $result = [];

        foreach ($files as $idx => $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $type = $types[$idx] ?? SubmissionAttachment::TYPE_PENDUKUNG;
            if (! in_array($type, [SubmissionAttachment::TYPE_INVOICE, SubmissionAttachment::TYPE_SURAT, SubmissionAttachment::TYPE_PENDUKUNG], true)) {
                $type = SubmissionAttachment::TYPE_PENDUKUNG;
            }

            $raw = file_get_contents($file->getRealPath());
            $result[] = [
                'type' => $type,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize() ?: strlen((string) $raw),
                'content_base64' => base64_encode((string) $raw),
            ];
        }

        return $result;
    }

    private function hasRequiredProofAttachment(array $uploadedFiles): bool
    {
        foreach ($uploadedFiles as $file) {
            if (in_array($file['type'], [SubmissionAttachment::TYPE_INVOICE, SubmissionAttachment::TYPE_SURAT], true)) {
                return true;
            }
        }

        return false;
    }
}
