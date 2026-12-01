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
    /** Giá trị select «Tất cả giáo viên» — client quét lần lượt từng mã / từng xe. */
    public const MA_GV_ALL = '__ALL__';

    public function show(Request $request): View|JsonResponse
    {
        $submitted = $request->boolean('run');
        $input = $this->inputFromRequest($request);
        $wantJson = $request->boolean('format_json')
            || $request->wantsJson()
            || $request->ajax();

        $mode = (string) ($input['mode'] ?? GiaoVienLichTrungScanner::MODE_BY_GV);
        if ($mode === GiaoVienLichTrungScanner::MODE_BY_RANGE) {
            $mode = GiaoVienLichTrungScanner::MODE_BY_GV;
            $input['mode'] = $mode;
        }
        $isAllGv = ($input['ma_gv'] ?? '') === self::MA_GV_ALL;

        // AJAX: lấy danh sách biển số để quét từng xe.
        if ($wantJson && $request->boolean('list_plates') && $mode === GiaoVienLichTrungScanner::MODE_BY_XE) {
            $listed = GiaoVienLichTrungScanner::listPlatesInRange($input);

            return response()->json(
                $listed,
                ($listed['ok'] ?? false) ? 200 : 422,
                [],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        // «Tất cả» + by_gv / by_xe → JS quét AJAX; full-page không chạy một phát.
        if ($submitted && $isAllGv && ! $wantJson
            && in_array($mode, [GiaoVienLichTrungScanner::MODE_BY_GV, GiaoVienLichTrungScanner::MODE_BY_XE], true)) {
            return view('PMGPLX.lich.do-trung-lich-gv', [
                'khoaHocs' => $this->khoaHocs(),
                'giaoViens' => $this->giaoViens(),
                'input' => $input,
                'result' => null,
                'submitted' => false,
                'maGvAll' => self::MA_GV_ALL,
                'autoStartAll' => true,
            ]);
        }

        $result = null;
        if ($submitted) {
            if ($isAllGv && $mode === GiaoVienLichTrungScanner::MODE_BY_GV) {
                $result = [
                    'ok' => false,
                    'errors' => ['Chọn một giáo viên, hoặc dùng nút chạy để quét lần lượt «Tất cả giáo viên».'],
                    'mode' => $mode,
                    'filters' => $input,
                    'pairs' => [],
                    'probe_hits' => [],
                    'stats' => [
                        'probe_hit_count' => 0,
                        'slots_loaded' => 0,
                        'slots_truncated' => false,
                        'pairs_total' => 0,
                        'pairs_shown' => 0,
                        'pair_kind' => 'gv_cross_khoa',
                    ],
                ];
            } elseif ($isAllGv && $mode === GiaoVienLichTrungScanner::MODE_BY_XE
                && trim((string) ($input['bien_so_xe'] ?? '')) === '') {
                $result = [
                    'ok' => false,
                    'errors' => ['Chế độ chung xe + Tất cả cần quét AJAX từng biển số (list_plates → bien_so_xe).'],
                    'mode' => $mode,
                    'filters' => $input,
                    'pairs' => [],
                    'probe_hits' => [],
                    'stats' => [
                        'probe_hit_count' => 0,
                        'slots_loaded' => 0,
                        'slots_truncated' => false,
                        'pairs_total' => 0,
                        'pairs_shown' => 0,
                        'pair_kind' => 'shared_xe',
                    ],
                ];
            } else {
                if ($isAllGv) {
                    $input['ma_gv'] = '';
                }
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
            'autoStartAll' => false,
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
            'bien_so_xe' => $request->input('bien_so_xe', ''),
        ];
    }
}
