<?php

namespace App\Models\DaoTao;

use Illuminate\Database\Eloquent\Model;

/** Danh sách chăm sóc / mời học viên vào nhóm lớp (MANHLINH). */
class ChamSocHocVien extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'ChamSocHocVien';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    public const TRANG_THAI_MOI = [
        'Chưa vào nhóm',
        'Chưa liên lạc được',
        'Đã mời vào Zalo',
        'Đã vào nhóm',
        'Đã từ chối',
    ];

    public const TRANG_THAI_HO_SO = [
        'Thiếu hồ sơ',
        'Đủ hồ sơ',
        'Rút hoặc chuyển',
        'Rút',
        'Chuyển',
    ];

    protected $fillable = [
        'CCCD',
        'Ngay',
        'Hang',
        'Khoa',
        'HoTen',
        'SDT',
        'TuyenSinh',
        'NgaySinh',
        'DiaChi',
        'SttFile',
        'SheetNguon',
        'TrangThaiMoiHV',
        'TrangThaiHoSo',
        'GhiChu',
        'NgayCapNhat',
        'NguoiTaoId',
        'NguoiSuaId',
        'NgayTao',
        'NgaySua',
    ];

    protected $casts = [
        'Ngay' => 'date',
        'NgaySinh' => 'date',
        'NgayCapNhat' => 'datetime',
        'NgayTao' => 'datetime',
        'NgaySua' => 'datetime',
        'SttFile' => 'integer',
    ];
}
