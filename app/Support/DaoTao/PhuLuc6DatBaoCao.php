<?php

namespace App\Support\DaoTao;

use App\Models\DaoTao\DatDieuKienDat;
use App\Support\QldtOto\KtmChiTiet\DocSheet;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Ghép danh sách CCCD → số liệu DAT (tổng hợp học viên). */
final class PhuLuc6DatBaoCao
{
    /**
     * @param  list<array{stt: int, cccd: string, ho_ten: string}>  $danhSach
     * @return list<array{
     *   stt: int,
     *   cccd: string,
     *   ma_hoc_vien: string,
     *   ho_ten: string,
     *   ngay_sinh: ?string,
     *   hang: string,
     *   ma_khoa_hoc: string,
     *   tong_gio: ?float,
     *   tong_km: ?float,
     *   ghi_chu: string,
     *   loi: string,
     * }>
     */
    public static function dongDuLieu(
        array $danhSach,
        string $maKhoaHoc,
        ?string $tuNgay,
        ?string $denNgay
    ): array {
        $filters = DatDSPhienBoLoc::parseFilters(new Request([
            'ma_khoa_hoc' => $maKhoaHoc,
            'tu_ngay' => $tuNgay ?? '',
            'den_ngay' => $denNgay ?? '',
        ]));

        $dieuKienByHang = DatDieuKienDat::query()
            ->orderBy('ThuTu')
            ->orderBy('Hang')
            ->get()
            ->keyBy('Hang');

        $aggregated = DatHocVienTongHop::aggregatedHocVien($filters, $dieuKienByHang);

        /** @var array<string, object> $theoMaHv */
        $theoMaHv = [];
        foreach ($aggregated as $row) {
            $ma = trim((string) ($row->MaHocVien ?? ''));
            if ($ma === '') {
                continue;
            }
            if (! isset($theoMaHv[$ma])) {
                $theoMaHv[$ma] = $row;

                continue;
            }
            $existing = $theoMaHv[$ma];
            $existing->TongGioHoc = (float) ($existing->TongGioHoc ?? 0) + (float) ($row->TongGioHoc ?? 0);
            $existing->TongQuangDuongKm = (float) ($existing->TongQuangDuongKm ?? 0) + (float) ($row->TongQuangDuongKm ?? 0);
        }

        $cccids = array_map(static fn (array $d) => $d['cccd'], $danhSach);
        $resolve = PhuLuc6CccdMaHocVien::resolve($cccids, $maKhoaHoc);

        $out = [];
        foreach ($danhSach as $item) {
            $cccd = $item['cccd'];
            $pm = $resolve[$cccd] ?? [
                'ma_hoc_vien' => '',
                'ho_ten' => '',
                'ngay_sinh' => null,
                'hang' => '',
                'loi' => 'Không tra cứu được.',
            ];
            $maHv = $pm['ma_hoc_vien'];
            $dat = $maHv !== '' ? ($theoMaHv[$maHv] ?? null) : null;

            $loi = $pm['loi'];
            if ($loi === '' && $maHv === '') {
                $loi = 'Không có mã học viên.';
            } elseif ($loi === '' && $dat === null) {
                $loi = 'Không có phiên DAT tổng hợp (kiểm tra ngày / khóa).';
            }

            $hoTen = $pm['ho_ten'] !== '' ? $pm['ho_ten'] : ($item['ho_ten'] ?? '');
            if ($hoTen === '' && $dat !== null) {
                $hoTen = trim((string) ($dat->HoTenHocVien ?? ''));
            }

            $hang = HangSatHachMatch::chuanHoaHangDaoTao($pm['hang']);
            if ($hang === '' && $dat !== null) {
                $hang = HangSatHachMatch::chuanHoaHangDaoTao(
                    trim((string) ($dat->LoaiKhoaHoc ?? ''))
                );
            }

            $out[] = [
                'stt' => (int) $item['stt'],
                'cccd' => $cccd,
                'ma_hoc_vien' => $maHv,
                'ho_ten' => $hoTen,
                'ngay_sinh' => $pm['ngay_sinh'],
                'hang' => $hang,
                'ma_khoa_hoc' => $maKhoaHoc,
                'tong_gio' => $dat !== null ? (float) ($dat->TongGioHoc ?? 0) : null,
                'tong_km' => $dat !== null ? (float) ($dat->TongQuangDuongKm ?? 0) : null,
                'ghi_chu' => $loi === '' ? 'HT' : '',
                'loi' => $loi,
            ];
        }

        return $out;
    }

    /**
     * Danh sách HV DAT theo một hoặc nhiều khóa (không cần file CCCD).
     *
     * @param  list<string>  $maKhoaHocs
     * @return list<array{
     *   stt: int,
     *   cccd: string,
     *   ma_hoc_vien: string,
     *   ho_ten: string,
     *   ngay_sinh: ?string,
     *   hang: string,
     *   ma_khoa_hoc: string,
     *   tong_gio: ?float,
     *   tong_km: ?float,
     *   ghi_chu: string,
     *   loi: string,
     * }>
     */
    public static function dongTuNhieuKhoa(array $maKhoaHocs, ?string $tuNgay, ?string $denNgay): array
    {
        $maKhoaHocs = array_values(array_unique(array_filter(array_map(
            static fn ($m) => trim((string) $m),
            $maKhoaHocs
        ))));
        if ($maKhoaHocs === []) {
            return [];
        }

        $dieuKienByHang = DatDieuKienDat::query()
            ->orderBy('ThuTu')
            ->orderBy('Hang')
            ->get()
            ->keyBy('Hang');

        $out = [];
        $stt = 0;
        foreach ($maKhoaHocs as $maKhoa) {
            $filters = DatDSPhienBoLoc::parseFilters(new Request([
                'ma_khoa_hoc' => $maKhoa,
                'tu_ngay' => $tuNgay ?? '',
                'den_ngay' => $denNgay ?? '',
            ]));
            $aggregated = DatHocVienTongHop::aggregatedHocVien($filters, $dieuKienByHang);
            $maList = [];
            /** @var array<string, object> $theoMa */
            $theoMa = [];
            foreach ($aggregated as $row) {
                $ma = trim((string) ($row->MaHocVien ?? ''));
                if ($ma === '') {
                    continue;
                }
                if (! isset($theoMa[$ma])) {
                    $theoMa[$ma] = $row;
                    $maList[] = $ma;
                } else {
                    $theoMa[$ma]->TongGioHoc = (float) ($theoMa[$ma]->TongGioHoc ?? 0) + (float) ($row->TongGioHoc ?? 0);
                    $theoMa[$ma]->TongQuangDuongKm = (float) ($theoMa[$ma]->TongQuangDuongKm ?? 0) + (float) ($row->TongQuangDuongKm ?? 0);
                }
            }

            $pm = PhuLuc1DatBaoCaoHoTro::ngaySinhTheoMaHocVien($maList);
            $cccdMap = self::cccdTheoMaHocVien($maList);
            $ketLuanMap = self::ketLuanCsdTTheoMaHocVien($maList);

            uasort($theoMa, static function ($a, $b): int {
                $tenA = trim((string) ($a->HoTenHocVien ?? ''));
                $tenB = trim((string) ($b->HoTenHocVien ?? ''));
                return self::soSanhHoTen($tenA, $tenB);
            });

            foreach ($theoMa as $row) {
                $ma = (string) $row->MaHocVien;
                $stt++;
                $out[] = [
                    'stt' => $stt,
                    'cccd' => $cccdMap[$ma] ?? '',
                    'ma_hoc_vien' => $ma,
                    'ho_ten' => trim((string) ($row->HoTenHocVien ?? '')),
                    'ket_luan_csdT' => (int) ($ketLuanMap[$ma] ?? 0),
                    'ngay_sinh' => $pm[$ma] ?? null,
                    'hang' => HangSatHachMatch::chuanHoaHangDaoTao(
                        trim((string) ($row->LoaiKhoaHoc ?? ''))
                    ),
                    'ma_khoa_hoc' => $maKhoa,
                    'tong_gio' => (float) ($row->TongGioHoc ?? 0),
                    'tong_km' => (float) ($row->TongQuangDuongKm ?? 0),
                    'ghi_chu' => 'HT',
                    'loi' => '',
                ];
            }
        }

        return $out;
    }

    /**
     * @param  list<string>  $maHocViens
     * @return array<string, string>
     */
    public static function cccdTheoMaHocVien(array $maHocViens): array
    {
        if ($maHocViens === []) {
            return [];
        }
        $map = [];
        foreach (array_chunk($maHocViens, 400) as $chunk) {
            $rows = \App\Models\PMGPLX\NguoiLX::query()
                ->whereIn('MaDK', $chunk)
                ->get(['MaDK', 'SoCMT', 'SO_CMND_CU']);
            foreach ($rows as $row) {
                $cccd = DocSheet::normalizeCccd((string) ($row->SoCMT ?: $row->SO_CMND_CU ?? ''));
                if ($cccd !== '') {
                    $map[(string) $row->MaDK] = $cccd;
                }
            }
        }

        return $map;
    }

    private static function ketLuanCsdTTheoMaHocVien(array $maHocViens): array
    {
        if ($maHocViens === []) {
            return [];
        }

        $map = [];
        foreach (array_chunk($maHocViens, 400) as $chunk) {
            $rows = \App\Models\PMGPLX\NguoiLX::query()
                ->from('NguoiLX as n')
                ->join('NguoiLX_HoSo as h', 'h.MaDK', '=', 'n.MaDK')
                ->whereIn('n.MaDK', $chunk)
                ->get(['n.MaDK', 'h.KetLuanCSDT']);
            foreach ($rows as $row) {
                $map[(string) $row->MaDK] = (int) ($row->KetLuanCSDT ?? 0);
            }
        }

        return $map;
    }

    private static function soSanhHoTen(string $tenA, string $tenB): int
    {
        $boDau = static function (string $ten): string {
            $ten = mb_strtolower(trim($ten), 'UTF-8');
            $chuyen = [
                'à'=>'a','á'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a',
                'đ'=>'d','è'=>'e','é'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e',
                'ì'=>'i','í'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i','ò'=>'o','ó'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o',
                'ù'=>'u','ú'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u','ỳ'=>'y','ý'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y',
            ];
            return strtr($ten, $chuyen);
        };
        $tach = static function (string $ten) use ($boDau): array {
            $parts = preg_split('/\s+/u', trim($boDau($ten))) ?: [];
            $given = array_pop($parts) ?: '';
            return [$given, implode(' ', $parts)];
        };
        [$givenA, $fullA] = $tach($tenA);
        [$givenB, $fullB] = $tach($tenB);
        $cmp = strcmp($givenA, $givenB);

        return $cmp !== 0 ? $cmp : strcmp($fullA, $fullB);
    }

    public static function chuoiGio(?float $gio): string
    {
        if ($gio === null) {
            return '';
        }

        return DatHocVienTongHop::formatNumber($gio, 4).' giờ';
    }

    public static function chuoiKm(?float $km): string
    {
        if ($km === null) {
            return '';
        }

        return DatHocVienTongHop::formatNumber($km, 2).' km';
    }

    public static function excelNgaySinh(?string $ymd): mixed
    {
        if ($ymd === null || $ymd === '') {
            return null;
        }

        try {
            return Carbon::parse($ymd);
        } catch (\Throwable) {
            return null;
        }
    }
}