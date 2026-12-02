<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Support\DaoTao\HocVienTheoDiaPhuongBaoCao;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BaoCaoHocVienTheoDiaPhuongController extends Controller
{
    public function index(Request $request): View
    {
        $filters = HocVienTheoDiaPhuongBaoCao::normalizeFilters([
            'che_do' => $request->input('che_do'),
            'nam' => $request->input('nam'),
            'thang' => $request->input('thang'),
            'tu_ngay' => $request->input('tu_ngay'),
            'den_ngay' => $request->input('den_ngay'),
        ]);

        // Mặc định mở theo năm hiện tại nếu chưa chọn gì.
        if ($filters['che_do'] === 'tat_ca' && ! $request->boolean('tat_ca') && ! $request->has('che_do')) {
            $filters = HocVienTheoDiaPhuongBaoCao::normalizeFilters([
                'che_do' => 'nam_thang',
                'nam' => (int) now()->format('Y'),
            ]);
        }

        $baoCao = (new HocVienTheoDiaPhuongBaoCao())->build($filters);

        return view('DaoTao.bao-cao.hoc-vien-theo-dia-phuong', [
            'baoCao' => $baoCao,
        ]);
    }
}
