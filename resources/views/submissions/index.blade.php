@extends('layouts.app')

@section('title', 'Daftar Pengajuan — E-Nominatif')

@section('content')
@php
    use App\Support\Format;
    $hasDateFilter = $filters['date_from'] !== '' || $filters['date_to'] !== '';
    $user = auth()->user();
    $tabs = [
        '' => 'Semua',
        'draft' => 'Draft',
        'approval_queue' => 'Menunggu Approval',
        'terverifikasi' => 'Terverifikasi',
        'selesai' => 'Selesai',
        'perlu_revisi' => 'Revisi',
    ];
@endphp

<div class="space-y-5" x-data="{ showDateFilter: {{ $hasDateFilter ? 'true' : 'false' }}, showExportMenu: false }">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#142038] tracking-tight">Daftar Pengajuan</h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola pengajuan biaya promosi &amp; entertainment beserta rekonsiliasi key pajak.</p>
        </div>

        <div class="flex items-center gap-2.5">
            {{-- Export CSV Dropdown --}}
            <div class="relative" @click.away="showExportMenu = false">
                <button type="button" @click="showExportMenu = !showExportMenu"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium transition-colors cursor-pointer">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                    </svg>
                    Ekspor CSV
                </button>
                <div x-show="showExportMenu" x-cloak
                     class="absolute right-0 mt-2 w-60 rounded-xl border border-slate-200 bg-white shadow-lg py-1.5 z-30">
                    @php
                        $exportQuery = array_merge($filters, ['scope' => $scope]);
                    @endphp
                    <a href="{{ route('submissions.export', array_merge($exportQuery, ['type' => 'summary'])) }}"
                       class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Ringkasan Pengajuan
                    </a>
                    <a href="{{ route('submissions.export', array_merge($exportQuery, ['type' => 'promosi'])) }}"
                       class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Template Pajak Promosi (Massal)
                    </a>
                    <a href="{{ route('submissions.export', array_merge($exportQuery, ['type' => 'entertainment'])) }}"
                       class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Template Pajak Entertainment (Massal)
                    </a>
                </div>
            </div>

            @if($user->canCreateOrEdit())
                <a href="{{ route('submissions.create') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white text-sm font-semibold transition-colors">
                    + Buat Pengajuan
                </a>
            @endif
        </div>
    </div>

    {{-- Tab Bar: Draft, Menunggu Approval, Terverifikasi, Revisi --}}
    <div class="inline-flex flex-wrap rounded-xl bg-white border border-slate-200 p-1 gap-1">
        @foreach($tabs as $tabKey => $tabLabel)
            @php $isTabActive = $filters['status'] === $tabKey; @endphp
            <a href="{{ route('submissions.index', array_merge($filters, ['scope' => $scope, 'status' => $tabKey])) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ $isTabActive ? 'bg-[#142038] text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    {{-- Filter Card --}}
    <form method="GET" action="{{ route('submissions.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
        <input type="hidden" name="scope" value="{{ $scope }}">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            {{-- Segmented Scope Switch --}}
            <div class="inline-flex rounded-lg bg-slate-100 p-1 shrink-0 self-start">
                <a href="{{ route('submissions.index', array_merge($filters, ['scope' => 'all'])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ $scope === 'all' ? 'bg-white text-[#142038] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua
                </a>
                <a href="{{ route('submissions.index', array_merge($filters, ['scope' => 'mine'])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ $scope === 'mine' ? 'bg-white text-[#142038] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Milik saya
                </a>
            </div>

            {{-- Search --}}
            <div class="flex-1">
                <input type="text" name="q" value="{{ $filters['q'] }}"
                       placeholder="Cari kode, departemen, pengaju, Kas Merah, Invoice, Voucher/BPH, atau NVP..."
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#142038]/20 focus:border-[#142038]">
            </div>

            {{-- Status --}}
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Status</option>
                <option value="approval_queue" @selected($filters['status'] === 'approval_queue')>Menunggu Approval (Antrean)</option>
                @foreach($statuses as $key => $meta)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $meta['full'] }}</option>
                @endforeach
            </select>

            {{-- Category --}}
            <select name="category" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Kategori</option>
                <option value="promosi" @selected($filters['category'] === 'promosi')>Biaya Promosi</option>
                <option value="entertainment" @selected($filters['category'] === 'entertainment')>Biaya Entertainment</option>
            </select>

            <button type="button" @click="showDateFilter = !showDateFilter"
                    class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 cursor-pointer">
                Periode
            </button>

            <button type="submit"
                    class="px-4 py-2 rounded-lg bg-[#142038] hover:bg-slate-800 text-white text-sm font-medium cursor-pointer">
                Terapkan
            </button>

            @if(array_filter($filters))
                <a href="{{ route('submissions.index', ['scope' => $scope]) }}"
                   class="px-3 py-2 text-xs font-medium text-slate-500 hover:text-slate-800">
                    Reset
                </a>
            @endif
        </div>

        {{-- Collapsible Date Filter Panel --}}
        <div x-show="showDateFilter" x-cloak class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2 text-xs">
                <label class="text-slate-600 font-medium">Dari:</label>
                <input type="date" name="date_from" x-ref="dateFrom" value="{{ $filters['date_from'] }}"
                       class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
            </div>
            <div class="flex items-center gap-2 text-xs">
                <label class="text-slate-600 font-medium">Sampai:</label>
                <input type="date" name="date_to" x-ref="dateTo" value="{{ $filters['date_to'] }}"
                       class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
            </div>
            <button type="button"
                    @click="$refs.dateFrom.value = '{{ now()->startOfMonth()->format('Y-m-d') }}'; $refs.dateTo.value = '{{ now()->endOfMonth()->format('Y-m-d') }}'"
                    class="px-2.5 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 text-xs font-medium text-slate-700 cursor-pointer">
                Bulan ini
            </button>
            <button type="button"
                    @click="$refs.dateFrom.value = '{{ now()->subDays(30)->format('Y-m-d') }}'; $refs.dateTo.value = '{{ now()->format('Y-m-d') }}'"
                    class="px-2.5 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 text-xs font-medium text-slate-700 cursor-pointer">
                30 hari terakhir
            </button>
        </div>
    </form>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Departemen</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Key Rekonsiliasi</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3 text-right">Nilai Total</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($submissions as $item)
                        @php $meta = $item->statusMeta(); @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('submissions.show', $item) }}" class="font-mono text-xs font-bold text-[#142038] hover:text-[#C21833]">
                                    {{ $item->code }}
                                </a>
                                <div class="font-medium text-slate-800">{{ $item->department ?: '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $item->submitter_name }} · {{ $item->recipients_count }} penerima</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium {{ $item->category === 'promosi' ? 'bg-slate-100 text-slate-700' : 'bg-[#FCEEEF] text-[#B8142E]' }}">
                                    {{ $item->categoryLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-xs font-mono text-slate-600 space-y-0.5">
                                <div>KM: <span class="text-slate-900 font-medium">{{ $item->kas_merah_no }}</span></div>
                                @if($item->invoice_no)
                                    <div>INV: {{ $item->invoice_no }}</div>
                                @endif
                                @if($item->voucher_mdax_no)
                                    <div>Voucher/BPH: {{ $item->voucher_mdax_no }}</div>
                                @endif
                                @if($item->verification_number)
                                    <div class="text-emerald-700 font-semibold">{{ $item->verification_number }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                {{ Format::dateId($item->activity_date) }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-right font-semibold text-slate-900 tabular-nums">
                                {{ Format::rupiah($item->total_amount) }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $meta['badgeClass'] }}">
                                    {{ $meta['short'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-right text-xs font-semibold">
                                <a href="{{ route('submissions.show', $item) }}" class="text-[#142038] hover:text-[#C21833]">
                                    Detail →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">
                                Tidak ada pengajuan yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($submissions->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $submissions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
