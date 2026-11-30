<?php

namespace App\Http\Controllers\QldtOto;

use App\Http\Controllers\Controller;
use App\Support\DaoTao\DatKhoaHocSelectOptions;
use App\Support\DaoTao\PhuLuc6DatBaoCao;
use App\Support\MenuQldt;
use App\Support\QldtOto\BaoCaoTongHopDatExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatCabinBaoCaoTongHopController extends Controller
{
    public const SLUG = '4-dat-cabin-bao-cao-tong-hop';

    private const SESSION_PREVIEW = 'bao_cao_tong_hop_dat_preview';

    public function index(Request $request): View
    {
        $trang = MenuQldt::timTrang(self::SLUG);
        abort_if($trang === null, 404);

        $maKhoa = array_values(array_filter(array_map('strval', (array) $request->input('ma_khoa_hoc', old('ma_khoa_hoc', [])))));
        $tuNgay = $request->input('tu_ngay', old('tu_ngay'));
        $denNgay = $request->input('den_ngay', old('den_ngay'));
        $ngayBaoCao = $request->input('ngay_bao_cao', old('ngay_bao_cao', now()->format('Y-m-d')));

        $preview = session(self::SESSION_PREVIEW);
        if (! is_array($preview)) {
            $preview = null;
        }

        if ($maKhoa !== [] && $request->boolean('loc')) {
            $preview = PhuLuc6DatBaoCao::dongTuNhieuKhoa(
                $maKhoa,
                is_string($tuNgay) ? $tuNgay : null,
                is_string($denNgay) ? $denNgay : null,
            );
            session([self::SESSION_PREVIEW => $preview]);
        }

        return view('QldtOto.dat-cabin-bao-cao-tong-hop', [
            'item' => $trang['item'],
            'duongDan' => $trang['duong_dan'],
            'khoaHocOptions' => DatKhoaHocSelectOptions::fromDatDSPhien(),
            'ma_khoa_hoc' => $maKhoa,
            'tu_ngay' => is_string($tuNgay) ? $tuNgay : '',
            'den_ngay' => is_string($denNgay) ? $denNgay : '',
            'ngay_bao_cao' => is_string($ngayBaoCao) ? $ngayBaoCao : now()->format('Y-m-d'),
            'preview' => $preview,
        ]);
    }

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ma_khoa_hoc' => ['required', 'array', 'min:1'],
            'ma_khoa_hoc.*' => ['string', 'max:50'],
            'tu_ngay' => ['nullable', 'date'],
            'den_ngay' => ['nullable', 'date'],
            'ngay_bao_cao' => ['required', 'date'],
            'ma_hoc_vien_chon' => ['required', 'array', 'min:1'],
            'ma_hoc_vien_chon.*' => ['string', 'max:120'],
            'ghi_chu_khoa' => ['nullable', 'array'],
        ]);

        $maKhoa = array_values(array_filter(array_map('strval', $validated['ma_khoa_hoc'])));
        $all = PhuLuc6DatBaoCao::dongTuNhieuKhoa(
            $maKhoa,
            $validated['tu_ngay'] ?? null,
            $validated['den_ngay'] ?? null,
        );
        $chon = [];
        foreach ($validated['ma_hoc_vien_chon'] as $raw) {
            $raw = trim((string) $raw);
            if ($raw === '') {
                continue;
            }
            // Khóa chọn: "ma_khoa|ma_hv" (tránh trùng mã HV giữa các khóa).
            if (str_contains($raw, '|')) {
                [$mk, $ma] = array_pad(explode('|', $raw, 2), 2, '');
                $mk = trim($mk);
                $ma = trim($ma);
                if ($mk !== '' && $ma !== '') {
                    $chon[$mk.'|'.$ma] = true;
                }

                continue;
            }
            $chon['*|'.$raw] = true;
        }
        $checked = [];
        $stt = 0;
        $seen = [];
        foreach ($all as $row) {
            $ma = trim((string) ($row['ma_hoc_vien'] ?? ''));
            $mk = trim((string) ($row['ma_khoa_hoc'] ?? ''));
            if ($ma === '' || $mk === '') {
                continue;
            }
            $key = $mk.'|'.$ma;
            if (! isset($chon[$key]) && ! isset($chon['*|'.$ma])) {
                continue;
            }
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $stt++;
            $row['stt'] = $stt;
            $checked[] = $row;
        }
        if ($checked === []) {
            return back()->withInput()->with('error', 'Chọn ít nhất một học viên để xuất.');
        }

        $ghiChu = [];
        foreach ((array) ($validated['ghi_chu_khoa'] ?? []) as $mk => $gc) {
            $ghiChu[(string) $mk] = trim((string) $gc);
        }

        $zipPath = sys_get_temp_dir().'/'.uniqid('bcth-dat-', true).'.zip';
        try {
            BaoCaoTongHopDatExporter::xuatZip(
                $maKhoa,
                $all,
                $checked,
                $validated['ngay_bao_cao'],
                $ghiChu,
                $zipPath
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $ten = 'bao-cao-tong-hop-dat-'.now()->format('Ymd-His').'.zip';

        return response()->download($zipPath, $ten)->deleteFileAfterSend(true);
    }
}
