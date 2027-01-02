<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->create('NhapKetQuaThiCCCD', function (Blueprint $table) {
            $table->string('CCCD', 12)->primary();
            $table->string('MaKhoaHoc', 100);
            $table->string('MaHocVien', 100);
            $table->dateTime('NgayNhap');
            $table->unique(['MaKhoaHoc', 'MaHocVien']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('NhapKetQuaThiCCCD');
    }
};
