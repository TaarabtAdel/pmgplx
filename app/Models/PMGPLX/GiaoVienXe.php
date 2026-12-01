<?php

namespace App\Models\PMGPLX;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Xe gắn với giáo viên (danh mục) — thay GiaoVien.GhiChu. */
class GiaoVienXe extends Model
{
    protected $table = 'GiaoVien_Xe';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'MaGV',
        'BienSoXe',
        'IsMacDinh',
        'NgayTao',
        'NgaySua',
    ];

    protected $casts = [
        'IsMacDinh' => 'boolean',
        'NgayTao' => 'datetime',
        'NgaySua' => 'datetime',
    ];

    public function giaoVien(): BelongsTo
    {
        return $this->belongsTo(GiaoVien::class, 'MaGV', 'MaGV');
    }
}
