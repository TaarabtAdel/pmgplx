<?php

namespace App\Models\DaoTao;

use Illuminate\Database\Eloquent\Model;

/** Tiêu đề phụ dùng chung cho một kỳ của bảng xếp hạng KPI tuyển sinh. */
class KpiTuyenSinhXepHangTieuDe extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'KpiTuyenSinhXepHangTieuDe';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'LoaiKy',
        'TieuDePhu',
        'NgayTao',
        'NgaySua',
    ];

    protected $casts = [
        'NgayTao' => 'datetime',
        'NgaySua' => 'datetime',
    ];
}
