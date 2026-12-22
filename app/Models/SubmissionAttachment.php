<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionAttachment extends Model
{
    public const TYPE_INVOICE = 'invoice';
    public const TYPE_SURAT = 'surat';
    public const TYPE_PENDUKUNG = 'pendukung';

    public const TYPE_LABELS = [
        self::TYPE_INVOICE => 'Invoice / Kuitansi',
        self::TYPE_SURAT => 'Surat Pengantar / Memo',
        self::TYPE_PENDUKUNG => 'Dokumen Pendukung Lainnya',
    ];

    protected $fillable = [
        'submission_id',
        'type',
        'original_name',
        'mime_type',
        'size_bytes',
        'content_base64',
    ];

    protected $hidden = [
        'content_base64',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }

    public function formattedSize(): string
    {
        $bytes = $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
