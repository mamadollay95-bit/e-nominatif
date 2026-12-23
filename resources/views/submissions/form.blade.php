@extends('layouts.app')

@section('title', ($submission ? "Edit {$submission->code}" : 'Buat Pengajuan').' — E-Nominatif')
@section('container_class', 'max-w-full')

@section('content')
@php
    use App\Support\Format;
    $isEdit = $submission !== null;
    $oldCategory = old('category', $defaultCategory);
    $oldRecipients = old('recipients', $initialRecipients);
    if (empty($oldRecipients)) {
        $oldRecipients = [[
            'tanggal' => old('activity_date', $submission?->activity_date?->format('Y-m-d') ?? now()->format('Y-m-d')),
            'alamat' => '',
            'nominal' => '',
            'keterangan' => '',
            'identitas' => '',
            'nama_penerima' => '',
            'bentuk_jenis_biaya' => $promosiTypes[0] ?? '',
            'pph_dipotong' => 0,
            'nomor_bupot' => '',
            'tempat' => '',
            'jenis' => $entertainmentTypes[0] ?? '',
            'nama_relasi' => '',
            'jabatan' => '',
            'nama_perusahaan' => '',
            'jenis_usaha' => '',
        ]];
    }
@endphp

<div class="space-y-6"
     x-data="submissionForm({
        category: @js($oldCategory),
        recipients: @js(array_values($oldRecipients)),
        strictTaxId: @js($settings->strict_tax_id_validation),
        lockedBefore: @js($settings->locked_before_date?->format('Y-m-d') ?? ''),
        existingProofCount: @js($submission ? $submission->attachments->whereIn('type', ['invoice', 'surat'])->count() : 0),
        defaultPromosiType: @js($promosiTypes[0] ?? ''),
        defaultEntType: @js($entertainmentTypes[0] ?? ''),
        importUrl: @js(route('submissions.import-csv')),
        csrf: @js(csrf_token()),
     })">
    <div class="flex items-center justify-between gap-4">
        <div>
            <a href="{{ $isEdit ? route('submissions.show', $submission) : route('submissions.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800">
                ← Kembali
            </a>
            <h1 class="text-2xl font-bold text-[#142038] mt-1">
                {{ $isEdit ? "Edit Pengajuan {$submission->code}" : 'Buat Pengajuan E-Nominatif Baru' }}
            </h1>
        </div>
    </div>

    <form method="POST"
          action="{{ $isEdit ? route('submissions.update', $submission) : route('submissions.store') }}"
          enctype="multipart/form-data"
          class="grid lg:grid-cols-12 gap-6 items-start">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="lg:col-span-8">
            {{-- 1. Kategori & Data Umum --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5">
                <div>
                    <h2 class="text-base font-bold text-[#142038]">1. Kategori &amp; Informasi Pengajuan</h2>
                    <p class="text-xs text-slate-500">Pilih kategori biaya sesuai aturan PMK-02/PMK.03/2010 atau SE-27/PJ.22/1986.</p>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <label class="rounded-xl border p-3.5 cursor-pointer transition-colors"
                           :class="category === 'promosi' ? 'border-[#142038] bg-slate-50' : 'border-slate-200 hover:bg-slate-50/50'">
                        <input type="radio" name="category" value="promosi" x-model="category" class="sr-only">
                        <div class="font-semibold text-sm text-[#142038]">Biaya Promosi Perusahaan</div>
                        <div class="text-xs text-slate-500 mt-0.5">PMK-02/PMK.03/2010 · NPWP/NIK, PPh &amp; Bupot</div>
                    </label>
                    <label class="rounded-xl border p-3.5 cursor-pointer transition-colors"
                           :class="category === 'entertainment' ? 'border-[#C21833] bg-[#FCEEEF]/40' : 'border-slate-200 hover:bg-slate-50/50'">
                        <input type="radio" name="category" value="entertainment" x-model="category" class="sr-only">
                        <div class="font-semibold text-sm text-[#142038]">Biaya Entertainment</div>
                        <div class="text-xs text-slate-500 mt-0.5">SE-27/PJ.22/1986 · Tempat, Relasi &amp; Perusahaan</div>
                    </label>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Department <span class="text-[11px] font-normal text-slate-400">(dari akun user)</span>
                        </label>
                        @php
                            $currentDept = old('department', $submission?->department ?? auth()->user()->department);
                        @endphp
                        <input type="text" name="department" readonly
                               value="{{ $currentDept }}"
                               class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-medium text-slate-700 cursor-not-allowed">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Kegiatan *</label>
                        <input type="date" name="activity_date" required x-model="activityDate"
                               value="{{ old('activity_date', $submission?->activity_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                        <template x-if="lockedBefore && activityDate && activityDate <= lockedBefore">
                            <p class="text-xs text-red-600 mt-1">Tanggal berada pada periode terkunci (≤ <span x-text="lockedBefore"></span>).</p>
                        </template>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Kas Merah (Key Rekonsiliasi) *</label>
                        <input type="text" name="kas_merah_no" required x-model="kasMerahNo"
                               value="{{ old('kas_merah_no', $submission?->kas_merah_no) }}"
                               placeholder="Contoh: KM-202612-0033"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Invoice</label>
                        <input type="text" name="invoice_no"
                               value="{{ old('invoice_no', $submission?->invoice_no) }}"
                               placeholder="Contoh: INV/2026/12/001"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Tujuan Pengajuan</label>
                        <textarea name="description" rows="2"
                                  class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm"
                                  placeholder="Ringkasan latar belakang pengeluaran...">{{ old('description', $submission?->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Top Right Sidebar: Readiness Summary & Actions --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <h2 class="text-base font-bold text-[#142038]">Kesiapan Pengajuan</h2>

                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                    <div class="text-xs text-slate-500">Total Nilai Nominatif</div>
                    <div class="text-2xl font-bold text-[#142038] tabular-nums mt-0.5" x-text="formatRupiah(totalAmount())"></div>
                    <div class="text-xs text-slate-500 mt-1"><span x-text="recipients.length"></span> baris penerima</div>
                </div>

                <ul class="space-y-2 text-xs">
                    <li class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold"
                              :class="kasMerahNo.trim() !== '' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500'">✓</span>
                        <span>No. Kas Merah terisi</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold"
                              :class="totalAmount() > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500'">✓</span>
                        <span>Daftar nominatif bernilai &gt; Rp 0</span>
                    </li>
                    <li class="flex items-center gap-2" x-show="category === 'promosi' && strictTaxId">
                        <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold"
                              :class="allTaxIdsValid() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">✓</span>
                        <span>NPWP/NIK 15–16 digit (Promosi)</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold"
                              :class="hasProofAttachment() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">✓</span>
                        <span>Min. 1 Invoice / Surat Pengantar</span>
                    </li>
                </ul>

                <div class="pt-3 border-t border-slate-100 space-y-2.5">
                    <button type="submit" name="submit_immediately" value="1"
                            class="w-full py-2.5 px-4 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white text-sm font-semibold transition-colors cursor-pointer">
                        Simpan &amp; Ajukan ke CTXD
                    </button>
                    <button type="submit" name="submit_immediately" value="0"
                            class="w-full py-2.5 px-4 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition-colors cursor-pointer">
                        Simpan sebagai Draft
                    </button>
                </div>
            </div>
        </div>

        {{-- Full-Width Section 2 & 3 --}}
        <div class="lg:col-span-12 space-y-6">
            {{-- 2. Daftar Nominatif & CSV Import --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#142038]">2. Daftar Nominatif Penerima</h2>
                        <p class="text-xs text-slate-500">Isi tabel langsung atau impor dari template CSV/Excel resmi pajak.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a :href="'/submissions/template/' + category"
                           class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700">
                            Unduh Template CSV
                        </a>
                        <label class="px-3 py-1.5 rounded-lg border border-[#142038] bg-[#142038]/5 hover:bg-[#142038]/10 text-xs font-semibold text-[#142038] cursor-pointer">
                            Impor Excel / CSV
                            <input type="file" accept=".csv,.txt,.xlsx" class="hidden" @change="importCsv($event)">
                        </label>
                        <button type="button" @click="addRow()"
                                class="px-3 py-1.5 rounded-lg bg-[#142038] hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                            + Tambah Baris
                        </button>
                    </div>
                </div>

                <div x-show="importMessage" x-cloak class="rounded-lg border px-3 py-2 text-xs"
                     :class="importError ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                     x-text="importMessage"></div>

                {{-- Promosi Table --}}
                <div x-show="category === 'promosi'" class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="min-w-[1000px] w-full text-xs divide-y divide-slate-200">
                        <thead class="bg-slate-50 text-slate-600 font-semibold">
                            <tr>
                                <th class="px-2 py-2 text-left w-8">#</th>
                                <th class="px-2 py-2 text-left min-w-[140px]">Identitas (NPWP/NIK) *</th>
                                <th class="px-2 py-2 text-left min-w-[150px]">Nama Penerima *</th>
                                <th class="px-2 py-2 text-left min-w-[170px]">Alamat *</th>
                                <th class="px-2 py-2 text-left w-32">Tanggal *</th>
                                <th class="px-2 py-2 text-left min-w-[170px]">Bentuk &amp; Jenis Biaya *</th>
                                <th class="px-2 py-2 text-right min-w-[115px]">Nilai (Rp) *</th>
                                <th class="px-2 py-2 text-right min-w-[100px]">PPh Dipotong</th>
                                <th class="px-2 py-2 text-left min-w-[110px]">No. Bupot</th>
                                <th class="px-2 py-2 text-left min-w-[140px]">Keterangan</th>
                                <th class="px-2 py-2 w-8"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(row, idx) in recipients" :key="idx">
                                <tr class="align-top">
                                    <td class="px-2 py-2 font-mono text-slate-500" x-text="idx + 1"></td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][identitas]`" x-model="row.identitas" :disabled="category !== 'promosi'"
                                               placeholder="15–16 digit" class="w-full rounded border border-slate-300 px-2 py-1 font-mono">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][nama_penerima]`" x-model="row.nama_penerima" :disabled="category !== 'promosi'"
                                               placeholder="Nama vendor/penerima" class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][alamat]`" x-model="row.alamat" :disabled="category !== 'promosi'"
                                               placeholder="Alamat lengkap" class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="date" :name="`recipients[${idx}][tanggal]`" x-model="row.tanggal" :disabled="category !== 'promosi'"
                                               class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <select :name="`recipients[${idx}][bentuk_jenis_biaya]`" x-model="row.bentuk_jenis_biaya" :disabled="category !== 'promosi'"
                                                class="w-full rounded border border-slate-300 px-2 py-1 bg-white">
                                            @foreach($promosiTypes as $type)
                                                <option value="{{ $type }}">{{ $type }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="number" min="0" :name="`recipients[${idx}][nominal]`" x-model.number="row.nominal" :disabled="category !== 'promosi'"
                                               class="w-full rounded border border-slate-300 px-2 py-1 text-right tabular-nums">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="number" min="0" :name="`recipients[${idx}][pph_dipotong]`" x-model.number="row.pph_dipotong" :disabled="category !== 'promosi'"
                                               class="w-full rounded border border-slate-300 px-2 py-1 text-right tabular-nums">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][nomor_bupot]`" x-model="row.nomor_bupot" :disabled="category !== 'promosi'"
                                               placeholder="Opsional" class="w-full rounded border border-slate-300 px-2 py-1 font-mono">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][keterangan]`" x-model="row.keterangan" :disabled="category !== 'promosi'"
                                               class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5 text-center">
                                        <button type="button" @click="removeRow(idx)" x-show="recipients.length > 1"
                                                class="text-red-600 hover:text-red-800 font-semibold px-1.5 py-1 cursor-pointer">×</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Entertainment Table --}}
                <div x-show="category === 'entertainment'" x-cloak class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="min-w-[1100px] w-full text-xs divide-y divide-slate-200">
                        <thead class="bg-slate-50 text-slate-600 font-semibold">
                            <tr>
                                <th class="px-2 py-2 text-left w-8">#</th>
                                <th class="px-2 py-2 text-left w-32">Tanggal *</th>
                                <th class="px-2 py-2 text-left min-w-[130px]">Tempat *</th>
                                <th class="px-2 py-2 text-left min-w-[150px]">Alamat *</th>
                                <th class="px-2 py-2 text-left min-w-[150px]">Jenis *</th>
                                <th class="px-2 py-2 text-right min-w-[110px]">Nilai (Rp) *</th>
                                <th class="px-2 py-2 text-left min-w-[130px]">Nama Relasi *</th>
                                <th class="px-2 py-2 text-left min-w-[110px]">Jabatan</th>
                                <th class="px-2 py-2 text-left min-w-[140px]">Nama Perusahaan *</th>
                                <th class="px-2 py-2 text-left min-w-[120px]">Jenis Usaha</th>
                                <th class="px-2 py-2 text-left min-w-[130px]">Catatan</th>
                                <th class="px-2 py-2 w-8"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(row, idx) in recipients" :key="idx">
                                <tr class="align-top">
                                    <td class="px-2 py-2 font-mono text-slate-500" x-text="idx + 1"></td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="date" :name="`recipients[${idx}][tanggal]`" x-model="row.tanggal" :disabled="category !== 'entertainment'"
                                               class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][tempat]`" x-model="row.tempat" :disabled="category !== 'entertainment'"
                                               placeholder="Nama lokasi/toko" class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][alamat]`" x-model="row.alamat" :disabled="category !== 'entertainment'"
                                               placeholder="Alamat tempat" class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <select :name="`recipients[${idx}][jenis]`" x-model="row.jenis" :disabled="category !== 'entertainment'"
                                                class="w-full rounded border border-slate-300 px-2 py-1 bg-white">
                                            @foreach($entertainmentTypes as $type)
                                                <option value="{{ $type }}">{{ $type }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="number" min="0" :name="`recipients[${idx}][nominal]`" x-model.number="row.nominal" :disabled="category !== 'entertainment'"
                                               class="w-full rounded border border-slate-300 px-2 py-1 text-right tabular-nums">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][nama_relasi]`" x-model="row.nama_relasi" :disabled="category !== 'entertainment'"
                                               class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][jabatan]`" x-model="row.jabatan" :disabled="category !== 'entertainment'"
                                               class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][nama_perusahaan]`" x-model="row.nama_perusahaan" :disabled="category !== 'entertainment'"
                                               class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][jenis_usaha]`" x-model="row.jenis_usaha" :disabled="category !== 'entertainment'"
                                               class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5">
                                        <input type="text" :name="`recipients[${idx}][keterangan]`" x-model="row.keterangan" :disabled="category !== 'entertainment'"
                                               class="w-full rounded border border-slate-300 px-2 py-1">
                                    </td>
                                    <td class="px-1.5 py-1.5 text-center">
                                        <button type="button" @click="removeRow(idx)" x-show="recipients.length > 1"
                                                class="text-red-600 hover:text-red-800 font-semibold px-1.5 py-1 cursor-pointer">×</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 3. Lampiran Dokumen --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-[#142038]">3. Lampiran Pendukung</h2>
                    <p class="text-xs text-slate-500">Format PDF, JPG, atau PNG (maks. 5 MB per file). Wajib minimal 1 Invoice atau Surat Pengantar saat diajukan ke CTXD.</p>
                </div>

                @if($isEdit && $submission->attachments->isNotEmpty())
                    <div class="space-y-2">
                        <div class="text-xs font-semibold text-slate-700">Lampiran Tersimpan (centang untuk hapus):</div>
                        @foreach($submission->attachments as $att)
                            <label class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-xs">
                                <div class="flex items-center gap-2.5">
                                    <input type="checkbox" name="remove_attachment_ids[]" value="{{ $att->id }}" class="rounded border-slate-300 text-red-600">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 font-medium text-slate-700">{{ $att->typeLabel() }}</span>
                                    <span class="font-medium text-slate-800">{{ $att->original_name }}</span>
                                    <span class="text-slate-400">({{ $att->formattedSize() }})</span>
                                </div>
                                <a href="{{ route('attachments.preview', $att) }}" target="_blank" class="text-[#142038] hover:underline">Lihat</a>
                            </label>
                        @endforeach
                    </div>
                @endif

                <div class="grid sm:grid-cols-3 gap-3">
                    <div class="rounded-xl border border-dashed border-slate-300 p-3.5 bg-slate-50/50">
                        <div class="text-xs font-semibold text-slate-700 mb-1">Invoice / Kuitansi</div>
                        <input type="hidden" name="attachment_types[0]" value="invoice">
                        <input type="file" name="attachments[0]" accept=".pdf,.jpg,.jpeg,.png" @change="onFilePicked($event, 'invoice')"
                               class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:bg-[#142038] file:text-white file:text-xs">
                    </div>
                    <div class="rounded-xl border border-dashed border-slate-300 p-3.5 bg-slate-50/50">
                        <div class="text-xs font-semibold text-slate-700 mb-1">Surat Pengantar / Memo</div>
                        <input type="hidden" name="attachment_types[1]" value="surat">
                        <input type="file" name="attachments[1]" accept=".pdf,.jpg,.jpeg,.png" @change="onFilePicked($event, 'surat')"
                               class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:bg-[#142038] file:text-white file:text-xs">
                    </div>
                    <div class="rounded-xl border border-dashed border-slate-300 p-3.5 bg-slate-50/50">
                        <div class="text-xs font-semibold text-slate-700 mb-1">Dokumen Pendukung</div>
                        <input type="hidden" name="attachment_types[2]" value="pendukung">
                        <input type="file" name="attachments[2]" accept=".pdf,.jpg,.jpeg,.png" @change="onFilePicked($event, 'pendukung')"
                               class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:bg-slate-600 file:text-white file:text-xs">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-slate-500">
                        Total Nominatif: <strong class="text-[#142038] tabular-nums" x-text="formatRupiah(totalAmount())"></strong> (<span x-text="recipients.length"></span> baris)
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="submit" name="submit_immediately" value="0"
                                class="py-2 px-4 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition-colors cursor-pointer">
                            Simpan sebagai Draft
                        </button>
                        <button type="submit" name="submit_immediately" value="1"
                                class="py-2 px-5 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white text-sm font-semibold transition-colors cursor-pointer">
                            Simpan &amp; Ajukan ke CTXD
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function submissionForm(cfg) {
    return {
        category: cfg.category || 'promosi',
        activityDate: @js(old('activity_date', $submission?->activity_date?->format('Y-m-d') ?? now()->format('Y-m-d'))),
        kasMerahNo: @js(old('kas_merah_no', $submission?->kas_merah_no ?? '')),
        recipients: cfg.recipients || [],
        strictTaxId: !!cfg.strictTaxId,
        lockedBefore: cfg.lockedBefore || '',
        existingProofCount: cfg.existingProofCount || 0,
        pickedFiles: { invoice: false, surat: false, pendukung: false },
        importMessage: '',
        importError: false,

        addRow() {
            this.recipients.push({
                tanggal: this.activityDate || new Date().toISOString().slice(0, 10),
                alamat: '',
                nominal: 0,
                keterangan: '',
                identitas: '',
                nama_penerima: '',
                bentuk_jenis_biaya: cfg.defaultPromosiType,
                pph_dipotong: 0,
                nomor_bupot: '',
                tempat: '',
                jenis: cfg.defaultEntType,
                nama_relasi: '',
                jabatan: '',
                nama_perusahaan: '',
                jenis_usaha: '',
            });
        },
        removeRow(idx) {
            if (this.recipients.length > 1) {
                this.recipients.splice(idx, 1);
            }
        },
        totalAmount() {
            return this.recipients.reduce((sum, r) => sum + (parseInt(r.nominal, 10) || 0), 0);
        },
        formatRupiah(n) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(n || 0);
        },
        allTaxIdsValid() {
            return this.recipients.every(r => /^\d{15,16}$/.test(String(r.identitas || '').replace(/\D/g, '')));
        },
        onFilePicked(e, slot) {
            this.pickedFiles[slot] = !!(e.target.files && e.target.files.length > 0);
        },
        hasProofAttachment() {
            return this.existingProofCount > 0 || this.pickedFiles.invoice || this.pickedFiles.surat;
        },
        async importCsv(e) {
            const file = e.target.files[0];
            if (!file) return;
            const form = new FormData();
            form.append('category', this.category);
            form.append('csv_file', file);
            try {
                const res = await fetch(cfg.importUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' },
                    body: form,
                });
                const data = await res.json();
                if (!res.ok) {
                    this.importError = true;
                    this.importMessage = data.message || 'Gagal mengimpor CSV.';
                } else {
                    this.importError = false;
                    this.importMessage = data.message;
                    this.recipients = data.rows.map(r => ({
                        tanggal: r.tanggal || this.activityDate,
                        alamat: r.alamat || '',
                        nominal: r.nominal || 0,
                        keterangan: r.keterangan || '',
                        identitas: r.identitas || '',
                        nama_penerima: r.nama_penerima || '',
                        bentuk_jenis_biaya: r.bentuk_jenis_biaya || cfg.defaultPromosiType,
                        pph_dipotong: r.pph_dipotong || 0,
                        nomor_bupot: r.nomor_bupot || '',
                        tempat: r.tempat || '',
                        jenis: r.jenis || cfg.defaultEntType,
                        nama_relasi: r.nama_relasi || '',
                        jabatan: r.jabatan || '',
                        nama_perusahaan: r.nama_perusahaan || '',
                        jenis_usaha: r.jenis_usaha || '',
                    }));
                }
            } catch {
                this.importError = true;
                this.importMessage = 'Terjadi kesalahan saat membaca file CSV.';
            }
            e.target.value = '';
        }
    };
}
</script>
@endpush
