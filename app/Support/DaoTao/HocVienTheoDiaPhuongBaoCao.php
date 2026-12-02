<?php

namespace App\Support\DaoTao;

use App\Models\PMGPLX\NguoiLX;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Thống kê học viên theo xã/phường (nơi thường trú → DM_DVHC).
 * Quảng Trị: từng xã/phường; ngoài tỉnh: một ô «NGOẠI TỈNH».
 * Lọc thời gian theo NguoiLX_HoSo.NgayNhanHSo.
 */
final class HocVienTheoDiaPhuongBaoCao
{
    public const NHOM_TRONG_DIEM = 'trong_diem';

    public const NHOM_PHAT_TRIEN = 'phat_trien';

    public const NHOM_TANG_TRUONG = 'tang_truong';

    /** Ngưỡng số hồ sơ: ≥ này → nhóm trọng điểm. */
    public const NGUONG_TRONG_DIEM = 63;

    /** Ngưỡng số hồ sơ: ≥ này (và < trọng điểm) → nhóm phát triển. */
    public const NGUONG_PHAT_TRIEN = 25;

    public const TEN_NGOAI_TINH = 'NGOẠI TỈNH';

    /**
     * @param  array{che_do?: string, nam?: ?int, thang?: ?int, tu_ngay?: ?string, den_ngay?: ?string}  $filters
     * @return array{
     *     nam: int,
     *     filters: array<string, mixed>,
     *     ky_hien_thi: string,
     *     tong_ho_so: int,
     *     so_dia_phuong: int,
     *     nam_options: list<int>,
     *     nhom: list<array{key: string, title: string, color: string, items: list<array<string, mixed>>}>
     * }
     */
    public function build(array $filters = []): array
    {
        $filters = self::normalizeFilters($filters);
        $conn = (new NguoiLX)->getConnectionName();
        [$whereSql, $bindings] = self::buildDateWhere($filters);

        $rows = DB::connection($conn)->select("
            SELECT
                LTRIM(RTRIM(ISNULL(d.TenNganGon, N''))) AS ten_ngan,
                LTRIM(RTRIM(ISNULL(d.TenDayDu, N''))) AS ten_day_du,
                LTRIM(RTRIM(ISNULL(d.LoaiDvhc, N''))) AS loai,
                COUNT(*) AS so_luong
            FROM NguoiLX n
            INNER JOIN NguoiLX_HoSo h ON h.MaDK = n.MaDK
            LEFT JOIN DM_DVHC d
                ON d.MaDvhc = n.NoiTT_MaDVHC
                AND d.TrangThai = 1
            WHERE n.NoiTT_MaDVHC IS NOT NULL
              AND LTRIM(RTRIM(n.NoiTT_MaDVHC)) <> N''
              {$whereSql}
            GROUP BY
                LTRIM(RTRIM(ISNULL(d.TenNganGon, N''))),
                LTRIM(RTRIM(ISNULL(d.TenDayDu, N''))),
                LTRIM(RTRIM(ISNULL(d.LoaiDvhc, N'')))
        ", $bindings);

        $qt = [];
        $ngoai = 0;

        foreach ($rows as $row) {
            $so = (int) $row->so_luong;
            if ($so <= 0) {
                continue;
            }
            $tenDayDu = (string) $row->ten_day_du;
            $tenNgan = mb_strtoupper(trim((string) $row->ten_ngan), 'UTF-8');

            if ($tenNgan === '' || $tenDayDu === '') {
                $ngoai += $so;

                continue;
            }

            if (! self::laQuangTri($tenDayDu)) {
                $ngoai += $so;

                continue;
            }

            if (! isset($qt[$tenNgan])) {
                $qt[$tenNgan] = [
                    'ten' => $tenNgan,
                    'ten_day_du' => $tenDayDu,
                    'loai' => (string) $row->loai,
                    'so_luong' => 0,
                    'nv' => '',
                    'ctv' => '',
                ];
            }
            $qt[$tenNgan]['so_luong'] += $so;
        }

        $items = array_values($qt);
        if ($ngoai > 0) {
            $items[] = [
                'ten' => self::TEN_NGOAI_TINH,
                'ten_day_du' => 'Ngoài tỉnh Quảng Trị',
                'loai' => '',
                'so_luong' => $ngoai,
                'nv' => '',
                'ctv' => '',
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['so_luong'] <=> $a['so_luong'] ?: strcmp($a['ten'], $b['ten']));

        $tong = array_sum(array_column($items, 'so_luong'));
        foreach ($items as &$item) {
            $item['ty_le'] = $tong > 0 ? round($item['so_luong'] * 100 / $tong, 2) : 0.0;
            // Ngoại tỉnh luôn xếp nhóm tăng trưởng (ô còn lại), không đẩy lên trọng điểm theo số lượng.
            $item['nhom'] = $item['ten'] === self::TEN_NGOAI_TINH
                ? self::NHOM_TANG_TRUONG
                : self::phanNhom($item['so_luong']);
        }
        unset($item);

        $buckets = [
            self::NHOM_TRONG_DIEM => [],
            self::NHOM_PHAT_TRIEN => [],
            self::NHOM_TANG_TRUONG => [],
        ];
        foreach ($items as $item) {
            $buckets[$item['nhom']][] = $item;
        }

        $namHienThi = $filters['nam'] ?? (int) now()->format('Y');
        if ($filters['che_do'] === 'khoang' && $filters['tu_ngay']) {
            $namHienThi = (int) Carbon::parse($filters['tu_ngay'])->format('Y');
        }

        return [
            'nam' => $namHienThi,
            'filters' => $filters,
            'ky_hien_thi' => self::moTaKy($filters),
            'tong_ho_so' => $tong,
            'so_dia_phuong' => count($items),
            'nam_options' => self::namOptions($conn),
            'nhom' => [
                [
                    'key' => self::NHOM_TRONG_DIEM,
                    'title' => 'NHÓM TRỌNG ĐIỂM',
                    'color' => '#f0c94a',
                    'items' => $buckets[self::NHOM_TRONG_DIEM],
                ],
                [
                    'key' => self::NHOM_PHAT_TRIEN,
                    'title' => 'NHÓM PHÁT TRIỂN',
                    'color' => '#7eb8d4',
                    'items' => $buckets[self::NHOM_PHAT_TRIEN],
                ],
                [
                    'key' => self::NHOM_TANG_TRUONG,
                    'title' => 'NHÓM CẦN TĂNG TRƯỞNG',
                    'color' => '#7cbc4a',
                    'items' => $buckets[self::NHOM_TANG_TRUONG],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{che_do: string, nam: ?int, thang: ?int, tu_ngay: ?string, den_ngay: ?string}
     */
    public static function normalizeFilters(array $input): array
    {
        $cheDo = trim((string) ($input['che_do'] ?? 'nam_thang'));
        if (! in_array($cheDo, ['nam_thang', 'khoang', 'tat_ca'], true)) {
            $cheDo = 'nam_thang';
        }

        $nam = self::parseNam($input['nam'] ?? null);
        $thang = self::parseThang($input['thang'] ?? null);
        $tuNgay = self::parseDate($input['tu_ngay'] ?? null);
        $denNgay = self::parseDate($input['den_ngay'] ?? null);

        if ($tuNgay !== null && $denNgay !== null && $tuNgay > $denNgay) {
            [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
        }

        if ($cheDo === 'khoang' && $tuNgay === null && $denNgay === null) {
            $cheDo = 'tat_ca';
        }

        if ($cheDo === 'nam_thang' && $nam === null && $thang === null) {
            $cheDo = 'tat_ca';
        }

        if ($cheDo === 'nam_thang' && $thang !== null && $nam === null) {
            $nam = (int) now()->format('Y');
        }

        return [
            'che_do' => $cheDo,
            'nam' => $nam,
            'thang' => $thang,
            'tu_ngay' => $tuNgay,
            'den_ngay' => $denNgay,
        ];
    }

    /**
     * @param  array{che_do: string, nam: ?int, thang: ?int, tu_ngay: ?string, den_ngay: ?string}  $filters
     * @return array{0: string, 1: list<mixed>}
     */
    private static function buildDateWhere(array $filters): array
    {
        if ($filters['che_do'] === 'khoang') {
            $parts = [];
            $bindings = [];
            if ($filters['tu_ngay'] !== null) {
                $parts[] = 'h.NgayNhanHSo >= ?';
                $bindings[] = $filters['tu_ngay'].' 00:00:00';
            }
            if ($filters['den_ngay'] !== null) {
                $parts[] = 'h.NgayNhanHSo < ?';
                $bindings[] = Carbon::parse($filters['den_ngay'])->addDay()->format('Y-m-d').' 00:00:00';
            }
            if ($parts === []) {
                return ['', []];
            }

            return [' AND '.implode(' AND ', $parts), $bindings];
        }

        if ($filters['che_do'] === 'nam_thang') {
            $parts = [];
            $bindings = [];
            if ($filters['nam'] !== null) {
                $parts[] = 'YEAR(h.NgayNhanHSo) = ?';
                $bindings[] = $filters['nam'];
            }
            if ($filters['thang'] !== null) {
                $parts[] = 'MONTH(h.NgayNhanHSo) = ?';
                $bindings[] = $filters['thang'];
            }
            if ($parts === []) {
                return ['', []];
            }

            return [' AND '.implode(' AND ', $parts), $bindings];
        }

        return ['', []];
    }

    /**
     * @param  array{che_do: string, nam: ?int, thang: ?int, tu_ngay: ?string, den_ngay: ?string}  $filters
     */
    public static function moTaKy(array $filters): string
    {
        if ($filters['che_do'] === 'khoang') {
            $tu = $filters['tu_ngay'] ? Carbon::parse($filters['tu_ngay'])->format('d/m/Y') : '…';
            $den = $filters['den_ngay'] ? Carbon::parse($filters['den_ngay'])->format('d/m/Y') : '…';

            return 'Từ '.$tu.' đến '.$den;
        }

        if ($filters['che_do'] === 'nam_thang') {
            if ($filters['nam'] !== null && $filters['thang'] !== null) {
                return 'Tháng '.sprintf('%02d', $filters['thang']).'/'.$filters['nam'];
            }
            if ($filters['nam'] !== null) {
                return 'Năm '.$filters['nam'];
            }
        }

        return 'Tất cả thời gian';
    }

    /** @return list<int> */
    public static function namOptions(?string $connection = null): array
    {
        $conn = $connection ?? (new NguoiLX)->getConnectionName();
        $years = DB::connection($conn)->select('
            SELECT DISTINCT YEAR(NgayNhanHSo) AS y
            FROM NguoiLX_HoSo
            WHERE NgayNhanHSo IS NOT NULL
            ORDER BY y DESC
        ');

        $out = [];
        foreach ($years as $row) {
            $y = (int) ($row->y ?? 0);
            if ($y > 0) {
                $out[] = $y;
            }
        }

        $now = (int) now()->format('Y');
        if (! in_array($now, $out, true)) {
            array_unshift($out, $now);
        }

        return $out;
    }

    public static function laQuangTri(string $tenDayDu): bool
    {
        return (bool) preg_match('/,\s*(Tỉnh|Thành phố)\s+Quảng Trị\s*$/ui', $tenDayDu);
    }

    public static function phanNhom(int $soLuong): string
    {
        if ($soLuong >= self::NGUONG_TRONG_DIEM) {
            return self::NHOM_TRONG_DIEM;
        }
        if ($soLuong >= self::NGUONG_PHAT_TRIEN) {
            return self::NHOM_PHAT_TRIEN;
        }

        return self::NHOM_TANG_TRUONG;
    }

    private static function parseNam(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $n = (int) $value;

        return ($n >= 2000 && $n <= 2100) ? $n : null;
    }

    private static function parseThang(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $n = (int) $value;

        return ($n >= 1 && $n <= 12) ? $n : null;
    }

    private static function parseDate(mixed $value): ?string
    {
        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }
        try {
            return Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
