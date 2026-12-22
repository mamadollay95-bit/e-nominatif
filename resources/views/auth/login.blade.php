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
<body class="min-h-screen bg-[#F6F7F9] text-slate-900">
<div class="min-h-screen grid lg:grid-cols-12">
    {{-- Left Navy Panel --}}
    <div class="lg:col-span-5 bg-[#142038] text-white p-8 sm:p-12 flex flex-col justify-between">
        <div>
            <div class="flex items-center gap-3 mb-10">
                <div class="w-10 h-10 rounded-xl bg-[#C21833] flex items-center justify-center font-bold text-base tracking-tight">
                    EN
                </div>
                <div>
                    <div class="font-bold text-lg tracking-tight">E-Nominatif</div>
                    <div class="text-xs text-slate-300">Corporate Tax &amp; Compliance (CTXD)</div>
                </div>
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold leading-snug mb-4">
                Verifikasi Biaya Promosi &amp; Entertainment dalam Satu Alur Terkendali
            </h1>
            <p class="text-sm text-slate-300 leading-relaxed mb-8">
                Pencocokan key rekonsiliasi (<span class="font-mono text-white">Kas Merah</span>, <span class="font-mono text-white">Voucher MDAX</span>, <span class="font-mono text-white">Ref/BPH</span>), penerbitan <span class="font-mono text-white">Nomor Verifikasi Pajak (NVP)</span>, serta ekspor/impor CSV sesuai template resmi perpajakan.
            </p>

            <div class="space-y-4">
                <div class="flex items-start gap-3.5 bg-white/5 border border-white/10 rounded-xl p-4">
                    <div class="w-7 h-7 rounded-lg bg-[#C21833] text-white text-xs font-bold flex items-center justify-center shrink-0">1</div>
                    <div>
                        <div class="font-semibold text-sm">Pengajuan &amp; Lampiran Pemohon</div>
                        <div class="text-xs text-slate-300 mt-0.5">Input atau impor CSV daftar nominatif PMK-02/PMK.03/2010 &amp; SE-27/PJ.22/1986 beserta invoice/surat.</div>
                    </div>
                </div>
                <div class="flex items-start gap-3.5 bg-white/5 border border-white/10 rounded-xl p-4">
                    <div class="w-7 h-7 rounded-lg bg-[#C21833] text-white text-xs font-bold flex items-center justify-center shrink-0">2</div>
                    <div>
                        <div class="font-semibold text-sm">Validasi &amp; Approval Satu Akun PIC CTXD</div>
                        <div class="text-xs text-slate-300 mt-0.5">Verifikasi dokumen, pengisian Voucher MDAX &amp; Ref/BPH, hingga approval dalam satu layar.</div>
                    </div>
                </div>
                <div class="flex items-start gap-3.5 bg-white/5 border border-white/10 rounded-xl p-4">
                    <div class="w-7 h-7 rounded-lg bg-[#C21833] text-white text-xs font-bold flex items-center justify-center shrink-0">3</div>
                    <div>
                        <div class="font-semibold text-sm">Penerbitan NVP &amp; Cetak Resmi</div>
                        <div class="text-xs text-slate-300 mt-0.5">Nomor Verifikasi Pajak terbit otomatis atau kustom dengan proteksi duplikat &amp; kunci periode.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-10 pt-6 border-t border-white/10 text-xs text-slate-400">
            Kepatuhan PMK-02/PMK.03/2010 &amp; SE-27/PJ.22/1986
        </div>
    </div>

    {{-- Right Login Form & Demo Accounts --}}
    <div class="lg:col-span-7 flex items-center justify-center p-6 sm:p-12">
        <div class="w-full max-w-md space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8" x-data="{ email: '{{ old('email', '') }}', password: '' }">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-[#142038]">Masuk ke E-Nominatif</h2>
                    <p class="text-sm text-slate-500 mt-1">Gunakan akun korporat Anda atau pilih akun demo di bawah.</p>
                </div>

                @if(session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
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
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#142038]/20 focus:border-[#142038]">
                    </div>
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input id="password" name="password" type="password" required
                               x-model="password"
                               placeholder="••••••••"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#142038]/20 focus:border-[#142038]">
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#142038]">
                            Ingat saya di perangkat ini
                        </label>
                    </div>
                    <button type="submit"
                            class="w-full rounded-lg bg-[#C21833] hover:bg-[#A6132A] text-white font-semibold text-sm py-2.5 transition-colors cursor-pointer">
                        Masuk
                    </button>
                </form>

                {{-- Quick-fill demo accounts --}}
                <div class="mt-6 pt-6 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold text-slate-700">Isi Cepat Akun Demo</span>
                        <span class="text-[11px] text-slate-500">Password: <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">password</code></span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($demoAccounts as $acc)
                            <button type="button"
                                    @click="email = '{{ $acc['email'] }}'; password = 'password'"
                                    class="text-left rounded-xl border border-slate-200 hover:border-[#C21833] hover:bg-[#FCEEEF]/40 p-3 transition-colors cursor-pointer">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#142038]">{{ $acc['roleLabel'] }}</span>
                                    <span class="text-[10px] font-mono text-slate-500 truncate">{{ $acc['email'] }}</span>
                                </div>
                                <div class="text-xs font-medium text-slate-700 mt-0.5">{{ $acc['name'] }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $acc['desc'] }}</div>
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
