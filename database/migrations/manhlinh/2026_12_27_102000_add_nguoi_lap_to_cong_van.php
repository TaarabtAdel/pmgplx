<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlsrv_manhlinh';

    public function up(): void
    {
        Schema::connection($this->connection)->table('CongVan', function (Blueprint $table) {
            $table->string('NguoiLap')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('CongVan', function (Blueprint $table) {
            $table->dropColumn('NguoiLap');
        });
    }
};
