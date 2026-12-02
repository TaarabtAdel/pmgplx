<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phân công khoá chăm sóc học viên cho nhân viên.
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh
 */
return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        if ($schema->hasTable('ChamSocPhanCongKhoa')) {
            return;
        }

        $schema->create('ChamSocPhanCongKhoa', function (Blueprint $table) {
            $table->increments('Id');
            $table->unsignedInteger('NguoiDungId');
            $table->string('Khoa', 50);
            $table->unsignedInteger('NguoiGanId')->nullable();
            $table->dateTime('NgayGan')->nullable();

            $table->unique(['NguoiDungId', 'Khoa'], 'UX_ChamSocPhanCongKhoa_NV_Khoa');
            $table->index('Khoa', 'IX_ChamSocPhanCongKhoa_Khoa');
            $table->index('NguoiDungId', 'IX_ChamSocPhanCongKhoa_NV');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('ChamSocPhanCongKhoa');
    }
};
