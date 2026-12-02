<?php

namespace App\Support\PMGPLX;

use App\Models\PMGPLX\GiaoVien;
use App\Models\PMGPLX\KhoaHocGiaoVien;
use App\Models\PMGPLX\KhoaHocXeTap;
use App\Models\PMGPLX\XeTap;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Gán GV / xe vào khóa: dòng Is=1, không ngày (1 GV hoặc 1 biển số = 1 dòng).
 */
final class GanGiaoVienXeKhoa
{
    /**
     * @return array{
     *     giao_vien: list<array{ma_gv: string, ten_gv: string, loai_gv: string, tu_lich: bool, da_gan: bool, so_buoi: int}>,
     *     xe: list<array{bien_so: string, tu_lich: bool, da_gan: bool, so_buoi: int}>
     * }
     */
    public static function danhSachChoKhoa(string $maKh): array
    {
        $maKh = trim($maKh);
        if ($maKh === '') {
            return ['giao_vien' => [], 'xe' => []];
        }

        $gvLich = KhoaHocGiaoVien::query()
            ->where('MaKH', $maKh)
            ->where('IsKhoaHocGiaoVien', 0)
            ->whereNotNull('NgayBD')
            ->whereNotNull('MaGV')
            ->where('MaGV', '!=', '')
            ->get(['MaGV', 'TenGV', 'LoaiGV']);

        $gvGan = KhoaHocGiaoVien::query()
            ->where('MaKH', $maKh)
            ->where('IsKhoaHocGiaoVien', 1)
            ->whereNull('NgayBD')
            ->whereNotNull('MaGV')
            ->where('MaGV', '!=', '')
            ->get(['MaGV', 'TenGV', 'LoaiGV']);

        $gvMap = [];
        foreach ($gvLich as $row) {
            $ma = trim((string) $row->MaGV);
            if ($ma === '') {
                continue;
            }
            if (! isset($gvMap[$ma])) {
                $gvMap[$ma] = [
                    'ma_gv' => $ma,
                    'ten_gv' => trim((string) ($row->TenGV ?? '')),
                    'loai_gv' => trim((string) ($row->LoaiGV ?? '')) ?: 'TH',
                    'tu_lich' => true,
                    'da_gan' => false,
                    'so_buoi' => 0,
                ];
            }
            $gvMap[$ma]['tu_lich'] = true;
            $gvMap[$ma]['so_buoi']++;
            if ($gvMap[$ma]['ten_gv'] === '' && trim((string) ($row->TenGV ?? '')) !== '') {
                $gvMap[$ma]['ten_gv'] = trim((string) $row->TenGV);
            }
        }
        foreach ($gvGan as $row) {
            $ma = trim((string) $row->MaGV);
            if ($ma === '') {
                continue;
            }
            if (! isset($gvMap[$ma])) {
                $gvMap[$ma] = [
                    'ma_gv' => $ma,
                    'ten_gv' => trim((string) ($row->TenGV ?? '')),
                    'loai_gv' => trim((string) ($row->LoaiGV ?? '')),
                    'tu_lich' => false,
                    'da_gan' => true,
                    'so_buoi' => 0,
                ];
            } else {
                $gvMap[$ma]['da_gan'] = true;
                if ($gvMap[$ma]['loai_gv'] === '' && trim((string) ($row->LoaiGV ?? '')) !== '') {
                    $gvMap[$ma]['loai_gv'] = trim((string) $row->LoaiGV);
                }
            }
        }

        // Bổ sung toàn bộ GV đang hoạt động (để gán thêm, vd. LT).
        $allGv = GiaoVien::query()
            ->where('TrangThai', 1)
            ->orderBy('TenGV')
            ->get(['MaGV', 'HoTenDem', 'TenGV']);
        foreach ($allGv as $gv) {
            $ma = trim((string) $gv->MaGV);
            if ($ma === '' || isset($gvMap[$ma])) {
                continue;
            }
            $gvMap[$ma] = [
                'ma_gv' => $ma,
                'ten_gv' => trim(($gv->HoTenDem ?? '').' '.($gv->TenGV ?? '')),
                'loai_gv' => '',
                'tu_lich' => false,
                'da_gan' => false,
                'so_buoi' => 0,
            ];
        }

        $giaoVien = array_values($gvMap);
        usort($giaoVien, static function (array $a, array $b): int {
            $pa = ($a['tu_lich'] || $a['da_gan']) ? 0 : 1;
            $pb = ($b['tu_lich'] || $b['da_gan']) ? 0 : 1;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp($a['ten_gv'], $b['ten_gv']) ?: strcmp($a['ma_gv'], $b['ma_gv']);
        });

        $xeLich = KhoaHocXeTap::query()
            ->where('MaKH', $maKh)
            ->where('IsKhoaHocXeTap', 0)
            ->whereNotNull('NgayBD')
            ->whereNotNull('BienSoXe')
            ->where('BienSoXe', '!=', '')
            ->get(['BienSoXe']);

        $xeGan = KhoaHocXeTap::query()
            ->where('MaKH', $maKh)
            ->where('IsKhoaHocXeTap', 1)
            ->whereNull('NgayBD')
            ->whereNotNull('BienSoXe')
            ->where('BienSoXe', '!=', '')
            ->get(['BienSoXe']);

        $xeMap = [];
        foreach ($xeLich as $row) {
            $bs = LichExcelBienSo::normalize((string) $row->BienSoXe);
            if ($bs === '') {
                continue;
            }
            if (! isset($xeMap[$bs])) {
                $xeMap[$bs] = [
                    'bien_so' => $bs,
                    'tu_lich' => true,
                    'da_gan' => false,
                    'so_buoi' => 0,
                ];
            }
            $xeMap[$bs]['tu_lich'] = true;
            $xeMap[$bs]['so_buoi']++;
        }
        foreach ($xeGan as $row) {
            $bs = LichExcelBienSo::normalize((string) $row->BienSoXe);
            if ($bs === '') {
                continue;
            }
            if (! isset($xeMap[$bs])) {
                $xeMap[$bs] = [
                    'bien_so' => $bs,
                    'tu_lich' => false,
                    'da_gan' => true,
                    'so_buoi' => 0,
                ];
            } else {
                $xeMap[$bs]['da_gan'] = true;
            }
        }

        $allXe = XeTap::query()
            ->where('TrangThai', 1)
            ->orderBy('BienSoXe')
            ->pluck('BienSoXe');
        foreach ($allXe as $raw) {
            $bs = LichExcelBienSo::normalize((string) $raw);
            if ($bs === '' || isset($xeMap[$bs])) {
                continue;
            }
            $xeMap[$bs] = [
                'bien_so' => $bs,
                'tu_lich' => false,
                'da_gan' => false,
                'so_buoi' => 0,
            ];
        }

        $xe = array_values($xeMap);
        usort($xe, static function (array $a, array $b): int {
            $pa = ($a['tu_lich'] || $a['da_gan']) ? 0 : 1;
            $pb = ($b['tu_lich'] || $b['da_gan']) ? 0 : 1;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp($a['bien_so'], $b['bien_so']);
        });

        return ['giao_vien' => $giaoVien, 'xe' => $xe];
    }

    /**
     * Đồng bộ dòng gán Is=1 theo danh sách chọn (thêm thiếu, xóa gán thừa).
     *
     * @param  list<string>  $maGvChon
     * @param  array<string, string>  $loaiGvTheoMa  ma_gv => LoaiGV
     * @param  array<string, string>  $tenGvTheoMa   ma_gv => TenGV
     * @param  list<string>  $bienSoChon
     * @return array{gv_them: int, gv_xoa: int, xe_them: int, xe_xoa: int}
     */
    public static function dongBo(
        string $maKh,
        array $maGvChon,
        array $loaiGvTheoMa,
        array $tenGvTheoMa,
        array $bienSoChon,
    ): array {
        $maKh = trim($maKh);
        $now = Carbon::now();

        // Giữ MaGV dạng string (tránh PHP ép "44007026" → int khi dùng làm key / binding SQL).
        $maGvChon = array_values(array_unique(array_filter(array_map(
            static fn ($v) => trim((string) $v),
            $maGvChon
        ))));
        $bienSoChon = array_values(array_unique(array_filter(array_map(
            static fn ($v) => LichExcelBienSo::normalize((string) $v),
            $bienSoChon
        ))));
        $loaiGvTheoMa = array_combine(
            array_map('strval', array_keys($loaiGvTheoMa)),
            array_values($loaiGvTheoMa)
        ) ?: [];
        $tenGvTheoMa = array_combine(
            array_map('strval', array_keys($tenGvTheoMa)),
            array_values($tenGvTheoMa)
        ) ?: [];

        return DB::connection((new KhoaHocGiaoVien)->getConnectionName())->transaction(function () use (
            $maKh,
            $maGvChon,
            $loaiGvTheoMa,
            $tenGvTheoMa,
            $bienSoChon,
            $now
        ): array {
            $gvThem = 0;
            $gvXoa = 0;
            $xeThem = 0;
            $xeXoa = 0;

            $ganGvHienTai = KhoaHocGiaoVien::query()
                ->where('MaKH', (string) $maKh)
                ->where('IsKhoaHocGiaoVien', 1)
                ->whereNull('NgayBD')
                ->get();

            $ganGvMa = [];
            foreach ($ganGvHienTai as $row) {
                $ma = trim((string) $row->MaGV);
                if ($ma === '') {
                    continue;
                }
                $ganGvMa[$ma] = $row;
            }

            foreach ($maGvChon as $maGv) {
                $maGv = (string) $maGv;
                if (isset($ganGvMa[$maGv])) {
                    continue;
                }
                $ten = trim((string) ($tenGvTheoMa[$maGv] ?? ''));
                if ($ten === '') {
                    $gv = GiaoVien::query()->find($maGv);
                    $ten = $gv ? trim(($gv->HoTenDem ?? '').' '.($gv->TenGV ?? '')) : '';
                }
                $loai = trim((string) ($loaiGvTheoMa[$maGv] ?? ''));
                if ($loai === '') {
                    $loai = 'TH';
                }

                KhoaHocGiaoVien::create([
                    'MaKH' => (string) $maKh,
                    'MaGV' => $maGv,
                    'TenGV' => $ten,
                    'LoaiGV' => $loai,
                    'GhiChu' => '',
                    'TrangThai' => 1,
                    'NgayTao' => $now,
                    'NgaySua' => $now,
                    'NgayBD' => null,
                    'NgayKT' => null,
                    'IsKhoaHocGiaoVien' => 1,
                    'MaMonHoc' => null,
                    'TenMonHoc' => null,
                ]);
                $gvThem++;
            }

            foreach ($ganGvMa as $maGv => $row) {
                $maGv = (string) $maGv;
                if (in_array($maGv, $maGvChon, true)) {
                    continue;
                }
                $row->delete();
                $gvXoa++;
            }

            $ganXeHienTai = KhoaHocXeTap::query()
                ->where('MaKH', $maKh)
                ->where('IsKhoaHocXeTap', 1)
                ->whereNull('NgayBD')
                ->get();

            $ganXeBs = [];
            foreach ($ganXeHienTai as $row) {
                $bs = LichExcelBienSo::normalize((string) $row->BienSoXe);
                if ($bs === '') {
                    continue;
                }
                $ganXeBs[$bs] = $row;
            }

            foreach ($bienSoChon as $bs) {
                if (isset($ganXeBs[$bs])) {
                    continue;
                }
                KhoaHocXeTap::create([
                    'MaKH' => $maKh,
                    'BienSoXe' => $bs,
                    'MaGV' => null,
                    'TenGV' => null,
                    'DiaDiem' => '',
                    'GhiChu' => '',
                    'TrangThai' => 1,
                    'NgayBD' => null,
                    'NgayKT' => null,
                    'NgayTao' => $now,
                    'NgaySua' => $now,
                    'IsKhoaHocXeTap' => 1,
                ]);
                $xeThem++;
            }

            foreach ($ganXeBs as $bs => $row) {
                if (in_array($bs, $bienSoChon, true)) {
                    continue;
                }
                $row->delete();
                $xeXoa++;
            }

            return [
                'gv_them' => $gvThem,
                'gv_xoa' => $gvXoa,
                'xe_them' => $xeThem,
                'xe_xoa' => $xeXoa,
            ];
        });
    }
}
