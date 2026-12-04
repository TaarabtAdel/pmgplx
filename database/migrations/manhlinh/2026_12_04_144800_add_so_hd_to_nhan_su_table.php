<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thêm Số HĐ thử việc / Số HĐ chính thức.
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh/2026_12_04_144800_add_so_hd_to_nhan_su_table.php
 */
return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        if (! $schema->hasTable('NhanSu')) {
            return;
        }

        $schema->table('NhanSu', function (Blueprint $table) use ($schema) {
            if (! $schema->hasColumn('NhanSu', 'SoHdThuViec')) {
                $table->string('SoHdThuViec', 100)->nullable();
            }
            if (! $schema->hasColumn('NhanSu', 'SoHdChinhThuc')) {
                $table->string('SoHdChinhThuc', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->connection);
        if (! $schema->hasTable('NhanSu')) {
            return;
        }

        $schema->table('NhanSu', function (Blueprint $table) use ($schema) {
            if ($schema->hasColumn('NhanSu', 'SoHdThuViec')) {
                $table->dropColumn('SoHdThuViec');
            }
            if ($schema->hasColumn('NhanSu', 'SoHdChinhThuc')) {
                $table->dropColumn('SoHdChinhThuc');
            }
        });
    }
};
