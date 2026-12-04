<?php

namespace App\Support\QldtOto;

use App\Models\PMGPLX\KhoaHoc;
use App\Support\DaoTao\HangSatHachMatch;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class BaoCaoDangKyKhoaHoc
{
    /**
     * Nhãn hạng đào tạo khi in (HangDT: B, B.01…).
     * Tham số có thể là HangDT hoặc HangGPLX (B1/B11 sẽ map → B / B.01).
     */
    public static function nhanHangGplx(?string $hangGplxOrDt): string
    {
        $hang = HangSatHachMatch::chuanHoaHangDaoTao($hangGplxOrDt);

        return $hang !== '' ? $hang : '—';
    }

    /** Nhãn hạng trên quyết định / thông báo (cùng quy tắc HangDT). */
    public static function nhanHangGplxQuyetDinh(?string $hangGplxOrDt): string
    {
        return self::nhanHangGplx($hangGplxOrDt);
    }

    /** Hạng in từ KhoaHoc: ưu tiên HangDT. */
    public static function nhanHangTuKhoa(?KhoaHoc $khoa): string
    {
        $hang = HangSatHachMatch::tuKhoaHoc($khoa);

        return $hang !== '' ? $hang : '—';
    }

    /** Số khóa (vd. 56) từ TenKH dạng …BK56 hoặc …K56. */
    public static function soKhoaTuTen(?string $tenKh): ?string
    {
        $ten = trim((string) $tenKh);
        if ($ten === '') {
            return null;
        }
        if (preg_match('/BK(\d+)/i', $ten, $m)) {
            return $m[1];
        }
        if (preg_match('/K(\d+)\s*$/i', $ten, $m)) {
            return $m[1];
        }

        return null;
    }

    public static function dongNgayThangNam(CarbonInterface $date): string
    {
        return sprintf(
            '%02d tháng %02d năm %d',
            (int) $date->format('d'),
            (int) $date->format('m'),
            (int) $date->format('Y')
        );
    }

    public static function dinhDangNgay(?CarbonInterface $date): string
    {
        return $date ? $date->format('d/m/Y') : '';
    }

    public static function demHocVien(string $maKh): int
    {
        return (int) DB::connection('sqlsrv')
            ->table('NguoiLX_HoSo')
            ->where('MaKhoaHoc', $maKh)
            ->count();
    }

    /**
     * @return array{
     *   hang_dt: string,
     *   khoa_so: string,
     *   khoa_lop: string,
     *   hang_gplx: string,
     *   so_luong_hv: int,
     *   ngay_kg: string,
     *   ngay_bg: string,
     * }
     */
    /**
     * Gộp thông tin vài khoá cho một quyết định / biên bản (hạng + số khóa + tổng HV).
     *
     * @param  list<KhoaHoc>  $khoas
     * @return array{hang: string, khoa_so: string, so_hv: int, ma_kh: string}
     */
    public static function hopNhatNhieuKhoa(array $khoas): array
    {
        $hangParts = [];
        $soParts = [];
        $soHv = 0;
        $maList = [];

        foreach ($khoas as $khoa) {
            if (! $khoa instanceof KhoaHoc) {
                continue;
            }
            $hang = self::nhanHangTuKhoa($khoa);
            $so = self::soKhoaTuTen($khoa->TenKH) ?? '';
            $hangParts[] = $hang.($so !== '' ? ' Khóa '.$so : '');
            if ($so !== '') {
                $soParts[] = $so;
            }
            $soHv += self::demHocVien((string) $khoa->MaKH);
            $maList[] = (string) $khoa->MaKH;
        }

        return [
            'hang' => implode(', ', $hangParts),
            'khoa_so' => implode(', ', $soParts),
            'so_hv' => max($soHv, 1),
            'ma_kh' => implode(', ', $maList),
        ];
    }

    /**
     * Query `ma_kh` từ URL mở lại lịch sử có thể là string hoặc mảng (`ma_kh[0]=…`).
     * Lấy phần tử scalar đầu tiên — tránh «Array to string conversion».
     */
    public static function maKhTuQuery(mixed $raw): string
    {
        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (! is_scalar($item) && $item !== null) {
                    continue;
                }
                $t = trim((string) $item);
                if ($t !== '') {
                    return $t;
                }
            }

            return '';
        }

        return trim((string) ($raw ?? ''));
    }

    /**
     * @param  array<int, string>|string|null  $maKhRaw
     * @return list<KhoaHoc>
     */
    public static function khoaTuMaRaw(array|string|null $maKhRaw): array
    {
        if (is_string($maKhRaw)) {
            if ($maKhRaw === '') {
                $maKhRaw = [];
            } else {
                $maKhRaw = preg_split('/\s*,\s*/', $maKhRaw) ?: [];
            }
        }
        if (! is_array($maKhRaw)) {
            return [];
        }
        $mas = array_values(array_unique(array_filter(array_map(
            static fn ($v) => trim((string) $v),
            $maKhRaw
        ))));
        if ($mas === []) {
            return [];
        }

        return KhoaHoc::query()
            ->whereIn('MaKH', $mas)
            ->orderBy('MaKH')
            ->get()
            ->all();
    }

    public static function tuKhoaHoc(KhoaHoc $khoa): array
    {
        $soHv = self::demHocVien((string) $khoa->MaKH);
        if ($khoa->TongSoHV !== null && (int) $khoa->TongSoHV > 0) {
            $soHv = max($soHv, (int) $khoa->TongSoHV);
        }

        $khoaSo = self::soKhoaTuTen($khoa->TenKH) ?? '';

        $hangIn = self::nhanHangTuKhoa($khoa);

        return [
            'hang_dt' => $hangIn,
            'khoa_so' => $khoaSo,
            'khoa_lop' => (string) $khoa->MaKH,
            'hang_gplx' => $hangIn,
            'so_luong_hv' => $soHv,
            'ngay_kg' => self::dinhDangNgay($khoa->NgayKG),
            'ngay_bg' => self::dinhDangNgay($khoa->NgayBG),
        ];
    }
}
