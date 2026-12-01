<?php

namespace App\Http\Controllers\PMGPLX;

use App\Http\Controllers\Controller;
use App\Models\PMGPLX\GiaoVien;
use App\Models\PMGPLX\GiaoVienXe;
use App\Models\PMGPLX\XeTap;
use App\Support\PMGPLX\DanhMucBangExcelExporter;
use App\Support\PMGPLX\GiaoVienXeGan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DanhSachGiaoVienController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [20, 50, 100, 200], true)) {
            $perPage = 20;
        }

        $query = GiaoVien::query()->with(['xes' => fn ($q) => $q->orderByDesc('IsMacDinh')->orderBy('BienSoXe')]);

        if ($keyword = trim((string) $request->input('tu_khoa'))) {
            $query->timTheoTuKhoa($keyword);
        }

        if ($hang = trim((string) $request->input('hang_gplx'))) {
            $query->where('HangGPLX', 'like', '%'.$hang.'%');
        }

        if ($request->filled('trang_thai') && $request->input('trang_thai') !== '') {
            $query->where('TrangThai', (int) $request->input('trang_thai'));
        }

        if ($bienSo = trim((string) $request->input('bien_so_xe'))) {
            // GiaoVien_Xe ở MANHLINH — không subquery chéo connection.
            $maGvTheoXe = GiaoVienXe::query()
                ->where('BienSoXe', $bienSo)
                ->pluck('MaGV')
                ->map(fn ($m) => (string) $m)
                ->all();
            $query->whereIn('MaGV', $maGvTheoXe !== [] ? $maGvTheoXe : ['__none__']);
        }

        $items = $query
            ->orderBy('TenGV')
            ->orderBy('MaGV')
            ->paginate($perPage)
            ->withQueryString();

        $xeTaps = XeTap::query()
            ->orderBy('BienSoXe')
            ->pluck('BienSoXe');

        return view('PMGPLX.danh-muc.giao-vien', [
            'items' => $items,
            'xeTaps' => $xeTaps,
            'filters' => [
                'tu_khoa' => $request->input('tu_khoa', ''),
                'hang_gplx' => $request->input('hang_gplx', ''),
                'trang_thai' => $request->input('trang_thai', ''),
                'bien_so_xe' => $request->input('bien_so_xe', ''),
                'per_page' => $perPage,
            ],
            'tongBanGhi' => GiaoVien::query()->count(),
        ]);
    }

    public function export(): StreamedResponse
    {
        $columns = Schema::getColumnListing((new GiaoVien)->getTable());
        $rows = GiaoVien::query()->orderBy('TenGV')->orderBy('MaGV')->get();

        return DanhMucBangExcelExporter::download(
            'Danh mục giáo viên (GiaoVien)',
            'danh-muc-giao-vien',
            $columns,
            $rows,
        );
    }

    public function ganXe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ma_gv' => ['required', 'string', 'max:8'],
            'bien_so_xe' => ['nullable', 'string', 'max:10'],
        ], [
            'ma_gv.required' => 'Thiếu mã giáo viên.',
        ]);

        try {
            $bienSo = trim((string) ($validated['bien_so_xe'] ?? ''));
            GiaoVienXeGan::gan($validated['ma_gv'], $bienSo !== '' ? $bienSo : null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $bienSo = trim((string) ($validated['bien_so_xe'] ?? ''));
        $msg = $bienSo === ''
            ? "Đã bỏ gắn xe cho giáo viên {$validated['ma_gv']}."
            : "Đã gắn xe {$bienSo} cho giáo viên {$validated['ma_gv']}.";

        return back()->with('success', $msg);
    }
}
