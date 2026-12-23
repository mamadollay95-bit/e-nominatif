<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'E-Nominatif — Verifikasi Biaya Promosi & Entertainment')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-[#F6F7F9] text-slate-900">
@auth
<header class="sticky top-0 z-40 bg-white border-b border-slate-200 no-print">
    <div class="@yield('container_class', 'max-w-7xl') mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        {{-- Zone 1: Brand --}}
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 shrink-0">
            <div class="w-9 h-9 rounded-lg bg-[#142038] flex items-center justify-center text-white font-bold text-sm tracking-tight shadow-xs">
                EN
            </div>
            <div class="leading-tight">
                <div class="font-bold text-[#142038] text-sm sm:text-base tracking-tight">E-Nominatif</div>
                <div class="text-[11px] text-slate-500 hidden sm:block">Verifikasi Pajak CTXD</div>
            </div>
        </a>

        {{-- Zone 2: Navigation --}}
        <nav class="hidden md:flex items-center gap-1">
            @php
                $navItems = [
                    ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard'],
                    ['route' => 'submissions.index', 'match' => 'submissions.index', 'label' => 'Daftar Pengajuan'],
                ];
                if (auth()->user()->canCreateOrEdit()) {
                    $navItems[] = ['route' => 'submissions.create', 'match' => 'submissions.create', 'label' => 'Buat Pengajuan'];
                }
                if (auth()->user()->isAdmin()) {
                    $navItems[] = ['route' => 'admin.index', 'match' => 'admin.*', 'label' => 'Administrasi'];
                }
            @endphp
            @foreach($navItems as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ $active ? 'bg-[#FCEEEF] text-[#B8142E]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Zone 3: User & Logout --}}
        <div class="flex items-center gap-3">
            <div class="hidden sm:flex flex-col items-end leading-tight">
                <span class="text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                <span class="text-[11px] text-slate-500">
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ auth()->user()->roleLabel() }}</span>
                    · {{ auth()->user()->department }}
                </span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-medium transition-colors cursor-pointer">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </div>

    {{-- Mobile Nav --}}
    <div class="md:hidden border-t border-slate-100 px-4 py-2 flex items-center gap-1 overflow-x-auto">
        <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-md text-xs font-medium whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-[#FCEEEF] text-[#B8142E]' : 'text-slate-600' }}">Dashboard</a>
        <a href="{{ route('submissions.index') }}" class="px-3 py-1.5 rounded-md text-xs font-medium whitespace-nowrap {{ request()->routeIs('submissions.index') ? 'bg-[#FCEEEF] text-[#B8142E]' : 'text-slate-600' }}">Daftar Pengajuan</a>
        @if(auth()->user()->canCreateOrEdit())
            <a href="{{ route('submissions.create') }}" class="px-3 py-1.5 rounded-md text-xs font-medium whitespace-nowrap {{ request()->routeIs('submissions.create') ? 'bg-[#FCEEEF] text-[#B8142E]' : 'text-slate-600' }}">Buat Pengajuan</a>
        @endif
        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.index') }}" class="px-3 py-1.5 rounded-md text-xs font-medium whitespace-nowrap {{ request()->routeIs('admin.*') ? 'bg-[#FCEEEF] text-[#B8142E]' : 'text-slate-600' }}">Administrasi</a>
        @endif
    </div>
</header>
@endauth

<main class="flex-1">
    <div class="@yield('container_class', 'max-w-7xl') mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if(session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-start justify-between gap-3 no-print">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 no-print">
                <div class="font-semibold mb-1">Periksa kembali input Anda:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</main>

<footer class="border-t border-slate-200 bg-white py-4 text-xs text-slate-500 no-print">
    <div class="@yield('container_class', 'max-w-7xl') mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
        <div>E-Nominatif — Verifikasi Biaya Promosi (PMK-02/PMK.03/2010) &amp; Entertainment (SE-27/PJ.22/1986)</div>
        <div>Corporate Tax &amp; Compliance (CTXD)</div>
    </div>
</footer>
@stack('scripts')
</body>
</html>
