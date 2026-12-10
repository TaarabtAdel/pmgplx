<?php

namespace App\Models\DaoTao;

use Illuminate\Database\Eloquent\Model;

/** Tên hiển thị tạm cho từng khoá dự kiến theo năm báo cáo. */
class TienDoDuKienTenKhoaTam extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'TienDoDuKienTenKhoaTam';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'Nam',
        'LoaiKhoaId',
        'ThuTuDuKien',
        'TenKhoaTam',
        'NgayTao',
        'NgayCapNhat',
    ];

    protected $casts = [
        'Nam' => 'integer',
        'LoaiKhoaId' => 'integer',
        'ThuTuDuKien' => 'integer',
        'NgayTao' => 'datetime',
        'NgayCapNhat' => 'datetime',
    ];
}
