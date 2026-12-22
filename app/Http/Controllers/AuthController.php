<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $demoAccounts = [
            [
                'email' => 'user@example.test',
                'name' => 'Budi Santoso',
                'roleLabel' => 'User',
                'department' => 'Commercial & Channel',
                'desc' => 'Buat draft, unggah lampiran, ajukan ke CTXD',
            ],
            [
                'email' => 'pic@example.test',
                'name' => 'Sari Wulandari',
                'roleLabel' => 'PIC CTXD',
                'department' => 'Corporate Tax & Compliance',
                'desc' => 'Alur 1 akun: validasi, approve & terbitkan NVP',
            ],
            [
                'email' => 'approver@example.test',
                'name' => 'Hendra Wijaya',
                'roleLabel' => 'Tim CTXD',
                'department' => 'Corporate Tax & Compliance',
                'desc' => 'Review approval, terbitkan NVP, revisi/tolak',
            ],
            [
                'email' => 'admin@example.test',
                'name' => 'Rina Kartika',
                'roleLabel' => 'Admin',
                'department' => 'IT & Tax Governance',
                'desc' => 'Akses penuh verifikasi + pengaturan sistem',
            ],
        ];

        return view('auth.login', compact('demoAccounts'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        /** @var User $user */
        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan oleh Administrator.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sesi E-Nominatif.');
    }
}
