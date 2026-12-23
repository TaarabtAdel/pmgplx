<?php

namespace App\Models\NhanSu;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Hồ sơ nhân sự (MANHLINH.NhanSu) — soft delete qua NgayXoa. */
class NhanSu extends Model
{
    use SoftDeletes;

    public const DELETED_AT = 'NgayXoa';

    public const LOAI_CHINH = 'chinh';

    public const LOAI_LUU_LUONG = 'luu_luong';

    public const LOAI_NHAN_VIEN = [
        self::LOAI_CHINH => 'Chính',
        self::LOAI_LUU_LUONG => 'Khác',
    ];

    public const LOAI_HO_SO = [
        'CCCD',
        'Hợp đồng thử việc',
        'Hợp đồng lao động',
        'Bằng cấp',
        'Chứng chỉ',
        'Giấy khám sức khỏe',
    ];

    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'NhanSu';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'HoTen',
        'NgaySinh',
        'CCCD',
        'DiaChi',
        'NgayHdThuViec',
        'SoHdThuViec',
        'NgayHdChinhThuc',
        'SoHdChinhThuc',
        'CoThoiHan',
        'LoaiNhanVien',
        'NguoiTaoId',
        'NguoiSuaId',
        'NgayTao',
        'NgayCapNhat',
        'NgayXoa',
    ];

    protected $casts = [
        'NgaySinh' => 'date',
        'NgayHdThuViec' => 'date',
        'NgayHdChinhThuc' => 'date',
        'CoThoiHan' => 'boolean',
        'NgayTao' => 'datetime',
        'NgayCapNhat' => 'datetime',
        'NgayXoa' => 'datetime',
    ];

    public function nhanLoaiNhanVien(): string
    {
        return self::LOAI_NHAN_VIEN[$this->LoaiNhanVien] ?? (string) $this->LoaiNhanVien;
    }
}
