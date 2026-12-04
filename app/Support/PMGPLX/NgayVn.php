<?php

namespace App\Support\PMGPLX;

class NgayVn
{
    /**
     * Format ngày sang d/m/Y (kiểu VN).
     *
     * Hỗ trợ: yyyymmdd / ddmmyyyy (8 số), Y-m-d, d/m/Y sẵn có.
     * Không dùng Carbon::parse với chuỗi có dấu «/» (tránh hiểu nhầm m/d/Y → đảo ngày/tháng).
     *
     * @param  string|\DateTimeInterface|null  $value
     * @param  'ddmmyyyy'|'yyyymmdd'  $storedAs  chỉ áp dụng khi chuỗi đúng 8 chữ số
     */
    public static function format(string|\DateTimeInterface|null $value, string $storedAs = 'yyyymmdd'): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        $ns = trim((string) $value);
        if ($ns === '') {
            return '';
        }

        // Đã là d/m/Y — giữ nguyên (chuẩn hoá 0-pad), không parse lại kiểu Mỹ.
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $ns, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%02d/%02d/%04d', $d, $mo, $y);
            }

            return $ns;
        }

        // Y-m-d hoặc Y-m-d H:i:s
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $ns, $m)) {
            return $m[3].'/'.$m[2].'/'.$m[1];
        }

        if (strlen($ns) === 8 && ctype_digit($ns)) {
            if ($storedAs === 'ddmmyyyy') {
                return substr($ns, 0, 2).'/'.substr($ns, 2, 2).'/'.substr($ns, 4, 4);
            }

            // yyyymmdd
            return substr($ns, 6, 2).'/'.substr($ns, 4, 2).'/'.substr($ns, 0, 4);
        }

        return $ns;
    }
}
