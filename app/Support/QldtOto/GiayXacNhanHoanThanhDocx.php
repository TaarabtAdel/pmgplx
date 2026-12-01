<?php

namespace App\Support\QldtOto;

use App\Support\DaoTao\HangSatHachMatch;
use App\Support\Docx\DocMauBuilder;
use Carbon\Carbon;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * Giấy xác nhận hoàn thành khóa đào tạo lái xe (một học viên / một trang).
 * Mẫu: giay-xac-nhan-hoan-thanh.goc.docx → .docx (biến ${SO_GIAY}, ${HO_TEN}, …).
 */
final class GiayXacNhanHoanThanhDocx
{
    public const GOC = 'templates/oto/giay-xac-nhan-hoan-thanh.goc.docx';

    public const DOCX = 'templates/oto/giay-xac-nhan-hoan-thanh.docx';

    public const GIAM_DOC_MAC_DINH = 'Nguyễn Thị Vinh';

    public static function buildTemplate(): string
    {
        return DocMauBuilder::tuDoc(resource_path(self::GOC), resource_path(self::DOCX), [
            '44007-20260730-000001-B' => '${SO_GIAY}',
            'PHẠM THI ÁI' => '${HO_TEN}',
            '03/09/1994' => '${NGAY_SINH}',
            '045194004545' => '${SO_CCCD}',
            'B (Học chuyển số tự động)' => '${HANG_NHAN}',
            '62 ngày, từ ngày 02/08/2026 đến ngày 03/10/2026' => '${SO_NGAY} ngày, từ ngày ${TU_NGAY} đến ngày ${DEN_NGAY}',
            '07 tháng 10 năm 2026' => '${NGAY_KY}',
            'Nguyễn Thị Vinh' => '${GIAM_DOC}',
        ], function (\DOMXPath $xpath): void {
            DocMauBuilder::boDoanTrongCuoi($xpath);
        });
    }

    /**
     * Nhãn hạng trên giấy XN (khớp mẫu: «B (Học chuyển số tự động)»).
     */
    public static function nhanHangGiay(?string $hangDtOrGplx): string
    {
        $h = HangSatHachMatch::chuanHoaHangDaoTao($hangDtOrGplx);

        return match ($h) {
            'B.01' => 'B (Học chuyển số tự động)',
            'B' => 'B (Học chuyển số cơ khí)',
            'C1' => 'C1',
            default => $h !== '' ? $h : '—',
        };
    }

    /**
     * @param  array{
     *     so_giay: string,
     *     ho_ten: string,
     *     ngay_sinh: string,
     *     so_cccd: string,
     *     hang_nhan: string,
     *     so_ngay: int|string,
     *     tu_ngay: string,
     *     den_ngay: string,
     *     ngay_ky: string,
     *     giam_doc?: string,
     * }  $data
     */
    public static function generate(array $data, string $outputPath): string
    {
        $template = resource_path(self::DOCX);
        if (! is_file($template)) {
            throw new \RuntimeException('Chưa có mẫu docx. Chạy: php artisan qldtoto:build-giay-xac-nhan-hoan-thanh-template');
        }

        @mkdir(dirname($outputPath), 0755, true);

        $ngayKy = Carbon::parse($data['ngay_ky']);
        $processor = new TemplateProcessor($template);
        $values = [
            'SO_GIAY' => trim((string) $data['so_giay']),
            'HO_TEN' => mb_strtoupper(trim((string) $data['ho_ten'])),
            'NGAY_SINH' => trim((string) $data['ngay_sinh']),
            'SO_CCCD' => trim((string) $data['so_cccd']),
            'HANG_NHAN' => trim((string) $data['hang_nhan']),
            'SO_NGAY' => (string) (int) $data['so_ngay'],
            'TU_NGAY' => trim((string) $data['tu_ngay']),
            'DEN_NGAY' => trim((string) $data['den_ngay']),
            'NGAY_KY' => BaoCaoDangKyKhoaHoc::dongNgayThangNam($ngayKy),
            'GIAM_DOC' => trim((string) ($data['giam_doc'] ?? self::GIAM_DOC_MAC_DINH)) ?: self::GIAM_DOC_MAC_DINH,
        ];
        foreach ($values as $key => $value) {
            $processor->setValue($key, self::esc($value));
        }
        $processor->saveAs($outputPath);

        if (! is_file($outputPath)) {
            throw new \RuntimeException('Không ghi được giấy xác nhận hoàn thành.');
        }

        return $outputPath;
    }

    public static function soNgayHoc(string $tuNgay, string $denNgay): int
    {
        $tu = Carbon::parse($tuNgay)->startOfDay();
        $den = Carbon::parse($denNgay)->startOfDay();

        return max(0, (int) $tu->diffInDays($den));
    }

    public static function tenFile(string $maDk): string
    {
        $safe = preg_replace('/[^\p{L}\p{N}\-_]+/u', '_', $maDk) ?: 'hv';

        return 'giay-xac-nhan-ht-'.$safe.'.docx';
    }

    private static function esc(string $v): string
    {
        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
