<?php

namespace App\Http\Controllers\PMGPLX;

use App\Http\Controllers\Controller;
use App\Models\PMGPLX\GiaoVien;
use App\Models\PMGPLX\KhoaHoc;
use App\Support\PMGPLX\GiaoVienLichTrungScanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoTrungLichGiaoVienController extends Controller
{
    /** Giá trị select «Tất cả giáo viên» — client quét lần lượt từng mã. */
    public const MA_GV_ALL = '__ALL__';

    public function show(Request $request): View|JsonResponse
    {
        $submitted = $request->boolean('run');
        $input = $this->inputFromRequest($request);
        $wantJson = $request->boolean('format_json')
            || $request->wantsJson()
            || $request->ajax();

        if ($submitted && ($input['ma_gv'] ?? '') === self::MA_GV_ALL && ! $wantJson) {
            // Full-page submit «tất cả» không chạy một phát — UI JS quét từng GV.
            return view('PMGPLX.lich.do-trung-lich-gv', [
                'khoaHocs' => $this->khoaHocs(),
                'giaoViens' => $this->giaoViens(),
                'input' => $input,
                'result' => null,
                'submitted' => false,
                'maGvAll' => self::MA_GV_ALL,
            ]);
        }

        $result = null;
        if ($submitted) {
            if (($input['ma_gv'] ?? '') === self::MA_GV_ALL) {
                $result = [
                    'ok' => false,
                    'errors' => ['Chọn một giáo viên, hoặc dùng nút chạy để quét lần lượt «Tất cả giáo viên».'],
                    'mode' => $input['mode'],
                    'filters' => $input,
                    'pairs' => [],
                    'probe_hits' => [],
                    'stats' => [
                        'probe_hit_count' => 0,
                        'slots_loaded' => 0,
                        'slots_truncated' => false,
                        'pairs_total' => 0,
                        'pairs_shown' => 0,
                    ],
                ];
            } else {
                $result = GiaoVienLichTrungScanner::scan($input);
            }
        }

        if ($wantJson && $submitted) {
            return response()->json(
                $result ?? ['ok' => false, 'errors' => ['Thiếu tham số run.'], 'pairs' => [], 'probe_hits' => [], 'stats' => []],
                ($result['ok'] ?? false) ? 200 : 422,
                [],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        return view('PMGPLX.lich.do-trung-lich-gv', [
            'khoaHocs' => $this->khoaHocs(),
            'giaoViens' => $this->giaoViens(),
            'input' => $input,
            'result' => $result,
            'submitted' => $submitted,
            'maGvAll' => self::MA_GV_ALL,
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, KhoaHoc> */
    private function khoaHocs()
    {
        return KhoaHoc::query()->orderBy('TenKH')->get(['MaKH', 'TenKH']);
    }

    /** @return \Illuminate\Support\Collection<int, GiaoVien> */
    private function giaoViens()
    {
        return GiaoVien::query()->orderBy('TenGV')->orderBy('MaGV')->get(['MaGV', 'HoTenDem', 'TenGV']);
    }

    /**
     * @return array<string, mixed>
     */
    private function inputFromRequest(Request $request): array
    {
        return [
            'mode' => $request->input('mode', GiaoVienLichTrungScanner::MODE_BY_GV),
            'ma_gv' => $request->input('ma_gv', ''),
            'ma_kh' => $request->input('ma_kh', ''),
            'tu_ngay' => $request->input('tu_ngay', ''),
            'den_ngay' => $request->input('den_ngay', ''),
            'probe_ngay_bd' => $request->input('probe_ngay_bd', ''),
            'probe_ngay_kt' => $request->input('probe_ngay_kt', ''),
            'include_xe' => $request->boolean('include_xe', true),
            'loai_gv' => $request->input('loai_gv', 'TH'),
            'only_cross_khoa' => $request->boolean('only_cross_khoa', true),
            'trang_thai' => $request->input('trang_thai', '1'),
        ];
    }
}
