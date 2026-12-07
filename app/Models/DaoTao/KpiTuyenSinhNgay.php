<?php

namespace App\Models\DaoTao;

use Illuminate\Database\Eloquent\Model;

/** Số hồ sơ thực nhận theo ngày / ban. */
class KpiTuyenSinhNgay extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'KpiTuyenSinhNgay';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'Ngay',
        'BanKey',
        'SoHoSo',
        'NgayTao',
        'NgaySua',
    ];

    protected $casts = [
        'Ngay' => 'date',
        'SoHoSo' => 'integer',
        'NgayTao' => 'datetime',
        'NgaySua' => 'datetime',
    ];
}
