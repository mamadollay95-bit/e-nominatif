<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $baseQuery = Submission::query();
        if ($user->role === User::ROLE_USER) {
            $baseQuery->where('submitter_id', $user->id);
        }

        $statusCountsRaw = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $approvalQueueCount = (int) ($statusCountsRaw[Submission::STATUS_MENUNGGU_VALIDASI] ?? 0)
            + (int) ($statusCountsRaw[Submission::STATUS_MENUNGGU_APPROVAL] ?? 0);

        $cards = [
            [
                'status' => Submission::STATUS_DRAFT,
                'label' => 'Draft',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_DRAFT] ?? 0),
                'accent' => 'border-slate-200 bg-slate-50 text-slate-700',
            ],
            [
                'status' => 'approval_queue',
                'label' => 'Menunggu Approval',
                'count' => $approvalQueueCount,
                'accent' => 'border-indigo-200 bg-indigo-50/70 text-indigo-700',
            ],
            [
                'status' => Submission::STATUS_TERVERIFIKASI,
                'label' => 'Terverifikasi',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_TERVERIFIKASI] ?? 0),
                'accent' => 'border-emerald-300 bg-emerald-100/70 text-emerald-800',
            ],
            [
                'status' => Submission::STATUS_SELESAI,
                'label' => 'Selesai',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_SELESAI] ?? 0),
                'accent' => 'border-teal-300 bg-teal-50 text-teal-800',
            ],
            [
                'status' => Submission::STATUS_PERLU_REVISI,
                'label' => 'Revisi',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_PERLU_REVISI] ?? 0),
                'accent' => 'border-amber-200 bg-amber-50/70 text-amber-800',
            ],
        ];

        // Action / Monitoring queue per role (max 5)
        $actionQueueQuery = Submission::query()->with('submitter');
        if ($user->role === User::ROLE_USER) {
            $actionQueueQuery
                ->where('submitter_id', $user->id)
                ->whereIn('status', [Submission::STATUS_PERLU_REVISI, Submission::STATUS_DRAFT]);
        } elseif ($user->role === User::ROLE_APPROVER) {
            $actionQueueQuery->whereIn('status', [
                Submission::STATUS_MENUNGGU_APPROVAL,
                Submission::STATUS_DISETUJUI,
                Submission::STATUS_TERVERIFIKASI,
            ]);
        } elseif ($user->isUnitHead()) {
            // Unit Head: read-only monitoring of active, verified, and completed submissions
            $actionQueueQuery->whereIn('status', [
                Submission::STATUS_MENUNGGU_VALIDASI,
                Submission::STATUS_MENUNGGU_APPROVAL,
                Submission::STATUS_TERVERIFIKASI,
                Submission::STATUS_SELESAI,
            ]);
        } else {
            // PIC CTXD & Admin
            $actionQueueQuery->whereIn('status', [
                Submission::STATUS_MENUNGGU_VALIDASI,
                Submission::STATUS_MENUNGGU_APPROVAL,
                Submission::STATUS_DISETUJUI,
                Submission::STATUS_TERVERIFIKASI,
            ]);
        }
        $actionQueue = $actionQueueQuery->orderByDesc('updated_at')->limit(5)->get();

        // Verified & Selesai amounts vs manual Trial Balance (TB)
        $settings = SystemSetting::current();

        $verifiedPromosi = (int) (clone $baseQuery)
            ->whereIn('status', [Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI])
            ->where('category', Submission::CATEGORY_PROMOSI)
            ->sum('total_amount');

        $verifiedEntertainment = (int) (clone $baseQuery)
            ->whereIn('status', [Submission::STATUS_TERVERIFIKASI, Submission::STATUS_SELESAI])
            ->where('category', Submission::CATEGORY_ENTERTAINMENT)
            ->sum('total_amount');

        $verifiedTotal = $verifiedPromosi + $verifiedEntertainment;

        $tbPromosi = (int) $settings->tb_promosi_amount;
        $tbEntertainment = (int) $settings->tb_entertainment_amount;
        $tbTotal = $tbPromosi + $tbEntertainment;

        $promosiPct = $tbPromosi > 0 ? round(($verifiedPromosi / $tbPromosi) * 100, 1) : 0;
        $entertainmentPct = $tbEntertainment > 0 ? round(($verifiedEntertainment / $tbEntertainment) * 100, 1) : 0;
        $totalPct = $tbTotal > 0 ? round(($verifiedTotal / $tbTotal) * 100, 1) : 0;

        $remainPromosi = $tbPromosi - $verifiedPromosi;
        $remainEntertainment = $tbEntertainment - $verifiedEntertainment;
        $remainTotal = $tbTotal - $verifiedTotal;

        return view('dashboard', compact(
            'cards',
            'actionQueue',
            'settings',
            'verifiedPromosi',
            'verifiedEntertainment',
            'verifiedTotal',
            'tbPromosi',
            'tbEntertainment',
            'tbTotal',
            'promosiPct',
            'entertainmentPct',
            'totalPct',
            'remainPromosi',
            'remainEntertainment',
            'remainTotal',
            'user'
        ));
    }

    public function updateTb(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tb_label' => ['nullable', 'string', 'max:80'],
            'tb_promosi_amount' => ['required', 'integer', 'min:0'],
            'tb_entertainment_amount' => ['required', 'integer', 'min:0'],
        ], [
            'tb_promosi_amount.required' => 'Nilai TB Promosi wajib diisi.',
            'tb_entertainment_amount.required' => 'Nilai TB Entertainment wajib diisi.',
        ]);

        $settings = SystemSetting::current();
        $settings->update([
            'tb_label' => trim((string) ($validated['tb_label'] ?? '')) ?: 'CGK',
            'tb_promosi_amount' => (int) $validated['tb_promosi_amount'],
            'tb_entertainment_amount' => (int) $validated['tb_entertainment_amount'],
        ]);

        return redirect()->route('dashboard')
            ->with('status', 'Nilai Trial Balance (TB) berhasil diperbarui oleh '.$request->user()->name.'.');
    }
}
