<?php

namespace App\Support\PMGPLX;

use App\Models\PMGPLX\GiaoVien;
use App\Models\PMGPLX\GiaoVienXe;
use App\Models\PMGPLX\XeTap;
use Illuminate\Support\Facades\DB;

/** Đọc/ghi xe gắn giáo viên qua bảng phụ GiaoVien_Xe (không dùng GhiChu). */
final class GiaoVienXeGan
{
    /** Biển số mặc định của một GV (IsMacDinh, không thì biển đầu tiên). */
    public static function bienSoMacDinh(?string $maGv): string
    {
        $maGv = trim((string) $maGv);
        if ($maGv === '') {
            return '';
        }

        $map = self::mapTheoMaGv([$maGv]);

        return $map[$maGv] ?? '';
    }

    /**
     * @param  list<string>|null  $maGvs  null = toàn bộ
     * @return array<string, string> MaGV => BienSoXe (ưu tiên IsMacDinh)
     */
    public static function mapTheoMaGv(?array $maGvs = null): array
    {
        $q = GiaoVienXe::query()
            ->orderByDesc('IsMacDinh')
            ->orderBy('BienSoXe');

        if ($maGvs !== null) {
            $maGvs = array_values(array_unique(array_filter(array_map(
                static fn ($m) => trim((string) $m),
                $maGvs
            ))));
            if ($maGvs === []) {
                return [];
            }
            $q->whereIn('MaGV', $maGvs);
        }

        $out = [];
        foreach ($q->get(['MaGV', 'BienSoXe', 'IsMacDinh']) as $row) {
            $ma = (string) $row->MaGV;
            if (! isset($out[$ma])) {
                $out[$ma] = trim((string) $row->BienSoXe);
            }
        }

        return $out;
    }

    /**
     * Gắn một biển (hoặc bỏ gắn) — hiện UI 1 xe/GV: xoá hết rồi ghi lại.
     */
    public static function gan(string $maGv, ?string $bienSo): void
    {
        $maGv = trim($maGv);
        if ($maGv === '') {
            throw new \InvalidArgumentException('Thiếu mã giáo viên.');
        }
        if (! GiaoVien::query()->where('MaGV', $maGv)->exists()) {
            throw new \InvalidArgumentException('Không tìm thấy giáo viên.');
        }

        $bienSo = trim((string) $bienSo);
        if ($bienSo !== '' && ! XeTap::query()->where('BienSoXe', $bienSo)->exists()) {
            throw new \InvalidArgumentException('Biển số xe không hợp lệ.');
        }

        DB::connection('sqlsrv_manhlinh')->transaction(function () use ($maGv, $bienSo): void {
            GiaoVienXe::query()->where('MaGV', $maGv)->delete();
            if ($bienSo === '') {
                return;
            }
            GiaoVienXe::query()->create([
                'MaGV' => $maGv,
                'BienSoXe' => $bienSo,
                'IsMacDinh' => true,
                'NgayTao' => now(),
                'NgaySua' => now(),
            ]);
        });
    }
}
