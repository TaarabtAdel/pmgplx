<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gán xe cho giáo viên PMGPLX (tách khỏi GiaoVien.GhiChu) — lưu trên MANHLINH.
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh
 *   php artisan db:seed --class=GiaoVienXeTuGhiChuSeeder --force
 */
return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        if ($schema->hasTable('GiaoVien_Xe')) {
            return;
        }

        $schema->create('GiaoVien_Xe', function (Blueprint $table) {
            $table->increments('Id');
            $table->string('MaGV', 8);
            $table->string('BienSoXe', 10);
            $table->boolean('IsMacDinh')->default(true);
            $table->dateTime('NgayTao')->nullable();
            $table->dateTime('NgaySua')->nullable();

            $table->unique(['MaGV', 'BienSoXe'], 'UQ_GiaoVien_Xe_MaGV_BienSo');
            $table->index('BienSoXe', 'IX_GiaoVien_Xe_BienSoXe');
            $table->index(['MaGV', 'IsMacDinh'], 'IX_GiaoVien_Xe_MaGV_MacDinh');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('GiaoVien_Xe');
    }
};
