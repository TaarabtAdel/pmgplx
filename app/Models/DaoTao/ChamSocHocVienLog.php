<?php

namespace App\Models\DaoTao;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log thay đổi trạng thái / ghi chú chăm sóc học viên (MANHLINH). */
class ChamSocHocVienLog extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'ChamSocHocVienLog';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    public const TRUONG_TT_MOI = 'TrangThaiMoiHV';

    public const TRUONG_TT_HO_SO = 'TrangThaiHoSo';

    public const TRUONG_GHI_CHU = 'GhiChu';

    public const NHAN_TRUONG = [
        self::TRUONG_TT_MOI => 'TT mời HV',
        self::TRUONG_TT_HO_SO => 'TT hồ sơ',
        self::TRUONG_GHI_CHU => 'Ghi chú',
    ];

    protected $fillable = [
        'ChamSocHocVienId',
        'Truong',
        'GiaTriCu',
        'GiaTriMoi',
        'NguoiCapNhatId',
        'TenNguoiCapNhat',
        'NgayCapNhat',
    ];

    protected $casts = [
        'NgayCapNhat' => 'datetime',
        'ChamSocHocVienId' => 'integer',
        'NguoiCapNhatId' => 'integer',
    ];

    public function chamSoc(): BelongsTo
    {
        return $this->belongsTo(ChamSocHocVien::class, 'ChamSocHocVienId', 'Id');
    }

    public function nhanTruong(): string
    {
        return self::NHAN_TRUONG[$this->Truong] ?? $this->Truong;
    }
}
