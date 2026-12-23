<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class SystemSetting extends Model
{
    protected $fillable = [
        'company_npwp',
        'tb_label',
        'tb_promosi_amount',
        'tb_entertainment_amount',
        'locked_before_date',
        'duplicate_key_guard',
        'strict_tax_id_validation',
        'approval_threshold_amount',
        'nvp_format',
        'next_nvp_seq',
    ];

    protected function casts(): array
    {
        return [
            'tb_promosi_amount' => 'integer',
            'tb_entertainment_amount' => 'integer',
            'locked_before_date' => 'date:Y-m-d',
            'duplicate_key_guard' => 'boolean',
            'strict_tax_id_validation' => 'boolean',
            'approval_threshold_amount' => 'integer',
            'next_nvp_seq' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'company_npwp' => '0010695997058000',
                'tb_label' => 'CGK',
                'tb_promosi_amount' => 0,
                'tb_entertainment_amount' => 0,
                'locked_before_date' => null,
                'duplicate_key_guard' => true,
                'strict_tax_id_validation' => true,
                'approval_threshold_amount' => 50000000,
                'nvp_format' => 'NVP/CTL/{YYYY}/{MM}/{SEQ}',
                'next_nvp_seq' => 15,
            ]
        );
    }

    public function formatNvp(?int $seq = null, ?Carbon $date = null): string
    {
        $seq ??= $this->next_nvp_seq;
        $date ??= now();

        $paddedSeq = str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        return strtr($this->nvp_format ?: 'NVP/CTL/{YYYY}/{MM}/{SEQ}', [
            '{YYYY}' => $date->format('Y'),
            '{YY}' => $date->format('y'),
            '{MM}' => $date->format('m'),
            '{DD}' => $date->format('d'),
            '{SEQ}' => $paddedSeq,
        ]);
    }
}
