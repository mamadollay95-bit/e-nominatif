<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterItem extends Model
{
    public const TYPE_PROMOSI = 'promosi_type';
    public const TYPE_ENTERTAINMENT = 'entertainment_type';
    public const TYPE_DEPARTMENT = 'department';

    public const DEFAULT_PROMOSI_TYPES = [
        'ADVERTISING',
        'BENEFIT',
        'EXHIBITION',
        'INTRODUCTION',
        'SPONSORSHIP',
        'BIAYA PERIKLANAN MEDIA CETAK',
        'BIAYA PERIKLANAN MEDIA ELEKTRONIK',
        'BIAYA PERIKLANAN MEDIA LUAR RUANG',
        'JASA PERIKLANAN DIGITAL',
        'BIAYA PAMERAN PRODUK & SEWA BOOTH',
        'BIAYA PENGENALAN PRODUK BARU',
        'BIAYA SPONSORSHIP ACARA',
        'BIAYA PENYELENGGARAAN EVENT',
        'BARANG PROMOSI & MERCHANDISE',
        'CETAK BANNER & BROSUR PROMOSI',
        'PRODUKSI VIDEO & KONTEN PROMOSI',
        'BRANDING ARMADA & DISPLAY',
        'KONSUMSI ACARA PROMOSI',
    ];

    public const DEFAULT_ENTERTAINMENT_TYPES = [
        'JAMUAN MAKAN MALAM',
        'JAMUAN MAKAN',
        'PEMBELIAN SNACK',
        'KONSUMSI MEETING',
        'PEMBELIAN BARANG',
        'PEMBELIAN VOUCHER BELANJA',
        'BUNGA PAPAN',
        'BINGKISAN',
        'PAPAN BUNGA',
        'PEMBELIAN TIKET ACARA',
        'PEMBELIAN TIKET PERJALANAN',
        'PEMBELIAN SMARTWATCH',
        'PEMBELIAN HAMPERS',
        'BINGKISAN CENDRAMATA',
        'KARAOKE',
    ];

    public const DEFAULT_DEPARTMENTS = [
        'Commercial & Channel',
        'Marketing & Brand',
        'Enterprise Sales',
        'Operations & Fleet',
        'Corporate Tax & Compliance',
        'IT & Tax Governance',
    ];

    protected $fillable = [
        'type',
        'name',
        'sort_order',
    ];

    public static function listByType(string $type): array
    {
        return self::query()
            ->where('type', $type)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }
}
