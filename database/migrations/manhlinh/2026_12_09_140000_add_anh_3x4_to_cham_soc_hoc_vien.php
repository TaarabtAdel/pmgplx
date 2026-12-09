<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ảnh 3x4 trên danh sách chăm sóc học viên.
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh/2026_12_09_140000_add_anh_3x4_to_cham_soc_hoc_vien.php
 */
return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        if (! $schema->hasTable('ChamSocHocVien') || $schema->hasColumn('ChamSocHocVien', 'anh_the')) {
            return;
        }

        $schema->table('ChamSocHocVien', function (Blueprint $table) {
            $table->string('anh_the', 255)->nullable();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->connection);
        if ($schema->hasTable('ChamSocHocVien') && $schema->hasColumn('ChamSocHocVien', 'anh_the')) {
            $schema->table('ChamSocHocVien', function (Blueprint $table) {
                $table->dropColumn('anh_the');
            });
        }
    }
};
