<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Models\SubmissionHistory;
use App\Models\User;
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

        $cards = [
            [
                'status' => Submission::STATUS_MENUNGGU_VALIDASI,
                'label' => 'Menunggu Validasi',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_MENUNGGU_VALIDASI] ?? 0),
                'accent' => 'border-sky-200 bg-sky-50/70 text-sky-700',
            ],
            [
                'status' => Submission::STATUS_MENUNGGU_APPROVAL,
                'label' => 'Menunggu Approval',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_MENUNGGU_APPROVAL] ?? 0),
                'accent' => 'border-indigo-200 bg-indigo-50/70 text-indigo-700',
            ],
            [
                'status' => Submission::STATUS_DISETUJUI,
                'label' => 'Disetujui (Belum NVP)',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_DISETUJUI] ?? 0),
                'accent' => 'border-emerald-200 bg-emerald-50/60 text-emerald-700',
            ],
            [
                'status' => Submission::STATUS_TERVERIFIKASI,
                'label' => 'Terverifikasi (NVP)',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_TERVERIFIKASI] ?? 0),
                'accent' => 'border-emerald-300 bg-emerald-100/70 text-emerald-800',
            ],
            [
                'status' => Submission::STATUS_PERLU_REVISI,
                'label' => 'Perlu Revisi',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_PERLU_REVISI] ?? 0),
                'accent' => 'border-amber-200 bg-amber-50/70 text-amber-800',
            ],
            [
                'status' => Submission::STATUS_DRAFT,
                'label' => 'Draft',
                'count' => (int) ($statusCountsRaw[Submission::STATUS_DRAFT] ?? 0),
                'accent' => 'border-slate-200 bg-slate-50 text-slate-700',
            ],
        ];

        // Action queue per role (max 5)
        $actionQueueQuery = Submission::query()->with('submitter');
        if ($user->role === User::ROLE_USER) {
            $actionQueueQuery
                ->where('submitter_id', $user->id)
                ->whereIn('status', [Submission::STATUS_PERLU_REVISI, Submission::STATUS_DRAFT]);
        } elseif ($user->role === User::ROLE_APPROVER) {
            $actionQueueQuery->whereIn('status', [
                Submission::STATUS_MENUNGGU_APPROVAL,
                Submission::STATUS_DISETUJUI,
            ]);
        } else {
            // PIC CTXD & Admin
            $actionQueueQuery->whereIn('status', [
                Submission::STATUS_MENUNGGU_VALIDASI,
                Submission::STATUS_MENUNGGU_APPROVAL,
                Submission::STATUS_DISETUJUI,
            ]);
        }
        $actionQueue = $actionQueueQuery->orderByDesc('updated_at')->limit(5)->get();

        // Verified amounts: Promosi vs Entertainment
        $verifiedPromosi = (int) (clone $baseQuery)
            ->where('status', Submission::STATUS_TERVERIFIKASI)
            ->where('category', Submission::CATEGORY_PROMOSI)
            ->sum('total_amount');

        $verifiedEntertainment = (int) (clone $baseQuery)
            ->where('status', Submission::STATUS_TERVERIFIKASI)
            ->where('category', Submission::CATEGORY_ENTERTAINMENT)
            ->sum('total_amount');

        $verifiedTotal = $verifiedPromosi + $verifiedEntertainment;
        $promosiPct = $verifiedTotal > 0 ? round(($verifiedPromosi / $verifiedTotal) * 100, 1) : 0;
        $entertainmentPct = $verifiedTotal > 0 ? round(100 - $promosiPct, 1) : 0;

        // Recent activity feed (max 8)
        $historyQuery = SubmissionHistory::query()->with('submission');
        if ($user->role === User::ROLE_USER) {
            $historyQuery->whereHas('submission', fn ($q) => $q->where('submitter_id', $user->id));
        }
        $activities = $historyQuery->orderByDesc('created_at')->orderByDesc('id')->limit(8)->get();

        return view('dashboard', compact(
            'cards',
            'actionQueue',
            'verifiedPromosi',
            'verifiedEntertainment',
            'verifiedTotal',
            'promosiPct',
            'entertainmentPct',
            'activities',
            'user'
        ));
    }
}
