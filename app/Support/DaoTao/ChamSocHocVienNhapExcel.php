<?php

namespace App\Support\DaoTao;

use App\Models\DaoTao\ChamSocHocVien;
use App\Models\DaoTao\ChamSocHocVienLog;
use App\Models\HeThong\NguoiDung;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Đọc Excel mời HV vào nhóm lớp → upsert ChamSocHocVien theo CCCD và khóa. */
final class ChamSocHocVienNhapExcel
{
    public const SESSION_FILE = 'cham_soc_hv_import_path';

    public const SESSION_SHEETS = 'cham_soc_hv_import_sheets';

    public const SESSION_IMPORTED_SHEETS = 'cham_soc_hv_imported_sheets';

    /**
     * @return list<array{index: int, name: string, rows: int}>
     */
    public static function lietKeSheet(string $path): array
    {
        $ss = IOFactory::load($path);
        $out = [];
        foreach ($ss->getAllSheets() as $i => $sheet) {
            $out[] = [
                'index' => $i,
                'name' => (string) $sheet->getTitle(),
                'rows' => max(0, (int) $sheet->getHighestDataRow() - 1),
            ];
        }
        $ss->disconnectWorksheets();

        return $out;
    }

    /**
     * @param  list<int|string>  $sheetIndexes
     * @return array{them: int, cap_nhat: int, bo_qua: int, da_rut: int, reset_moi: int, loi: list<string>}
     */
    public static function nhapSheets(string $path, array $sheetIndexes, ?int $nguoiId = null): array
    {
        $indexes = array_values(array_unique(array_map('intval', $sheetIndexes)));
        $ss = IOFactory::load($path);
        $them = 0;
        $capNhat = 0;
        $boQua = 0;
        $daRut = 0;
        $resetMoi = 0;
        $loi = [];
        $now = Carbon::now();
        /** @var array<string, array<string, string>> Khoa => [prefixed CCCD key => CCCD] */
        $cccdTheoKhoa = [];

        try {
            DB::connection('sqlsrv_manhlinh')->transaction(function () use (
                $ss,
                $indexes,
                $nguoiId,
                $now,
                &$them,
                &$capNhat,
                &$boQua,
                &$daRut,
                &$resetMoi,
                &$loi,
                &$cccdTheoKhoa
            ): void {
                $tenNguoi = self::tenNguoiCapNhat($nguoiId);

                foreach ($indexes as $idx) {
                    $sheet = $ss->getSheet($idx);
                    $sheetName = (string) $sheet->getTitle();
                    $map = self::mapCot($sheet);
                    if ($map === null) {
                        $loi[] = 'Sheet «'.$sheetName.'»: không nhận diện được dòng tiêu đề (cần CCCD, HỌ TÊN…).';
                        continue;
                    }

                    $highest = (int) $sheet->getHighestDataRow();
                    for ($r = $map['header_row'] + 1; $r <= $highest; $r++) {
                        $cccd = self::chuanHoaCccd(self::cell($sheet, $map['cccd'], $r));
                        if ($cccd === '') {
                            $boQua++;
                            continue;
                        }

                        $payload = [
                            'Ngay' => self::parseNgay(self::cell($sheet, $map['ngay'] ?? null, $r)),
                            'Hang' => self::rutGon(self::cell($sheet, $map['hang'] ?? null, $r), 30),
                            'Khoa' => self::rutGon(self::cell($sheet, $map['khoa'] ?? null, $r), 50),
                            'HoTen' => self::rutGon(self::cell($sheet, $map['ho_ten'] ?? null, $r), 200),
                            'SDT' => self::rutGon(self::cell($sheet, $map['sdt'] ?? null, $r), 30),
                            'TuyenSinh' => self::rutGon(self::cell($sheet, $map['tuyen_sinh'] ?? null, $r), 200),
                            'NgaySinh' => self::parseNgay(self::cell($sheet, $map['ngay_sinh'] ?? null, $r)),
                            'DiaChi' => self::rutGon(self::cell($sheet, $map['dia_chi'] ?? null, $r), 300),
                            'SttFile' => self::parseStt(self::cell($sheet, $map['stt'] ?? null, $r)),
                            'SheetNguon' => self::rutGon($sheetName, 120),
                            'NgaySua' => $now,
                            'NguoiSuaId' => $nguoiId,
                        ];

                        $khoa = (string) ($payload['Khoa'] ?? '');
                        if ($khoa !== '') {
                            $cccdTheoKhoa[$khoa]['cccd:'.$cccd] = $cccd;
                        }

                        $query = ChamSocHocVien::query()
                            ->where('CCCD', $cccd);
                        if ($khoa !== '') {
                            $query->where('Khoa', $khoa);
                        } else {
                            $query->where(function ($query): void {
                                $query->whereNull('Khoa')->orWhere('Khoa', '');
                            });
                        }
                        $row = $query->first();
                        if ($row === null && $khoa !== '') {
                            $existingRows = ChamSocHocVien::query()
                                ->where('CCCD', $cccd)
                                ->limit(2)
                                ->get();
                            if ($existingRows->count() === 1) {
                                $row = $existingRows->first();
                            }
                        }
                        if ($row === null) {
                            ChamSocHocVien::query()->create(array_merge($payload, [
                                'CCCD' => $cccd,
                                'NgayTao' => $now,
                                'NguoiTaoId' => $nguoiId,
                            ]));
                            $them++;
                        } else {
                            // Không đụng TrangThaiMoiHV / TrangThaiHoSo / GhiChu / NgayCapNhat
                            // trừ khi đổi khoá (HV «Chuyển» sang sheet khác) → reset TT mời để mời nhóm mới.
                            $khoaCu = trim((string) ($row->Khoa ?? ''));
                            $khoaMoi = trim((string) ($payload['Khoa'] ?? ''));
                            $doiKhoa = $khoaCu !== '' && $khoaMoi !== '' && $khoaCu !== $khoaMoi;
                            $ttMoiCu = trim((string) ($row->TrangThaiMoiHV ?? ''));

                            $row->fill($payload);
                            if ($doiKhoa && $ttMoiCu !== '') {
                                $row->TrangThaiMoiHV = null;
                                $row->NgayCapNhat = $now;
                                self::ghiLogTrangThai(
                                    (int) $row->Id,
                                    ChamSocHocVienLog::TRUONG_TT_MOI,
                                    $ttMoiCu,
                                    null,
                                    $nguoiId,
                                    $tenNguoi,
                                    $now
                                );
                                $resetMoi++;
                            }
                            $row->save();
                            $capNhat++;
                        }
                    }
                }

                $daRut += self::danhDauDaRut($cccdTheoKhoa, $nguoiId, $now);
            });
        } finally {
            $ss->disconnectWorksheets();
        }

        return [
            'them' => $them,
            'cap_nhat' => $capNhat,
            'bo_qua' => $boQua,
            'da_rut' => $daRut,
            'reset_moi' => $resetMoi,
            'loi' => $loi,
        ];
    }

    /**
     * HV đang «Rút» thuộc khoá có trong file nhưng CCCD không còn trên file → «Đã rút».
     *
     * @param  array<string, array<string, string>>  $cccdTheoKhoa
     */
    private static function danhDauDaRut(array $cccdTheoKhoa, ?int $nguoiId, Carbon $now): int
    {
        if ($cccdTheoKhoa === []) {
            return 0;
        }

        $tenNguoi = self::tenNguoiCapNhat($nguoiId);
        $count = 0;
        foreach ($cccdTheoKhoa as $khoa => $cccdMap) {
            $cccds = array_values($cccdMap);
            $query = ChamSocHocVien::query()
                ->where('Khoa', $khoa)
                ->where('TrangThaiHoSo', ChamSocHocVien::TRANG_THAI_HO_SO_RUT);
            if ($cccds !== []) {
                $query->whereNotIn('CCCD', $cccds);
            }
            $rows = $query->get();
            foreach ($rows as $row) {
                $cu = $row->TrangThaiHoSo;
                $row->TrangThaiHoSo = ChamSocHocVien::TRANG_THAI_HO_SO_DA_RUT;
                $row->NgayCapNhat = $now;
                $row->NgaySua = $now;
                $row->NguoiSuaId = $nguoiId;
                $row->save();

                self::ghiLogTrangThai(
                    (int) $row->Id,
                    ChamSocHocVienLog::TRUONG_TT_HO_SO,
                    $cu,
                    ChamSocHocVien::TRANG_THAI_HO_SO_DA_RUT,
                    $nguoiId,
                    $tenNguoi,
                    $now
                );
                $count++;
            }
        }

        return $count;
    }

    private static function tenNguoiCapNhat(?int $nguoiId): ?string
    {
        if ($nguoiId === null) {
            return null;
        }
        $ten = trim((string) (NguoiDung::query()->whereKey($nguoiId)->value('Ten') ?? ''));

        return $ten !== '' ? $ten : ('#'.$nguoiId);
    }

    private static function ghiLogTrangThai(
        int $chamSocId,
        string $truong,
        ?string $giaTriCu,
        ?string $giaTriMoi,
        ?int $nguoiId,
        ?string $tenNguoi,
        Carbon $now
    ): void {
        if (! Schema::connection('sqlsrv_manhlinh')->hasTable('ChamSocHocVienLog')) {
            return;
        }

        ChamSocHocVienLog::query()->create([
            'ChamSocHocVienId' => $chamSocId,
            'Truong' => $truong,
            'GiaTriCu' => $giaTriCu,
            'GiaTriMoi' => $giaTriMoi,
            'NguoiCapNhatId' => $nguoiId,
            'TenNguoiCapNhat' => $tenNguoi,
            'NgayCapNhat' => $now,
        ]);
    }

    /**
     * @return array{header_row: int, stt?: string, ngay?: string, hang?: string, khoa?: string, ho_ten?: string, cccd: string, sdt?: string, tuyen_sinh?: string, ngay_sinh?: string, dia_chi?: string}|null
     */
    private static function mapCot(Worksheet $sheet): ?array
    {
        $maxScan = min(5, (int) $sheet->getHighestDataRow());
        for ($r = 1; $r <= $maxScan; $r++) {
            $headers = [];
            foreach (range('A', 'L') as $col) {
                $raw = self::cell($sheet, $col, $r);
                $key = self::chuanHoaTieuDe($raw);
                if ($key !== '') {
                    $headers[$col] = $key;
                }
            }
            if ($headers === []) {
                continue;
            }

            $map = ['header_row' => $r];
            foreach ($headers as $col => $key) {
                if (str_contains($key, 'cccd') || $key === 'cmt' || str_contains($key, 'cmnd')) {
                    $map['cccd'] = $col;
                } elseif ($key === 'stt' || str_contains($key, 'so tt')) {
                    $map['stt'] = $col;
                } elseif ($key === 'ngay' || $key === 'ngay dang ky' || $key === 'ngay moi') {
                    $map['ngay'] = $col;
                } elseif (str_contains($key, 'hang')) {
                    $map['hang'] = $col;
                } elseif ($key === 'khoa' || str_contains($key, 'khoa hoc')) {
                    $map['khoa'] = $col;
                } elseif (str_contains($key, 'ho ten') || $key === 'ten') {
                    $map['ho_ten'] = $col;
                } elseif ($key === 'sdt' || str_contains($key, 'dien thoai') || str_contains($key, 'phone')) {
                    $map['sdt'] = $col;
                } elseif (str_contains($key, 'tuyen sinh') || str_contains($key, 'sale') || str_contains($key, 'ctv')) {
                    $map['tuyen_sinh'] = $col;
                } elseif (str_contains($key, 'ngay sinh') || $key === 'ns') {
                    $map['ngay_sinh'] = $col;
                } elseif (str_contains($key, 'dia chi')) {
                    $map['dia_chi'] = $col;
                }
            }

            if (isset($map['cccd'])) {
                return $map;
            }
        }

        return null;
    }

    private static function chuanHoaTieuDe(string $s): string
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        $s = strtr($s, [
            'á' => 'a', 'à' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
            'ă' => 'a', 'ắ' => 'a', 'ằ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
            'â' => 'a', 'ấ' => 'a', 'ầ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
            'é' => 'e', 'è' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
            'ê' => 'e', 'ế' => 'e', 'ề' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
            'í' => 'i', 'ì' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
            'ô' => 'o', 'ố' => 'o', 'ồ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
            'ơ' => 'o', 'ớ' => 'o', 'ờ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
            'ư' => 'u', 'ứ' => 'u', 'ừ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
            'ý' => 'y', 'ỳ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
            'đ' => 'd',
        ]);

        return $s;
    }

    private static function cell(Worksheet $sheet, ?string $col, int $row): string
    {
        if ($col === null || $col === '') {
            return '';
        }
        $v = $sheet->getCell($col.$row)->getValue();
        if ($v === null) {
            return '';
        }
        if (is_numeric($v) && ExcelDate::isDateTime($sheet->getCell($col.$row))) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        return trim((string) $sheet->getCell($col.$row)->getFormattedValue());
    }

    private static function chuanHoaCccd(string $raw): string
    {
        $s = preg_replace('/\D+/', '', $raw) ?? '';

        return strlen($s) >= 8 ? $s : '';
    }

    private static function parseNgay(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw)) {
            return substr($raw, 0, 10);
        }
        foreach (['d/m/Y', 'j/n/Y', 'm/d/Y', 'n/j/Y', 'd-m-Y', 'Y/m/d'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, $raw);

                return $d->format('Y-m-d');
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private static function parseStt(string $raw): ?int
    {
        $raw = trim($raw);
        if ($raw === '' || ! is_numeric($raw)) {
            return null;
        }

        return max(0, (int) $raw);
    }

    private static function rutGon(string $s, int $max): string
    {
        $s = trim(preg_replace('/\s+/u', ' ', $s) ?? $s);

        return mb_substr($s, 0, $max, 'UTF-8');
    }
}
