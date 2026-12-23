@extends('layouts.app')

@section('title', "{$submission->code} — {$submission->title}")

@section('content')
@php
    use App\Models\Submission;
    use App\Models\User;
    use App\Support\Format;

    $meta = $submission->statusMeta();
    $isPromosi = $submission->category === Submission::CATEGORY_PROMOSI;
    $isHighValue = $submission->total_amount >= $settings->approval_threshold_amount
        && in_array($submission->status, [Submission::STATUS_MENUNGGU_VALIDASI, Submission::STATUS_MENUNGGU_APPROVAL], true);

    $canEdit = $user->canCreateOrEdit() && $submission->isEditable() && ($user->isAdmin() || $submission->submitter_id === $user->id);
    $canDelete = $user->canCreateOrEdit() && $submission->isDeletable() && ($user->isAdmin() || $submission->submitter_id === $user->id);
    $isLockedPeriod = $settings->locked_before_date && $submission->activity_date->format('Y-m-d') <= $settings->locked_before_date->format('Y-m-d');

    $stages = [
        ['label' => 'Draft', 'done' => true],
        ['label' => 'Diajukan', 'done' => $submission->submitted_at !== null],
        ['label' => 'Validasi PIC', 'done' => $submission->validated_at !== null],
        ['label' => 'Approval', 'done' => $submission->approved_at !== null],
        ['label' => 'Terbit NVP', 'done' => $submission->verified_at !== null],
        ['label' => $submission->status === Submission::STATUS_DIBATALKAN ? 'Void' : ($submission->status === Submission::STATUS_DITOLAK ? 'Ditolak' : 'Selesai'),
         'done' => in_array($submission->status, [Submission::STATUS_SELESAI, Submission::STATUS_DITOLAK, Submission::STATUS_DIBATALKAN], true)],
    ];
@endphp

<div class="space-y-6">
    {{-- Official Print Header (Only on @media print) --}}
    <div class="print-only border-b-2 border-[#142038] pb-4 mb-4">
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs uppercase tracking-wider font-semibold text-slate-600">Corporate Tax &amp; Compliance (CTXD)</div>
                <h1 class="text-xl font-bold text-[#142038]">LEMBAR VERIFIKASI DAFTAR NOMINATIF PAJAK</h1>
                <div class="text-xs text-slate-600 mt-0.5">
                    Dasar Hukum: {{ $isPromosi ? 'PMK-02/PMK.03/2010 (Biaya Promosi Perusahaan)' : 'SE-27/PJ.22/1986 (Biaya Entertainment)' }}
                </div>
            </div>
            <div class="text-right font-mono text-xs">
                <div class="font-bold text-sm">{{ $submission->code }}</div>
                @if($submission->verification_number)
                    <div class="font-bold text-emerald-800">{{ $submission->verification_number }}</div>
                @endif
                <div>Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
            </div>
        </div>
    </div>

    {{-- Top Bar --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 no-print">
        <div>
            <a href="{{ route('submissions.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800">
                ← Kembali ke Daftar Pengajuan
            </a>
            <div class="flex items-center gap-2.5 flex-wrap mt-1">
                <span class="font-mono text-sm font-bold px-2.5 py-0.5 rounded-md bg-[#142038] text-white">{{ $submission->code }}</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $meta['badgeClass'] }}">
                    {{ $meta['full'] }}
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-200/70 text-slate-700">
                    {{ $submission->categoryLabel() }}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-[#142038] mt-1.5">{{ $submission->categoryLabel() }} — {{ $submission->department ?: '-' }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('submissions.export-single', $submission) }}"
               class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                Ekspor CSV Satuan
            </a>
            <a href="{{ route('submissions.export-xml', $submission) }}"
               class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                Ekspor XML Coretax (L11A)
            </a>
            <button type="button" onclick="window.print()"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
                Cetak Resmi
            </button>
            @if($canEdit)
                <a href="{{ route('submissions.edit', $submission) }}"
                   class="px-3.5 py-2 rounded-lg bg-[#142038] hover:bg-slate-800 text-white text-xs font-semibold">
                    Edit Pengajuan
                </a>
            @endif
        </div>
    </div>

    {{-- 6-Stage Stepper --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 no-print">
        <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
            @foreach($stages as $idx => $st)
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center shrink-0 {{ $st['done'] ? 'bg-[#142038] text-white' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                        {{ $idx + 1 }}
                    </div>
                    <span class="text-xs font-semibold {{ $st['done'] ? 'text-[#142038]' : 'text-slate-400' }}">
                        {{ $st['label'] }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Alerts: High Value / Revision / Reject / Void --}}
    @if($isHighValue)
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 flex items-start gap-3">
            <span class="font-bold text-amber-700">⚠ Nilai Tinggi:</span>
            <span>Total nominal pengajuan (<strong class="tabular-nums">{{ Format::rupiah($submission->total_amount) }}</strong>) mencapai atau melebihi ambang batas tinjauan (<strong class="tabular-nums">{{ Format::rupiah($settings->approval_threshold_amount) }}</strong>). Mohon periksa kelengkapan bukti secara teliti.</span>
        </div>
    @endif

    @if($submission->status === Submission::STATUS_PERLU_REVISI && $submission->revision_note)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <div class="font-bold">Catatan Revisi CTXD:</div>
            <div class="mt-0.5">{{ $submission->revision_note }}</div>
        </div>
    @endif

    @if($submission->status === Submission::STATUS_DITOLAK && $submission->reject_reason)
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
            <div class="font-bold">Alasan Penolakan:</div>
            <div class="mt-0.5">{{ $submission->reject_reason }}</div>
        </div>
    @endif

    @if($submission->status === Submission::STATUS_DIBATALKAN && $submission->void_reason)
        <div class="rounded-xl border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-800">
            <div class="font-bold">Alasan Pembatalan (Void):</div>
            <div class="mt-0.5">{{ $submission->void_reason }}</div>
        </div>
    @endif

    <div class="grid lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Details, Nominatif, Attachments, History --}}
        <div class="lg:col-span-8 space-y-6">
            {{-- General & Reconciliation Keys --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 print-card space-y-4">
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <div>
                        <div class="text-slate-500">Pemohon &amp; Departemen</div>
                        <div class="font-semibold text-slate-900 mt-0.5">{{ $submission->submitter_name }}</div>
                        <div class="text-slate-500">{{ $submission->department }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Tanggal Kegiatan</div>
                        <div class="font-semibold text-slate-900 mt-0.5">{{ Format::dateId($submission->activity_date) }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Total Nilai Nominatif</div>
                        <div class="font-bold text-base text-[#142038] tabular-nums mt-0.5">{{ Format::rupiah($submission->total_amount) }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Dasar Regulasi</div>
                        <div class="font-semibold text-slate-900 mt-0.5">{{ $isPromosi ? 'PMK-02/PMK.03/2010' : 'SE-27/PJ.22/1986' }}</div>
                    </div>
                </div>

                @if($submission->description)
                    <div class="pt-3 border-t border-slate-100 text-xs text-slate-700">
                        <span class="font-semibold text-slate-500 block mb-0.5">Keterangan:</span>
                        {{ $submission->description }}
                    </div>
                @endif

                {{-- Key Rekonsiliasi --}}
                <div class="pt-3 border-t border-slate-100 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                        <div class="text-[11px] text-slate-500">No. Kas Merah</div>
                        <div class="font-mono text-xs font-bold text-slate-900 mt-0.5">{{ $submission->kas_merah_no }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                        <div class="text-[11px] text-slate-500">No. Invoice</div>
                        <div class="font-mono text-xs font-bold text-slate-900 mt-0.5">{{ $submission->invoice_no ?: '-' }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                        <div class="text-[11px] text-slate-500">No. Voucher / BPH</div>
                        <div class="font-mono text-xs font-bold text-slate-900 mt-0.5">{{ $submission->voucher_mdax_no ?: '-' }}</div>
                    </div>
                    <div class="rounded-xl {{ $submission->verification_number ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50 border-slate-200/70' }} border p-3">
                        <div class="text-[11px] {{ $submission->verification_number ? 'text-emerald-700' : 'text-slate-500' }}">Nomor Verifikasi Pajak (NVP)</div>
                        <div class="flex items-center justify-between gap-2 mt-0.5">
                            <span class="font-mono text-xs font-bold {{ $submission->verification_number ? 'text-emerald-800' : 'text-slate-900' }}">
                                {{ $submission->verification_number ?: 'Belum terbit' }}
                            </span>
                            @if($submission->verification_number)
                                <button type="button"
                                        onclick="window.copyToClipboard('{{ $submission->verification_number }}', this)"
                                        class="no-print text-[10px] font-semibold px-2 py-0.5 rounded bg-emerald-700 text-white hover:bg-emerald-800 cursor-pointer">
                                    Salin
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Nominatif Table --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden print-card">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#142038]">Daftar Nominatif ({{ $submission->recipients->count() }} Baris)</h2>
                    <span class="text-xs font-semibold text-slate-500 tabular-nums">Total: {{ Format::rupiah($submission->total_amount) }}</span>
                </div>
                <div class="overflow-x-auto">
                    @if($isPromosi)
                        <table class="min-w-full text-xs divide-y divide-slate-200">
                            <thead class="bg-slate-50 text-slate-600 font-semibold">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">No</th>
                                    <th class="px-3 py-2.5 text-left">Identitas</th>
                                    <th class="px-3 py-2.5 text-left">Nama Penerima</th>
                                    <th class="px-3 py-2.5 text-left">Alamat</th>
                                    <th class="px-3 py-2.5 text-left">Tanggal</th>
                                    <th class="px-3 py-2.5 text-left">Bentuk &amp; Jenis Biaya</th>
                                    <th class="px-3 py-2.5 text-right">Nilai</th>
                                    <th class="px-3 py-2.5 text-right">PPh</th>
                                    <th class="px-3 py-2.5 text-left">No. Bupot</th>
                                    <th class="px-3 py-2.5 text-left">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($submission->recipients as $idx => $rec)
                                    <tr>
                                        <td class="px-3 py-2.5 font-mono text-slate-500">{{ $idx + 1 }}</td>
                                        <td class="px-3 py-2.5 font-mono">{{ $rec->identitas }}</td>
                                        <td class="px-3 py-2.5 font-medium text-slate-900">{{ $rec->nama_penerima }}</td>
                                        <td class="px-3 py-2.5 text-slate-600">{{ $rec->alamat }}</td>
                                        <td class="px-3 py-2.5 whitespace-nowrap">{{ Format::dateId($rec->tanggal) }}</td>
                                        <td class="px-3 py-2.5">{{ $rec->bentuk_jenis_biaya }}</td>
                                        <td class="px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">{{ Format::rupiah($rec->nominal) }}</td>
                                        <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">{{ Format::rupiah($rec->pph_dipotong) }}</td>
                                        <td class="px-3 py-2.5 font-mono">{{ $rec->nomor_bupot ?: '-' }}</td>
                                        <td class="px-3 py-2.5 text-slate-600">{{ $rec->keterangan ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <table class="min-w-full text-xs divide-y divide-slate-200">
                            <thead class="bg-slate-50 text-slate-600 font-semibold">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">No</th>
                                    <th class="px-3 py-2.5 text-left">Tanggal</th>
                                    <th class="px-3 py-2.5 text-left">Tempat &amp; Alamat</th>
                                    <th class="px-3 py-2.5 text-left">Jenis</th>
                                    <th class="px-3 py-2.5 text-right">Nilai</th>
                                    <th class="px-3 py-2.5 text-left">Nama Relasi &amp; Jabatan</th>
                                    <th class="px-3 py-2.5 text-left">Perusahaan &amp; Usaha</th>
                                    <th class="px-3 py-2.5 text-left">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($submission->recipients as $idx => $rec)
                                    <tr>
                                        <td class="px-3 py-2.5 font-mono text-slate-500">{{ $idx + 1 }}</td>
                                        <td class="px-3 py-2.5 whitespace-nowrap">{{ Format::dateId($rec->tanggal) }}</td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-medium text-slate-900">{{ $rec->tempat }}</div>
                                            <div class="text-slate-500">{{ $rec->alamat }}</div>
                                        </td>
                                        <td class="px-3 py-2.5">{{ $rec->jenis }}</td>
                                        <td class="px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">{{ Format::rupiah($rec->nominal) }}</td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-medium text-slate-900">{{ $rec->nama_relasi }}</div>
                                            <div class="text-slate-500">{{ $rec->jabatan ?: '-' }}</div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-medium text-slate-900">{{ $rec->nama_perusahaan }}</div>
                                            <div class="text-slate-500">{{ $rec->jenis_usaha ?: '-' }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-600">{{ $rec->keterangan ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>

            {{-- Attachments --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 no-print">
                <h2 class="text-base font-bold text-[#142038]">Lampiran Dokumen ({{ $submission->attachments->count() }})</h2>
                @if($submission->attachments->isEmpty())
                    <p class="text-xs text-slate-500">Belum ada lampiran yang diunggah.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($submission->attachments as $att)
                            <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-700 shrink-0">{{ $att->typeLabel() }}</span>
                                    <span class="font-medium text-slate-900 truncate">{{ $att->original_name }}</span>
                                    <span class="text-slate-400 shrink-0">{{ $att->formattedSize() }}</span>
                                </div>
                                <div class="flex items-center gap-3 shrink-0 font-semibold">
                                    <a href="{{ route('attachments.preview', $att) }}" target="_blank" class="text-[#142038] hover:underline">Pratinjau</a>
                                    <a href="{{ route('attachments.download', $att) }}" class="text-[#C21833] hover:underline">Unduh</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Audit History --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 print-card">
                <h2 class="text-base font-bold text-[#142038]">Riwayat Audit</h2>
                <div class="space-y-3">
                    @foreach($submission->histories as $hist)
                        <div class="flex items-start gap-3 text-xs">
                            <div class="w-2 h-2 rounded-full bg-[#142038] mt-1.5 shrink-0"></div>
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-slate-900">{{ $hist->actor_name }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-medium text-slate-600">{{ $hist->actor_role }}</span>
                                    <span class="text-slate-700">— {{ $hist->action }}</span>
                                </div>
                                @if($hist->note)
                                    <div class="text-slate-600 mt-0.5">{{ $hist->note }}</div>
                                @endif
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ Format::dateId($hist->created_at, true) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Print Signature Block (Only on @media print) --}}
            <div class="print-only pt-8">
                <div class="grid grid-cols-2 gap-12 text-center text-xs">
                    <div>
                        <div class="font-semibold text-slate-700 mb-16">User / Pemohon</div>
                        <div class="border-t border-slate-400 pt-1 font-bold text-slate-900">{{ $submission->submitter_name }}</div>
                        <div class="text-slate-500">{{ $submission->department }}</div>
                    </div>
                    <div>
                        <div class="font-semibold text-slate-700 mb-16">PIC CTXD (Corporate Tax &amp; Compliance)</div>
                        <div class="border-t border-slate-400 pt-1 font-bold text-slate-900">Verifikator Pajak CTXD</div>
                        <div class="text-slate-500">NVP: {{ $submission->verification_number ?: '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Workflow Action Panel --}}
        <div class="lg:col-span-4 space-y-5 no-print">
            {{-- Submitter / Draft / Revision Actions --}}
            @if($canEdit || $canDelete)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                    <h2 class="text-base font-bold text-[#142038]">Aksi Pemohon</h2>
                    <form method="POST" action="{{ route('submissions.submit', $submission) }}">
                        @csrf
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white text-sm font-semibold cursor-pointer">
                            {{ $submission->status === Submission::STATUS_PERLU_REVISI ? 'Ajukan Ulang ke CTXD' : 'Ajukan ke CTXD' }}
                        </button>
                    </form>
                    <a href="{{ route('submissions.edit', $submission) }}"
                       class="block w-full text-center py-2 px-4 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                        Edit Data &amp; Lampiran
                    </a>
                    @if($canDelete)
                        <form method="POST" action="{{ route('submissions.destroy', $submission) }}"
                              onsubmit="return confirm('Hapus draft pengajuan {{ $submission->code }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="w-full py-2 px-4 rounded-lg border border-red-200 text-red-700 hover:bg-red-50 text-xs font-semibold cursor-pointer">
                                Hapus Draft
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            {{-- PIC CTXD Validation (Menunggu Validasi) --}}
            @if($submission->status === Submission::STATUS_MENUNGGU_VALIDASI && $user->canValidate())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-[#142038]">Panel Verifikasi PIC CTXD</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Alur 1 akun: validasi lampiran, isi No. Voucher / BPH (opsional), lalu simpan atau langsung terbitkan NVP.</p>
                    </div>

                    <form method="POST" action="{{ route('submissions.validate', $submission) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No. Voucher / BPH (Opsional)</label>
                            <input type="text" name="voucher_mdax_no" value="{{ old('voucher_mdax_no', $submission->voucher_mdax_no) }}"
                                   placeholder="Contoh: VCR/BPH-2026-0199"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NVP Kustom (Opsional)</label>
                            <input type="text" name="custom_verification_number" value="{{ old('custom_verification_number') }}"
                                   placeholder="Kosongkan untuk otomatis: {{ $previewNvp }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                        </div>

                        <button type="submit" name="approve_and_issue" value="1"
                                class="w-full py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors cursor-pointer">
                            Validasi, Approve &amp; Terbitkan NVP (1-Klik)
                        </button>
                        <button type="submit" name="approve_and_issue" value="0"
                                class="w-full py-2 px-4 rounded-lg bg-[#142038] hover:bg-slate-800 text-white text-xs font-semibold transition-colors cursor-pointer">
                            Simpan Validasi Saja (→ Menunggu Approval)
                        </button>
                    </form>
                </div>
            @endif

            {{-- Approval (Menunggu Approval) --}}
            @if($submission->status === Submission::STATUS_MENUNGGU_APPROVAL && $user->canApproveOrReject())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                    <h2 class="text-base font-bold text-[#142038]">Panel Approval CTXD</h2>
                    <form method="POST" action="{{ route('submissions.approve', $submission) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NVP Kustom (Opsional)</label>
                            <input type="text" name="custom_verification_number"
                                   placeholder="Otomatis: {{ $previewNvp }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                        </div>
                        <button type="submit" name="issue_now" value="1"
                                class="w-full py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            Approve &amp; Terbitkan NVP
                        </button>
                        <button type="submit" name="issue_now" value="0"
                                class="w-full py-2 px-4 rounded-lg bg-[#142038] hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                            Approve Saja (Tanpa Terbit NVP)
                        </button>
                    </form>
                </div>
            @endif

            {{-- Issue Number (Disetujui) --}}
            @if($submission->status === Submission::STATUS_DISETUJUI && $user->canApproveOrReject())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                    <h2 class="text-base font-bold text-[#142038]">Terbitkan NVP</h2>
                    <form method="POST" action="{{ route('submissions.issue-number', $submission) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NVP Kustom (Opsional)</label>
                            <input type="text" name="custom_verification_number"
                                   placeholder="Otomatis: {{ $previewNvp }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                        </div>
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            Terbitkan Nomor Verifikasi Pajak
                        </button>
                    </form>
                </div>
            @endif

            {{-- Request Revision & Reject --}}
            @if(in_array($submission->status, [Submission::STATUS_MENUNGGU_VALIDASI, Submission::STATUS_MENUNGGU_APPROVAL], true) && $user->canApproveOrReject())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                    <h3 class="text-sm font-bold text-slate-800">Revisi atau Penolakan</h3>

                    <form method="POST" action="{{ route('submissions.request-revision', $submission) }}" class="space-y-2">
                        @csrf
                        <textarea name="note" rows="2" required placeholder="Catatan revisi untuk pemohon..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                        <button type="submit"
                                class="w-full py-2 px-3 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-semibold cursor-pointer">
                            Minta Revisi
                        </button>
                    </form>

                    <form method="POST" action="{{ route('submissions.reject', $submission) }}" class="space-y-2 pt-3 border-t border-slate-100"
                          onsubmit="return confirm('Tolak permanen pengajuan {{ $submission->code }}?')">
                        @csrf
                        <textarea name="reason" rows="2" required placeholder="Alasan penolakan permanen..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                        <button type="submit"
                                class="w-full py-2 px-3 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold cursor-pointer">
                            Tolak Permanen
                        </button>
                    </form>
                </div>
            @endif

            {{-- Completion (Terverifikasi -> Selesai with final No. Voucher / BPH) --}}
            @if(in_array($submission->status, [Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI], true) && $user->canApproveOrReject())
                <div class="bg-white rounded-2xl border {{ $submission->status === Submission::STATUS_TERVERIFIKASI ? 'border-teal-300 ring-1 ring-teal-100' : 'border-slate-200' }} p-5 space-y-3">
                    <div>
                        <h2 class="text-base font-bold text-[#142038]">
                            {{ $submission->status === Submission::STATUS_SELESAI ? 'Perbarui No. Voucher / BPH' : 'Penyelesaian Akhir (No. Voucher / BPH)' }}
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Input No. Voucher / BPH yang diperoleh di akhir proses untuk menetapkan status menjadi <strong>Selesai</strong>.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('submissions.complete', $submission) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No. Voucher / BPH *</label>
                            <input type="text" name="voucher_mdax_no" required
                                   value="{{ old('voucher_mdax_no', $submission->voucher_mdax_no) }}"
                                   placeholder="Contoh: VCR/BPH-2026-0199"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                        </div>
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold transition-colors cursor-pointer">
                            {{ $submission->status === Submission::STATUS_SELESAI ? 'Simpan Perubahan No. Voucher / BPH' : 'Simpan No. Voucher / BPH & Selesai' }}
                        </button>
                    </form>
                </div>
            @endif

            {{-- Void Verified / Selesai Submission --}}
            @if(in_array($submission->status, [Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI], true) && $user->canApproveOrReject())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                    <h3 class="text-sm font-bold text-slate-800">Pembatalan (Void) NVP</h3>
                    @if($isLockedPeriod)
                        <p class="text-xs text-red-600">Periode tanggal kegiatan telah dikunci ({{ $settings->locked_before_date->format('Y-m-d') }}). Void diblokir.</p>
                    @else
                        <form method="POST" action="{{ route('submissions.void', $submission) }}" class="space-y-2"
                              onsubmit="return confirm('Batalkan (Void) NVP {{ $submission->verification_number }}?')">
                            @csrf
                            <textarea name="reason" rows="2" required placeholder="Alasan wajib pembatalan (Void)..."
                                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                            <button type="submit"
                                    class="w-full py-2 px-3 rounded-lg border border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold cursor-pointer">
                                Batalkan (Void) NVP
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
