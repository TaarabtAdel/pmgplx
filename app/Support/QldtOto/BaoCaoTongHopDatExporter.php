<?php

namespace App\Support\QldtOto;

use App\Models\PMGPLX\KhoaHoc;
use App\Support\DaoTao\HangSatHachMatch;
use App\Support\DaoTao\PhuLuc6DatBaoCao;
use App\Support\Docx\DocxTextReplacer;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ZipArchive;

/** Xuất ZIP 3 file: BC SXD + danh sách HV + biên bản KT DAT. */
final class BaoCaoTongHopDatExporter
{
    private const TPL_SXD = 'templates/oto/bao-cao-tong-hop-sxd.goc.docx';

    private const TPL_DS = 'templates/oto/bao-cao-tong-hop-danh-sach-hv.goc.xlsx';

    private const TPL_BB = 'templates/oto/bao-cao-tong-hop-bien-ban-kt-dat.goc.docx';

    /**
     * @param  list<string>  $maKhoaHocs
     * @param  list<array<string, mixed>>  $allRows
     * @param  list<array<string, mixed>>  $checkedRows
     * @param  array<string, string>  $ghiChuKhoa
     */
    public static function xuatZip(
        array $maKhoaHocs,
        array $allRows,
        array $checkedRows,
        string $ngayBaoCao,
        array $ghiChuKhoa,
        string $zipPath
    ): void {
        $ngay = Carbon::parse($ngayBaoCao);
        $meta = self::metaTheoKhoa($maKhoaHocs, $allRows, $checkedRows, $ghiChuKhoa);

        $dir = sys_get_temp_dir().'/bcth-'.uniqid('', true);
        @mkdir($dir, 0755, true);
        $sxd = $dir.'/bao-cao-tong-hop-sxd.docx';
        $ds = $dir.'/danh-sach-hoc-vien.xlsx';
        $bb = $dir.'/bien-ban-kt-dat.docx';

        try {
            self::xuatSxd($meta, $ngay, count($checkedRows), $sxd);
            self::xuatDanhSach($checkedRows, $meta, $ngay, $ds);
            self::xuatBienBan($meta, $checkedRows, $ngay, $bb);

            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
                throw new \RuntimeException('Không tạo được ZIP.');
            }
            $zip->addFile($sxd, basename($sxd));
            $zip->addFile($ds, basename($ds));
            $zip->addFile($bb, basename($bb));
            $zip->close();
        } finally {
            foreach ([$sxd, $ds, $bb] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
    }

    /**
     * @param  list<string>  $maKhoaHocs
     * @param  list<array<string, mixed>>  $allRows
     * @param  list<array<string, mixed>>  $checkedRows
     * @param  array<string, string>  $ghiChuKhoa
     * @return list<array{ma_khoa: string, hang_label: string, khoa_label: string, ngay_kg: string, ngay_bg: string, bc1: int, hoan_thanh: int, ghi_chu: string}>
     */
    private static function metaTheoKhoa(
        array $maKhoaHocs,
        array $allRows,
        array $checkedRows,
        array $ghiChuKhoa
    ): array {
        $demAll = [];
        foreach ($allRows as $r) {
            $mk = (string) ($r['ma_khoa_hoc'] ?? '');
            $demAll[$mk] = ($demAll[$mk] ?? 0) + 1;
        }
        $demHt = [];
        foreach ($checkedRows as $r) {
            $mk = (string) ($r['ma_khoa_hoc'] ?? '');
            $demHt[$mk] = ($demHt[$mk] ?? 0) + 1;
        }

        $out = [];
        foreach ($maKhoaHocs as $mk) {
            $khoa = KhoaHoc::query()->find($mk);
            $fallbackLoai = null;
            foreach ($allRows as $r) {
                if (($r['ma_khoa_hoc'] ?? '') === $mk && trim((string) ($r['hang'] ?? '')) !== '') {
                    $fallbackLoai = trim((string) $r['hang']);
                    break;
                }
            }
            $hang = HangSatHachMatch::tuKhoaHoc($khoa, $fallbackLoai);
            $ten = trim((string) ($khoa->TenKH ?? ''));
            $soKhoa = self::soKhoaTuTen($ten, $mk);
            $soKhoaSo = preg_replace('/^K/i', '', $soKhoa) ?: $soKhoa;
            $bc1 = (int) ($khoa->TongSoHV ?? 0);
            if ($bc1 <= 0) {
                $bc1 = (int) ($demAll[$mk] ?? 0);
            }
            $hangBang = self::nhanHangBang($hang);
            $out[] = [
                'ma_khoa' => $mk,
                'hang_label' => $hangBang,
                'khoa_label' => $soKhoa.' ('.$mk.')',
                'dong_liet_ke' => self::nhanHangLietKe($hang).': Khóa '.$soKhoaSo.'('.$mk.').',
                'ngay_kg' => self::ngayDmY($khoa?->NgayKG),
                'ngay_bg' => self::ngayDmY($khoa?->NgayBG),
                'bc1' => $bc1,
                'hoan_thanh' => (int) ($demHt[$mk] ?? 0),
                'ghi_chu' => $ghiChuKhoa[$mk] ?? '',
                'ten_day_du' => trim(self::nhanHangLietKe($hang).' '.$soKhoa.'('.$mk.')'),
            ];
        }

        return $out;
    }

    /**
     * @param  list<array{ma_khoa: string, hang_label: string, khoa_label: string, dong_liet_ke: string, ngay_kg: string, ngay_bg: string, bc1: int, hoan_thanh: int, ghi_chu: string}>  $meta
     */
    private static function xuatSxd(array $meta, Carbon $ngay, int $tongHvXuat, string $out): void
    {
        $src = resource_path(self::TPL_SXD);
        if (! is_file($src)) {
            throw new \RuntimeException('Thiếu mẫu: '.self::TPL_SXD);
        }
        copy($src, $out);

        $zip = new \ZipArchive();
        if ($zip->open($out) !== true) {
            throw new \RuntimeException('Không mở được mẫu SXD.');
        }
        $xml = (string) $zip->getFromName('word/document.xml');
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->loadXML($xml);
        $xpath = DocxTextReplacer::xpath($dom);

        $dongNgay = 'Quảng Trị, ngày '.BaoCaoDangKyKhoaHoc::dongNgayThangNam($ngay);
        foreach ($xpath->query('//w:p') ?: [] as $p) {
            $chu = $p->textContent ?? '';
            if (str_contains($chu, 'Quảng Trị') && str_contains($chu, 'ngày') && str_contains($chu, 'tháng')) {
                DocxTextReplacer::setParagraphText($xpath, $p, $dongNgay);
                break;
            }
        }

        self::dienDongLietKeKhoaSxd($xpath, $dom, $meta);

        foreach ($xpath->query('//w:p') ?: [] as $p) {
            if ($xpath->query('ancestor::w:tbl', $p)->length > 0) {
                continue;
            }
            $chu = $p->textContent ?? '';
            if (str_contains($chu, 'liệu DAT của') || (str_contains($chu, 'DAT của') && str_contains($chu, 'học viên'))) {
                DocxTextReplacer::setParagraphText(
                    $xpath,
                    $p,
                    'Dữ liệu DAT của '.$tongHvXuat.' học viên của các khóa nêu trên (Có danh sách kèm theo).'
                );
            }
        }
        DocxTextReplacer::replace($xpath, $dom->documentElement, 'liệu DAT của 57 học viên', 'Dữ liệu DAT của '.$tongHvXuat.' học viên');
        DocxTextReplacer::replace($xpath, $dom->documentElement, 'DAT của 57 học viên', 'DAT của '.$tongHvXuat.' học viên');

        $tbl = null;
        foreach ($xpath->query('//w:tbl') ?: [] as $candidate) {
            $header = $candidate->textContent ?? '';
            if (str_contains($header, 'Số học viên') && str_contains($header, 'BC 1')) {
                $tbl = $candidate;
                break;
            }
        }
        if (! $tbl instanceof \DOMElement) {
            throw new \RuntimeException('Không tìm thấy bảng báo cáo SXD.');
        }

        $rows = iterator_to_array($xpath->query('w:tr', $tbl) ?: []);
        if (count($rows) < 2) {
            throw new \RuntimeException('Bảng SXD không đủ dòng.');
        }
        $templateRow = $rows[1];
        // Xóa dòng dữ liệu mẫu (giữ header)
        for ($i = count($rows) - 1; $i >= 1; $i--) {
            $tbl->removeChild($rows[$i]);
        }

        foreach ($meta as $m) {
            $newRow = $templateRow->cloneNode(true);
            $tbl->appendChild($newRow);
            $cells = iterator_to_array($xpath->query('w:tc', $newRow) ?: []);
            if (count($cells) < 7) {
                continue;
            }
            DocxTextReplacer::setCellText($xpath, $cells[0], $m['hang_label']);
            DocxTextReplacer::setCellText($xpath, $cells[1], $m['khoa_label']);
            DocxTextReplacer::setCellText($xpath, $cells[2], $m['ngay_kg']);
            DocxTextReplacer::setCellText($xpath, $cells[3], $m['ngay_bg']);
            DocxTextReplacer::setCellText($xpath, $cells[4], (string) $m['bc1']);
            DocxTextReplacer::setCellText($xpath, $cells[5], (string) $m['hoan_thanh']);
            DocxTextReplacer::setCellText($xpath, $cells[6], $m['ghi_chu']);
        }

        $zip->deleteName('word/document.xml');
        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();
    }

    /**
     * Thay các dòng mẫu «Hạng B…: Khóa …» bằng danh sách khóa đã chọn.
     *
     * @param  list<array{dong_liet_ke: string}>  $meta
     */
    private static function dienDongLietKeKhoaSxd(\DOMXPath $xpath, \DOMDocument $dom, array $meta): void
    {
        $lines = array_values(array_map(
            static fn (array $m): string => (string) ($m['dong_liet_ke'] ?? ''),
            $meta
        ));
        $lines = array_values(array_filter($lines, static fn (string $s): bool => $s !== ''));

        /** @var list<\DOMElement> $bulletParas */
        $bulletParas = [];
        foreach ($xpath->query('//w:p') ?: [] as $p) {
            if (! $p instanceof \DOMElement) {
                continue;
            }
            if ($xpath->query('ancestor::w:tbl', $p)->length > 0) {
                continue;
            }
            $chu = trim($p->textContent ?? '');
            if ($chu === '') {
                continue;
            }
            if (preg_match('/^Hạng\s+/u', $chu) && (str_contains($chu, 'Khóa') || preg_match('/\d{5}K\d+/', $chu))) {
                $bulletParas[] = $p;
            }
        }

        if ($bulletParas === [] && $lines !== []) {
            return;
        }

        $anchor = $bulletParas[0] ?? null;
        foreach ($lines as $i => $line) {
            if (isset($bulletParas[$i])) {
                DocxTextReplacer::setParagraphText($xpath, $bulletParas[$i], $line);
                $anchor = $bulletParas[$i];
            } elseif ($anchor instanceof \DOMElement) {
                $clone = $anchor->cloneNode(true);
                if (! $clone instanceof \DOMElement) {
                    continue;
                }
                if ($anchor->parentNode !== null) {
                    if ($anchor->nextSibling !== null) {
                        $anchor->parentNode->insertBefore($clone, $anchor->nextSibling);
                    } else {
                        $anchor->parentNode->appendChild($clone);
                    }
                }
                DocxTextReplacer::setParagraphText($xpath, $clone, $line);
                $anchor = $clone;
            }
        }

        for ($i = count($lines); $i < count($bulletParas); $i++) {
            $p = $bulletParas[$i];
            $p->parentNode?->removeChild($p);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $checkedRows
     * @param  list<array<string, mixed>>  $meta
     */
    private static function xuatDanhSach(array $checkedRows, array $meta, Carbon $ngay, string $out): void
    {
        $src = resource_path(self::TPL_DS);
        if (! is_file($src)) {
            throw new \RuntimeException('Thiếu mẫu: '.self::TPL_DS);
        }
        copy($src, $out);

        $spreadsheet = IOFactory::load($out);
        try {
            $sheet = $spreadsheet->getActiveSheet();
            $tieuDe = 'DANH SÁCH HỌC VIÊN HỌC LÁI XE Ô TÔ '.implode(', ', array_map(
                static fn (array $m) => $m['hang_label'].' '.$m['khoa_label'],
                $meta
            ));
            $tieuDe .= ' (Kèm theo công văn ngày '.$ngay->format('d/m/Y').' của Trung tâm GDNN Mạnh Linh về việc tổ chức và hoàn thành các khóa đào tạo lái xe ô tô các hạng.)';
            $sheet->setCellValue('A1', $tieuDe);

            $dataStart = 4;
            $oldMax = max((int) $sheet->getHighestRow(), $dataStart);
            for ($r = $dataStart; $r <= $oldMax; $r++) {
                foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'] as $col) {
                    $sheet->setCellValue($col.$r, null);
                }
            }

            $need = count($checkedRows);
            $have = max(0, $oldMax - $dataStart + 1);
            if ($need > $have) {
                $sheet->insertNewRowBefore($oldMax + 1, $need - $have);
            }

            foreach ($checkedRows as $i => $row) {
                $r = $dataStart + $i;
                $sheet->setCellValue('A'.$r, $i + 1);
                $sheet->setCellValue('B'.$r, $row['ma_hoc_vien'] ?? '');
                $sheet->setCellValue('C'.$r, $row['ho_ten'] ?? '');
                $ymd = $row['ngay_sinh'] ?? null;
                if ($ymd) {
                    $ns = \App\Support\PMGPLX\NgayVn::format(
                        $ymd instanceof \DateTimeInterface ? $ymd : (string) $ymd,
                        'yyyymmdd'
                    );
                    if ($ns !== '') {
                        $sheet->setCellValueExplicit(
                            'D'.$r,
                            $ns,
                            DataType::TYPE_STRING
                        );
                    }
                }
                $sheet->setCellValueExplicit('E'.$r, (string) ($row['cccd'] ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValue('F'.$r, $row['hang'] ?? '');
                $sheet->setCellValue('G'.$r, $row['ma_khoa_hoc'] ?? '');
                $sheet->setCellValue('H'.$r, PhuLuc6DatBaoCao::chuoiGio($row['tong_gio'] ?? null));
                $sheet->setCellValue('I'.$r, PhuLuc6DatBaoCao::chuoiKm($row['tong_km'] ?? null));
                $sheet->setCellValue('J'.$r, $row['ghi_chu'] ?? 'HT');
            }

            IOFactory::createWriter($spreadsheet, 'Xlsx')->save($out);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * @param  list<array<string, mixed>>  $meta
     * @param  list<array<string, mixed>>  $checkedRows
     */
    private static function xuatBienBan(array $meta, array $checkedRows, Carbon $ngay, string $out): void
    {
        $src = resource_path(self::TPL_BB);
        if (! is_file($src)) {
            throw new \RuntimeException('Thiếu mẫu: '.self::TPL_BB);
        }
        copy($src, $out);

        $tong = count($checkedRows);
        $cauAnh = self::cauKiemTraAnhTheoKhoa($meta, $checkedRows);

        $zip = new \ZipArchive();
        if ($zip->open($out) !== true) {
            throw new \RuntimeException('Không mở được mẫu biên bản.');
        }
        $xml = (string) $zip->getFromName('word/document.xml');
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->loadXML($xml);
        $xpath = DocxTextReplacer::xpath($dom);

        $dongNgay = 'ngày '.BaoCaoDangKyKhoaHoc::dongNgayThangNam($ngay);
        foreach ($xpath->query('//w:p') ?: [] as $p) {
            $chu = $p->textContent ?? '';
            if (str_contains($chu, 'Quảng Trị') && str_contains($chu, 'tháng') && str_contains($chu, 'năm') && ! str_contains($chu, 'Hôm nay')) {
                DocxTextReplacer::setParagraphText(
                    $xpath,
                    $p,
                    'Quảng Trị, '.$dongNgay
                );
            }
            if (str_contains($chu, 'Hôm nay') && str_contains($chu, 'tháng') && str_contains($chu, 'năm')) {
                $moi = preg_replace(
                    '/ngày\s*[.…]*\s*tháng\s*\d*\s*năm\s*\d*/iu',
                    $dongNgay,
                    $chu
                );
                if (is_string($moi) && $moi !== $chu) {
                    DocxTextReplacer::setParagraphText($xpath, $p, preg_replace('/\s+/u', ' ', trim($moi)) ?? $moi);
                }
            }
            if (str_contains($chu, 'trình ngày') && str_contains($chu, 'tháng')) {
                $moi = preg_replace(
                    '/ngày\s*[.…]*\s*tháng\s*\d*\s*năm\s*\d*/iu',
                    $dongNgay,
                    $chu
                );
                if (is_string($moi) && $moi !== $chu) {
                    DocxTextReplacer::setParagraphText($xpath, $p, preg_replace('/\s+/u', ' ', trim($moi)) ?? $moi);
                }
            }
            if (str_contains($chu, 'Tổng số học viên được nhà trường xác nhận')
                || (str_contains($chu, 'tham gia sát hạch trong đợt này là') && str_contains($chu, 'người'))) {
                DocxTextReplacer::setParagraphText(
                    $xpath,
                    $p,
                    '- Tổng số học viên được nhà trường xác nhận đã hoàn thành chương trình đào tạo và gửi trình kiểm tra xét duyệt để tham gia sát hạch trong đợt này là '.$tong.' người, cụ thể như sau:'
                );
            }
            if (str_contains($chu, 'Đã tiến hành kiểm tra xác')
                || (str_contains($chu, 'cho thấy ảnh học viên khi đăng nhập') && str_contains($chu, 'học viên sau đây'))) {
                DocxTextReplacer::setParagraphText(
                    $xpath,
                    $p,
                    '- Đã tiến hành kiểm tra xác suất một số phiên học của một số học viên sau đây: '.$cauAnh
                );

                continue;
            }
            if (str_contains($chu, 'Kết quả kiểm tra có tổng số')) {
                DocxTextReplacer::setParagraphText(
                    $xpath,
                    $p,
                    '- Kết quả kiểm tra có tổng số '.$tong.'/'.$tong.' học viên đảm bảo quy định về thời gian và quãng đường học thực hành lái xe theo Thông tư số 14/2025/TT-BXD và Thông tư số 17/2026/TT-BXD.'
                );
            }
        }

        // Đề phòng số mẫu còn sót trong run tách (vd. 57/57).
        DocxTextReplacer::replace($xpath, $dom->documentElement, '57/57', $tong.'/'.$tong);
        DocxTextReplacer::replace($xpath, $dom->documentElement, 'là 57 người', 'là '.$tong.' người');

        // Bảng số lượng theo khóa trong biên bản
        foreach ($xpath->query('//w:tbl') ?: [] as $tbl) {
            $txt = $tbl->textContent ?? '';
            if (! str_contains($txt, 'Tên khoá') && ! str_contains($txt, 'Tên khóa') && ! str_contains($txt, 'Số lượng')) {
                continue;
            }
            $rows = iterator_to_array($xpath->query('w:tr', $tbl) ?: []);
            if (count($rows) < 2) {
                continue;
            }

            $tpl = null;
            $totalRow = null;
            foreach ($rows as $i => $row) {
                if ($i === 0) {
                    continue;
                }
                $rowTxt = $row->textContent ?? '';
                if (str_contains($rowTxt, 'Tổng')) {
                    $totalRow = $row;

                    continue;
                }
                $tpl ??= $row;
            }
            if ($tpl === null) {
                break;
            }

            // Xóa mọi dòng dữ liệu mẫu (giữ header + dòng tổng).
            foreach ($rows as $i => $row) {
                if ($i === 0 || $row === $totalRow) {
                    continue;
                }
                $tbl->removeChild($row);
            }

            $stt = 0;
            foreach ($meta as $m) {
                if ($m['hoan_thanh'] <= 0) {
                    continue;
                }
                $stt++;
                $newRow = $tpl->cloneNode(true);
                if ($totalRow instanceof \DOMNode) {
                    $tbl->insertBefore($newRow, $totalRow);
                } else {
                    $tbl->appendChild($newRow);
                }
                $cells = iterator_to_array($xpath->query('w:tc', $newRow) ?: []);
                if (count($cells) >= 4) {
                    DocxTextReplacer::setCellText($xpath, $cells[0], (string) $stt);
                    DocxTextReplacer::setCellText($xpath, $cells[1], $m['ten_day_du']);
                    DocxTextReplacer::setCellText($xpath, $cells[2], (string) $m['hoan_thanh']);
                    DocxTextReplacer::setCellText($xpath, $cells[3], $m['ghi_chu']);
                } elseif (count($cells) >= 3) {
                    DocxTextReplacer::setCellText($xpath, $cells[0], (string) $stt);
                    DocxTextReplacer::setCellText($xpath, $cells[1], $m['ten_day_du']);
                    DocxTextReplacer::setCellText($xpath, $cells[2], (string) $m['hoan_thanh']);
                }
            }

            if ($totalRow instanceof \DOMElement) {
                self::dienOTongBienBan($xpath, $totalRow, $tong);
            }
            break;
        }

        $zip->deleteName('word/document.xml');
        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();
    }

    /**
     * Lấy mẫu ảnh ĐN/ĐX: mỗi khóa có HV tick đều xuất hiện (không gộp lệch 1 khóa), không trùng HV.
     *
     * @param  list<array{ma_khoa: string, ten_day_du: string}>  $meta
     * @param  list<array<string, mixed>>  $checkedRows
     */
    private static function cauKiemTraAnhTheoKhoa(array $meta, array $checkedRows, int $toiDa = 5): string
    {
        /** @var array<string, array<string, array<string, mixed>>> $byKhoa */
        $byKhoa = [];
        foreach ($checkedRows as $hv) {
            $mk = trim((string) ($hv['ma_khoa_hoc'] ?? ''));
            $ma = trim((string) ($hv['ma_hoc_vien'] ?? ''));
            if ($mk === '' || $ma === '') {
                continue;
            }
            $byKhoa[$mk][$ma] = $hv;
        }

        $khoaCoHv = [];
        foreach ($meta as $m) {
            $mk = (string) ($m['ma_khoa'] ?? '');
            if ($mk !== '' && ! empty($byKhoa[$mk])) {
                $khoaCoHv[] = $mk;
            }
        }
        if ($khoaCoHv === []) {
            return 'cho thấy ảnh học viên khi đăng nhập và đăng xuất của cùng một học viên.';
        }

        $toiDa = max(count($khoaCoHv), $toiDa);
        $conLai = $toiDa;
        $chiaDeu = max(1, intdiv($toiDa, count($khoaCoHv)));
        /** @var array<string, list<array<string, mixed>>> $nhom */
        $nhom = [];
        $daLay = [];

        foreach ($khoaCoHv as $idx => $mk) {
            $pool = array_values($byKhoa[$mk]);
            shuffle($pool);
            $slotCon = count($khoaCoHv) - $idx - 1;
            $take = min(count($pool), $chiaDeu, max(1, $conLai - $slotCon));
            foreach (array_slice($pool, 0, $take) as $hv) {
                $key = $mk.'|'.(string) $hv['ma_hoc_vien'];
                if (isset($daLay[$key])) {
                    continue;
                }
                $daLay[$key] = true;
                $nhom[$mk][] = $hv;
                $conLai--;
            }
        }

        if ($conLai > 0) {
            $rest = [];
            foreach ($khoaCoHv as $mk) {
                foreach ($byKhoa[$mk] as $ma => $hv) {
                    $key = $mk.'|'.$ma;
                    if (! isset($daLay[$key])) {
                        $rest[] = [$mk, $hv];
                    }
                }
            }
            shuffle($rest);
            foreach ($rest as [$mk, $hv]) {
                if ($conLai <= 0) {
                    break;
                }
                $key = $mk.'|'.(string) $hv['ma_hoc_vien'];
                if (isset($daLay[$key])) {
                    continue;
                }
                $daLay[$key] = true;
                $nhom[$mk][] = $hv;
                $conLai--;
            }
        }

        $parts = [];
        foreach ($meta as $m) {
            $mk = (string) ($m['ma_khoa'] ?? '');
            $list = $nhom[$mk] ?? [];
            if ($list === []) {
                continue;
            }
            $names = [];
            foreach ($list as $hv) {
                $ten = trim((string) ($hv['ho_ten'] ?? ''));
                $ma = trim((string) ($hv['ma_hoc_vien'] ?? ''));
                $names[] = $ten.'('.$ma.')';
            }
            $parts[] = $m['ten_day_du'].': '.implode(', ', $names);
        }

        return implode('; ', $parts)
            .' cho thấy ảnh học viên khi đăng nhập và đăng xuất của cùng một học viên.';
    }

    /** Dòng tổng mẫu: ['Tổng số học viên', '57', ''] — số ở ô thứ 2 (index 1). */
    private static function dienOTongBienBan(\DOMXPath $xpath, \DOMElement $totalRow, int $tong): void
    {
        $cells = iterator_to_array($xpath->query('w:tc', $totalRow) ?: []);
        if ($cells === []) {
            return;
        }

        $soIdx = null;
        foreach ($cells as $i => $cell) {
            $t = trim((string) ($cell->textContent ?? ''));
            if ($t !== '' && preg_match('/^\d+$/', $t)) {
                $soIdx = $i;
                break;
            }
        }
        if ($soIdx === null) {
            // Fallback: 3 ô → số ở [1]; 4 ô → số ở [2].
            $soIdx = count($cells) >= 4 ? 2 : (count($cells) >= 2 ? 1 : 0);
        }

        DocxTextReplacer::setCellText($xpath, $cells[$soIdx], (string) $tong);
    }

    /** Nhãn cột bảng SXD: B( Số cơ khí) / B.01( Số tự động). */
    private static function nhanHangBang(string $hang): string
    {
        $h = HangSatHachMatch::chuanHoaHangDaoTao($hang);
        if ($h === '') {
            return '—';
        }

        return match ($h) {
            'B' => 'B( Số cơ khí)',
            'B.01' => 'B.01( Số tự động)',
            default => str_starts_with(mb_strtolower($h), 'hạng') ? $h : $h,
        };
    }

    /** Nhãn dòng liệt kê / biên bản: Hạng B số cơ khí. */
    private static function nhanHangLietKe(string $hang): string
    {
        $h = HangSatHachMatch::chuanHoaHangDaoTao($hang);
        if ($h === '') {
            return 'Hạng —';
        }

        return match ($h) {
            'B' => 'Hạng B số cơ khí',
            'B.01' => 'Hạng B số tự động',
            default => str_starts_with(mb_strtolower($h), 'hạng') ? $h : 'Hạng '.$h,
        };
    }

    private static function soKhoaTuTen(string $ten, string $maKh): string
    {
        if (preg_match('/[Kk]hó?a\s*(\d+)/u', $ten, $m)) {
            return 'K'.$m[1];
        }
        if (preg_match('/K(\d+)\s*$/i', $ten, $m)) {
            return 'K'.$m[1];
        }
        if (preg_match('/K(\d+)\s*$/i', $maKh, $m)) {
            return 'K'.$m[1];
        }
        if (preg_match('/(\d{2,})$/', $maKh, $m)) {
            return 'K'.$m[1];
        }

        return $ten !== '' ? $ten : $maKh;
    }

    private static function ngayDmY(mixed $v): string
    {
        if ($v === null || $v === '') {
            return '';
        }

        return \App\Support\PMGPLX\NgayVn::format(
            $v instanceof \DateTimeInterface ? $v : (string) $v,
            'yyyymmdd'
        );
    }
}
