<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $db = DB::connection($this->connection);
        $db->statement('ALTER TABLE ThuTienHocVienGiaoDich ADD MaNhap varchar(64) NULL');
        $db->statement('CREATE UNIQUE INDEX UX_ThuTien_MaNhap ON ThuTienHocVienGiaoDich (MaNhap) WHERE MaNhap IS NOT NULL');
    }

    public function down(): void
    {
        $db = DB::connection($this->connection);
        $db->statement('DROP INDEX UX_ThuTien_MaNhap ON ThuTienHocVienGiaoDich');
        $db->statement('ALTER TABLE ThuTienHocVienGiaoDich DROP COLUMN MaNhap');
    }
};
