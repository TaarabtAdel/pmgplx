<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Models\DaoTao\KpiTuyenSinhXepHang;
use App\Models\DaoTao\KpiTuyenSinhXepHangTieuDe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiTuyenSinhXepHangController extends Controller
{
    private const CAC_KY = [
        'ngay' => 'Ngày',
        'tuan' => 'Tuần',
        'thang' => 'Tháng',
        'quy' => 'Quý',
        'nam' => 'Năm',
    ];

    private const TIEU_DE_PHU_MAC_DINH = [
        'tuan' => '(Dữ liệu cập nhật tuần x, từ ngày x/x/x đến x/x/x)',
        'thang' => '(Dữ liệu cập nhật tháng x/x)',
        'quy' => '(Dữ liệu cập nhật quý x năm xxxx)',
        'nam' => '(Dữ liệu cập nhật năm xxxx)',
    ];

    public function index(Request $request): View
    {
        $ky = $request->query('ky', 'ngay');
        abort_unless(is_string($ky) && isset(self::CAC_KY[$ky]), 404);

        $rows = KpiTuyenSinhXepHang::query()
            ->where('LoaiKy', $ky)
            ->orderBy('STT')
            ->get()
            ->keyBy('STT');

        $cauHinh = collect(range(1, 10))->map(fn (int $stt): array => [
            'stt' => $stt,
            'ten' => (string) ($rows->get($stt)->Ten ?? ''),
            'phong_ban' => (string) ($rows->get($stt)->PhongBan ?? ''),
            'so_luong' => (int) ($rows->get($stt)->SoLuong ?? 0),
        ]);

        $xepHang = $cauHinh
            ->filter(fn (array $row): bool => trim($row['ten']) !== '')
            ->sort(fn (array $a, array $b): int => $b['so_luong'] <=> $a['so_luong'] ?: $a['stt'] <=> $b['stt'])
            ->values()
            ->take(10);
        $tieuDePhu = KpiTuyenSinhXepHangTieuDe::query()->where('LoaiKy', $ky)->value('TieuDePhu');
        if ($tieuDePhu === null) {
            $tieuDePhu = $ky === 'ngay'
                ? '(Dữ liệu cập nhật ngày '.now()->format('j/n/Y').')'
                : self::TIEU_DE_PHU_MAC_DINH[$ky];
        }

        return view('DaoTao.bao-cao.kpi-tuyen-sinh.xep-hang', [
            'ky' => $ky,
            'cacKy' => self::CAC_KY,
            'tieuDePhu' => $tieuDePhu,
            'cauHinh' => $cauHinh,
            'xepHang' => $xepHang,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ky' => ['required', 'string', 'in:'.implode(',', array_keys(self::CAC_KY))],
            'tieu_de_phu' => ['nullable', 'string', 'max:300'],
            'rows' => ['required', 'array', 'size:10'],
            'rows.*.ten' => ['nullable', 'string', 'max:150'],
            'rows.*.phong_ban' => ['nullable', 'string', 'max:150'],
            'rows.*.so_luong' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ], [
            'rows.size' => 'Cần cấu hình đủ 10 vị trí.',
            'rows.*.so_luong.required' => 'Nhập số lượng cho cả 10 vị trí (không dùng thì để 0).',
            'rows.*.so_luong.integer' => 'Số lượng phải là số nguyên.',
            'rows.*.so_luong.min' => 'Số lượng không được âm.',
        ]);

        $now = now();
        $ky = $validated['ky'];
        $tieuDePhu = trim((string) ($validated['tieu_de_phu'] ?? ''));
        $rows = [];
        foreach (array_values($validated['rows']) as $index => $row) {
            $rows[] = [
                'LoaiKy' => $ky,
                'STT' => $index + 1,
                'Ten' => trim((string) ($row['ten'] ?? '')),
                'PhongBan' => trim((string) ($row['phong_ban'] ?? '')),
                'SoLuong' => (int) $row['so_luong'],
                'NgayTao' => $now,
                'NgaySua' => $now,
            ];
        }

        DB::connection('sqlsrv_manhlinh')->transaction(function () use ($ky, $rows, $tieuDePhu, $now): void {
            KpiTuyenSinhXepHang::query()->where('LoaiKy', $ky)->delete();
            KpiTuyenSinhXepHang::query()->insert($rows);

            $tieuDe = KpiTuyenSinhXepHangTieuDe::query()->firstOrNew(['LoaiKy' => $ky]);
            $tieuDe->TieuDePhu = $tieuDePhu !== '' ? $tieuDePhu : null;
            $tieuDe->NgayTao ??= $now;
            $tieuDe->NgaySua = $now;
            $tieuDe->save();
        });

        return redirect()
            ->route('daotao.pdt.bc.kpi-tuyen-sinh.xep-hang', ['ky' => $ky])
            ->with('success', 'Đã lưu cấu hình xếp hạng và tiêu đề phụ '.$this->tenKy($ky).'.');
    }

    private function tenKy(string $ky): string
    {
        return self::CAC_KY[$ky];
    }
}
