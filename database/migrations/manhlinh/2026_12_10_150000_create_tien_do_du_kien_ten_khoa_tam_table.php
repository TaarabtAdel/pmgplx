<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        if ($schema->hasTable('TienDoDuKienTenKhoaTam')) {
            return;
        }

        $schema->create('TienDoDuKienTenKhoaTam', function (Blueprint $table) {
            $table->increments('Id');
            $table->unsignedSmallInteger('Nam');
            $table->unsignedInteger('LoaiKhoaId');
            $table->unsignedSmallInteger('ThuTuDuKien');
            $table->string('TenKhoaTam', 100);
            $table->dateTime('NgayTao');
            $table->dateTime('NgayCapNhat')->nullable();

            $table->unique(
                ['Nam', 'LoaiKhoaId', 'ThuTuDuKien'],
                'UX_TienDoDuKienTenKhoaTam_Khoa'
            );
            $table->foreign('LoaiKhoaId', 'FK_TienDoDuKienTenKhoaTam_LoaiKhoa')
                ->references('Id')->on('TienDoDuKienLoaiKhoa')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('TienDoDuKienTenKhoaTam');
    }
};
