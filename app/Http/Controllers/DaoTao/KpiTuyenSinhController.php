<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Support\DaoTao\KpiTuyenSinh;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phòng Đào Tạo → Báo cáo → Bảng KPI Tuyển sinh.
 */
class KpiTuyenSinhController extends Controller
{
    public function index(Request $request): View
    {
        $q = KpiTuyenSinh::normalizeQuy(
            $request->integer('nam') ?: null,
            $request->integer('quy') ?: null,
        );
        $baoCao = KpiTuyenSinh::build($q['nam'], $q['quy']);

        return view('DaoTao.bao-cao.kpi-tuyen-sinh.index', [
            'baoCao' => $baoCao,
            'namOptions' => $this->namOptions($q['nam']),
        ]);
    }

    public function phanBo(Request $request): View
    {
        $q = KpiTuyenSinh::normalizeQuy(
            $request->integer('nam') ?: null,
            $request->integer('quy') ?: null,
        );
        $phanBo = KpiTuyenSinh::layPhanBo($q['nam'], $q['quy']);
        $mucTieuNgay = array_sum($phanBo);

        return view('DaoTao.bao-cao.kpi-tuyen-sinh.phan-bo', [
            'nam' => $q['nam'],
            'quy' => $q['quy'],
            'quyNhan' => KpiTuyenSinh::nhanQuy($q['quy']),
            'bans' => KpiTuyenSinh::BANS,
            'phanBo' => $phanBo,
            'mucTieuNgay' => $mucTieuNgay,
            'kpiCaQuy' => $mucTieuNgay * KpiTuyenSinh::KPI_SO_NGAY,
            'namOptions' => $this->namOptions($q['nam']),
        ]);
    }

    public function luuPhanBo(Request $request): RedirectResponse
    {
        $q = KpiTuyenSinh::normalizeQuy(
            $request->integer('nam') ?: null,
            $request->integer('quy') ?: null,
        );

        $rules = [
            'nam' => ['required', 'integer', 'min:2000', 'max:2100'],
            'quy' => ['required', 'integer', 'min:1', 'max:4'],
        ];
        foreach (array_keys(KpiTuyenSinh::BANS) as $key) {
            $rules['phan_bo.'.$key] = ['required', 'integer', 'min:0', 'max:999'];
        }
        $data = $request->validate($rules);

        KpiTuyenSinh::luuPhanBo($q['nam'], $q['quy'], $data['phan_bo'] ?? []);

        return redirect()
            ->route('daotao.pdt.bc.kpi-tuyen-sinh.phan-bo', ['nam' => $q['nam'], 'quy' => $q['quy']])
            ->with('success', 'Đã lưu phân bổ mục tiêu theo ban.');
    }

    public function capNhat(Request $request): View
    {
        $q = KpiTuyenSinh::normalizeQuy(
            $request->integer('nam') ?: null,
            $request->integer('quy') ?: null,
        );
        [$tu, $den] = KpiTuyenSinh::khoangNgayQuy($q['nam'], $q['quy']);

        $ngayStr = (string) $request->input('ngay', '');
        try {
            $ngay = $ngayStr !== '' ? Carbon::parse($ngayStr)->startOfDay() : now()->startOfDay();
        } catch (\Throwable) {
            $ngay = now()->startOfDay();
        }
        if ($ngay->lt($tu) || $ngay->gt($den)) {
            $ngay = $tu->copy();
            if (now()->betweenIncluded($tu, $den)) {
                $ngay = now()->startOfDay();
            }
        }

        $phanBo = KpiTuyenSinh::layPhanBo($q['nam'], $q['quy']);
        $soTheoBan = KpiTuyenSinh::laySoTheoNgay($ngay);
        $mucTieuNgay = array_sum($phanBo);
        $tongNgay = array_sum($soTheoBan);

        return view('DaoTao.bao-cao.kpi-tuyen-sinh.cap-nhat', [
            'nam' => $q['nam'],
            'quy' => $q['quy'],
            'quyNhan' => KpiTuyenSinh::nhanQuy($q['quy']),
            'tuNgay' => $tu->toDateString(),
            'denNgay' => $den->toDateString(),
            'ngay' => $ngay->toDateString(),
            'bans' => KpiTuyenSinh::BANS,
            'phanBo' => $phanBo,
            'soTheoBan' => $soTheoBan,
            'mucTieuNgay' => $mucTieuNgay,
            'tongNgay' => $tongNgay,
            'dat' => $mucTieuNgay > 0 && $tongNgay >= $mucTieuNgay,
            'namOptions' => $this->namOptions($q['nam']),
        ]);
    }

    public function luuCapNhat(Request $request): RedirectResponse
    {
        $q = KpiTuyenSinh::normalizeQuy(
            $request->integer('nam') ?: null,
            $request->integer('quy') ?: null,
        );
        [$tu, $den] = KpiTuyenSinh::khoangNgayQuy($q['nam'], $q['quy']);

        $rules = [
            'nam' => ['required', 'integer', 'min:2000', 'max:2100'],
            'quy' => ['required', 'integer', 'min:1', 'max:4'],
            'ngay' => ['required', 'date', 'after_or_equal:'.$tu->toDateString(), 'before_or_equal:'.$den->toDateString()],
        ];
        foreach (array_keys(KpiTuyenSinh::BANS) as $key) {
            $rules['so.'.$key] = ['required', 'integer', 'min:0', 'max:9999'];
        }
        $data = $request->validate($rules);

        KpiTuyenSinh::luuNgay($data['ngay'], $data['so'] ?? []);

        $next = $request->boolean('sang_hom_sau');
        $ngay = Carbon::parse($data['ngay'])->startOfDay();
        if ($next) {
            $ngay = $ngay->addDay();
            if ($ngay->gt($den)) {
                $ngay = $den->copy();
            }
        }

        return redirect()
            ->route('daotao.pdt.bc.kpi-tuyen-sinh.cap-nhat', [
                'nam' => $q['nam'],
                'quy' => $q['quy'],
                'ngay' => $ngay->toDateString(),
            ])
            ->with('success', $next ? 'Đã lưu và chuyển ngày tiếp theo.' : 'Đã lưu số hồ sơ theo ngày.');
    }

    public function thongKe(Request $request): View
    {
        $nam = $request->integer('nam') ?: (int) now()->format('Y');
        $thongKe = KpiTuyenSinh::buildThongKe([
            'nam' => $nam,
            'che_do' => $request->input('che_do'),
            'quy' => $request->integer('quy') ?: null,
            'thang' => $request->integer('thang') ?: null,
            'tu_ngay' => $request->input('tu_ngay'),
            'den_ngay' => $request->input('den_ngay'),
            'nam_a' => $request->integer('nam_a') ?: null,
            'nam_b' => $request->integer('nam_b') ?: null,
            'ss_che_do' => $request->input('ss_che_do'),
            'ss_quy' => $request->integer('ss_quy') ?: null,
            'ss_thang' => $request->integer('ss_thang') ?: null,
            'ss_tu_ngay' => $request->input('ss_tu_ngay'),
            'ss_den_ngay' => $request->input('ss_den_ngay'),
        ]);

        $f = $thongKe['filters'];
        $namList = $this->namOptions(max(
            (int) $f['nam'],
            (int) $f['nam_a'],
            (int) $f['nam_b'],
        ));

        return view('DaoTao.bao-cao.kpi-tuyen-sinh.thong-ke', [
            'thongKe' => $thongKe,
            'namOptions' => $namList,
            'nam' => $f['nam'],
            'quy' => $f['quy'],
        ]);
    }

    /**
     * @return list<int>
     */
    private function namOptions(int $namHienTai): array
    {
        $y = (int) now()->format('Y');
        $from = min($y - 2, $namHienTai - 1);
        $to = max($y + 1, $namHienTai);

        return range($from, $to);
    }
}
