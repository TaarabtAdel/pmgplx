<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->create('KetQuaThiKhoaHoc', function (Blueprint $table) {
            $table->string('MaKhoaHoc', 100);
            $table->string('MaHocVien', 100);
            $table->string('Mon', 10);
            $table->string('KetQua', 10)->nullable();
            $table->dateTime('NgayCapNhat');
            $table->primary(['MaKhoaHoc', 'MaHocVien', 'Mon']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('KetQuaThiKhoaHoc');
    }
};
