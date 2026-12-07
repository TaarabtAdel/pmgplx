<?php

namespace App\Support\DaoTao;

use App\Models\DaoTao\KpiTuyenSinhNgay;
use App\Models\DaoTao\KpiTuyenSinhPhanBo;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/** Công thức & dữ liệu Bảng KPI Tuyển sinh. */
final class KpiTuyenSinh
{
    /** Hệ số KPI quý cố định theo nghiệp vụ (không dùng số ngày lịch thực tế). */
    public const KPI_SO_NGAY = 90;

    /** @var array<string, string> */
    public const BANS = [
        'dao_tao' => 'Phòng Đào tạo',
        'tuyen_sinh' => 'Tổ Tuyển sinh',
        'ttsh' => 'TTSH',
        'thuc_hanh' => 'Phòng Thực hành',
    ];

    /** Phân bổ mặc định / ngày khi quý chưa cấu hình. */
    public const PHAN_BO_MAC_DINH = [
        'dao_tao' => 1,
        'tuyen_sinh' => 1,
        'ttsh' => 1,
        'thuc_hanh' => 7,
    ];

    /**
     * @return array{nam: int, quy: int}
     */
    public static function normalizeQuy(?int $nam, ?int $quy): array
    {
        $now = now();
        $nam = $nam && $nam >= 2000 && $nam <= 2100 ? $nam : (int) $now->format('Y');
        $quy = $quy && $quy >= 1 && $quy <= 4 ? $quy : (int) ceil(((int) $now->format('n')) / 3);

        return ['nam' => $nam, 'quy' => $quy];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function khoangNgayQuy(int $nam, int $quy): array
    {
        $thangDau = ($quy - 1) * 3 + 1;
        $tu = Carbon::create($nam, $thangDau, 1)->startOfDay();
        $den = (clone $tu)->addMonths(2)->endOfMonth()->startOfDay();

        return [$tu, $den];
    }

    public static function nhanQuy(int $quy): string
    {
        return match ($quy) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            default => (string) $quy,
        };
    }

    /**
     * @return array<string, int>
     */
    public static function layPhanBo(int $nam, int $quy): array
    {
        $rows = KpiTuyenSinhPhanBo::query()
            ->where('Nam', $nam)
            ->where('Quy', $quy)
            ->get()
            ->keyBy('BanKey');

        $out = [];
        foreach (self::BANS as $key => $_) {
            $out[$key] = isset($rows[$key])
                ? max(0, (int) $rows[$key]->MucTieuNgay)
                : (int) (self::PHAN_BO_MAC_DINH[$key] ?? 0);
        }

        return $out;
    }

    /**
     * @param  array<string, int|string>  $phanBo
     * @return array<string, int>
     */
    public static function luuPhanBo(int $nam, int $quy, array $phanBo): array
    {
        $now = now();
        $clean = [];
        foreach (self::BANS as $key => $_) {
            $clean[$key] = max(0, (int) ($phanBo[$key] ?? 0));
            $row = KpiTuyenSinhPhanBo::query()
                ->where('Nam', $nam)
                ->where('Quy', $quy)
                ->where('BanKey', $key)
                ->first();
            if ($row) {
                $row->MucTieuNgay = $clean[$key];
                $row->NgaySua = $now;
                $row->save();
            } else {
                KpiTuyenSinhPhanBo::query()->create([
                    'Nam' => $nam,
                    'Quy' => $quy,
                    'BanKey' => $key,
                    'MucTieuNgay' => $clean[$key],
                    'NgayTao' => $now,
                    'NgaySua' => $now,
                ]);
            }
        }

        return $clean;
    }

    /**
     * @param  array<string, int|string>  $soTheoBan
     */
    public static function luuNgay(Carbon|string $ngay, array $soTheoBan): void
    {
        $ngay = Carbon::parse($ngay)->startOfDay();
        $now = now();
        foreach (self::BANS as $key => $_) {
            $so = max(0, (int) ($soTheoBan[$key] ?? 0));
            $row = KpiTuyenSinhNgay::query()
                ->whereDate('Ngay', $ngay->toDateString())
                ->where('BanKey', $key)
                ->first();
            if ($row) {
                $row->SoHoSo = $so;
                $row->NgaySua = $now;
                $row->save();
            } else {
                KpiTuyenSinhNgay::query()->create([
                    'Ngay' => $ngay->toDateString(),
                    'BanKey' => $key,
                    'SoHoSo' => $so,
                    'NgayTao' => $now,
                    'NgaySua' => $now,
                ]);
            }
        }
    }

    /**
     * @return array<string, int>
     */
    public static function laySoTheoNgay(Carbon|string $ngay): array
    {
        $ngay = Carbon::parse($ngay)->toDateString();
        $rows = KpiTuyenSinhNgay::query()
            ->whereDate('Ngay', $ngay)
            ->get()
            ->keyBy('BanKey');

        $out = [];
        foreach (self::BANS as $key => $_) {
            $out[$key] = isset($rows[$key]) ? max(0, (int) $rows[$key]->SoHoSo) : 0;
        }

        return $out;
    }

    /**
     * @return array{
     *   nam: int,
     *   quy: int,
     *   quy_nhan: string,
     *   tu_ngay: string,
     *   den_ngay: string,
     *   bans: array<string, string>,
     *   phan_bo: array<string, int>,
     *   muc_tieu_moi_ngay: int,
     *   kpi_ca_quy: int,
     *   kpi_ban_quy: array<string, int>,
     *   phan_tram_phan_bo: array<string, float>,
     *   hang: list<array{ngay: string, ngay_hien_thi: string, theo_ban: array<string, int>, tong: int, co_du_lieu: bool, danh_gia: bool, dat: bool|null}>,
     *   tong_theo_ban: array<string, int>,
     *   tong_ho_so_quy: int,
     *   ti_le_hoan_thanh: float,
     *   xep_hang: list<array{ban_key: string, ten: string, tong: int, kpi: int, ti_le: float}>
     * }
     */
    public static function build(int $nam, int $quy): array
    {
        [$tu, $den] = self::khoangNgayQuy($nam, $quy);
        $phanBo = self::layPhanBo($nam, $quy);
        $mucTieuNgay = array_sum($phanBo);
        $kpiCaQuy = $mucTieuNgay * self::KPI_SO_NGAY;

        $kpiBanQuy = [];
        $phanTramPhanBo = [];
        foreach ($phanBo as $key => $mt) {
            $kpiBanQuy[$key] = $mt * self::KPI_SO_NGAY;
            $phanTramPhanBo[$key] = $mucTieuNgay > 0 ? round($mt * 100 / $mucTieuNgay, 1) : 0.0;
        }

        $rowsDb = KpiTuyenSinhNgay::query()
            ->whereBetween('Ngay', [$tu->toDateString(), $den->toDateString()])
            ->get();

        /** @var array<string, array<string, int>> $map ngay => ban => so */
        $map = [];
        foreach ($rowsDb as $row) {
            $d = Carbon::parse($row->Ngay)->toDateString();
            $map[$d][$row->BanKey] = max(0, (int) $row->SoHoSo);
        }

        $hang = [];
        $tongTheoBan = array_fill_keys(array_keys(self::BANS), 0);
        $tongHoSoQuy = 0;
        $homNay = now()->startOfDay();

        foreach (CarbonPeriod::create($tu, $den) as $day) {
            /** @var Carbon $day */
            $d = $day->toDateString();
            $theoBan = [];
            $tong = 0;
            $coDuLieu = isset($map[$d]);
            foreach (self::BANS as $key => $_) {
                $so = (int) ($map[$d][$key] ?? 0);
                $theoBan[$key] = $so;
                $tong += $so;
                $tongTheoBan[$key] += $so;
            }
            $tongHoSoQuy += $tong;
            // Chỉ đánh giá ngày đã có dữ liệu hoặc đã qua / hôm nay (không gắn «Không đạt» cho ngày tương lai trống).
            $danhGia = $mucTieuNgay > 0 && ($coDuLieu || $day->lte($homNay));
            $hang[] = [
                'ngay' => $d,
                'ngay_hien_thi' => $day->format('d/m'),
                'theo_ban' => $theoBan,
                'tong' => $tong,
                'co_du_lieu' => $coDuLieu,
                'danh_gia' => $danhGia,
                'dat' => $danhGia ? ($tong >= $mucTieuNgay) : null,
            ];
        }

        $xepHang = [];
        foreach (self::BANS as $key => $ten) {
            $kpi = $kpiBanQuy[$key];
            $tong = $tongTheoBan[$key];
            $xepHang[] = [
                'ban_key' => $key,
                'ten' => $ten,
                'tong' => $tong,
                'kpi' => $kpi,
                'ti_le' => $kpi > 0 ? round($tong * 100 / $kpi, 1) : 0.0,
            ];
        }
        usort($xepHang, static fn ($a, $b) => $b['ti_le'] <=> $a['ti_le']);

        return [
            'nam' => $nam,
            'quy' => $quy,
            'quy_nhan' => self::nhanQuy($quy),
            'tu_ngay' => $tu->toDateString(),
            'den_ngay' => $den->toDateString(),
            'bans' => self::BANS,
            'phan_bo' => $phanBo,
            'muc_tieu_moi_ngay' => $mucTieuNgay,
            'kpi_ca_quy' => $kpiCaQuy,
            'kpi_ban_quy' => $kpiBanQuy,
            'phan_tram_phan_bo' => $phanTramPhanBo,
            'hang' => $hang,
            'tong_theo_ban' => $tongTheoBan,
            'tong_ho_so_quy' => $tongHoSoQuy,
            'ti_le_hoan_thanh' => $kpiCaQuy > 0 ? round($tongHoSoQuy * 100 / $kpiCaQuy, 1) : 0.0,
            'xep_hang' => $xepHang,
        ];
    }

    /**
     * Dashboard thống kê / so sánh năm.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public static function buildThongKe(array $filters): array
    {
        $now = now();
        $nam = self::chuanNam($filters['nam'] ?? null, (int) $now->format('Y'));

        $cheDo = self::chuanCheDo($filters['che_do'] ?? null);
        $quy = self::chuanQuy($filters['quy'] ?? null);
        $thang = self::chuanThang($filters['thang'] ?? null);

        [$tu, $den, $nhanKy] = self::khoangTheoCheDo(
            $nam,
            $cheDo,
            $quy,
            $thang,
            $filters['tu_ngay'] ?? null,
            $filters['den_ngay'] ?? null,
        );
        $chinh = self::tongHopKhoang($tu, $den, $nam, $cheDo);

        $namTongQuan = self::tongHopKhoang(
            Carbon::create($nam, 1, 1)->startOfDay(),
            Carbon::create($nam, 12, 31)->startOfDay(),
            $nam,
            'nam',
        );

        // Form so sánh riêng: năm A / năm B + kỳ riêng.
        $namA = self::chuanNam($filters['nam_a'] ?? null, $nam);
        $namB = self::chuanNam($filters['nam_b'] ?? null, $namA - 1);
        if ($namB === $namA) {
            $namB = $namA - 1;
        }

        $ssCheDo = self::chuanCheDo($filters['ss_che_do'] ?? null);
        $ssQuy = self::chuanQuy($filters['ss_quy'] ?? null);
        $ssThang = self::chuanThang($filters['ss_thang'] ?? null);

        [$tuA, $denA, $nhanKyA] = self::khoangTheoCheDo(
            $namA,
            $ssCheDo,
            $ssQuy,
            $ssThang,
            $filters['ss_tu_ngay'] ?? null,
            $filters['ss_den_ngay'] ?? null,
        );
        [$tuB, $denB] = self::doiNamKhoang($tuA, $denA, $namB);
        $nhanKyB = self::nhanKyDoiNam($nhanKyA, $namA, $namB);

        $soSanhA = self::tongHopKhoang($tuA, $denA, $namA, $ssCheDo);
        $soSanhB = self::tongHopKhoang($tuB, $denB, $namB, $ssCheDo);

        $deltaTong = $soSanhA['tong'] - $soSanhB['tong'];
        $deltaPct = $soSanhB['tong'] > 0
            ? round($deltaTong * 100 / $soSanhB['tong'], 1)
            : ($soSanhA['tong'] > 0 ? 100.0 : 0.0);

        return [
            'filters' => [
                'nam' => $nam,
                'che_do' => $cheDo,
                'quy' => $quy,
                'thang' => $thang,
                'tu_ngay' => $tu->toDateString(),
                'den_ngay' => $den->toDateString(),
                'nam_a' => $namA,
                'nam_b' => $namB,
                'ss_che_do' => $ssCheDo,
                'ss_quy' => $ssQuy,
                'ss_thang' => $ssThang,
                'ss_tu_ngay' => $tuA->toDateString(),
                'ss_den_ngay' => $denA->toDateString(),
            ],
            'nhan_ky' => $nhanKy,
            'nhan_ky_a' => $nhanKyA,
            'nhan_ky_b' => $nhanKyB,
            'bans' => self::BANS,
            'nam_tong_quan' => $namTongQuan,
            'chinh' => $chinh,
            'so_sanh_a' => $soSanhA,
            'so_sanh_b' => $soSanhB,
            'delta_tong' => $deltaTong,
            'delta_pct' => $deltaPct,
            'charts' => [
                'tong_quan' => [
                    'theo_thang' => self::chartMotNamTheoThang($namTongQuan),
                    'theo_ban' => self::chartMotNamTheoBan($namTongQuan),
                    'ty_trong' => self::chartTyTrong($namTongQuan),
                    'xu_huong_ky' => self::chartXuHuongMotNam($chinh, $cheDo),
                ],
                'so_sanh' => [
                    'theo_thang' => self::chartTheoThangNam($namA, $namB),
                    'theo_ban' => self::chartTheoBan($soSanhA, $soSanhB),
                    'xu_huong' => self::chartXuHuong($soSanhA, $soSanhB, $ssCheDo),
                ],
            ],
        ];
    }

    private static function chuanNam(mixed $nam, int $macDinh): int
    {
        $nam = (int) $nam;

        return $nam >= 2000 && $nam <= 2100 ? $nam : $macDinh;
    }

    private static function chuanCheDo(mixed $cheDo): string
    {
        $cheDo = (string) $cheDo;

        return in_array($cheDo, ['nam', 'quy', 'thang', 'khoang'], true) ? $cheDo : 'nam';
    }

    private static function chuanQuy(mixed $quy): int
    {
        $quy = (int) $quy;

        return $quy >= 1 && $quy <= 4 ? $quy : (int) ceil(((int) now()->format('n')) / 3);
    }

    private static function chuanThang(mixed $thang): int
    {
        $thang = (int) $thang;

        return $thang >= 1 && $thang <= 12 ? $thang : (int) now()->format('n');
    }

    private static function nhanKyDoiNam(string $nhanKyA, int $namA, int $namB): string
    {
        return str_replace((string) $namA, (string) $namB, $nhanKyA);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private static function khoangTheoCheDo(
        int $nam,
        string $cheDo,
        int $quy,
        int $thang,
        ?string $tuNgay,
        ?string $denNgay,
    ): array {
        if ($cheDo === 'quy') {
            [$tu, $den] = self::khoangNgayQuy($nam, $quy);

            return [$tu, $den, 'Quý '.self::nhanQuy($quy).'/'.$nam];
        }

        if ($cheDo === 'thang') {
            $tu = Carbon::create($nam, $thang, 1)->startOfDay();
            $den = (clone $tu)->endOfMonth()->startOfDay();

            return [$tu, $den, 'Tháng '.str_pad((string) $thang, 2, '0', STR_PAD_LEFT).'/'.$nam];
        }

        if ($cheDo === 'khoang') {
            try {
                $tu = Carbon::parse((string) $tuNgay)->startOfDay();
            } catch (\Throwable) {
                $tu = Carbon::create($nam, 1, 1)->startOfDay();
            }
            try {
                $den = Carbon::parse((string) $denNgay)->startOfDay();
            } catch (\Throwable) {
                $den = Carbon::create($nam, 12, 31)->startOfDay();
            }
            if ($den->lt($tu)) {
                [$tu, $den] = [$den, $tu];
            }

            return [$tu, $den, $tu->format('d/m/Y').' → '.$den->format('d/m/Y')];
        }

        $tu = Carbon::create($nam, 1, 1)->startOfDay();
        $den = Carbon::create($nam, 12, 31)->startOfDay();

        return [$tu, $den, 'Năm '.$nam];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function doiNamKhoang(Carbon $tu, Carbon $den, int $namMoi): array
    {
        $tuSs = $tu->copy()->year($namMoi);
        $denSs = $den->copy()->year($namMoi);
        // Tránh 29/02 năm không nhuận
        if ($tu->month === 2 && $tu->day === 29 && ! $tuSs->isLeapYear()) {
            $tuSs = Carbon::create($namMoi, 2, 28)->startOfDay();
        }
        if ($den->month === 2 && $den->day === 29 && ! $denSs->isLeapYear()) {
            $denSs = Carbon::create($namMoi, 2, 28)->startOfDay();
        }

        return [$tuSs, $denSs];
    }

    /**
     * @return array{
     *   nam: int,
     *   tu_ngay: string,
     *   den_ngay: string,
     *   tong: int,
     *   theo_ban: array<string, int>,
     *   kpi: int,
     *   ti_le: float,
     *   so_ngay: int,
     *   so_ngay_co_dl: int,
     *   so_ngay_dat: int,
     *   so_ngay_khong_dat: int,
     *   tb_ngay: float,
     *   series_ngay: list<array{ngay: string, label: string, tong: int, muc_tieu: int}>,
     *   series_thang: array<int, int>
     * }
     */
    private static function tongHopKhoang(Carbon $tu, Carbon $den, int $namHint, string $cheDo): array
    {
        $rowsDb = KpiTuyenSinhNgay::query()
            ->whereBetween('Ngay', [$tu->toDateString(), $den->toDateString()])
            ->get();

        /** @var array<string, array<string, int>> $map */
        $map = [];
        foreach ($rowsDb as $row) {
            $d = Carbon::parse($row->Ngay)->toDateString();
            $map[$d][$row->BanKey] = max(0, (int) $row->SoHoSo);
        }

        $phanBoCache = [];
        $theoBan = array_fill_keys(array_keys(self::BANS), 0);
        $tong = 0;
        $kpi = 0;
        $soNgayDat = 0;
        $soNgayKhongDat = 0;
        $soNgayCoDl = 0;
        $soNgay = 0;
        $seriesNgay = [];
        $seriesThang = array_fill(1, 12, 0);
        $homNay = now()->startOfDay();

        foreach (CarbonPeriod::create($tu, $den) as $day) {
            /** @var Carbon $day */
            $soNgay++;
            $d = $day->toDateString();
            $quy = (int) ceil($day->month / 3);
            $cacheKey = $day->year.'-'.$quy;
            if (! isset($phanBoCache[$cacheKey])) {
                $phanBoCache[$cacheKey] = array_sum(self::layPhanBo($day->year, $quy));
            }
            $mucTieu = $phanBoCache[$cacheKey];
            $kpi += $mucTieu;

            $tongNgay = 0;
            $coDl = isset($map[$d]);
            foreach (self::BANS as $key => $_) {
                $so = (int) ($map[$d][$key] ?? 0);
                $theoBan[$key] += $so;
                $tongNgay += $so;
            }
            $tong += $tongNgay;
            $seriesThang[$day->month] += $tongNgay;
            if ($coDl) {
                $soNgayCoDl++;
            }

            $danhGia = $mucTieu > 0 && ($coDl || $day->lte($homNay));
            if ($danhGia) {
                if ($tongNgay >= $mucTieu) {
                    $soNgayDat++;
                } else {
                    $soNgayKhongDat++;
                }
            }

            // Series ngày: luôn đưa khi kỳ ≤ ~100 ngày; còn lại gom ở chart layer
            $seriesNgay[] = [
                'ngay' => $d,
                'label' => $day->format('d/m'),
                'tong' => $tongNgay,
                'muc_tieu' => $mucTieu,
            ];
        }

        // KPI quý nghiệp vụ: nếu lọc đúng 1 quý dùng ×90; cả năm = tổng 4 quý ×90
        if ($cheDo === 'quy') {
            $kpi = array_sum(self::layPhanBo($namHint, (int) ceil($tu->month / 3))) * self::KPI_SO_NGAY;
        } elseif ($cheDo === 'nam') {
            $kpi = 0;
            for ($q = 1; $q <= 4; $q++) {
                $kpi += array_sum(self::layPhanBo($namHint, $q)) * self::KPI_SO_NGAY;
            }
        }

        return [
            'nam' => $namHint,
            'tu_ngay' => $tu->toDateString(),
            'den_ngay' => $den->toDateString(),
            'tong' => $tong,
            'theo_ban' => $theoBan,
            'kpi' => $kpi,
            'ti_le' => $kpi > 0 ? round($tong * 100 / $kpi, 1) : 0.0,
            'so_ngay' => $soNgay,
            'so_ngay_co_dl' => $soNgayCoDl,
            'so_ngay_dat' => $soNgayDat,
            'so_ngay_khong_dat' => $soNgayKhongDat,
            'tb_ngay' => $soNgayCoDl > 0 ? round($tong / $soNgayCoDl, 1) : 0.0,
            'series_ngay' => $seriesNgay,
            'series_thang' => $seriesThang,
        ];
    }

    /**
     * @param  array<string, mixed>  $namData
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private static function chartMotNamTheoThang(array $namData): array
    {
        $labels = [];
        for ($m = 1; $m <= 12; $m++) {
            $labels[] = 'T'.$m;
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Hồ sơ năm '.$namData['nam'],
                    'data' => array_values($namData['series_thang']),
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $namData
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private static function chartMotNamTheoBan(array $namData): array
    {
        $labels = array_values(self::BANS);
        $data = [];
        foreach (array_keys(self::BANS) as $key) {
            $data[] = (int) ($namData['theo_ban'][$key] ?? 0);
        }

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Năm '.$namData['nam'], 'data' => $data],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $chinh
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private static function chartXuHuongMotNam(array $chinh, string $cheDo): array
    {
        if ($cheDo === 'nam') {
            return self::chartMotNamTheoThang($chinh);
        }

        $labels = [];
        $data = [];
        $mucTieu = [];
        $points = $chinh['series_ngay'];
        if (count($points) > 100) {
            $bucket = [];
            $bucketM = [];
            $bucketL = [];
            foreach ($points as $pt) {
                $c = Carbon::parse($pt['ngay']);
                $key = $c->isoWeekYear.'-W'.str_pad((string) $c->isoWeek, 2, '0', STR_PAD_LEFT);
                $bucket[$key] = ($bucket[$key] ?? 0) + $pt['tong'];
                $bucketM[$key] = ($bucketM[$key] ?? 0) + $pt['muc_tieu'];
                if (! isset($bucketL[$key])) {
                    $bucketL[$key] = 'W'.$c->isoWeek;
                }
            }
            foreach ($bucket as $key => $val) {
                $labels[] = $bucketL[$key];
                $data[] = $val;
                $mucTieu[] = $bucketM[$key] ?? 0;
            }
        } else {
            foreach ($points as $pt) {
                $labels[] = $pt['label'];
                $data[] = $pt['tong'];
                $mucTieu[] = $pt['muc_tieu'];
            }
        }

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Thực nhận', 'data' => $data],
                ['label' => 'Mục tiêu ngày', 'data' => $mucTieu, 'borderDash' => [6, 4]],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $chinh
     * @param  array<string, mixed>  $soSanh
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private static function chartXuHuong(array $chinh, array $soSanh, string $cheDo): array
    {
        if ($cheDo === 'nam') {
            $labels = [];
            for ($m = 1; $m <= 12; $m++) {
                $labels[] = 'T'.$m;
            }

            return [
                'labels' => $labels,
                'datasets' => [
                    [
                        'label' => 'Năm '.$chinh['nam'],
                        'data' => array_values($chinh['series_thang']),
                    ],
                    [
                        'label' => 'Năm '.$soSanh['nam'],
                        'data' => array_values($soSanh['series_thang']),
                    ],
                ],
            ];
        }

        // Căn theo nhãn ngày của kỳ chính; map kỳ so sánh theo cùng d/m
        $mapSs = [];
        foreach ($soSanh['series_ngay'] as $pt) {
            $mapSs[Carbon::parse($pt['ngay'])->format('m-d')] = $pt['tong'];
        }

        $labels = [];
        $dataChinh = [];
        $dataSs = [];
        $mucTieu = [];

        $points = $chinh['series_ngay'];
        // Nếu quá dài: gom theo tuần
        if (count($points) > 100) {
            $bucketC = [];
            $bucketS = [];
            $bucketM = [];
            $bucketL = [];
            foreach ($points as $pt) {
                $c = Carbon::parse($pt['ngay']);
                $key = $c->isoWeekYear.'-W'.str_pad((string) $c->isoWeek, 2, '0', STR_PAD_LEFT);
                $bucketC[$key] = ($bucketC[$key] ?? 0) + $pt['tong'];
                $bucketM[$key] = ($bucketM[$key] ?? 0) + $pt['muc_tieu'];
                $md = $c->format('m-d');
                $bucketS[$key] = ($bucketS[$key] ?? 0) + (int) ($mapSs[$md] ?? 0);
                if (! isset($bucketL[$key])) {
                    $bucketL[$key] = 'W'.$c->isoWeek;
                }
            }
            foreach ($bucketC as $key => $val) {
                $labels[] = $bucketL[$key];
                $dataChinh[] = $val;
                $dataSs[] = $bucketS[$key] ?? 0;
                $mucTieu[] = $bucketM[$key] ?? 0;
            }
        } else {
            foreach ($points as $pt) {
                $labels[] = $pt['label'];
                $dataChinh[] = $pt['tong'];
                $md = Carbon::parse($pt['ngay'])->format('m-d');
                $dataSs[] = (int) ($mapSs[$md] ?? 0);
                $mucTieu[] = $pt['muc_tieu'];
            }
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Năm '.$chinh['nam'],
                    'data' => $dataChinh,
                ],
                [
                    'label' => 'Năm '.$soSanh['nam'],
                    'data' => $dataSs,
                ],
                [
                    'label' => 'Mục tiêu ngày',
                    'data' => $mucTieu,
                    'borderDash' => [6, 4],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $chinh
     * @param  array<string, mixed>  $soSanh
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private static function chartTheoBan(array $chinh, array $soSanh): array
    {
        $labels = array_values(self::BANS);
        $dataC = [];
        $dataS = [];
        foreach (array_keys(self::BANS) as $key) {
            $dataC[] = (int) ($chinh['theo_ban'][$key] ?? 0);
            $dataS[] = (int) ($soSanh['theo_ban'][$key] ?? 0);
        }

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Năm '.$chinh['nam'], 'data' => $dataC],
                ['label' => 'Năm '.$soSanh['nam'], 'data' => $dataS],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $chinh
     * @return array{labels: list<string>, data: list<int>}
     */
    private static function chartTyTrong(array $chinh): array
    {
        $labels = [];
        $data = [];
        foreach (self::BANS as $key => $ten) {
            $labels[] = $ten;
            $data[] = (int) ($chinh['theo_ban'][$key] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private static function chartTheoThangNam(int $nam, int $namSs): array
    {
        $c = self::tongHopKhoang(
            Carbon::create($nam, 1, 1)->startOfDay(),
            Carbon::create($nam, 12, 31)->startOfDay(),
            $nam,
            'nam',
        );
        $s = self::tongHopKhoang(
            Carbon::create($namSs, 1, 1)->startOfDay(),
            Carbon::create($namSs, 12, 31)->startOfDay(),
            $namSs,
            'nam',
        );
        $labels = [];
        for ($m = 1; $m <= 12; $m++) {
            $labels[] = 'T'.$m;
        }

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Năm '.$nam, 'data' => array_values($c['series_thang'])],
                ['label' => 'Năm '.$namSs, 'data' => array_values($s['series_thang'])],
            ],
        ];
    }
}
