<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chăm sóc học viên (Phòng Đào Tạo → Báo cáo).
 * Upsert theo CCCD khi nhập Excel; cột trạng thái / ghi chú / ngày cập nhật không bị ghi đè khi nhập lại.
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh
 */
return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        if ($schema->hasTable('ChamSocHocVien')) {
            return;
        }

        $schema->create('ChamSocHocVien', function (Blueprint $table) {
            $table->increments('Id');
            $table->string('CCCD', 20);
            $table->date('Ngay')->nullable();
            $table->string('Hang', 30)->nullable();
            $table->string('Khoa', 50)->nullable();
            $table->string('HoTen', 200)->nullable();
            $table->string('SDT', 30)->nullable();
            $table->string('TuyenSinh', 200)->nullable();
            $table->date('NgaySinh')->nullable();
            $table->string('DiaChi', 300)->nullable();
            $table->unsignedInteger('SttFile')->nullable();
            $table->string('SheetNguon', 120)->nullable();
            $table->string('TrangThaiMoiHV', 80)->nullable();
            $table->string('TrangThaiHoSo', 120)->nullable();
            $table->string('GhiChu', 1000)->nullable();
            $table->dateTime('NgayCapNhat')->nullable();
            $table->unsignedInteger('NguoiTaoId')->nullable();
            $table->unsignedInteger('NguoiSuaId')->nullable();
            $table->dateTime('NgayTao')->nullable();
            $table->dateTime('NgaySua')->nullable();

            $table->unique('CCCD', 'UX_ChamSocHocVien_CCCD');
            $table->index('Khoa', 'IX_ChamSocHocVien_Khoa');
            $table->index('Hang', 'IX_ChamSocHocVien_Hang');
            $table->index('TrangThaiMoiHV', 'IX_ChamSocHocVien_TTMoi');
            $table->index('TrangThaiHoSo', 'IX_ChamSocHocVien_TTHoSo');
            $table->index('Ngay', 'IX_ChamSocHocVien_Ngay');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('ChamSocHocVien');
    }
};
