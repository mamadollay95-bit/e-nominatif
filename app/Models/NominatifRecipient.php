<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NominatifRecipient extends Model
{
    protected $fillable = [
        'submission_id',
        'row_order',
        'tanggal',
        'alamat',
        'nominal',
        'keterangan',
        'identitas',
        'nama_penerima',
        'bentuk_jenis_biaya',
        'pph_dipotong',
        'nomor_bupot',
        'tempat',
        'jenis',
        'nama_relasi',
        'jabatan',
        'nama_perusahaan',
        'jenis_usaha',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'nominal' => 'integer',
            'pph_dipotong' => 'integer',
            'row_order' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
