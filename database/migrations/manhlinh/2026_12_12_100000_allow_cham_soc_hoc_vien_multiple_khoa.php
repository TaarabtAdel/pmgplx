<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->table('ChamSocHocVien', function (Blueprint $table) {
            $table->dropUnique('UX_ChamSocHocVien_CCCD');
            $table->unique(['CCCD', 'Khoa'], 'UX_ChamSocHocVien_CCCD_Khoa');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('ChamSocHocVien', function (Blueprint $table) {
            $table->dropUnique('UX_ChamSocHocVien_CCCD_Khoa');
            $table->unique('CCCD', 'UX_ChamSocHocVien_CCCD');
        });
    }
};