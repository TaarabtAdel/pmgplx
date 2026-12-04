<?php

namespace Database\Seeders;

use App\Models\NhanSu\NhanSu;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Seed nhân sự từ sheet GV file «Xe, giáo viên Mạnh Linh.xlsx» (71 GV).
 *
 * Map: Họ đệm+Tên → HoTen | Ngày sinh → NgaySinh | Số CCCD → CCCD | Nơi cư trú → DiaChi
 * Mặc định: LoaiNhanVien=chinh, CoThoiHan=false; HĐ thử việc / chính thức = null (Excel không có).
 * Upsert theo CCCD (bỏ qua bản đã xoá mềm). Chạy lại an toàn.
 *
 *   php artisan db:seed --class=NhanSuGiaoVienSeeder --force
 */
class NhanSuGiaoVienSeeder extends Seeder
{
    /**
     * @var list<array{0: string, 1: ?string, 2: ?string, 3: ?string}>
     * [HoTen, NgaySinh d/m/Y, CCCD, DiaChi]
     */
    private const DU_LIEU = [
            ['Hoàng Thế Anh', '27/07/1985', '045085005223', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Thế Anh', '10/10/1987', '045087006567', 'Xã Cửa Tùng, Tỉnh Quảng Trị'],
            ['Phạm Văn Ban', '20/12/1987', '045087006207', 'Xã Cửa Việt, Tỉnh Quảng Trị'],
            ['Nguyễn Mạnh Cường', '25/07/1988', '045088000627', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Trương Xuân Đông', '18/09/1996', '045096003813', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Hoàng Ngọc Hà', '25/10/1993', '045193007466', 'Xã Hướng Hiệp, Tỉnh Quảng Trị'],
            ['Trần Hải Hà', '10/01/1982', '044082008783', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Kiều Hưng', '11/06/1989', '045089000683', 'Xã Gio Linh, Tỉnh Quảng Trị'],
            ['Mai Thị Lệ Huyền', '16/05/1995', '045195008475', 'Xã Cửa Việt, Tỉnh Quảng Trị'],
            ['Trương Hoàng Linh', '01/10/1987', '042087001043', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Cửu Phúc', '04/07/1997', '045097000129', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Trần Linh Phương', '23/09/1990', '045090000379', 'Xã Diên Sanh, Tỉnh Quảng Trị'],
            ['Ngô Văn Quế', '05/07/1982', '045082000871', 'Phường Quảng Trị, Tỉnh Quảng Trị'],
            ['Nguyễn Nhật Tân', '24/09/1990', '045090007461', 'Xã Cam Lộ, Tỉnh Quảng Trị'],
            ['Lê Hồng Thái', '09/10/1985', '045085008250', 'Xã Vĩnh Linh, Tỉnh Quảng Trị'],
            ['Lê Văn Thành', '05/05/1969', '045069005173', 'Xã Cửa Tùng, Tỉnh Quảng Trị'],
            ['Nguyễn Đình Thương', '10/07/1982', '045082000965', 'Xã Gio Linh, Tỉnh Quảng Trị'],
            ['Hoàng Thùy Trang', '15/11/1991', '045191004131', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Đỗ Minh Tứ', '01/08/1982', '045082007620', 'Xã Vĩnh Linh, Tỉnh Quảng Trị'],
            ['Nguyễn Thiên Thanh', '20/04/1988', '045088000289', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Lê Văn Thông', '20/02/2000', '045200007256', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Trương Văn Thái Sơn', '04/01/1999', '045099005769', 'Xã Nam Cửa Việt, Tỉnh Quảng Trị'],
            ['Trần Ngọc Công', '19/11/1989', '045089009031', 'Xã Cồn Tiên, Tỉnh Quảng Trị'],
            ['Nguyễn Đức Lưỡng', '28/06/1967', '045067005817', 'Xã Cam Lộ, Tỉnh Quảng Trị'],
            ['Nguyễn Long Khang', '01/10/1994', '045094006889', 'Xã Hiếu Giang, Tỉnh Quảng Trị'],
            ['Lê Thành Nhân', '06/03/1999', '045099005394', 'Xã Nam Cửa Việt, Tỉnh Quảng Trị'],
            ['Hoàng Hải', '03/10/1997', '045097002964', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Lê Văn Thiên', '25/02/1983', '045083007151', 'Xã Cồn Tiên, Tỉnh Quảng Trị'],
            ['Trần Thái Sơn', '08/03/1980', '045080006759', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Tiến Lợi', '22/12/1985', '045085004843', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Trần Văn Thiện', '07/01/1999', '045099008170', 'Xã Cam Lộ, Tỉnh Quảng Trị'],
            ['Nguyễn Văn Phát', '27/02/1975', '045075005733', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Khánh Bình', '16/04/1991', '045091005128', 'Xã Diên Sanh, Tỉnh Quảng Trị'],
            ['Phạm Hải Quân', '19/02/1989', '045089006761', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Phan Thanh Quang', '10/02/1977', '045077008595', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Hồ Ngọc Nhuận', '28/02/1979', '045079002814', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Lê Văn Hòa', '19/08/1972', '045072013892', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Hoàng Nhân Thiện', '15/08/1999', '045099003477', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Quang Năm', '10/03/1993', '045093008057', 'Xã Cửa Việt, Tỉnh Quảng Trị'],
            ['Nguyễn Ngọc Tuấn', '17/12/1982', '045082008168', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Đoàn Phước Hùng', '16/09/1989', '046089012621', 'Xã Vĩnh Linh, Tỉnh Quảng Trị'],
            ['Nguyễn Quang Thông', '09/02/1987', '045087009383', 'Xã Vĩnh Thủy, Tỉnh Quảng Trị'],
            ['Trần Văn Hải', '16/06/1976', '045076008223', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Phạm Phương Bắc', '20/03/1988', '031088021367', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Trần Bá Hậu', '09/10/1991', '045091008677', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Phan Thanh Nguyên', '02/02/1998', '045098005182', 'Xã Cồn Tiên, Tỉnh Quảng Trị'],
            ['Nguyễn Minh Khương', '02/11/1964', '042064007143', 'Xã Hiếu Giang, Tỉnh Quảng Trị'],
            ['Trần Phúc Đức', '03/07/1994', '045094005513', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Đức Sinh', '23/11/1985', '045085002750', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Lê Quyết Tiến', '02/01/1986', '066086016160', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Công Việt Hoàng', '15/08/1994', '044094003321', 'Phường Đông Sơn, Tỉnh Quảng Trị'],
            ['Lê Văn Thành', '15/08/1984', '045084003651', 'Xã Tân Lập, Tỉnh Quảng Trị'],
            ['Võ Tâm', '03/08/1991', '045091008307', 'Xã Khe Sanh, Tỉnh Quảng Trị'],
            ['Trần Thanh Phước', '18/10/1992', '045092007676', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Trần Văn Anh', '12/02/1984', '045084007033', 'Xã Cửa Việt, Tỉnh Quảng Trị'],
            ['Nguyễn Đức Trí', '20/05/1982', '045082007340', 'Xã Gio Linh, Tỉnh Quảng Trị'],
            ['Trần Thanh', '28/08/1992', '045092003329', 'Xã Hiếu Giang, Tỉnh Quảng Trị'],
            ['Lê Văn Phước Anh', '04/09/1993', '045093000694', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Hoài Nam', '10/02/1996', '045096000576', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Nguyễn Minh Nhật', '06/02/1993', '045093003719', 'Xã Nam Cửa Việt, Tỉnh Quảng Trị'],
            ['Nguyễn Ngọc Hải', '18/11/1994', '045094008007', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Hồ Thị Tuyết Nhung', '13/10/1999', '045199001770', 'Phường Đông Hà, Tỉnh Quảng Trị'],
            ['Hoàng Trung Hà', '13/08/1975', '045075005202', 'Phường Nam Đông Hà, Tỉnh Quảng Trị'],
            ['Trần Văn Hợp', '18/02/1981', '040081030534', 'Phường Nam Đông Hà, tỉnh Quảng Trị'],
            ['Ngô Phương Nam', '26/02/1995', '045095003859', 'Phường Nam Đông Hà, tỉnh Quảng Trị'],
            ['Nguyễn Duy Trinh', '15/05/1987', '045087006794', 'Xã Hiếu Giang, tỉnh Quảng Trị'],
            ['Nguyễn Thanh Lai', '13/05/1979', '045079000721', 'Xã Cam Lộ, tỉnh Quảng Trị'],
            ['Phùng Mạnh Lý', '21/01/1971', '042071007800', 'Phường Nam Đông Hà, tỉnh Quảng Trị'],
            ['Bùi Văn Độ', '20/11/1987', '045087006304', 'Xã Hiếu Giang, tỉnh Quảng Trị'],
            ['Phạm Văn Thành', '01/10/1971', '045071009965', 'Phường Đông Hà, tỉnh Quảng Trị'],
            ['Nguyễn Tài Tâm', '08/05/1990', '045090003116', 'Phường Đông Hà, tỉnh Quảng Trị'],
    ];

    public function run(): void
    {
        $now = now();
        $them = 0;
        $capNhat = 0;
        $boQua = 0;

        foreach (self::DU_LIEU as $row) {
            [$hoTen, $ngaySinhRaw, $cccd, $diaChi] = $row;
            $hoTen = trim((string) $hoTen);
            $cccd = $cccd !== null && $cccd !== '' ? preg_replace('/\D+/', '', (string) $cccd) : null;
            $diaChi = $diaChi !== null && trim((string) $diaChi) !== '' ? trim((string) $diaChi) : null;
            $ngaySinh = self::parseNgay($ngaySinhRaw);

            if ($hoTen === '') {
                $boQua++;

                continue;
            }

            $payload = [
                'HoTen' => $hoTen,
                'NgaySinh' => $ngaySinh,
                'CCCD' => $cccd,
                'DiaChi' => $diaChi,
                'CoThoiHan' => false,
                'LoaiNhanVien' => NhanSu::LOAI_CHINH,
                'NgayCapNhat' => $now,
            ];

            $existing = null;
            if ($cccd !== null && $cccd !== '') {
                $existing = NhanSu::withTrashed()->where('CCCD', $cccd)->first();
            }

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->fill($payload);
                $existing->save();
                $capNhat++;

                continue;
            }

            NhanSu::query()->create([
                ...$payload,
                'NgayHdThuViec' => null,
                'NgayHdChinhThuc' => null,
                'NgayTao' => $now,
            ]);
            $them++;
        }

        $this->command?->info("NhanSu giáo viên: thêm {$them}, cập nhật {$capNhat}, bỏ qua {$boQua}.");
    }

    private static function parseNgay(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        foreach (['d/m/Y', 'j/n/Y', 'd-m-Y', 'Y-m-d'] as $fmt) {
            $dt = Carbon::createFromFormat('!'.$fmt, $raw);
            if ($dt instanceof Carbon) {
                return $dt->format('Y-m-d');
            }
        }

        return null;
    }
}
