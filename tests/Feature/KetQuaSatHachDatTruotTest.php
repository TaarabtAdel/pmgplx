<?php

namespace Tests\Feature;

use App\Support\DaoTao\KetQuaSatHachDatTruotUpdater;
use App\Support\DaoTao\KetQuaSatHachExcelParser;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class KetQuaSatHachDatTruotTest extends TestCase
{
    public function test_only_first_valid_result_per_cccd_is_imported(): void
    {
        $memory = ['driver' => 'sqlite', 'database' => ':memory:'];
        config(['database.default' => 'students', 'database.connections.students' => $memory,
            'database.connections.sqlsrv_manhlinh' => $memory]);
        DB::purge('sqlsrv_manhlinh');
        DB::statement('CREATE TABLE NguoiLX (MaDK TEXT, SoCMT TEXT, HoVaTen TEXT)');
        DB::statement('CREATE TABLE NguoiLX_HoSo (MaDK TEXT, MaKhoaHoc TEXT)');
        DB::statement('CREATE TABLE KhoaHoc (MaKH TEXT, TenKH TEXT)');
        DB::table('KhoaHoc')->insert(['MaKH' => 'K1']);
        $db = DB::connection('sqlsrv_manhlinh');
        $db->statement('CREATE TABLE NhapKetQuaThiCCCD (CCCD TEXT PRIMARY KEY, MaKhoaHoc TEXT, MaHocVien TEXT, NgayNhap TEXT)');
        $db->statement('CREATE TABLE KetQuaThiKhoaHoc (MaKhoaHoc TEXT, MaHocVien TEXT, Mon TEXT, KetQua TEXT, NgayCapNhat TEXT)');
        foreach (range(1, 5) as $id) {
            DB::table('NguoiLX')->insert(['MaDK' => 'HV'.$id, 'SoCMT' => '00123456789'.$id]);
            DB::table('NguoiLX_HoSo')->insert(['MaDK' => 'HV'.$id, 'MaKhoaHoc' => 'K1']);
        }
        $db->table('KetQuaThiKhoaHoc')->insert(['MaKhoaHoc' => 'K1', 'MaHocVien' => 'HV5', 'Mon' => 'lt', 'KetQua' => 'dat']);
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setCellValue('L2', 'LT');
        $cases = [[1, 'Đ', 'KĐ'], [1, 'KĐ', 'Đ'], [2, 'VLT', 'VH'], [3, '-', ''], [4, '', 'Đ'], [5, 'KĐ', 'KĐ']];
        foreach ($cases as $i => [$id, $lt, $th]) {
            $line = $i + 3;
            $sheet->setCellValue('F'.$line, 1234567890 + $id);
            $sheet->setCellValue('L'.$line, $lt);
            $sheet->setCellValue('N'.$line, $th);
            $sheet->setCellValue('P'.$line, 'Đ');
        }
        $records = (new KetQuaSatHachExcelParser())->parse($book, 'test.xlsx')['records'];
        $import = new KetQuaSatHachDatTruotUpdater();
        $preview = $import->analyze($records);
        $this->assertSame(3, $preview['meta']['will_update']);
        $this->assertSame(['updated_hv' => 3, 'updated_mon' => 5, 'skipped' => 3], $import->apply($preview['rows']));
        $this->assertSame(0, $import->apply($preview['rows'])['updated_hv']);
        $this->assertSame(0, $import->analyze($records)['meta']['will_update']);
        $this->assertSame(['dat', 'truot', 'vang', 'vang', 'dat', 'dat'],
            $db->table('KetQuaThiKhoaHoc')->orderBy('MaHocVien')->orderBy('Mon')->pluck('KetQua')->all());
    }
}
