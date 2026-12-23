<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Submission extends Model
{
    public const CATEGORY_PROMOSI = 'promosi';
    public const CATEGORY_ENTERTAINMENT = 'entertainment';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_MENUNGGU_VALIDASI = 'menunggu_validasi';
    public const STATUS_PERLU_REVISI = 'perlu_revisi';
    public const STATUS_MENUNGGU_APPROVAL = 'menunggu_approval';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_TERVERIFIKASI = 'terverifikasi';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUS_META = [
        self::STATUS_DRAFT => [
            'short' => 'Draft',
            'full' => 'Draft',
            'color' => 'slate',
            'badgeClass' => 'bg-slate-100 text-slate-700 border-slate-200',
        ],
        self::STATUS_MENUNGGU_VALIDASI => [
            'short' => 'Menunggu validasi',
            'full' => 'Menunggu validasi PIC',
            'color' => 'sky',
            'badgeClass' => 'bg-sky-50 text-sky-700 border-sky-200',
        ],
        self::STATUS_PERLU_REVISI => [
            'short' => 'Perlu revisi',
            'full' => 'Perlu revisi',
            'color' => 'amber',
            'badgeClass' => 'bg-amber-50 text-amber-800 border-amber-200',
        ],
        self::STATUS_MENUNGGU_APPROVAL => [
            'short' => 'Menunggu approval',
            'full' => 'Menunggu approval',
            'color' => 'indigo',
            'badgeClass' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        ],
        self::STATUS_DISETUJUI => [
            'short' => 'Disetujui',
            'full' => 'Disetujui, nomor belum terbit',
            'color' => 'emerald',
            'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        ],
        self::STATUS_TERVERIFIKASI => [
            'short' => 'Terverifikasi',
            'full' => 'Terverifikasi (Menunggu No. Voucher / BPH)',
            'color' => 'emerald',
            'badgeClass' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
        ],
        self::STATUS_SELESAI => [
            'short' => 'Selesai',
            'full' => 'Selesai (No. Voucher / BPH Lengkap)',
            'color' => 'teal',
            'badgeClass' => 'bg-teal-100 text-teal-800 border-teal-300',
        ],
        self::STATUS_DITOLAK => [
            'short' => 'Ditolak',
            'full' => 'Ditolak',
            'color' => 'red',
            'badgeClass' => 'bg-red-50 text-red-700 border-red-200',
        ],
        self::STATUS_DIBATALKAN => [
            'short' => 'Dibatalkan',
            'full' => 'Dibatalkan (Void)',
            'color' => 'slate',
            'badgeClass' => 'bg-slate-200 text-slate-700 border-slate-300',
        ],
    ];

    protected $fillable = [
        'code',
        'category',
        'title',
        'activity_date',
        'kas_merah_no',
        'invoice_no',
        'description',
        'submitter_id',
        'submitter_name',
        'department',
        'total_amount',
        'status',
        'voucher_mdax_no',
        'ref_bph_no',
        'verification_number',
        'revision_note',
        'reject_reason',
        'void_reason',
        'submitted_at',
        'validated_at',
        'approved_at',
        'verified_at',
        'completed_at',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date:Y-m-d',
            'total_amount' => 'integer',
            'submitted_at' => 'datetime',
            'validated_at' => 'datetime',
            'approved_at' => 'datetime',
            'verified_at' => 'datetime',
            'completed_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitter_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(NominatifRecipient::class)->orderBy('row_order')->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SubmissionAttachment::class)->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SubmissionHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function statusMeta(): array
    {
        return self::STATUS_META[$this->status] ?? self::STATUS_META[self::STATUS_DRAFT];
    }

    public function categoryLabel(): string
    {
        return $this->category === self::CATEGORY_PROMOSI ? 'Biaya Promosi' : 'Biaya Entertainment';
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PERLU_REVISI], true);
    }

    public function isDeletable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function canBeSubmitted(): bool
    {
        return $this->attachments()->whereIn('type', [
            SubmissionAttachment::TYPE_INVOICE,
            SubmissionAttachment::TYPE_SURAT,
        ])->exists();
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        if (is_numeric($value)) {
            return $this->where('id', (int) $value)->first();
        }

        return $this->whereRaw('LOWER(code) = ?', [mb_strtolower((string) $value)])->first();
    }

    public static function generateNextCode(): string
    {
        $maxNum = 0;
        $codes = self::query()->pluck('code');
        foreach ($codes as $code) {
            if (preg_match('/ENM-(\d+)/i', $code, $m)) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        return 'ENM-'.str_pad((string) ($maxNum + 1), 5, '0', STR_PAD_LEFT);
    }
}
