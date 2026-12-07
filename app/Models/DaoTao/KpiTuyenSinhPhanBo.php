<?php

namespace App\Models\DaoTao;

use Illuminate\Database\Eloquent\Model;

/** Phân bổ mục tiêu hồ sơ / ngày theo ban trong một quý. */
class KpiTuyenSinhPhanBo extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'KpiTuyenSinhPhanBo';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'Nam',
        'Quy',
        'BanKey',
        'MucTieuNgay',
        'NgayTao',
        'NgaySua',
    ];

    protected $casts = [
        'Nam' => 'integer',
        'Quy' => 'integer',
        'MucTieuNgay' => 'integer',
        'NgayTao' => 'datetime',
        'NgaySua' => 'datetime',
    ];
}
