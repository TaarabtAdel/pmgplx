<?php

namespace App\Models\DaoTao;

use Illuminate\Database\Eloquent\Model;

/** Một vị trí cấu hình trong bảng xếp hạng KPI tuyển sinh theo kỳ. */
class KpiTuyenSinhXepHang extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'KpiTuyenSinhXepHang';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'LoaiKy',
        'STT',
        'Ten',
        'PhongBan',
        'SoLuong',
        'NgayTao',
        'NgaySua',
    ];

    protected $casts = [
        'STT' => 'integer',
        'SoLuong' => 'integer',
        'NgayTao' => 'datetime',
        'NgaySua' => 'datetime',
    ];
}
