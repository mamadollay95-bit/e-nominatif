<?php

namespace App\Http\Controllers;

use App\Models\MasterItem;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'users')->toString();
        if (! in_array($tab, ['users', 'master', 'compliance'], true)) {
            $tab = 'users';
        }

        $users = User::query()->orderBy('name')->get();
        $promosiItems = MasterItem::query()->where('type', MasterItem::TYPE_PROMOSI)->orderBy('sort_order')->orderBy('name')->get();
        $entertainmentItems = MasterItem::query()->where('type', MasterItem::TYPE_ENTERTAINMENT)->orderBy('sort_order')->orderBy('name')->get();
        $departmentItems = MasterItem::query()->where('type', MasterItem::TYPE_DEPARTMENT)->orderBy('sort_order')->orderBy('name')->get();
        $settings = SystemSetting::current();

        return view('admin.index', compact(
            'tab',
            'users',
            'promosiItems',
            'entertainmentItems',
            'departmentItems',
            'settings'
        ));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_USER, User::ROLE_PIC, User::ROLE_APPROVER, User::ROLE_ADMIN])],
            'department' => ['required', 'string', 'max:120'],
        ], [
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'email.unique' => 'Email sudah terdaftar.',
        ]);

        User::query()->create([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'department' => trim($validated['department']),
            'is_active' => true,
        ]);

        return redirect()->route('admin.index', ['tab' => 'users'])
            ->with('status', "Pengguna {$validated['name']} berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in([User::ROLE_USER, User::ROLE_PIC, User::ROLE_APPROVER, User::ROLE_ADMIN])],
            'department' => ['required', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active');
        if ($user->id === $request->user()->id && ! $isActive) {
            return redirect()->route('admin.index', ['tab' => 'users'])
                ->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->update([
            'name' => trim($validated['name']),
            'role' => $validated['role'],
            'department' => trim($validated['department']),
            'is_active' => $isActive,
        ]);

        return redirect()->route('admin.index', ['tab' => 'users'])
            ->with('status', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function storeMasterItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in([MasterItem::TYPE_PROMOSI, MasterItem::TYPE_ENTERTAINMENT, MasterItem::TYPE_DEPARTMENT])],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $name = trim($validated['name']);
        if ($validated['type'] !== MasterItem::TYPE_DEPARTMENT) {
            $name = mb_strtoupper($name);
        }

        $exists = MasterItem::query()
            ->where('type', $validated['type'])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            return redirect()->route('admin.index', ['tab' => 'master'])
                ->withErrors(['master' => "Item '{$name}' sudah ada."]);
        }

        $maxOrder = (int) MasterItem::query()->where('type', $validated['type'])->max('sort_order');
        MasterItem::query()->create([
            'type' => $validated['type'],
            'name' => $name,
            'sort_order' => $maxOrder + 1,
        ]);

        return redirect()->route('admin.index', ['tab' => 'master'])
            ->with('status', "Item '{$name}' berhasil ditambahkan.");
    }

    public function destroyMasterItem(MasterItem $masterItem): RedirectResponse
    {
        if (in_array($masterItem->type, [MasterItem::TYPE_PROMOSI, MasterItem::TYPE_ENTERTAINMENT], true)) {
            $count = MasterItem::query()->where('type', $masterItem->type)->count();
            if ($count <= 1) {
                return redirect()->route('admin.index', ['tab' => 'master'])
                    ->withErrors(['master' => 'Minimal harus tersisa 1 jenis biaya pada kategori ini.']);
            }
        }

        $name = $masterItem->name;
        $masterItem->delete();

        return redirect()->route('admin.index', ['tab' => 'master'])
            ->with('status', "Item '{$name}' berhasil dihapus.");
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_npwp' => ['required', 'regex:/^\d{15,16}$/'],
            'locked_before_date' => ['nullable', 'date'],
            'approval_threshold_amount' => ['required', 'integer', 'min:0'],
            'nvp_format' => ['required', 'string', 'max:100'],
        ], [
            'company_npwp.regex' => 'NPWP SPT Pelapor harus berisi 15 atau 16 digit angka.',
        ]);

        $settings = SystemSetting::current();
        $settings->update([
            'company_npwp' => trim($validated['company_npwp']),
            'locked_before_date' => $validated['locked_before_date'] ?: null,
            'duplicate_key_guard' => $request->boolean('duplicate_key_guard'),
            'strict_tax_id_validation' => $request->boolean('strict_tax_id_validation'),
            'approval_threshold_amount' => (int) $validated['approval_threshold_amount'],
            'nvp_format' => trim($validated['nvp_format']),
        ]);

        return redirect()->route('admin.index', ['tab' => 'compliance'])
            ->with('status', 'Pengaturan kepatuhan, kunci periode, dan format NVP berhasil disimpan.');
    }
}
