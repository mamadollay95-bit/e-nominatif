@extends('layouts.app')

@section('title', 'Administrasi & Pengaturan — E-Nominatif')

@section('content')
@php
    use App\Models\MasterItem;
    use App\Models\User;
@endphp

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-[#142038] tracking-tight">Administrasi &amp; Kepatuhan</h1>
        <p class="text-sm text-slate-500 mt-0.5">Kelola pengguna, master data jenis biaya &amp; departemen, serta aturan kepatuhan pajak.</p>
    </div>

    {{-- Segmented Control Tabs --}}
    <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 gap-1">
        <a href="{{ route('admin.index', ['tab' => 'users']) }}"
           class="px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors {{ $tab === 'users' ? 'bg-[#142038] text-white' : 'text-slate-600 hover:bg-slate-50' }}">
            Pengguna &amp; Akses
        </a>
        <a href="{{ route('admin.index', ['tab' => 'master']) }}"
           class="px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors {{ $tab === 'master' ? 'bg-[#142038] text-white' : 'text-slate-600 hover:bg-slate-50' }}">
            Master Data
        </a>
        <a href="{{ route('admin.index', ['tab' => 'compliance']) }}"
           class="px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors {{ $tab === 'compliance' ? 'bg-[#142038] text-white' : 'text-slate-600 hover:bg-slate-50' }}">
            Kepatuhan &amp; Periode
        </a>
    </div>

    {{-- TAB 1: USERS --}}
    @if($tab === 'users')
        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 font-bold text-[#142038]">Daftar Pengguna ({{ $users->count() }})</div>
                <div class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <form method="POST" action="{{ route('admin.users.update', $u) }}" class="p-4 grid sm:grid-cols-12 gap-2.5 items-center text-xs">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-3">
                                <input type="text" name="name" value="{{ $u->name }}" required
                                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-medium">
                                <div class="text-[11px] text-slate-400 font-mono mt-0.5 truncate">{{ $u->email }}</div>
                            </div>
                            <div class="sm:col-span-3">
                                <select name="department" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    @foreach($departmentItems as $dept)
                                        <option value="{{ $dept->name }}" @selected($u->department === $dept->name)>{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <select name="role" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    @foreach(User::ROLE_LABELS as $rKey => $rLabel)
                                        <option value="{{ $rKey }}" @selected($u->role === $rKey)>{{ $rLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" @checked($u->is_active) class="rounded border-slate-300">
                                    <span class="{{ $u->is_active ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </label>
                            </div>
                            <div class="sm:col-span-2 text-right">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#142038] hover:bg-slate-800 text-white font-semibold cursor-pointer">
                                    Simpan
                                </button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-base font-bold text-[#142038] mb-3">Tambah Pengguna Baru</h2>
                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email *</label>
                        <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kata Sandi (min. 6 karakter) *</label>
                        <input type="password" name="password" required minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Peran *</label>
                        <select name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            @foreach(User::ROLE_LABELS as $rKey => $rLabel)
                                <option value="{{ $rKey }}">{{ $rLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Departemen *</label>
                        <select name="department" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            @foreach($departmentItems as $dept)
                                <option value="{{ $dept->name }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white font-semibold cursor-pointer">
                        + Tambah Pengguna
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- TAB 2: MASTER DATA --}}
    @if($tab === 'master')
        <div class="grid md:grid-cols-3 gap-6 items-start">
            @foreach([
                ['title' => 'Jenis Biaya Promosi', 'type' => MasterItem::TYPE_PROMOSI, 'items' => $promosiItems],
                ['title' => 'Jenis Biaya Entertainment', 'type' => MasterItem::TYPE_ENTERTAINMENT, 'items' => $entertainmentItems],
                ['title' => 'Departemen', 'type' => MasterItem::TYPE_DEPARTMENT, 'items' => $departmentItems],
            ] as $block)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                    <h2 class="text-base font-bold text-[#142038]">{{ $block['title'] }} ({{ $block['items']->count() }})</h2>
                    <form method="POST" action="{{ route('admin.master.store') }}" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="type" value="{{ $block['type'] }}">
                        <input type="text" name="name" required placeholder="Tambah item baru..."
                               class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#142038] text-white text-xs font-semibold cursor-pointer">Tambah</button>
                    </form>
                    <ul class="divide-y divide-slate-100 max-h-96 overflow-y-auto text-xs">
                        @foreach($block['items'] as $item)
                            <li class="py-2 flex items-center justify-between gap-2">
                                <span class="text-slate-800">{{ $item->name }}</span>
                                <form method="POST" action="{{ route('admin.master.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-semibold cursor-pointer">Hapus</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    @endif

    {{-- TAB 3: COMPLIANCE & NVP FORMAT --}}
    @if($tab === 'compliance')
        <div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-6"
             x-data="{
                nvpFormat: @js(old('nvp_format', $settings->nvp_format)),
                nextSeq: {{ $settings->next_nvp_seq }},
                previewNvp() {
                    const now = new Date();
                    const yyyy = String(now.getFullYear());
                    const yy = yyyy.slice(-2);
                    const mm = String(now.getMonth() + 1).padStart(2, '0');
                    const dd = String(now.getDate()).padStart(2, '0');
                    const seq = String(this.nextSeq).padStart(4, '0');
                    return (this.nvpFormat || 'NVP/CTL/{YYYY}/{MM}/{SEQ}')
                        .replaceAll('{YYYY}', yyyy)
                        .replaceAll('{YY}', yy)
                        .replaceAll('{MM}', mm)
                        .replaceAll('{DD}', dd)
                        .replaceAll('{SEQ}', seq);
                }
             }">
            <h2 class="text-base font-bold text-[#142038] mb-4">Pengaturan Kepatuhan &amp; Format NVP</h2>
            <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4 text-sm">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NPWP SPT Pelapor (TIN Coretax L11A)</label>
                    <input type="text" name="company_npwp" required maxlength="16"
                           value="{{ old('company_npwp', $settings->company_npwp ?? '0010695997058000') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    <p class="text-xs text-slate-500 mt-1">15–16 digit angka NPWP pelapor untuk ekspor XML/template Coretax L11A.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kunci Periode Pajak (Locked Before Date)</label>
                    <input type="date" name="locked_before_date"
                           value="{{ old('locked_before_date', $settings->locked_before_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="text-xs text-slate-500 mt-1">Pengajuan dengan tanggal kegiatan ≤ tanggal ini diblokir untuk buat/ubah/ajukan/void.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ambang Peringatan Nilai Tinggi (Rp)</label>
                    <input type="number" min="0" name="approval_threshold_amount" required
                           value="{{ old('approval_threshold_amount', $settings->approval_threshold_amount) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>

                <div class="space-y-2.5 pt-2">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="duplicate_key_guard" value="1" @checked($settings->duplicate_key_guard)
                               class="mt-0.5 rounded border-slate-300">
                        <div>
                            <div class="text-xs font-semibold text-slate-800">Cegah Duplikat Key Rekonsiliasi</div>
                            <div class="text-xs text-slate-500">Blokir duplikasi No. Kas Merah, Voucher MDAX, dan Ref/BPH pada pengajuan aktif.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="strict_tax_id_validation" value="1" @checked($settings->strict_tax_id_validation)
                               class="mt-0.5 rounded border-slate-300">
                        <div>
                            <div class="text-xs font-semibold text-slate-800">Validasi Ketat NPWP / NIK (15–16 Digit)</div>
                            <div class="text-xs text-slate-500">Wajibkan kolom Identitas pada daftar nominatif Biaya Promosi berisi 15–16 digit angka.</div>
                        </div>
                    </label>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Template Format Nomor Verifikasi Pajak (NVP)</label>
                    <input type="text" name="nvp_format" required x-model="nvpFormat"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    <p class="text-xs text-slate-500 mt-1">
                        Placeholder: <code class="font-mono">{YYYY}</code>, <code class="font-mono">{YY}</code>, <code class="font-mono">{MM}</code>, <code class="font-mono">{DD}</code>, <code class="font-mono">{SEQ}</code>.
                    </p>
                    <div class="mt-2 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs">
                        Pratinjau NVP berikutnya: <span class="font-mono font-bold text-emerald-800" x-text="previewNvp()"></span>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white text-sm font-semibold cursor-pointer">
                        Simpan Pengaturan Kepatuhan
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
