<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->create('CongVan', function (Blueprint $table) {
            $table->increments('Id');
            $table->string('Loai', 3);
            $table->string('SoKyHieu', 100);
            $table->date('NgayBanHanh');
            $table->text('NoiDung');
            $table->string('TrangThai', 50);
            foreach (['CoQuan', 'NguoiNhan', 'NguoiXuLy', 'NguoiKy', 'DonViLuu', 'KyNhan', 'TenTep', 'DuongDan'] as $cot) {
                $table->string($cot)->nullable();
            }
            $table->text('NoiNhan')->nullable();
            $table->integer('SoBan')->nullable();
            $table->date('NgayNhan')->nullable();
            $table->date('HanXuLy')->nullable();
            $table->date('NgayChuyen')->nullable();
            $table->text('GhiChu')->nullable();
            $table->integer('NguoiTaoId');
            $table->integer('NguoiSuaId')->nullable();
            $table->dateTime('NgayTao');
            $table->dateTime('NgayCapNhat')->nullable();
            $table->dateTime('NgayXoa')->nullable();
            $table->index(['Loai', 'NgayXoa', 'NgayNhan']);
            $table->index(['Loai', 'NgayXoa', 'NgayBanHanh']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('CongVan');
    }
};
