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
        if ($schema->hasTable('KpiTuyenSinhXepHangTieuDe')) {
            return;
        }

        $schema->create('KpiTuyenSinhXepHangTieuDe', function (Blueprint $table) {
            $table->increments('Id');
            $table->string('LoaiKy', 10)->unique('UX_KpiTuyenSinhXepHangTieuDe_LoaiKy');
            $table->string('TieuDePhu', 300)->nullable();
            $table->dateTime('NgayTao')->nullable();
            $table->dateTime('NgaySua')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('KpiTuyenSinhXepHangTieuDe');
    }
};
