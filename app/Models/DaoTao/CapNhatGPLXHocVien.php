<?php

namespace App\Models\DaoTao;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Cập nhật GPLX học viên. Bảng CapNhatGPLXHocVien (MANHLINH) chỉ giữ MaDK + trạng thái / số GPLX mới;
 * thông tin học viên và GPLX đã có lấy từ NguoiLX / NguoiLX_HoSo (PMGPLX) theo MaDK — không sửa DB GPLX_BAN_MOI.
 */
class CapNhatGPLXHocVien extends Model
{
    protected $connection = 'sqlsrv_manhlinh';

    protected $table = 'CapNhatGPLXHocVien';

    protected $primaryKey = 'Id';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = [
        'MaDK',
        'MaKhoaHoc',
        'DaTotNghiep',
        'DaCapNhatGPLX',
        'NgayCapNhatGPLX',
        'DaXuLy',
        'SoGPLX',
        'HangGPLX',
        'NgayCapGPLX',
        'NgayHHGPLX',
        'NoiCapGPLX',
        'KetQua',
        'GhiChu',
        'NguoiTaoId',
        'NgayTao',
        'NgayCapNhat',
    ];

    protected $casts = [
        'DaTotNghiep' => 'boolean',
        'DaCapNhatGPLX' => 'boolean',
        'DaXuLy' => 'boolean',
        'NgayCapNhatGPLX' => 'datetime',
        'NgayCapGPLX' => 'date',
        'NgayHHGPLX' => 'date',
        'NgayTao' => 'datetime',
        'NgayCapNhat' => 'datetime',
    ];

    /** PMGPLX: NguoiLX_HoSo.KetLuanCSDT = 1 (Đạt). */
    public static function daTotNghiepTuHoSo(?object $hoSoRow): bool
    {
        if ($hoSoRow === null) {
            return false;
        }

        return (int) ($hoSoRow->KetLuanCSDT ?? 0) === 1;
    }

    /** Hiển thị / lọc: đã tốt nghiệp thủ công (DaTotNghiep) hoặc KetLuanCSDT = 1. */
    public static function daTotNghiepHienThi(?object $hoSoRow, bool $daTotNghiep): bool
    {
        return $daTotNghiep || self::daTotNghiepTuHoSo($hoSoRow);
    }

    /**
     * @param  array<string, mixed>  $thayDoi
     */
    public function capNhatTrangThai(array $thayDoi): void
    {
        $now = Carbon::now();
        $daCapCu = (bool) $this->DaCapNhatGPLX;

        if (array_key_exists('DaCapNhatGPLX', $thayDoi) && (bool) $thayDoi['DaCapNhatGPLX'] !== $daCapCu) {
            $this->DaCapNhatGPLX = (bool) $thayDoi['DaCapNhatGPLX'];
            $this->NgayCapNhatGPLX = $this->DaCapNhatGPLX ? $now : null;
        }

        $this->fill(array_diff_key($thayDoi, array_flip(['DaCapNhatGPLX'])));
        $this->NgayCapNhat = $now;
        $this->save();
    }

    public function boSung(): HasOne
    {
        return $this->hasOne(CapNhatGPLXHocVienBoSung::class, 'CapNhatGPLXHocVienId', 'Id');
    }
}
