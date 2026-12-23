<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->create('NhanSuHoSo', function (Blueprint $table) {
            $table->increments('Id');
            $table->integer('NhanSuId')->index();
            $table->foreign('NhanSuId')->references('Id')->on('NhanSu')->cascadeOnDelete();
            $table->string('LoaiHoSo', 100);
            $table->string('TenTep');
            $table->string('DuongDan');
            $table->dateTime('NgayTao');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('NhanSuHoSo');
    }
};
