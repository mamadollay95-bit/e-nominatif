<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Format
{
    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp '.number_format((int) ($amount ?? 0), 0, ',', '.');
    }

    public static function dateId(Carbon|string|null $date, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $formatted = $carbon->format('d').' '.$months[(int) $carbon->format('n')].' '.$carbon->format('Y');
        if ($withTime) {
            $formatted .= ' '.$carbon->format('H:i');
        }

        return $formatted;
    }
}
