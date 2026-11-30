<?php

namespace App\Support\PMGPLX;

use App\Models\PMGPLXOLD\KhoaHoc as KhoaHocOld;
use App\Support\DaoTao\HangSatHachMatch;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Tạo khoá trên PMGPLX bản cũ — MaKH nhập tay (PK không identity). */
final class KhoaHocBanCuTaoMoi
{
    private const CONNECTION = 'sqlsrv_old';

    /** Độ dài cột KhoaHoc (sqlsrv_old) — tránh SQLSTATE 22001 truncate. */
    private const LEN_MA_KH = 13;

    private const LEN_TEN_KH = 50;

    private const LEN_HANG_GPLX = 3;

    private const LEN_HANG_DT = 20;

    private const LEN_NGUOI = 30;

    /**
     * @param  array{ma_kh: string, ten_kh: string, hang_gplx?: ?string, hang_dt?: ?string, ngay_kg?: ?string, ngay_bg?: ?string, trang_thai?: bool}  $input
     */
    public function tao(array $input): KhoaHocOld
    {
        $maKh = mb_substr(trim($input['ma_kh']), 0, self::LEN_MA_KH);
        $tenKh = mb_substr(trim($input['ten_kh']), 0, self::LEN_TEN_KH);

        if ($maKh === '' || $tenKh === '') {
            throw new \InvalidArgumentException('Mã khoá và tên khoá là bắt buộc.');
        }

        if (mb_strlen(trim($input['ma_kh'])) > self::LEN_MA_KH) {
            throw new \InvalidArgumentException('Mã khoá tối đa '.self::LEN_MA_KH.' ký tự (bản cũ).');
        }

        if (KhoaHocOld::query()->where('MaKH', $maKh)->exists()) {
            throw new \InvalidArgumentException('Mã khoá «'.$maKh.'» đã tồn tại trên bản cũ.');
        }

        $allowed = CopyBanCuColumnLists::khoaHocOnOld();
        if ($allowed === []) {
            throw new \RuntimeException('Không kết nối được bảng KhoaHoc trên PMGPLX bản cũ.');
        }

        [$hangGplx, $hangDt] = self::chuanHoaHang(
            isset($input['hang_gplx']) ? (string) $input['hang_gplx'] : null,
            isset($input['hang_dt']) ? (string) $input['hang_dt'] : null,
        );
        if ($hangGplx === '') {
            throw new \InvalidArgumentException(
                'Hạng GPLX bắt buộc (varchar 3 trên bản cũ). VD: B1, B11, C1 — không nhập B.01 vào ô GPLX.'
            );
        }

        $mau = KhoaHocOld::query()->orderByDesc('NgayKG')->orderByDesc('MaKH')->first();
        $now = Carbon::now();
        $user = self::catNguoi(self::tenNguoiDangNhap());

        $payload = [
            'MaKH' => $maKh,
            'TenKH' => $tenKh,
            'HangGPLX' => $hangGplx,
            'HangDT' => $hangDt !== '' ? $hangDt : null,
            'NgayKG' => ! empty($input['ngay_kg']) ? Carbon::parse($input['ngay_kg'])->startOfDay() : null,
            'NgayBG' => ! empty($input['ngay_bg']) ? Carbon::parse($input['ngay_bg'])->startOfDay() : null,
            'TongSoHV' => 0,
            'ThoiGianDT' => 0,
            'TrangThai' => array_key_exists('trang_thai', $input)
                ? (bool) $input['trang_thai']
                : true,
            'NguoiTao' => $user,
            'NgayTao' => $now,
            'NguoiSua' => $user,
            'NgaySua' => $now,
        ];

        if ($mau !== null) {
            foreach (['MaCSDT', 'MaSoGTVT', 'MucTieuDT', 'TT_Xuly'] as $col) {
                if (isset($mau->{$col}) && $mau->{$col} !== null && $mau->{$col} !== '') {
                    $payload[$col] = $mau->{$col};
                }
            }
        }

        $insert = [];
        foreach ($allowed as $col) {
            if (! array_key_exists($col, $payload)) {
                continue;
            }
            $insert[$col] = $payload[$col];
        }

        DB::connection(self::CONNECTION)->table('KhoaHoc')->insert($insert);

        return KhoaHocOld::query()->findOrFail($maKh);
    }

    /**
     * Bản cũ: HangGPLX varchar(3) = B1/B11…; HangDT varchar(20) = B/B.01…
     * Nếu nhập nhầm B.01 vào ô GPLX → map B11 + HangDT B.01.
     *
     * @return array{0: string, 1: string}
     */
    public static function chuanHoaHang(?string $hangGplx, ?string $hangDt): array
    {
        $gplxRaw = trim((string) $hangGplx);
        $dtRaw = trim((string) $hangDt);
        // Bỏ hậu tố hiển thị « (STĐ) », « (Số sàn) »…
        $dtRaw = trim((string) preg_replace('/\s*\([^)]*\)\s*$/u', '', $dtRaw));
        $gplxRaw = trim((string) preg_replace('/\s*\([^)]*\)\s*$/u', '', $gplxRaw));

        $dt = HangSatHachMatch::chuanHoaHangDaoTao($dtRaw !== '' ? $dtRaw : null);
        $gplxNorm = HangSatHachMatch::normalize($gplxRaw);

        // Ô GPLX nhận mã ĐT (B / B.01 / B01) → chuyển sang mã GPLX.
        if ($gplxRaw !== '' && (str_contains($gplxRaw, '.') || in_array($gplxNorm, ['B', 'B01'], true))) {
            if ($dt === '') {
                $dt = HangSatHachMatch::chuanHoaHangDaoTao($gplxRaw);
            }
            $gplxRaw = '';
            $gplxNorm = '';
        }

        if ($gplxRaw === '' && $dt !== '') {
            $gplxRaw = self::hangGplxTuHangDt($dt);
            $gplxNorm = HangSatHachMatch::normalize($gplxRaw);
        }

        if ($dt === '' && $gplxRaw !== '') {
            $dt = HangSatHachMatch::chuanHoaHangDaoTao($gplxRaw);
        }

        // Map B1/B11 đã chuẩn; cắt đúng varchar(3).
        if (in_array($gplxNorm, ['B1', 'B11', 'B2', 'C1', 'A1', 'A2', 'C', 'D', 'BE', 'CE'], true)) {
            $gplx = $gplxNorm === 'B01' ? 'B11' : $gplxNorm;
        } elseif ($gplxNorm === 'B01') {
            $gplx = 'B11';
        } else {
            $gplx = mb_substr(strtoupper(str_replace(['.', ' ', '-'], '', $gplxRaw)), 0, self::LEN_HANG_GPLX);
        }

        if (mb_strlen($gplx) > self::LEN_HANG_GPLX) {
            $gplx = mb_substr($gplx, 0, self::LEN_HANG_GPLX);
        }
        if (mb_strlen($dt) > self::LEN_HANG_DT) {
            $dt = mb_substr($dt, 0, self::LEN_HANG_DT);
        }

        return [$gplx, $dt];
    }

    private static function hangGplxTuHangDt(string $hangDt): string
    {
        $n = HangSatHachMatch::normalize($hangDt);

        return match (true) {
            in_array($n, ['B', 'B1'], true) => 'B1',
            in_array($n, ['B01', 'B11'], true) => 'B11',
            $n === '' => '',
            default => mb_substr(strtoupper(str_replace(['.', ' ', '-'], '', $hangDt)), 0, self::LEN_HANG_GPLX),
        };
    }

    private static function tenNguoiDangNhap(): string
    {
        $auth = auth()->user();
        if ($auth === null) {
            return 'WEB';
        }

        return trim((string) ($auth->Ten ?? $auth->name ?? $auth->email ?? 'WEB')) ?: 'WEB';
    }

    private static function catNguoi(string $ten): string
    {
        return mb_substr($ten, 0, self::LEN_NGUOI);
    }
}