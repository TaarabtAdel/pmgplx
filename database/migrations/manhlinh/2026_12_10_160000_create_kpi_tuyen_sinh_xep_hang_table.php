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
        if ($schema->hasTable('KpiTuyenSinhXepHang')) {
            return;
        }

        $schema->create('KpiTuyenSinhXepHang', function (Blueprint $table) {
            $table->increments('Id');
            $table->string('LoaiKy', 10);
            $table->unsignedTinyInteger('STT');
            $table->string('Ten', 150)->nullable();
            $table->string('PhongBan', 150)->nullable();
            $table->unsignedInteger('SoLuong')->default(0);
            $table->dateTime('NgayTao')->nullable();
            $table->dateTime('NgaySua')->nullable();

            $table->unique(['LoaiKy', 'STT'], 'UX_KpiTuyenSinhXepHang_Ky_STT');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('KpiTuyenSinhXepHang');
    }
};
