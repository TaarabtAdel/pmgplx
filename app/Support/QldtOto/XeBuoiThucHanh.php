<?php

namespace App\Support\QldtOto;

use App\Support\PMGPLX\LichExcelBienSo;
use App\Support\PMGPLX\LichExcelCellStyle;

final class XeBuoiThucHanh
{
    /** @return array{noi_dung: string, bien_so: string} */
    public static function resolve(object $buoi, ?string $xeTuDong): array
    {
        $noiDung = trim((string) ($buoi->NoiDung ?? ''));
        $bienSo = trim((string) ($buoi->BienSoXe ?? ''));
        if (LichExcelCellStyle::containsTuDong($noiDung)) {
            $xe = LichExcelBienSo::normalize((string) $xeTuDong);
            if ($xe === '') {
                $xe = LichExcelBienSo::extractFromTuDong($noiDung) ?? '';
            }
            if ($xe !== '') {
                $bienSo = $xe;
                $label = preg_replace('/^(\d{2}[A-Z])(\d{3})(\d{2})$/', '$1-$2.$3', $xe);
                $noiDung = 'TỰ ĐỘNG '.$label;
            }
        }

        return ['noi_dung' => $noiDung, 'bien_so' => $bienSo];
    }
}
