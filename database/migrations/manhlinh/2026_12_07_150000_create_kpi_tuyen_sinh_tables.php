<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bảng KPI Tuyển sinh (Phòng Đào Tạo → Báo cáo).
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh/2026_12_07_150000_create_kpi_tuyen_sinh_tables.php
 */
return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);

        if (! $schema->hasTable('KpiTuyenSinhPhanBo')) {
            $schema->create('KpiTuyenSinhPhanBo', function (Blueprint $table) {
                $table->increments('Id');
                $table->unsignedSmallInteger('Nam');
                $table->unsignedTinyInteger('Quy');
                $table->string('BanKey', 40);
                $table->unsignedInteger('MucTieuNgay')->default(0);
                $table->dateTime('NgayTao')->nullable();
                $table->dateTime('NgaySua')->nullable();

                $table->unique(['Nam', 'Quy', 'BanKey'], 'UX_KpiTuyenSinhPhanBo_NamQuyBan');
            });
        }

        if (! $schema->hasTable('KpiTuyenSinhNgay')) {
            $schema->create('KpiTuyenSinhNgay', function (Blueprint $table) {
                $table->increments('Id');
                $table->date('Ngay');
                $table->string('BanKey', 40);
                $table->unsignedInteger('SoHoSo')->default(0);
                $table->dateTime('NgayTao')->nullable();
                $table->dateTime('NgaySua')->nullable();

                $table->unique(['Ngay', 'BanKey'], 'UX_KpiTuyenSinhNgay_NgayBan');
                $table->index('Ngay', 'IX_KpiTuyenSinhNgay_Ngay');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection($this->connection);
        $schema->dropIfExists('KpiTuyenSinhNgay');
        $schema->dropIfExists('KpiTuyenSinhPhanBo');
    }
};
