<?php

namespace Tests\Unit;

use App\Http\Controllers\PMGPLX\NhapHocVienTuFileController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class NhapHocVienTuFileTest extends TestCase
{
    public function test_optional_columns_can_be_omitted(): void
    {
        $controller = new NhapHocVienTuFileController();
        $map = new ReflectionMethod($controller, 'mapRow');
        $course = (object) ['MaKH' => 'K1', 'HangGPLX' => 'B', 'HangDT' => 'B'];
        $columns = array_flip(['name', 'birth_date', 'birth_place', 'residence', 'cccd', 'cccd_issue_place']);
        $cells = ['Nguyễn Văn An', '01/02/1990', 'Huế', 'Huế', '012345678901', 'CA'];

        $row = $map->invoke($controller, $cells, $cells, $columns, [], $course);
        self::assertSame('Nguyễn Văn An', $row['nguoi_lx']['HoVaTen']);
        self::assertNull($row['nguoi_lx']['NgayCapCMT']);
        self::assertNull($row['ho_so']['DonViCapGPLXDaCo']);
        self::assertNull($row['ho_so']['SoGPLXDaCo']);
        self::assertNull($row['ho_so']['NgayCapGPLXDaCo']);
        self::assertNull($row['ho_so']['NgayTTGPLXDaCo']);

        $columns['license_issuer'] = count($cells);
        $cells[] = '44';
        $row = $map->invoke($controller, $cells, $cells, $columns, [], $course);
        self::assertSame('44', $row['ho_so']['DonViCapGPLXDaCo']);
    }
}
