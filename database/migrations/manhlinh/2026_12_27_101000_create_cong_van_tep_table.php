<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->create('CongVanTep', function (Blueprint $table) {
            $table->increments('Id');
            $table->integer('CongVanId')->index();
            $table->foreign('CongVanId')->references('Id')->on('CongVan');
            $table->string('Nhom', 20);
            $table->string('TenTep');
            $table->string('DuongDan');
            $table->integer('NguoiTaoId');
            $table->dateTime('NgayTao');
            $table->integer('NguoiXoaId')->nullable();
            $table->dateTime('NgayXoa')->nullable();
        });

        $db = DB::connection($this->connection);
        $db->table('CongVanTep')->insertUsing(
            ['CongVanId', 'Nhom', 'TenTep', 'DuongDan', 'NguoiTaoId', 'NgayTao'],
            $db->table('CongVan')->whereNotNull('DuongDan')
                ->selectRaw("Id, 'scan', COALESCE(TenTep, 'Scan'), DuongDan, COALESCE(NguoiSuaId, NguoiTaoId), COALESCE(NgayCapNhat, NgayTao)")
        );
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('CongVanTep');
    }
};
