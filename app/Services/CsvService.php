<?php

namespace App\Services;

use App\Models\Submission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use ZipArchive;

class CsvService
{
    public const UTF8_BOM = "\xEF\xBB\xBF";

    public const PROMOSI_TEMPLATE_HEADERS = [
        'Nomor',
        'Identitas',
        'Nama Penerima',
        'Alamat',
        'Tanggal',
        'Bentuk & Jenis Biaya',
        'Nilai',
        'PPh Dipotong/Dipungut',
        'Nomor Bupot',
        'Keterangan',
    ];

    public const ENTERTAINMENT_TEMPLATE_HEADERS = [
        'Nomor',
        'Tanggal',
        'Tempat',
        'Alamat',
        'Jenis',
        'Nilai',
        'Nama Relasi',
        'Jabatan',
        'Nama Perusahaan',
        'Jenis Usaha',
        'Catatan',
    ];

    public const MASS_SYSTEM_HEADERS = [
        'Kode Pengajuan',
        'Judul Pengajuan',
        'Status',
        'Pengaju',
        'No. Kas Merah',
        'No. Voucher MDAX',
        'No. Ref / BPH',
        'Nomor Verifikasi Pajak',
    ];

    public const SINGLE_SYSTEM_HEADERS = [
        'Kode Pengajuan',
        'No. Kas Merah',
        'No. Voucher MDAX',
        'No. Ref / BPH',
        'Nomor Verifikasi Pajak',
    ];

    public const SUMMARY_HEADERS = [
        'Kode',
        'Judul',
        'Kategori',
        'Status',
        'Pengaju',
        'Tanggal Kegiatan',
        'No. Kas Merah',
        'No. Voucher MDAX',
        'No. Ref / BPH',
        'Nomor Verifikasi Pajak',
        'Jumlah Baris Nominatif',
        'Total Nilai (Rp)',
        'Diajukan',
        'Terverifikasi',
        'Keterangan',
    ];

    public function guardFormula(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str === '') {
            return '';
        }

        $first = $str[0];
        if (in_array($first, ['=', '+', "\t", "\r", '@'], true)) {
            return "'".$str;
        }

        return $str;
    }

    private static function excelText(mixed $value): array
    {
        return ['excel_text' => (string) ($value ?? '')];
    }

    public function encodeCsv(array $headers, array $rows): string
    {
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, self::UTF8_BOM);

        $formatCell = function (mixed $cell): string {
            if (is_array($cell) && array_key_exists('excel_text', $cell)) {
                $text = str_replace('"', '""', trim((string) ($cell['excel_text'] ?? '')));

                return $text === '' ? '' : '="'.$text.'"';
            }

            return $this->guardFormula($cell);
        };

        fputcsv($stream, array_map($formatCell, $headers));
        foreach ($rows as $row) {
            fputcsv($stream, array_map($formatCell, $row));
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv ?: '';
    }

    public function exportTemplate(string $category): string
    {
        if ($category === Submission::CATEGORY_PROMOSI) {
            return $this->encodeCsv(self::PROMOSI_TEMPLATE_HEADERS, [[
                1,
                self::excelText('0123456789012345'),
                'PT Contoh Media Promosi',
                'Jl. Jend. Sudirman Kav. 10, Jakarta',
                now()->format('Y-m-d'),
                'ADVERTISING',
                15000000,
                300000,
                '2000000P4',
                'Kampanye iklan digital Q1',
            ]]);
        }

        return $this->encodeCsv(self::ENTERTAINMENT_TEMPLATE_HEADERS, [[
            1,
            now()->format('Y-m-d'),
            'Jakarta',
            'Jl. MH Thamrin No. 12, Jakarta',
            'JAMUAN MAKAN MALAM',
            3500000,
            'Bpk. Budi Raharjo',
            'Direktur Operasional',
            'PT Mitra Logistik Utama',
            'Logistik & Transportasi',
            'Bill 123/12/2026',
        ]]);
    }

    public function exportSummary(Collection $submissions): string
    {
        $rows = [];
        foreach ($submissions as $sub) {
            $meta = $sub->statusMeta();
            $rows[] = [
                $sub->code,
                $sub->title,
                $sub->categoryLabel(),
                $meta['full'],
                $sub->submitter_name,
                $sub->activity_date?->format('Y-m-d') ?? '',
                $sub->kas_merah_no,
                $sub->voucher_mdax_no ?? '',
                $sub->ref_bph_no ?? '',
                $sub->verification_number ?? '',
                $sub->recipients->count(),
                $sub->total_amount,
                $sub->submitted_at?->format('Y-m-d H:i') ?? '',
                $sub->verified_at?->format('Y-m-d H:i') ?? '',
                $sub->description ?? '',
            ];
        }

        return $this->encodeCsv(self::SUMMARY_HEADERS, $rows);
    }

    public function exportMassNominatif(Collection $submissions, string $category): string
    {
        $headers = $category === Submission::CATEGORY_PROMOSI
            ? array_merge(self::PROMOSI_TEMPLATE_HEADERS, self::MASS_SYSTEM_HEADERS)
            : array_merge(self::ENTERTAINMENT_TEMPLATE_HEADERS, self::MASS_SYSTEM_HEADERS);

        $rows = [];
        $nomor = 1;

        foreach ($submissions->where('category', $category) as $sub) {
            $meta = $sub->statusMeta();
            $systemCols = [
                $sub->code,
                $sub->title,
                $meta['full'],
                $sub->submitter_name,
                $sub->kas_merah_no,
                $sub->voucher_mdax_no ?? '',
                $sub->ref_bph_no ?? '',
                $sub->verification_number ?? '',
            ];

            foreach ($sub->recipients as $rec) {
                if ($category === Submission::CATEGORY_PROMOSI) {
                    $rows[] = array_merge([
                        $nomor++,
                        self::excelText($rec->identitas ?? ''),
                        $rec->nama_penerima ?? '',
                        $rec->alamat ?? '',
                        $rec->tanggal?->format('Y-m-d') ?? '',
                        $rec->bentuk_jenis_biaya ?? '',
                        $rec->nominal,
                        $rec->pph_dipotong ?? 0,
                        $rec->nomor_bupot ?? '',
                        $rec->keterangan ?? '',
                    ], $systemCols);
                } else {
                    $rows[] = array_merge([
                        $nomor++,
                        $rec->tanggal?->format('Y-m-d') ?? '',
                        $rec->tempat ?? '',
                        $rec->alamat ?? '',
                        $rec->jenis ?? '',
                        $rec->nominal,
                        $rec->nama_relasi ?? '',
                        $rec->jabatan ?? '',
                        $rec->nama_perusahaan ?? '',
                        $rec->jenis_usaha ?? '',
                        $rec->keterangan ?? '',
                    ], $systemCols);
                }
            }
        }

        return $this->encodeCsv($headers, $rows);
    }

    public function exportSingleSubmission(Submission $submission): string
    {
        $isPromosi = $submission->category === Submission::CATEGORY_PROMOSI;
        $headers = $isPromosi
            ? array_merge(self::PROMOSI_TEMPLATE_HEADERS, self::SINGLE_SYSTEM_HEADERS)
            : array_merge(self::ENTERTAINMENT_TEMPLATE_HEADERS, self::SINGLE_SYSTEM_HEADERS);

        $systemCols = [
            $submission->code,
            $submission->kas_merah_no,
            $submission->voucher_mdax_no ?? '',
            $submission->ref_bph_no ?? '',
            $submission->verification_number ?? '',
        ];

        $rows = [];
        foreach ($submission->recipients as $idx => $rec) {
            if ($isPromosi) {
                $rows[] = array_merge([
                    $idx + 1,
                    self::excelText($rec->identitas ?? ''),
                    $rec->nama_penerima ?? '',
                    $rec->alamat ?? '',
                    $rec->tanggal?->format('Y-m-d') ?? '',
                    $rec->bentuk_jenis_biaya ?? '',
                    $rec->nominal,
                    $rec->pph_dipotong ?? 0,
                    $rec->nomor_bupot ?? '',
                    $rec->keterangan ?? '',
                ], $systemCols);
            } else {
                $rows[] = array_merge([
                    $idx + 1,
                    $rec->tanggal?->format('Y-m-d') ?? '',
                    $rec->tempat ?? '',
                    $rec->alamat ?? '',
                    $rec->jenis ?? '',
                    $rec->nominal,
                    $rec->nama_relasi ?? '',
                    $rec->jabatan ?? '',
                    $rec->nama_perusahaan ?? '',
                    $rec->jenis_usaha ?? '',
                    $rec->keterangan ?? '',
                ], $systemCols);
            }
        }

        return $this->encodeCsv($headers, $rows);
    }

    public function exportCoretaxXml(Submission $submission, string $tin = '0010695997058000'): string
    {
        $isPromosi = $submission->category === Submission::CATEGORY_PROMOSI;
        $taxYear = $submission->activity_date?->format('Y') ?? now()->format('Y');

        $xml = new \SimpleXMLElement($isPromosi
            ? '<?xml version="1.0" encoding="UTF-8"?><PromotionalExpensesBulk/>'
            : '<?xml version="1.0" encoding="UTF-8"?><EntertainmentExpensesBulk/>');

        $xml->addChild('TIN', htmlspecialchars($tin));
        $xml->addChild('TaxYear', $taxYear);

        $listNode = $xml->addChild($isPromosi ? 'ListOfPromotionalExpenses' : 'ListOfEntertainmentExpenses');

        foreach ($submission->recipients as $rec) {
            $item = $listNode->addChild($isPromosi ? 'PromotionalExpense' : 'EntertainmentExpense');
            if ($isPromosi) {
                $item->addChild('IdentityNumber', htmlspecialchars((string) ($rec->identitas ?? '')));
                $item->addChild('NameOfRecipient', htmlspecialchars((string) ($rec->nama_penerima ?? '')));
                $item->addChild('Address', htmlspecialchars((string) ($rec->alamat ?? '')));
                $item->addChild('DateOfPromotion', $rec->tanggal?->format('d-m-Y') ?? '');
                $item->addChild('FormAndType', htmlspecialchars((string) ($rec->bentuk_jenis_biaya ?? '')));
                $item->addChild('AmountOfPromotion', (string) $rec->nominal);
                $item->addChild('AmountOfWitholding', (string) ($rec->pph_dipotong ?? 0));
                $item->addChild('WitholdingSlipNumber', htmlspecialchars((string) ($rec->nomor_bupot ?? '')));
                $item->addChild('Description', htmlspecialchars((string) ($rec->keterangan ?? '')));
            } else {
                $item->addChild('DateOfEntertainment', $rec->tanggal?->format('d-m-Y') ?? '');
                $item->addChild('Place', htmlspecialchars((string) ($rec->tempat ?? '')));
                $item->addChild('Address', htmlspecialchars((string) ($rec->alamat ?? '')));
                $item->addChild('TypeOfEntertainment', htmlspecialchars((string) ($rec->jenis ?? '')));
                $item->addChild('AmountOfEntertainment', (string) $rec->nominal);
                $item->addChild('NameOfBusinessPartner', htmlspecialchars((string) ($rec->nama_relasi ?? '')));
                $item->addChild('Position', htmlspecialchars((string) ($rec->jabatan ?: '-')));
                $item->addChild('CompanyName', htmlspecialchars((string) ($rec->nama_perusahaan ?: '-')));
                $item->addChild('BusinessType', htmlspecialchars((string) ($rec->jenis_usaha ?? '')));
                $item->addChild('Notes', htmlspecialchars((string) ($rec->keterangan ?? '')));
            }
        }

        $dom = dom_import_simplexml($xml)->ownerDocument;
        $dom->formatOutput = true;

        return $dom->saveXML() ?: '';
    }

    public function parseNominatifCsv(string $rawContent, string $category): array
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;
        $lines = preg_split("/\r\n|\n|\r/", trim($clean));
        if (! $lines || count($lines) < 2) {
            return [];
        }

        $table = [];
        $delimiter = null;
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            if ($delimiter === null) {
                $delimiter = substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
            }
            $table[] = str_getcsv($line, $delimiter);
        }

        return $this->mapTableToRecipients($table, $category);
    }

    public function parseNominatifXlsx(string $filePath, string $category): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false || ! isset($sheet->sheetData->row)) {
            return [];
        }

        $table = [];
        foreach ($sheet->sheetData->row as $row) {
            $rowValues = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $colIndex = $this->colRefToIndex($ref);
                $type = (string) $cell['t'];
                $val = '';

                if ($type === 's') {
                    $idx = (int) $cell->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) $cell->is->t;
                } else {
                    $val = (string) $cell->v;
                }

                $rowValues[$colIndex] = $val;
            }

            if ($rowValues === []) {
                continue;
            }

            $maxCol = max(array_keys($rowValues));
            $dense = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $dense[] = $rowValues[$c] ?? '';
            }
            $table[] = $dense;
        }

        return $this->mapTableToRecipients($table, $category);
    }

    private function mapTableToRecipients(array $table, string $category): array
    {
        if (count($table) < 2) {
            return [];
        }

        // Locate header row (supports L11A templates with NPWP SPT / Tahun Pajak above row 3)
        $headerRowIndex = 0;
        $hasNomorCol = false;
        foreach ($table as $idx => $cols) {
            $normalized = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $cols);
            $first = $normalized[0] ?? '';
            $second = $normalized[1] ?? '';

            if (in_array($first, ['nomor', 'no', 'no.'], true)) {
                $headerRowIndex = $idx;
                $hasNomorCol = true;
                break;
            }

            if (in_array($first, ['nomor identitas', 'identitas'], true)
                || ($first === 'tanggal' && in_array($second, ['tempat', 'nama penerima'], true))) {
                $headerRowIndex = $idx;
                $hasNomorCol = false;
                break;
            }
        }

        $offset = $hasNomorCol ? 1 : 0;
        $rows = [];

        for ($i = $headerRowIndex + 1; $i < count($table); $i++) {
            $cols = $table[$i];
            if (count(array_filter($cols, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $get = function (int $idx) use ($cols, $offset): string {
                $val = trim((string) ($cols[$idx + $offset] ?? ''));
                if (preg_match('/^="(.*)"$/s', $val, $m)) {
                    return str_replace('""', '"', $m[1]);
                }

                return ltrim($val, "'");
            };

            if ($category === Submission::CATEGORY_PROMOSI) {
                $identitas = $get(0);
                $nama = $get(1);
                if ($identitas === '' && $nama === '') {
                    continue;
                }
                $rows[] = [
                    'identitas' => $identitas,
                    'nama_penerima' => $nama,
                    'alamat' => $get(2),
                    'tanggal' => $this->parseDateValue($get(3)),
                    'bentuk_jenis_biaya' => mb_strtoupper($get(4)),
                    'nominal' => $this->parseCurrencyRounded($get(5)),
                    'pph_dipotong' => $this->parseCurrencyRounded($get(6)),
                    'nomor_bupot' => $get(7),
                    'keterangan' => $get(8),
                ];
            } else {
                $tempat = $get(1);
                $namaRelasi = $get(5);
                if ($tempat === '' && $namaRelasi === '') {
                    continue;
                }
                $rows[] = [
                    'tanggal' => $this->parseDateValue($get(0)),
                    'tempat' => $tempat,
                    'alamat' => $get(2),
                    'jenis' => mb_strtoupper($get(3)),
                    'nominal' => $this->parseCurrencyRounded($get(4)),
                    'nama_relasi' => $namaRelasi,
                    'jabatan' => $get(6),
                    'nama_perusahaan' => $get(7),
                    'jenis_usaha' => $get(8),
                    'keterangan' => $get(9),
                ];
            }
        }

        return $rows;
    }

    private function parseCurrencyRounded(string $raw): int
    {
        $clean = trim(str_ireplace(['rp', ' '], '', $raw));
        if ($clean === '') {
            return 0;
        }

        // Standard decimal (e.g. 5603837.5 or 2040499.49 from L11A)
        if (preg_match('/^\d+\.\d{1,2}$/', $clean)) {
            return (int) round((float) $clean);
        }

        // Indonesian format with comma decimal (e.g. 1.500.000,50)
        if (str_contains($clean, ',') && str_contains($clean, '.')) {
            $normalized = str_replace(['.', ','], ['', '.'], $clean);

            return (int) round((float) $normalized);
        }

        if (preg_match('/^\d+,\d{1,2}$/', $clean)) {
            return (int) round((float) str_replace(',', '.', $clean));
        }

        return (int) preg_replace('/[^\d]/', '', $clean);
    }

    private function parseDateValue(string $raw): string
    {
        $val = trim($raw);
        if ($val === '') {
            return now()->format('Y-m-d');
        }

        // Excel serial date number (e.g. 45006 -> 2023-03-21)
        if (is_numeric($val) && (float) $val > 25000 && (float) $val < 90000) {
            $unix = ((int) round((float) $val) - 25569) * 86400;

            return gmdate('Y-m-d', $unix);
        }

        // dd-mm-yyyy or dd/mm/yyyy
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $val, $m)) {
            return Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->format('Y-m-d');
        }

        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable) {
            return now()->format('Y-m-d');
        }
    }

    private function colRefToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellRef));
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }
}
