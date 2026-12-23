<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->table('NhanSuHoSo', function (Blueprint $table) {
            $table->string('TenHoSo', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('NhanSuHoSo', function (Blueprint $table) {
            $table->dropColumn('TenHoSo');
        });
    }
};
