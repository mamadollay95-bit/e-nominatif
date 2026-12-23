@extends('layouts.app')

@section('title', 'Dashboard — E-Nominatif')

@section('content')
@php
    use App\Support\Format;
@endphp

<div class="space-y-6">
    {{-- Header + Quick Reconciliation Key Search --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#142038] tracking-tight">Dashboard Verifikasi E-Nominatif</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Selamat datang, <span class="font-semibold text-slate-700">{{ $user->name }}</span>
                ({{ $user->roleLabel() }} · {{ $user->department }}){{ $user->isUnitHead() ? ' — Mode Pantau / Mengetahui' : '' }}.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <form method="GET" action="{{ route('submissions.index') }}" class="flex items-center gap-2">
                <div class="relative flex-1 sm:w-72">
                    <input type="text" name="q" placeholder="Cari Kas Merah, MDAX, Ref/BPH, NVP..."
                           class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#142038]/20 focus:border-[#142038]">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                    </svg>
                </div>
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-[#142038] hover:bg-slate-800 text-white text-sm font-medium transition-colors cursor-pointer">
                    Cari
                </button>
            </form>
            @if($user->canCreateOrEdit())
                <a href="{{ route('submissions.create') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white text-sm font-semibold transition-colors">
                    + Buat Pengajuan
                </a>
            @endif
        </div>
    </div>

    {{-- 4 Status Cards (Draft, Menunggu Approval, Terverifikasi, Revisi) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        @foreach($cards as $card)
            <a href="{{ route('submissions.index', ['status' => $card['status']]) }}"
               class="rounded-xl border {{ $card['accent'] }} p-4 hover:shadow-sm transition-all flex flex-col justify-between">
                <span class="text-xs font-semibold leading-snug">{{ $card['label'] }}</span>
                <div class="mt-3 flex items-baseline justify-between">
                    <span class="text-2xl font-bold tabular-nums">{{ $card['count'] }}</span>
                    <span class="text-[11px] opacity-75">Lihat →</span>
                </div>
            </a>
        @endforeach
    </div>

    {{-- Middle Grid: Action/Monitoring Queue & Nominal Terverifikasi vs Nilai TB --}}
    <div class="grid lg:grid-cols-12 gap-6 items-start">
        {{-- Queue --}}
        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#142038]">
                        {{ $user->isUnitHead() ? 'Pemantauan Pengajuan' : 'Perlu Tindakan Anda' }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{ $user->isUnitHead() ? 'Daftar pantau status pengajuan (akses mengetahui).' : "Antrean prioritas sesuai peran {$user->roleLabel()} (maks. 5 item)." }}
                    </p>
                </div>
                <a href="{{ route('submissions.index') }}" class="text-xs font-semibold text-[#C21833] hover:underline">Semua pengajuan →</a>
            </div>

            @if($actionQueue->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-200 py-10 text-center text-sm text-slate-500">
                    Tidak ada pengajuan yang memerlukan tindakan Anda saat ini.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($actionQueue as $item)
                        @php $meta = $item->statusMeta(); @endphp
                        <a href="{{ route('submissions.show', $item) }}"
                           class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50 -mx-2 px-2 rounded-lg transition-colors">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-xs font-semibold text-[#142038]">{{ $item->code }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border {{ $meta['badgeClass'] }}">
                                        {{ $meta['short'] }}
                                    </span>
                                    <span class="text-[11px] font-medium text-slate-600">{{ $item->categoryLabel() }}</span>
                                </div>
                                <div class="text-xs text-slate-600 mt-1">
                                    <span class="font-semibold text-slate-800">{{ $item->department ?: '-' }}</span> · {{ $item->submitter_name }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Kas Merah: <span class="font-mono text-slate-700">{{ $item->kas_merah_no }}</span>
                                    @if($item->verification_number)
                                        · NVP: <span class="font-mono text-emerald-700 font-semibold">{{ $item->verification_number }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-left sm:text-right shrink-0">
                                <div class="text-sm font-bold text-slate-900 tabular-nums">{{ Format::rupiah($item->total_amount) }}</div>
                                <div class="text-[11px] text-slate-400">{{ Format::dateId($item->activity_date) }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Nominal Terverifikasi vs Nilai TB (Trial Balance) --}}
        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 p-5 space-y-4" x-data="{ editTb: false }">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-[#142038]">
                        Nominal Terverifikasi vs Nilai TB ({{ $settings->tb_label ?: 'CGK' }})
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Perbandingan biaya terverifikasi (Amount Collected) terhadap Nilai Trial Balance (TB).</p>
                </div>
                @if($user->canValidate())
                    <button type="button" @click="editTb = !editTb"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-[#142038] shrink-0 cursor-pointer">
                        <span x-text="editTb ? 'Tutup Input TB' : 'Input Nilai TB'"></span>
                    </button>
                @endif
            </div>

            {{-- PIC CTXD Manual TB Input --}}
            @if($user->canValidate())
                <form method="POST" action="{{ route('dashboard.tb.update') }}" x-show="editTb" x-cloak
                      class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3 text-xs">
                    @csrf
                    <div class="font-bold text-[#142038]">Input Manual Nilai TB (PIC CTXD)</div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Entitas / Kode TB</label>
                            <input type="text" name="tb_label" value="{{ old('tb_label', $settings->tb_label ?: 'CGK') }}"
                                   placeholder="CGK" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nilai TB Promosi (Rp)</label>
                            <input type="number" min="0" name="tb_promosi_amount" required
                                   value="{{ old('tb_promosi_amount', $tbPromosi) }}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-right tabular-nums">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nilai TB Entertainment (Rp)</label>
                            <input type="number" min="0" name="tb_entertainment_amount" required
                                   value="{{ old('tb_entertainment_amount', $tbEntertainment) }}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-right tabular-nums">
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-4 py-1.5 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white font-semibold cursor-pointer">
                            Simpan Nilai TB
                        </button>
                    </div>
                </form>
            @endif

            {{-- Total Collected % Summary --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-2.5">
                <div class="flex items-baseline justify-between gap-2">
                    <div>
                        <div class="text-xs text-slate-500">Total Amount Collected (Terverifikasi)</div>
                        <div class="text-2xl font-bold text-emerald-700 tabular-nums">{{ Format::rupiah($verifiedTotal) }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-slate-500">Collected (%)</div>
                        <div class="text-2xl font-bold text-[#142038] tabular-nums">{{ $totalPct }}%</div>
                    </div>
                </div>
                <div class="h-3 rounded-full bg-slate-200 overflow-hidden">
                    <div class="bg-emerald-600 h-full transition-all" style="width: {{ min(100, max(0, $totalPct)) }}%"></div>
                </div>
                <div class="flex items-center justify-between text-xs text-slate-600">
                    <span>Nilai TB Total: <strong class="tabular-nums text-slate-900">{{ Format::rupiah($tbTotal) }}</strong></span>
                    <span>Remain: <strong class="tabular-nums {{ $remainTotal < 0 ? 'text-red-700' : 'text-slate-900' }}">{{ Format::rupiah($remainTotal) }}</strong></span>
                </div>
            </div>

            {{-- Comparison Table: Promosi vs Entertainment --}}
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full text-xs divide-y divide-slate-200">
                    <thead class="bg-slate-50 text-slate-600 font-semibold">
                        <tr>
                            <th class="px-3 py-2 text-left">Kategori Biaya</th>
                            <th class="px-3 py-2 text-right">Nilai TB</th>
                            <th class="px-3 py-2 text-right">Collected (%)</th>
                            <th class="px-3 py-2 text-right">Amount Collected</th>
                            <th class="px-3 py-2 text-right">Remain</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="px-3 py-2.5 font-semibold text-[#142038]">Biaya Promosi</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ Format::rupiah($tbPromosi) }}</td>
                            <td class="px-3 py-2.5 text-right font-bold tabular-nums text-emerald-700">{{ $promosiPct }}%</td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-slate-900">{{ Format::rupiah($verifiedPromosi) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums {{ $remainPromosi < 0 ? 'text-red-600 font-semibold' : 'text-slate-700' }}">{{ Format::rupiah($remainPromosi) }}</td>
                        </tr>
                        <tr>
                            <td class="px-3 py-2.5 font-semibold text-[#C21833]">Biaya Entertainment</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ Format::rupiah($tbEntertainment) }}</td>
                            <td class="px-3 py-2.5 text-right font-bold tabular-nums text-emerald-700">{{ $entertainmentPct }}%</td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-slate-900">{{ Format::rupiah($verifiedEntertainment) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums {{ $remainEntertainment < 0 ? 'text-red-600 font-semibold' : 'text-slate-700' }}">{{ Format::rupiah($remainEntertainment) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
