<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log cập nhật TT mời HV / TT hồ sơ / Ghi chú trên Chăm sóc học viên.
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh
 */
return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        if ($schema->hasTable('ChamSocHocVienLog')) {
            return;
        }

        $schema->create('ChamSocHocVienLog', function (Blueprint $table) {
            $table->increments('Id');
            $table->unsignedInteger('ChamSocHocVienId');
            $table->string('Truong', 40);
            $table->string('GiaTriCu', 1000)->nullable();
            $table->string('GiaTriMoi', 1000)->nullable();
            $table->unsignedInteger('NguoiCapNhatId')->nullable();
            $table->string('TenNguoiCapNhat', 200)->nullable();
            $table->dateTime('NgayCapNhat');

            $table->index(['ChamSocHocVienId', 'NgayCapNhat'], 'IX_ChamSocHocVienLog_HV_Ngay');
            $table->index(['ChamSocHocVienId', 'Truong'], 'IX_ChamSocHocVienLog_HV_Truong');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('ChamSocHocVienLog');
    }
};
