<?php

namespace App\Models\DaoTao;

use Illuminate\Database\Eloquent\Model;

/** Phân công khoá chăm sóc cho nhân viên (MANHLINH). */
class ChamSocPhanCongKhoa extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'ChamSocPhanCongKhoa';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'NguoiDungId',
        'Khoa',
        'NguoiGanId',
        'NgayGan',
    ];

    protected $casts = [
        'NguoiDungId' => 'integer',
        'NguoiGanId' => 'integer',
        'NgayGan' => 'datetime',
    ];
}
