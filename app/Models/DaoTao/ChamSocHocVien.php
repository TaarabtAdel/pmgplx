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
        'Chưa liên lạc được',
        'Đã mời vào Zalo',
        'Đã vào nhóm',
        'Đã từ chối',
    ];

    /** TT hồ sơ tạm thời do NV chăm sóc chọn. */
    public const TRANG_THAI_HO_SO_RUT = 'Rút';

    /** TT hồ sơ sau tổng hợp (HV đã «Rút» nhưng không còn trên file cập nhật). */
    public const TRANG_THAI_HO_SO_DA_RUT = 'Đã rút';

    public const TRANG_THAI_HO_SO = [
        'Thiếu hồ sơ',
        'Đủ hồ sơ',
        'Rút',
        'Chuyển',
        'Đã rút',
    ];

    /** Dropdown trên màn danh sách chăm sóc (không gồm «Đã rút»). */
    public const TRANG_THAI_HO_SO_CHAM_SOC = [
        'Thiếu hồ sơ',
        'Đủ hồ sơ',
        'Rút',
        'Chuyển',
    ];

    /** Thứ tự sắp xếp khi tổng hợp / báo cáo. */
    public const THU_TU_TT_HO_SO = [
        'Thiếu hồ sơ' => 1,
        'Đủ hồ sơ' => 2,
        'Rút' => 3,
        'Chuyển' => 4,
        'Đã rút' => 5,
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
        'anh_the',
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
