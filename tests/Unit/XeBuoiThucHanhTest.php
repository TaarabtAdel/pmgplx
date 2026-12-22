<?php

namespace Tests\Unit;

use App\Models\QldtOto\LichChinhThucBuoi;
use App\Support\PMGPLX\LichExcelBienSo;
use App\Support\QldtOto\LichChinhThucLuuPmgplx;
use App\Support\QldtOto\LichDuKienThucHanhPmgplxExcelExporter;
use App\Support\QldtOto\XeBuoiThucHanh;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use ReflectionMethod;
use Tests\TestCase;

class XeBuoiThucHanhTest extends TestCase
{
    public function test_excel_and_direct_save_use_the_same_automatic_car(): void
    {
        $buoi = new LichChinhThucBuoi([
            'MaGv' => 'GV1', 'BienSoXe' => '74A99999', 'Ngay' => '2026-12-22',
            'NgaySo' => 3, 'NoiDung' => 'Tự động', 'GioBatDau' => '07:00', 'GioKetThuc' => '11:00',
        ]);
        $sheet = (new Spreadsheet)->getActiveSheet();
        $fill = new ReflectionMethod(LichDuKienThucHanhPmgplxExcelExporter::class, 'fillSheetTuBangLich');
        $fill->invoke(null, $sheet, 'KH', [
            'xe_tu_dong' => '74a14180',
            'cot' => [['key' => 'a', 'ma_gv' => 'GV1', 'ten_gv' => 'An', 'xe' => $buoi->BienSoXe]],
            'dong' => [['thu' => 'Ba', 'ngay' => '22/12/2026', 'nghi' => false, 'o' => ['a' => $buoi]]],
        ]);
        $text = $sheet->getCell('D2')->getValue();
        self::assertSame('TỰ ĐỘNG 74A-141.80', $text);
        self::assertSame('74A14180', LichExcelBienSo::extractFromTuDong($text));

        $build = new ReflectionMethod(LichChinhThucLuuPmgplx::class, 'buildRows');
        $rows = $build->invoke(null, $buoi, 'KH', [], ['MaMonHoc' => 'TH', 'TenMonHoc' => 'TH'], '74a14180');
        self::assertSame('74A14180', $rows[0]['xe']['BienSoXe']);
        self::assertSame('3. '.$text, $rows[0]['gv']['GhiChu']);
    }

    public function test_regular_lesson_and_missing_selection_keep_default_car(): void
    {
        $buoi = (object) ['NoiDung' => 'Đường trường', 'BienSoXe' => '74A99999'];
        self::assertSame('74A99999', XeBuoiThucHanh::resolve($buoi, '74A10424')['bien_so']);
        $buoi->NoiDung = 'TỰ ĐỘNG';
        self::assertSame('74A99999', XeBuoiThucHanh::resolve($buoi, null)['bien_so']);
        self::assertSame('TỰ ĐỘNG 74A-104.24', XeBuoiThucHanh::resolve($buoi, '74A10424')['noi_dung']);
    }
}
