<?php

namespace App\Http\Controllers\QldtOto;

use App\Http\Controllers\Controller;
use App\Support\DaoTao\DatKhoaHocSelectOptions;
use App\Support\DaoTao\PhuLuc6DatBaoCao;
use App\Support\MenuQldt;
use App\Support\QldtOto\PhuLuc6DatCabinExcel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatCabinPhuLuc6Controller extends Controller
{
    public const SLUG = '4-dat-cabin-phu-luc-6';

    private const SESSION_PREVIEW = 'phu_luc_6_preview';

    public function index(Request $request): View
    {
        $trang = MenuQldt::timTrang(self::SLUG);
        abort_if($trang === null, 404);

        $maKhoa = array_values(array_filter(array_map('strval', (array) $request->input('ma_khoa_hoc', old('ma_khoa_hoc', [])))));
        $tuNgay = $request->input('tu_ngay', old('tu_ngay'));
        $denNgay = $request->input('den_ngay', old('den_ngay'));
        $ngayBaoCao = $request->input('ngay_bao_cao', old('ngay_bao_cao', now()->format('Y-m-d')));
        if (! is_string($ngayBaoCao) || trim($ngayBaoCao) === '') {
            $ngayBaoCao = now()->format('Y-m-d');
        }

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

        return view('QldtOto.dat-cabin-phu-luc-6', [
            'item' => $trang['item'],
            'duongDan' => $trang['duong_dan'],
            'khoaHocOptions' => DatKhoaHocSelectOptions::fromDatDSPhien(),
            'ma_khoa_hoc' => $maKhoa,
            'tu_ngay' => is_string($tuNgay) ? $tuNgay : '',
            'den_ngay' => is_string($denNgay) ? $denNgay : '',
            'ngay_bao_cao' => $ngayBaoCao,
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
            'ma_hoc_vien_chon' => ['nullable', 'array'],
            'ma_hoc_vien_chon.*' => ['string', 'max:120'],
        ]);

        $maKhoa = array_values(array_filter(array_map('strval', $validated['ma_khoa_hoc'])));
        $preview = PhuLuc6DatBaoCao::dongTuNhieuKhoa(
            $maKhoa,
            $validated['tu_ngay'] ?? null,
            $validated['den_ngay'] ?? null,
        );

        $chon = array_values(array_filter(array_map('strval', (array) ($validated['ma_hoc_vien_chon'] ?? []))));
        if ($chon === []) {
            return back()->withInput()->with('error', 'Chọn ít nhất một học viên để xuất.');
        }
        $chonSet = array_fill_keys($chon, true);
        $rows = [];
        $stt = 0;
        foreach ($preview as $row) {
            $ma = (string) ($row['ma_hoc_vien'] ?? '');
            if ($ma === '' || ! isset($chonSet[$ma])) {
                continue;
            }
            $stt++;
            $row['stt'] = $stt;
            $rows[] = $row;
        }
        if ($rows === []) {
            return back()->withInput()->with('error', 'Không có học viên hợp lệ trong danh sách chọn.');
        }

        $out = sys_get_temp_dir().'/'.uniqid('phu-luc-6-', true).'.xlsx';
        try {
            PhuLuc6DatCabinExcel::taiVe($rows, $out, $validated['ngay_bao_cao']);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $ten = PhuLuc6DatCabinExcel::tenFile(implode('_', array_slice($maKhoa, 0, 3)));

        return response()->download($out, $ten)->deleteFileAfterSend(true);
    }
}
