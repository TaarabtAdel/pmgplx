<?php

namespace App\Support\DaoTao;

use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/** Đọc file «Kèm theo Quyết định hoàn thành khoá» (cột CCCD + số GCN PM cũ). */
final class KetQuaTotNghiepBanCuExcelParser
{
    public const COL_STT = 'A';

    public const COL_HO_DEM = 'B';

    public const COL_TEN = 'C';

    public const COL_NGAY_SINH = 'D';

    public const COL_CCCD = 'E';

    public const COL_SO_GIAY_HT = 'F';

    public const COL_SO_CCN = 'G';

    public const COL_KHOA = 'H';

    private const HEADER_SCAN_MAX_ROW = 8;

    /**
     * @return array{
     *     file_name: string,
     *     sheet_name: string,
     *     records: list<array<string, mixed>>,
     *     meta: array{record_count: int, header_row: int, data_start_row: int, ngay_qd: ?string, tieu_de: string, dong_qd: string}
     * }
     */
    public function parse(Spreadsheet $spreadsheet, string $fileName): array
    {
        $worksheet = $spreadsheet->getSheet(0);
        $context = $this->resolveSheetContext($worksheet);
        $records = $this->readRecords($worksheet, $context);

        if ($records === []) {
            throw new RuntimeException('Không tìm thấy dòng học viên (cột E: Số CCCD/CC).');
        }

        return [
            'file_name' => $fileName,
            'sheet_name' => $worksheet->getTitle(),
            'records' => $records,
            'meta' => [
                'record_count' => count($records),
                'header_row' => $context['header_row'],
                'data_start_row' => $context['data_start_row'],
                'ngay_qd' => $context['ngay_qd'],
                'so_qd' => $context['so_qd'],
                'tieu_de' => $context['tieu_de'],
                'dong_qd' => $context['dong_qd'],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function readAllRecordsFromFile(string $path): array
    {
        $spreadsheet = DatDSPhienExcelParser::loadSpreadsheet($path);
        try {
            return $this->parse($spreadsheet, basename($path))['records'];
        } finally {
            DatDSPhienExcelParser::releaseSpreadsheet($spreadsheet);
        }
    }

    /**
     * @return array{header_row: int, data_start_row: int, ngay_qd: ?string, so_qd: ?string, tieu_de: string, dong_qd: string}
     */
    private function resolveSheetContext(Worksheet $worksheet): array
    {
        $headerRow = null;
        $highest = min((int) $worksheet->getHighestRow(), self::HEADER_SCAN_MAX_ROW);
        for ($row = 1; $row <= $highest; $row++) {
            $blob = mb_strtolower($this->rowText($worksheet, $row));
            if (
                (str_contains($blob, 'cccd') || str_contains($blob, 'cmt') || str_contains($blob, 'định danh'))
                && (str_contains($blob, 'họ') || str_contains($blob, 'tên') || str_contains($blob, 'stt'))
            ) {
                $headerRow = $row;
                break;
            }
        }

        if ($headerRow === null) {
            throw new RuntimeException('Không nhận diện được dòng tiêu đề (cần cột Họ tên + CCCD).');
        }

        $tieuDe = trim((string) $worksheet->getCell('A1')->getCalculatedValue());
        $dongQd = trim((string) $worksheet->getCell('A2')->getCalculatedValue());

        return [
            'header_row' => $headerRow,
            'data_start_row' => $headerRow + 1,
            'ngay_qd' => self::parseNgayQd($dongQd),
            'so_qd' => self::parseSoQd($dongQd),
            'tieu_de' => $tieuDe,
            'dong_qd' => $dongQd,
        ];
    }

    /**
     * @param  array{header_row: int, data_start_row: int, ngay_qd: ?string, so_qd: ?string, tieu_de: string, dong_qd: string}  $context
     * @return list<array<string, mixed>>
     */
    private function readRecords(Worksheet $worksheet, array $context): array
    {
        $records = [];
        $highest = (int) $worksheet->getHighestRow();

        for ($row = $context['data_start_row']; $row <= $highest; $row++) {
            $sttRaw = $worksheet->getCell(self::COL_STT.$row)->getCalculatedValue();
            $hoDem = self::cellText($worksheet->getCell(self::COL_HO_DEM.$row)->getCalculatedValue());
            $ten = self::cellText($worksheet->getCell(self::COL_TEN.$row)->getCalculatedValue());
            $cccd = KetQuaSatHachExcelParser::normalizeCccd(
                $worksheet->getCell(self::COL_CCCD.$row)->getCalculatedValue()
            );
            $soCcn = self::cellText($worksheet->getCell(self::COL_SO_CCN.$row)->getCalculatedValue());
            $soGiayHt = self::cellText($worksheet->getCell(self::COL_SO_GIAY_HT.$row)->getCalculatedValue());
            $khoa = self::cellText($worksheet->getCell(self::COL_KHOA.$row)->getCalculatedValue());

            $blob = mb_strtolower($hoDem.' '.$ten.' '.self::cellText($sttRaw));
            if (str_contains($blob, 'danh sách này gồm')) {
                break;
            }

            if ($cccd === '' && $hoDem === '' && $ten === '' && $soCcn === '') {
                continue;
            }

            if (! is_numeric($sttRaw) && $cccd === '') {
                continue;
            }

            $hoTen = trim(preg_replace('/\s+/u', ' ', $hoDem.' '.$ten) ?? '');

            $records[] = [
                'excel_row' => $row,
                'stt' => is_numeric($sttRaw) ? (int) $sttRaw : null,
                'ho_dem' => $hoDem,
                'ten' => $ten,
                'ho_ten' => mb_strtoupper($hoTen, 'UTF-8'),
                'ngay_sinh' => self::cellDateText($worksheet->getCell(self::COL_NGAY_SINH.$row)->getCalculatedValue()),
                'so_cccd' => $cccd,
                'so_giay_ht' => $soGiayHt,
                'so_ccn' => $soCcn,
                'ten_khoa' => mb_strtoupper($khoa, 'UTF-8'),
            ];
        }

        return $records;
    }

    public static function parseNgayQd(string $dongQd): ?string
    {
        if (preg_match('/ngày\s+(\d{1,2})\/(\d{1,2})\/(\d{4})/ui', $dongQd, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        return null;
    }

    /** Ví dụ: «Quyết định số: 884/QĐ-TTML ngày …» → 884/QĐ-TTML */
    public static function parseSoQd(string $dongQd): ?string
    {
        if (preg_match('/quyết\s*định\s*số\s*:\s*([^\s,;]+)/ui', $dongQd, $m)) {
            $so = trim($m[1]);

            return $so !== '' ? $so : null;
        }

        return null;
    }

    private function rowText(Worksheet $worksheet, int $row): string
    {
        $parts = [];
        foreach (range('A', 'H') as $col) {
            $parts[] = self::cellText($worksheet->getCell($col.$row)->getCalculatedValue());
        }

        return implode(' ', $parts);
    }

    private static function cellText(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_float($value) || is_int($value)) {
            if (fmod((float) $value, 1.0) === 0.0) {
                return (string) (int) $value;
            }

            return rtrim(rtrim(sprintf('%.8F', $value), '0'), '.');
        }

        return trim((string) $value);
    }

    private static function cellDateText(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('d/m/Y');
            } catch (\Throwable) {
                // fall through
            }
        }

        return self::cellText($value);
    }
}
