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
                Selamat datang, <span class="font-semibold text-slate-700">{{ $user->name }}</span> ({{ $user->roleLabel() }} · {{ $user->department }}).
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
            <a href="{{ route('submissions.create') }}"
               class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white text-sm font-semibold transition-colors">
                + Buat Pengajuan
            </a>
        </div>
    </div>

    {{-- 6 Status Cards (Clickable Filter) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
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

    {{-- Middle Grid: Action Queue & Verified Amount Breakdown --}}
    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Action Queue --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#142038]">Perlu Tindakan Anda</h2>
                    <p class="text-xs text-slate-500">Antrean prioritas sesuai peran {{ $user->roleLabel() }} (maks. 5 item).</p>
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
                                    <span class="text-[11px] text-slate-500">{{ $item->categoryLabel() }}</span>
                                </div>
                                <div class="text-sm font-medium text-slate-800 truncate mt-0.5">{{ $item->title }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $item->submitter_name }} · Kas Merah: <span class="font-mono">{{ $item->kas_merah_no }}</span>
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

        {{-- Verified Amount Progress + Recent Activity --}}
        <div class="lg:col-span-5 space-y-6">
            {{-- Nominal Terverifikasi --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-base font-bold text-[#142038]">Nominal Terverifikasi (NVP Terbit)</h2>
                <div class="text-2xl font-bold text-emerald-700 tabular-nums mt-2">{{ Format::rupiah($verifiedTotal) }}</div>
                <p class="text-xs text-slate-500 mt-0.5">Akumulasi pengajuan berstatus Terverifikasi.</p>

                <div class="mt-4 h-3 rounded-full bg-slate-100 overflow-hidden flex">
                    <div class="bg-[#142038] h-full" style="width: {{ $promosiPct }}%" title="Biaya Promosi"></div>
                    <div class="bg-[#C21833] h-full" style="width: {{ $entertainmentPct }}%" title="Biaya Entertainment"></div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <div class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#142038]"></span>
                            Promosi ({{ $promosiPct }}%)
                        </div>
                        <div class="font-bold text-slate-900 tabular-nums mt-1">{{ Format::rupiah($verifiedPromosi) }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <div class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#C21833]"></span>
                            Entertainment ({{ $entertainmentPct }}%)
                        </div>
                        <div class="font-bold text-slate-900 tabular-nums mt-1">{{ Format::rupiah($verifiedEntertainment) }}</div>
                    </div>
                </div>
            </div>

            {{-- Recent Activity Feed --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-base font-bold text-[#142038] mb-3">Aktivitas Terbaru</h2>
                @if($activities->isEmpty())
                    <p class="text-xs text-slate-500">Belum ada aktivitas tercatat.</p>
                @else
                    <div class="space-y-3">
                        @foreach($activities as $act)
                            <div class="flex items-start gap-3 text-xs">
                                <div class="w-2 h-2 rounded-full bg-[#C21833] mt-1.5 shrink-0"></div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-slate-800">
                                        <span class="font-semibold">{{ $act->actor_name }}</span>
                                        <span class="text-slate-600">{{ strtolower($act->action) }}</span>
                                        @if($act->submission)
                                            <a href="{{ route('submissions.show', $act->submission) }}" class="font-mono font-semibold text-[#142038] hover:underline">{{ $act->submission->code }}</a>
                                        @endif
                                    </div>
                                    @if($act->note)
                                        <div class="text-slate-500 truncate mt-0.5">{{ $act->note }}</div>
                                    @endif
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ Format::dateId($act->created_at, true) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
