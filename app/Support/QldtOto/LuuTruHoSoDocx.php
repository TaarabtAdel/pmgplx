<?php

namespace App\Support\QldtOto;

use App\Support\DaoTao\HangSatHachMatch;
use App\Support\Docx\DocxTextReplacer;
use Carbon\Carbon;

/**
 * Xuất quyết định lập / lưu trữ hồ sơ (mẫu B10 + B1 + B2 + B6).
 * Ba loại: quản lý đào tạo · KTM LT/TH · sổ sách đào tạo.
 */
final class LuuTruHoSoDocx
{
    public const LOAI_QLDT = 'quan-ly-dao-tao';

    public const LOAI_KTM = 'ktm';

    public const LOAI_SO_SACH = 'so-sach';

    /** @var array<string, array{label: string, goc: string, prefix: string, mau: array<string, string>}> */
    public const LOAI = [
        self::LOAI_QLDT => [
            'label' => 'Hồ sơ quản lý đào tạo',
            'goc' => 'templates/oto/luu-tru-ho-so-quan-ly-dao-tao.goc.docx',
            'prefix' => 'QL',
            'mau' => [
                'hang_khoa' => 'C1K06',
                'hang' => 'C1',
                'khoa_so' => '06',
                'so_dk' => 'QL26C1K06',
                'so_luu' => 'NL- QL26C1K06',
                'so_luu_alt' => 'NL – QL26C1K06',
                'so_hs_ngan' => 'QL26C1K06',
                'ngay_dk' => '31/08/2026',
                'ngay_nop' => '30/11/2026',
                'ngay_dk_dong' => '31 tháng 08 năm 2026',
                'ngay_nop_dong' => '30 tháng 11 năm 2026',
                'ngay_het' => '30/11/2029',
                'so_qd_lap' => '294',
                'so_qd_luu' => '393',
                'tap_so' => '01',
                'tong_so_chu' => '',
            ],
        ],
        self::LOAI_KTM => [
            'label' => 'Hồ sơ bài kiểm tra KTM lý thuyết, thực hành',
            'goc' => 'templates/oto/luu-tru-ho-so-ktm.goc.docx',
            'prefix' => 'KT',
            'mau' => [
                'hang_khoa' => 'C1K06',
                'hang' => 'C1',
                'khoa_so' => '06',
                'so_dk' => 'KT26C1K06',
                'so_luu' => 'NL- KT26C1K06',
                'so_luu_alt' => 'NL – KT26C1K06',
                'so_hs_ngan' => 'KTC1K06',
                'ngay_dk' => '30/11/2026',
                'ngay_nop' => '30/11/2026',
                'ngay_dk_dong' => '30 tháng 11năm 2026',
                'ngay_nop_dong' => '30 tháng 11 năm 2026',
                'ngay_het' => '30/11/2029',
                'so_qd_lap' => '394',
                'so_qd_luu' => '905',
                'tap_so' => '01',
                'tong_so_chu' => '48',
                'tu_den' => '1- 48',
            ],
        ],
        self::LOAI_SO_SACH => [
            'label' => 'Hồ sơ đào tạo — sổ sách (sổ tay, GV, KQ…)',
            'goc' => 'templates/oto/luu-tru-ho-so-so-sach.goc.docx',
            'prefix' => 'ĐT',
            'mau' => [
                'hang_khoa' => 'C1K06',
                'hang' => 'C1',
                'khoa_so' => '06',
                'so_dk' => 'ĐT26C1K06',
                'so_luu' => 'NL- ĐT26C1K06',
                'so_luu_alt' => 'NL – ĐT26C1K06',
                'so_hs_ngan' => 'ĐT26C1K06',
                'ngay_dk' => '30/11/2026',
                'ngay_nop' => '30/11/2026',
                'ngay_dk_dong' => '30 tháng 11 năm 2026',
                'ngay_nop_dong' => '30 tháng 11 năm 2026',
                'ngay_het' => '30/11/2029',
                'so_qd_lap' => '396',
                'so_qd_luu' => '397',
                'tap_so' => '03',
                'tong_so_chu' => '2',
            ],
        ],
    ];

    public const LANH_DAO_MAC_DINH = 'Trương Hoàng Linh';

    public const CHUC_VU_LD_MAC_DINH = 'Phó Giám đốc Trung tâm';

    public const GV_MAC_DINH = 'Hoàng Hải';

    public const CHUC_VU_GV_MAC_DINH = 'Nhân viên';

    public const PHONG_MAC_DINH = 'Phòng Đào tạo';

    /**
     * @return array{hang_code: string, khoa_pad: string, hang_khoa: string, so_dk: string, so_luu: string, so_hs_ngan: string}
     */
    public static function goiYTuHangKhoa(string $loai, string $hang, string $khoaSo, ?Carbon $ngayDk = null): array
    {
        $cfg = self::LOAI[$loai] ?? self::LOAI[self::LOAI_KTM];
        $hangCode = strtoupper(str_replace(['.', ' ', '-', '_'], '', HangSatHachMatch::chuanHoaHangDaoTao($hang)));
        if ($hangCode === '') {
            $hangCode = 'C1';
        }
        $so = preg_replace('/\D+/', '', $khoaSo) ?: '0';
        $khoaPad = str_pad($so, 2, '0', STR_PAD_LEFT);
        $hangKhoa = $hangCode.'K'.$khoaPad;
        $yy = ($ngayDk ?? now())->format('y');
        $soDk = $cfg['prefix'].$yy.$hangKhoa;

        return [
            'hang_code' => $hangCode,
            'khoa_pad' => $khoaPad,
            'hang_khoa' => $hangKhoa,
            'so_dk' => $soDk,
            'so_luu' => 'NL- '.$soDk,
            'so_hs_ngan' => $loai === self::LOAI_KTM ? 'KT'.$hangKhoa : $soDk,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function generate(string $loai, array $data, string $outputPath): string
    {
        $cfg = self::LOAI[$loai] ?? null;
        if ($cfg === null) {
            throw new \InvalidArgumentException('Loại hồ sơ không hợp lệ.');
        }
        $src = resource_path($cfg['goc']);
        if (! is_file($src)) {
            throw new \RuntimeException('Thiếu mẫu: '.$cfg['goc']);
        }

        @mkdir(dirname($outputPath), 0755, true);
        if (! copy($src, $outputPath)) {
            throw new \RuntimeException('Không copy được mẫu Word.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($outputPath) !== true) {
            throw new \RuntimeException('Không mở được file docx.');
        }
        $xml = (string) $zip->getFromName('word/document.xml');
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->loadXML($xml);
        $xpath = DocxTextReplacer::xpath($dom);

        $map = self::bangThayThe($loai, $data);
        // Thay chuỗi dài trước.
        uksort($map, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        foreach ($map as $from => $to) {
            if ($from === '' || $from === $to) {
                continue;
            }
            DocxTextReplacer::replace($xpath, $dom->documentElement, $from, $to);
        }

        $zip->deleteName('word/document.xml');
        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();

        return $outputPath;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private static function bangThayThe(string $loai, array $data): array
    {
        $mau = self::LOAI[$loai]['mau'];
        $hang = trim((string) ($data['hang'] ?? $mau['hang']));
        $khoaSo = trim((string) ($data['khoa_so'] ?? $mau['khoa_so']));
        $ngayDk = Carbon::parse((string) $data['ngay_dang_ky']);
        $ngayNop = Carbon::parse((string) $data['ngay_nop_luu']);
        $goiY = self::goiYTuHangKhoa($loai, $hang, $khoaSo, $ngayDk);

        $hangCode = $goiY['hang_code'];
        $khoaPad = $goiY['khoa_pad'];
        $hangKhoa = trim((string) ($data['hang_khoa'] ?? '')) ?: $goiY['hang_khoa'];
        $soDk = trim((string) ($data['so_dang_ky'] ?? '')) ?: $goiY['so_dk'];
        $soLuu = trim((string) ($data['so_luu_tru'] ?? '')) ?: $goiY['so_luu'];
        $soHsNgan = trim((string) ($data['so_ho_so'] ?? '')) ?: $goiY['so_hs_ngan'];
        $soQdLap = preg_replace('/\D+/', '', (string) ($data['so_qd_lap'] ?? '')) ?: $mau['so_qd_lap'];
        $soQdLuu = preg_replace('/\D+/', '', (string) ($data['so_qd_luu'] ?? '')) ?: $mau['so_qd_luu'];
        $tapSo = trim((string) ($data['tap_so'] ?? $mau['tap_so']));
        if ($tapSo !== '' && ! str_contains($tapSo, '0') && ctype_digit($tapSo) && strlen($tapSo) === 1) {
            $tapSo = '0'.$tapSo;
        }

        $gv = trim((string) ($data['giao_vien'] ?? self::GV_MAC_DINH));
        $nguoiDk = trim((string) ($data['nguoi_dang_ky'] ?? '')) ?: $gv;
        $nguoiNop = trim((string) ($data['nguoi_nop_luu'] ?? '')) ?: $gv;
        // Mẫu dùng chung «Hoàng Hải» — ưu tiên tên GV lập; nếu ĐK/nộp khác thì vẫn ghi GV (cùng chuỗi mẫu).
        $gvUpper = mb_strtoupper($gv);
        $ld = trim((string) ($data['lanh_dao'] ?? self::LANH_DAO_MAC_DINH));
        $chucVuLd = trim((string) ($data['chuc_vu_lanh_dao'] ?? self::CHUC_VU_LD_MAC_DINH));
        $chucVuGv = trim((string) ($data['chuc_vu_gv'] ?? self::CHUC_VU_GV_MAC_DINH));
        $phong = trim((string) ($data['phong'] ?? self::PHONG_MAC_DINH));
        $lyDoKt = trim((string) ($data['ly_do_ket_thuc'] ?? 'Kết thúc khóa học')) ?: 'Kết thúc khóa học';
        $tinhTrang = trim((string) ($data['tinh_trang_ho_so'] ?? 'Tốt')) ?: 'Tốt';
        $thoiHanNam = max(1, (int) ($data['thoi_han_nam'] ?? 3));
        $ngayHet = $ngayNop->copy()->addYears($thoiHanNam);
        unset($nguoiDk, $nguoiNop); // giữ field form; mẫu Word hiện cùng 1 tên GV

        $ngayDkSlash = $ngayDk->format('d/m/Y');
        $ngayNopSlash = $ngayNop->format('d/m/Y');
        $ngayHetSlash = $ngayHet->format('d/m/Y');
        $ngayDkDong = BaoCaoDangKyKhoaHoc::dongNgayThangNam($ngayDk);
        $ngayNopDong = BaoCaoDangKyKhoaHoc::dongNgayThangNam($ngayNop);
        // Mẫu KTM thiếu dấu cách: «11năm»
        $ngayDkDongKtm = sprintf('%02d tháng %02d năm %d', (int) $ngayDk->format('d'), (int) $ngayDk->format('m'), (int) $ngayDk->format('Y'));
        $ngayDkDongKtmLoi = sprintf('%02d tháng %02dnăm %d', (int) $ngayDk->format('d'), (int) $ngayDk->format('m'), (int) $ngayDk->format('Y'));

        $tongSo = trim((string) ($data['tong_so'] ?? $mau['tong_so_chu'] ?? ''));
        $tuDen = trim((string) ($data['tu_den'] ?? ''));
        if ($tuDen === '' && $tongSo !== '' && $loai === self::LOAI_KTM) {
            $tuDen = '1- '.$tongSo;
        }

        $map = [
            // Số đăng ký / lưu trữ (mẫu)
            $mau['so_luu_alt'] => str_replace('NL- ', 'NL – ', $soLuu),
            $mau['so_luu'] => $soLuu,
            $mau['so_dk'] => $soDk,
            $mau['so_hs_ngan'] => $soHsNgan,

            // Ngày
            $mau['ngay_dk_dong'] => $loai === self::LOAI_KTM && str_contains($mau['ngay_dk_dong'], 'năm') && ! str_contains($mau['ngay_dk_dong'], ' năm')
                ? $ngayDkDongKtmLoi
                : $ngayDkDong,
            'Quảng Trị, ngày '.$mau['ngay_nop_dong'] => 'Quảng Trị, ngày '.$ngayNopDong,
            'Quảng Trị, ngày '.$mau['ngay_dk_dong'] => 'Quảng Trị, ngày '.($loai === self::LOAI_KTM ? $ngayDkDongKtmLoi : $ngayDkDong),
            $mau['ngay_nop_dong'] => $ngayNopDong,
            $mau['ngay_het'] => $ngayHetSlash,
            $mau['ngay_dk'] => $ngayDkSlash,
            $mau['ngay_nop'] => $ngayNopSlash,
            'Từ '.$mau['ngay_nop'].' – '.$mau['ngay_het'] => 'Từ '.$ngayNopSlash.' – '.$ngayHetSlash,
            'Từ '.$mau['ngay_nop'].'-'.$mau['ngay_het'] => 'Từ '.$ngayNopSlash.'-'.$ngayHetSlash,
            'lưu trữ 3 năm' => 'lưu trữ '.$thoiHanNam.' năm',

            // Số QĐ
            $mau['so_qd_lap'].'/QĐ-TTML' => $soQdLap.'/QĐ-TTML',
            $mau['so_qd_luu'].'/QĐ-TTML' => $soQdLuu.'/QĐ-TTML',

            // Tập
            'Tập số: '.$mau['tap_so'] => 'Tập số: '.$tapSo,
            'Tập '.$mau['tap_so'] => 'Tập '.$tapSo,
            '( Tập 1)' => '( Tập '.(ltrim($tapSo, '0') ?: $tapSo).')',
            '(Tập 1)' => '(Tập '.(ltrim($tapSo, '0') ?: $tapSo).')',

            // Người
            'HOÀNG HẢI' => $gvUpper,
            'Hoàng Hải' => $gv,
            'Trương Hoàng Linh' => $ld,
            'Chức vụ: Phó Giám đốc Trung tâm' => 'Chức vụ: '.$chucVuLd,
            'Lý do kết thúc: Kết thúc khóa học' => 'Lý do kết thúc: '.$lyDoKt,
            'Tình trạng hồ sơ: Tốt' => 'Tình trạng hồ sơ: '.$tinhTrang,

            // Hạng / khóa — nhiều biến thể trong mẫu
            'HẠNG '.$mau['hang_khoa'] => 'HẠNG '.$hangKhoa,
            'KHÓA '.$mau['hang_khoa'] => 'KHÓA '.$hangKhoa,
            'Khóa '.$mau['hang_khoa'] => 'Khóa '.$hangKhoa,
            'khóa '.$mau['hang_khoa'] => 'khóa '.$hangKhoa,
            'hạng '.$mau['hang_khoa'] => 'hạng '.$hangKhoa,
            'Hạng '.$mau['hang'].' Khóa '.$mau['khoa_so'] => 'Hạng '.$hangCode.' Khóa '.$khoaPad,
            'Hạng '.$mau['hang'].' khóa '.$mau['khoa_so'] => 'Hạng '.$hangCode.' khóa '.$khoaPad,
            'hạng '.$mau['hang'].' khóa '.$mau['khoa_so'] => 'hạng '.$hangCode.' khóa '.$khoaPad,
            'C1k06' => mb_strtolower($hangKhoa),
            $mau['hang_khoa'] => $hangKhoa,
        ];

        if ($chucVuGv !== '' && $chucVuGv !== self::CHUC_VU_GV_MAC_DINH) {
            $map['Chức vụ: Nhân viên'] = 'Chức vụ: '.$chucVuGv;
            $map['Chức vụ: nhân viên'] = 'Chức vụ: '.$chucVuGv;
            $map['Chức vụ: Tổ trưởng tổ quản lý đào tạo'] = 'Chức vụ: '.$chucVuGv;
        }
        if ($phong !== '' && $phong !== self::PHONG_MAC_DINH) {
            $map['Phòng/ Tổ: Phòng Đào tạo'] = 'Phòng/ Tổ: '.$phong;
            $map['Phòng/ Tổ: Phòng đào tạo'] = 'Phòng/ Tổ: '.$phong;
        }

        if ($tongSo !== '' && ($mau['tong_so_chu'] ?? '') !== '') {
            if ($loai === self::LOAI_KTM) {
                $map['Tổng số: '.$mau['tong_so_chu'].' hồ sơ'] = 'Tổng số: '.$tongSo.' hồ sơ';
                if ($tuDen !== '') {
                    $map[$mau['tu_den']] = $tuDen;
                }
            }
            if ($loai === self::LOAI_SO_SACH) {
                $map['Tổng số: '.$mau['tong_so_chu'].' Sổ'] = 'Tổng số: '.$tongSo.' Sổ';
            }
        }

        return $map;
    }
}
