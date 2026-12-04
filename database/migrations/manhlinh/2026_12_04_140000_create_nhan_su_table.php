<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quản lý nhân sự (tab NHÂN SỰ).
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh/2026_12_04_140000_create_nhan_su_table.php
 */
return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        if ($schema->hasTable('NhanSu')) {
            return;
        }

        $schema->create('NhanSu', function (Blueprint $table) {
            $table->increments('Id');
            $table->string('HoTen', 200);
            $table->date('NgaySinh')->nullable();
            $table->string('CCCD', 20)->nullable();
            $table->string('DiaChi', 500)->nullable();
            $table->date('NgayHdThuViec')->nullable();
            $table->date('NgayHdChinhThuc')->nullable();
            $table->boolean('CoThoiHan')->default(false);
            /** luu_luong | chinh */
            $table->string('LoaiNhanVien', 20)->default('chinh');
            $table->unsignedInteger('NguoiTaoId')->nullable();
            $table->unsignedInteger('NguoiSuaId')->nullable();
            $table->dateTime('NgayTao')->nullable();
            $table->dateTime('NgayCapNhat')->nullable();
            $table->dateTime('NgayXoa')->nullable();

            $table->index('HoTen', 'IX_NhanSu_HoTen');
            $table->index('CCCD', 'IX_NhanSu_CCCD');
            $table->index('LoaiNhanVien', 'IX_NhanSu_LoaiNhanVien');
            $table->index('NgayXoa', 'IX_NhanSu_NgayXoa');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('NhanSu');
    }
};
