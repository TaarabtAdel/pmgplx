<?php

namespace App\Support\DaoTao;

/**
 * Đối chiếu hạng file sát hạch với PMGPLX (HangGPLX ↔ HangDaoTao):
 *
 * | HangGPLX | HangDaoTao |
 * | B1       | B          |
 * | B11      | B.01       |
 *
 * File sát hạch thường ghi B (sàn) hoặc B01 (tự động).
 */
class HangSatHachMatch
{
    /** @var list<list<string>> */
    private const ALIAS_GROUPS = [
        ['B', 'B1'],
        ['B01', 'B11'],
    ];

    /**
     * Chuẩn hoá hạng: bỏ dấu chấm, khoảng trắng, gạch; in hoa.
     */
    public static function normalize(?string $hang): string
    {
        $v = mb_strtoupper(trim((string) $hang));
        $v = str_replace(['.', ' ', '-', '_'], '', $v);

        return $v;
    }

    /**
     * @return list<string>
     */
    public static function equivalenceKeys(?string $hang): array
    {
        $n = self::normalize($hang);
        if ($n === '') {
            return [];
        }

        $keys = [$n];
        foreach (self::ALIAS_GROUPS as $group) {
            if (in_array($n, $group, true)) {
                $keys = array_merge($keys, $group);
            }
        }

        return array_values(array_unique($keys));
    }

    public static function matches(?string $fileHang, ?string $hangGplx, ?string $hangDaoTao): bool
    {
        $fileKeys = self::equivalenceKeys($fileHang);
        if ($fileKeys === []) {
            return false;
        }

        $dbKeys = array_merge(
            self::equivalenceKeys($hangGplx),
            self::equivalenceKeys($hangDaoTao)
        );

        return count(array_intersect($fileKeys, $dbKeys)) > 0;
    }

    /** Nhãn gợi ý trên màn xem trước (file sát hạch ↔ HangGPLX). */
    public static function labelForFileHang(?string $fileHang): string
    {
        $n = self::normalize($fileHang);
        if (in_array($n, ['B', 'B1'], true)) {
            return 'B ↔ HangGPLX B1 (Hang ĐT B)';
        }
        if (in_array($n, ['B01', 'B11'], true)) {
            return 'B01 ↔ HangGPLX B11 (Hang ĐT B.01)';
        }

        return trim((string) $fileHang);
    }

    /**
     * Hạng đào tạo khi in/xuất báo cáo (B, B.01, C1…).
     * Ưu tiên HangDT / HangDaoTao / LoaiKhoaHoc; không in HangGPLX (B1/B11).
     */
    public static function hangDaoTaoInAn(
        ?string $hangDt = null,
        ?string $hangGplx = null,
        ?string $loaiHoacKhac = null
    ): string {
        foreach ([$hangDt, $loaiHoacKhac] as $cand) {
            $t = trim((string) $cand);
            if ($t !== '') {
                return self::chuanHoaHangDaoTao($t);
            }
        }

        return self::tuHangGplxSangDaoTao($hangGplx);
    }

    /** Chuẩn hoá nhãn hạng đào tạo: B01/B11 → B.01, B1 → B. */
    public static function chuanHoaHangDaoTao(?string $hang): string
    {
        $raw = trim((string) $hang);
        if ($raw === '') {
            return '';
        }
        $n = self::normalize($raw);
        if (in_array($n, ['B', 'B1'], true)) {
            return 'B';
        }
        if (in_array($n, ['B01', 'B11'], true)) {
            return 'B.01';
        }

        return $raw;
    }

    public static function tuHangGplxSangDaoTao(?string $hangGplx): string
    {
        return self::chuanHoaHangDaoTao($hangGplx);
    }

    /** Lấy hạng in từ model KhoaHoc (HangDT ưu tiên). */
    public static function tuKhoaHoc(?object $khoa, ?string $fallbackLoai = null): string
    {
        if ($khoa === null) {
            return self::hangDaoTaoInAn(null, null, $fallbackLoai);
        }

        return self::hangDaoTaoInAn(
            isset($khoa->HangDT) ? (string) $khoa->HangDT : null,
            isset($khoa->HangGPLX) ? (string) $khoa->HangGPLX : null,
            $fallbackLoai
        );
    }
}
