<?php

namespace App\Support\QldtOto;

use App\Models\PMGPLX\KhoaHoc;
use App\Support\Docx\DocMauBuilder;
use App\Support\Docx\DocxTextReplacer;
use Carbon\Carbon;
use PhpOffice\PhpWord\TemplateProcessor;

/** Quyết định tổ chức kiểm tra kết thúc môn học lý thuyết, thực hành. */
final class QuyetDinhToChucKiemTraKetThucMonDocx
{
    public const GOC = 'templates/oto/quyet-dinh-to-chuc-kiem-tra-ket-thuc-mon.goc.docx';

    public const DOCX = 'templates/oto/quyet-dinh-to-chuc-kiem-tra-ket-thuc-mon.docx';

    public const DIA_DIEM_MAC_DINH = 'Trung tâm sát hạch lái xe thuộc công ty TNHH xây dựng Mạnh Linh, Km 6+800, Đường Điện Biên Phủ, Phường Đông Hà, tỉnh Quảng Trị';

    public const GHI_THI_LAI_MAC_DINH = ' và các học viên vắng thi lại các khóa trước đủ điều kiện dự kiểm tra (có danh sách kèm theo)';

    public const TIEU_DE_THI_LAI_MAC_DINH = ' và các học viên vắng, thi lại các khóa trước';

    public const GIAM_DOC_MAC_DINH = 'Nguyễn Thị Vinh';

    private const KY_KIEM_TRA_MAU = "được tiến hành lúc 07h15' ngày 04/12/2026 và kiểm tra lại cho các học viên không đạt vào lúc 07h15' ngày 05/12/2026 tại Trung tâm sát hạch lái xe thuộc công ty TNHH xây dựng Mạnh Linh, Km 6+800, Đường Điện Biên Phủ, Phường Đông Hà, tỉnh Quảng Trị.";

    public static function buildTemplate(): string
    {
        return DocMauBuilder::tuDoc(resource_path(self::GOC), resource_path(self::DOCX), [
            '910/QĐ-TTML' => '${SO_QD}',
            'Ngày 02 tháng 12 năm 2026' => 'Ngày ${NGAY_DONG}',
            'hạng B Khóa 57, B.01 Khóa 41 và các học viên vắng, thi lại các khóa trước' => '${MO_TA_TIEU_DE}',
            '59 học viên hạng B Khóa 57, 12 học viên hạng B.01 Khóa 41 và các học viên vắng thi lại các khóa trước đủ điều kiện dự kiểm tra (có danh sách kèm theo)' => '${MO_TA_DIEU_1}${GHI_THI_LAI}',
            self::KY_KIEM_TRA_MAU => '${KY_KIEM_TRA}',
            'Nguyễn Thị Vinh' => '${GIAM_DOC}',
        ], function (\DOMXPath $xpath): void {
            DocMauBuilder::boBangRongCuoi($xpath);
            DocMauBuilder::boDoanTrongCuoi($xpath);
            self::canGiuaDongNgay($xpath);
        });
    }

    private static function canGiuaDongNgay(\DOMXPath $xpath): void
    {
        $p = $xpath->query('//w:p[contains(., "Quảng Trị") and contains(., "Ngày")]')->item(0);
        if (! $p instanceof \DOMElement) {
            return;
        }
        foreach ($xpath->query('.//w:t', $p) ?: [] as $t) {
            if (trim($t->textContent) === '') {
                $t->textContent = '';
            } else {
                $t->textContent = ltrim($t->textContent);
                break;
            }
        }
        $pPr = $xpath->query('w:pPr', $p)->item(0);
        if (! $pPr instanceof \DOMElement) {
            $pPr = $p->ownerDocument->createElementNS(DocxTextReplacer::W_NS, 'w:pPr');
            $p->insertBefore($pPr, $p->firstChild);
        }
        foreach ($xpath->query('w:jc|w:ind', $pPr) ?: [] as $old) {
            $pPr->removeChild($old);
        }
        $jc = $p->ownerDocument->createElementNS(DocxTextReplacer::W_NS, 'w:jc');
        $jc->setAttributeNS(DocxTextReplacer::W_NS, 'w:val', 'center');
        $rPr = $xpath->query('w:rPr', $pPr)->item(0);
        $pPr->insertBefore($jc, $rPr);
    }

    public static function kyKiemTra(string $gio1, string $ngay1, bool $coLan2, string $gio2, string $ngay2, string $diaDiem): string
    {
        $d1 = Carbon::parse($ngay1)->format('d/m/Y');
        $lan1 = 'lúc '.trim($gio1).' ngày '.$d1;
        $lan2 = '';
        if ($coLan2) {
            $d2 = Carbon::parse($ngay2)->format('d/m/Y');
            $lan2 = ' và kiểm tra lại cho các học viên không đạt vào lúc '.trim($gio2).' ngày '.$d2;
        }

        return 'được tiến hành '.$lan1.$lan2.' tại '.trim($diaDiem).'.';
    }

    /**
     * V/v: «hạng B Khóa 57, B.01 Khóa 41 và các học viên vắng, thi lại các khóa trước».
     *
     * @param  list<KhoaHoc>  $khoas
     */
    public static function moTaTieuDe(array $khoas, string $hangGop = '', string $ghiThiLai = ''): string
    {
        $hang = self::moTaHangKhoa($khoas, $hangGop);
        $base = $hang === '' ? '' : (preg_match('/^hạng\b/iu', $hang) ? $hang : 'hạng '.$hang);
        if (trim($ghiThiLai) !== '') {
            return $base.self::TIEU_DE_THI_LAI_MAC_DINH;
        }

        return $base;
    }

    /**
     * Điều 1: «59 học viên hạng B Khóa 57, 12 học viên hạng B.01 Khóa 41».
     *
     * @param  list<KhoaHoc>  $khoas
     * @param  array<string, int>|null  $soHvTheoMa  MaKH → số HV (nếu có từ danh sách chọn)
     */
    public static function moTaDieu1(array $khoas, ?int $soHvDon = null, ?array $soHvTheoMa = null, string $hangGop = ''): string
    {
        $parts = [];
        foreach ($khoas as $khoa) {
            if (! $khoa instanceof KhoaHoc) {
                continue;
            }
            $ma = (string) $khoa->MaKH;
            $hang = BaoCaoDangKyKhoaHoc::nhanHangTuKhoa($khoa);
            $so = BaoCaoDangKyKhoaHoc::soKhoaTuTen($khoa->TenKH) ?? '';
            if ($soHvTheoMa !== null && array_key_exists($ma, $soHvTheoMa)) {
                $n = max(0, (int) $soHvTheoMa[$ma]);
            } elseif (count($khoas) === 1 && $soHvDon !== null) {
                $n = max(0, $soHvDon);
            } else {
                $n = BaoCaoDangKyKhoaHoc::demHocVien($ma);
            }
            $parts[] = $n.' học viên hạng '.$hang.($so !== '' ? ' Khóa '.$so : '');
        }

        if ($parts !== []) {
            return implode(', ', $parts);
        }

        $hang = trim($hangGop);
        if ($hang === '') {
            return $soHvDon !== null ? ((string) $soHvDon).' học viên' : '';
        }
        if (preg_match('/^hạng\b/iu', $hang)) {
            return ($soHvDon !== null ? $soHvDon.' ' : '').'học viên '.$hang;
        }

        return ($soHvDon !== null ? $soHvDon.' ' : '').'học viên hạng '.$hang;
    }

    /**
     * @param  list<KhoaHoc>  $khoas
     */
    public static function moTaHangKhoa(array $khoas, string $hangGop = ''): string
    {
        $hangGop = trim($hangGop);
        if ($hangGop !== '') {
            return $hangGop;
        }

        $parts = [];
        foreach ($khoas as $khoa) {
            if (! $khoa instanceof KhoaHoc) {
                continue;
            }
            $hang = BaoCaoDangKyKhoaHoc::nhanHangTuKhoa($khoa);
            $so = BaoCaoDangKyKhoaHoc::soKhoaTuTen($khoa->TenKH) ?? '';
            $parts[] = $hang.($so !== '' ? ' Khóa '.$so : '');
        }

        return implode(', ', array_filter($parts, static fn (string $s): bool => trim($s) !== '' && $s !== '—'));
    }

    /**
     * @param  array{
     *     so_qd: string,
     *     ngay_quyet_dinh: string,
     *     so_hv: int|string,
     *     hang: string,
     *     khoa_so: string,
     *     ghi_thi_lai: string,
     *     mo_ta_tieu_de?: string,
     *     mo_ta_dieu_1?: string,
     *     gio_1: string,
     *     ngay_1: string,
     *     co_lan_2: bool,
     *     gio_2?: string,
     *     ngay_2?: string,
     *     dia_diem: string,
     *     giam_doc: string,
     * }  $data
     */
    public static function generate(array $data, string $outputPath): string
    {
        $template = resource_path(self::DOCX);
        if (! is_file($template)) {
            throw new \RuntimeException('Chưa có mẫu docx. Chạy: php artisan qldtoto:build-quyet-dinh-to-chuc-ktm-template');
        }

        @mkdir(dirname($outputPath), 0755, true);

        $ngay = Carbon::parse($data['ngay_quyet_dinh']);
        $moTaTieuDe = trim((string) ($data['mo_ta_tieu_de'] ?? ''));
        $moTaDieu1 = trim((string) ($data['mo_ta_dieu_1'] ?? ''));
        if ($moTaTieuDe === '') {
            $moTaTieuDe = self::moTaTieuDe([], (string) $data['hang'], (string) ($data['ghi_thi_lai'] ?? ''));
        }
        if ($moTaDieu1 === '') {
            $moTaDieu1 = self::moTaDieu1([], (int) $data['so_hv'], null, (string) $data['hang']);
        }

        $values = [
            'SO_QD' => $data['so_qd'].QuyetDinhDieuDongXeSupport::HAU_TO_SO_QD,
            'NGAY_DONG' => BaoCaoDangKyKhoaHoc::dongNgayThangNam($ngay),
            'MO_TA_TIEU_DE' => $moTaTieuDe,
            'MO_TA_DIEU_1' => $moTaDieu1,
            'GHI_THI_LAI' => $data['ghi_thi_lai'],
            'KY_KIEM_TRA' => self::kyKiemTra(
                $data['gio_1'],
                $data['ngay_1'],
                ! empty($data['co_lan_2']),
                (string) ($data['gio_2'] ?? ''),
                (string) ($data['ngay_2'] ?? ''),
                $data['dia_diem']
            ),
            'GIAM_DOC' => $data['giam_doc'],
        ];

        $processor = new TemplateProcessor($template);
        foreach ($values as $key => $value) {
            $processor->setValue($key, self::esc((string) $value));
        }
        $processor->saveAs($outputPath);

        if (! is_file($outputPath)) {
            throw new \RuntimeException('Không ghi được file quyết định.');
        }

        return $outputPath;
    }

    private static function esc(string $v): string
    {
        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
