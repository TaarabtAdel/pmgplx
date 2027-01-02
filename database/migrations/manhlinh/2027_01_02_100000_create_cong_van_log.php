<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->create('CongVanLog', function (Blueprint $table) {
            $table->bigIncrements('Id');
            $table->integer('CongVanId')->index();
            $table->integer('NguoiDungId');
            $table->string('HanhDong', 50);
            $table->text('ChiTiet');
            $table->dateTime('ThoiGian');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('CongVanLog');
    }
};
