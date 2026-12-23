<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — E-Nominatif Verifikasi Biaya Promosi & Entertainment</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F6F7F9] text-slate-900 antialiased">
<div class="min-h-screen grid lg:grid-cols-12">
    {{-- Left Navy Panel --}}
    <div class="lg:col-span-5 relative overflow-hidden bg-gradient-to-br from-[#142038] via-[#101A2F] to-[#0B1222] text-white px-8 py-12 sm:px-14 flex items-center justify-center">
        <div class="pointer-events-none absolute -top-28 -left-28 w-80 h-80 rounded-full bg-[#C21833]/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -right-24 w-96 h-96 rounded-full bg-sky-500/10 blur-3xl"></div>

        <div class="relative w-full max-w-md space-y-6">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-[#C21833] shadow-lg shadow-[#C21833]/25 flex items-center justify-center font-bold text-lg tracking-tight shrink-0">
                    EN
                </div>
                <div class="text-2xl sm:text-3xl font-bold tracking-tight text-white">E-Nominatif</div>
            </div>

            <div class="w-14 h-1 rounded-full bg-[#C21833]"></div>

            <h1 class="text-2xl sm:text-[28px] font-semibold leading-snug text-slate-100">
                Verifikasi Biaya Promosi &amp; Entertainment dalam Satu Alur Terkendali
            </h1>
        </div>
    </div>

    {{-- Right Login Form & Demo Accounts --}}
    <div class="lg:col-span-7 flex items-center justify-center p-6 sm:p-12">
        <div class="w-full max-w-[480px]">
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 sm:p-8"
                 x-data="{ email: '{{ old('email', '') }}', password: '' }">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-[#142038] tracking-tight">Masuk ke E-Nominatif</h2>
                    <p class="text-sm text-slate-500 mt-1">Gunakan akun korporat Anda atau pilih akun demo di bawah.</p>
                </div>

                @if(session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                        <input id="email" name="email" type="email" required autofocus
                               x-model="email"
                               placeholder="nama@perusahaan.co.id"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#142038]/15 focus:border-[#142038] transition-colors">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input id="password" name="password" type="password" required
                               x-model="password"
                               placeholder="••••••••"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#142038]/15 focus:border-[#142038] transition-colors">
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#142038] focus:ring-[#142038]">
                            Ingat saya di perangkat ini
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl bg-[#C21833] hover:bg-[#A6132A] active:bg-[#911024] text-white font-semibold text-sm py-2.5 shadow-xs transition-colors cursor-pointer">
                        Masuk
                    </button>
                </form>

                {{-- Quick-fill demo accounts --}}
                <div class="mt-6 pt-6 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold text-slate-700">Isi Cepat Akun Demo</span>
                        <span class="text-[11px] text-slate-500">
                            Password: <code class="font-mono bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded">password</code>
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($demoAccounts as $acc)
                            @php
                                $isPic = $acc['roleLabel'] === 'PIC CTXD';
                            @endphp
                            <button type="button"
                                    @click="email = '{{ $acc['email'] }}'; password = 'password'"
                                    class="group text-left rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-[#FCEEEF]/40 hover:border-[#C21833]/60 p-3.5 transition-all cursor-pointer flex flex-col justify-between gap-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold whitespace-nowrap {{ $isPic ? 'bg-[#FCEEEF] text-[#B8142E]' : 'bg-slate-200/80 text-[#142038]' }}">
                                        {{ $acc['roleLabel'] }}
                                    </span>
                                    <span class="text-[11px] font-medium text-slate-400 group-hover:text-[#C21833] transition-colors">
                                        Isi →
                                    </span>
                                </div>

                                <div>
                                    <div class="text-xs font-bold text-slate-800">{{ $acc['name'] }}</div>
                                    <div class="text-[11px] font-mono text-slate-500 mt-0.5 break-all">{{ $acc['email'] }}</div>
                                </div>

                                <div class="text-[11px] text-slate-500 leading-snug">{{ $acc['desc'] }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
