<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CongVanMauSeeder extends Seeder
{
    public function run(): void
    {
        $cases = [
            ['Phòng Quản lý đào tạo', 'Đề nghị báo cáo số lượng học viên theo từng hạng giấy phép lái xe', 'Báo cáo tình hình tuyển sinh và số lượng học viên đang đào tạo'],
            ['Trung tâm Sát hạch An Bình', 'Thông báo lịch sát hạch dự kiến và đề nghị rà soát hồ sơ các học viên đủ điều kiện dự thi trong đợt sát hạch tiếp theo', 'Đăng ký danh sách học viên tham dự kỳ sát hạch'],
            ['Ban An toàn giao thông', 'Kế hoạch tuyên truyền an toàn giao thông trong dịp lễ', 'Kế hoạch tổ chức chuyên đề lái xe an toàn'],
            ['Phòng Kỹ thuật', 'Đề nghị kiểm tra thiết bị giám sát thời gian và quãng đường thực hành lái xe', 'Thông báo lịch kiểm tra thiết bị DAT trên xe tập lái'],
            ['Phòng Tổ chức', 'Mời tham dự hội nghị tập huấn nghiệp vụ giáo viên', 'Cử giáo viên tham dự hội nghị tập huấn nghiệp vụ'],
            ['Ban Quản lý sân tập', 'Thông báo bảo trì sân tập lái và điều chỉnh lịch sử dụng sân', 'Xác nhận lịch sử dụng sân tập sau bảo trì'],
        ];
        $db = DB::connection('sqlsrv_manhlinh');
        $db->transaction(function () use ($db, $cases) {
            foreach ($cases as $i => [$unit, $request, $reply]) {
                $day = today()->subDays($i * 2);
                $stage = [0, 1, 1, 2, 0, 2][$i];
                foreach (['den', 'di'] as $type) {
                    $incoming = $type === 'den';
                    $number = sprintf('MAU-%s-%03d', $incoming ? 'DEN' : 'DI', $i + 1);
                    if ($db->table('CongVan')->where('Loai', $type)->where('SoKyHieu', $number)->exists()) {
                        continue;
                    }
                    $db->table('CongVan')->insert([
                        'Loai' => $type,
                        'SoKyHieu' => $number,
                        'NgayBanHanh' => $day->copy()->subDays($incoming ? 1 : 0)->toDateString(),
                        'NoiDung' => $incoming ? $request : $reply,
                        'GhiChu' => 'Dữ liệu mẫu Văn Thư · Chỉ dùng để xem thử.',
                        'NguoiTaoId' => 0, // Dữ liệu hệ thống, không gán cho nhân viên.
                        'NgayTao' => now(),
                    ] + ($incoming ? [
                        'CoQuan' => $unit,
                        'NgayNhan' => $day->toDateString(),
                        'NguoiNhan' => 'Lê Minh Anh',
                        'NguoiXuLy' => $stage ? 'Trần Quốc Huy' : null,
                        'HanXuLy' => $day->copy()->addDays($i === 2 ? 2 : 10)->toDateString(),
                        'TrangThai' => ['Mới nhận', 'Đang xử lý', 'Đã hoàn thành'][$stage],
                    ] : [
                        'NguoiKy' => 'Nguyễn Minh Hải',
                        'NoiNhan' => $unit,
                        'DonViLuu' => 'Phòng Hành chính',
                        'SoBan' => 2 + $i % 3,
                        'NgayChuyen' => $stage ? $day->toDateString() : null,
                        'KyNhan' => $stage === 2 ? 'Phạm Thanh Hà' : null,
                        'TrangThai' => ['Chờ chuyển', 'Đã chuyển', 'Đã ký nhận'][$stage],
                    ]));
                }
            }
        });
    }
}
