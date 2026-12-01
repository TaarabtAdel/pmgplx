<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Rules\ExcelUpload;
use App\Support\DaoTao\DatDSPhienExcelParser;
use App\Support\DaoTao\KetQuaTotNghiepBanCuExcelParser;
use App\Support\DaoTao\KetQuaTotNghiepBanCuUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class NhapKetQuaTotNghiepBanCuController extends Controller
{
    private const SESSION_KEY = 'daotao.preview.ket_qua_tot_nghiep_ban_cu';

    private const TEMP_DIR = 'ket-qua-tot-nghiep-ban-cu-pending';

    public function create(): View
    {
        return view('DaoTao.cong-cu-nhap.nhap-ket-qua-tot-nghiep-ban-cu');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', new ExcelUpload(), 'max:51200'],
        ], [
            'file.required' => 'Vui lòng chọn file Excel kèm quyết định hoàn thành.',
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $storedPath = null;
        $spreadsheet = null;

        try {
            $this->clearPendingImport($request);

            $storedPath = $file->storeAs(
                self::TEMP_DIR,
                Str::uuid()->toString().'.'.$file->getClientOriginalExtension(),
                'local'
            );
            $fullPath = Storage::disk('local')->path($storedPath);

            $spreadsheet = DatDSPhienExcelParser::loadSpreadsheet($fullPath);
            $parsed = (new KetQuaTotNghiepBanCuExcelParser())->parse($spreadsheet, $file->getClientOriginalName());
            $analysis = (new KetQuaTotNghiepBanCuUpdater())->analyzeRecords(
                $parsed['records'],
                $parsed['meta']['ngay_qd'] ?? null,
                $parsed['meta']['so_qd'] ?? null
            );

            $request->session()->put(self::SESSION_KEY, [
                'stored_path' => $storedPath,
                'file_name' => $parsed['file_name'],
                'sheet_name' => $parsed['sheet_name'],
                'meta' => array_merge($parsed['meta'], $analysis['meta']),
                'rows' => $analysis['rows'],
            ]);

            return redirect()->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.preview');
        } catch (Throwable $e) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            return back()->with('error', 'Không đọc được file Excel: '.$e->getMessage());
        } finally {
            DatDSPhienExcelParser::releaseSpreadsheet($spreadsheet);
        }
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()
                ->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu')
                ->with('error', 'Chưa có dữ liệu xem trước. Vui lòng chọn file Excel.');
        }

        return view('DaoTao.cong-cu-nhap.xem-truoc-ket-qua-tot-nghiep-ban-cu', [
            'preview' => $preview,
            'testCccd' => trim((string) $request->query('test_cccd', '')),
        ]);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->clearPendingImport($request);

        return redirect()->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        $storedPath = is_array($preview) ? ($preview['stored_path'] ?? null) : null;

        if (! is_string($storedPath) || $storedPath === '' || ! Storage::disk('local')->exists($storedPath)) {
            return redirect()
                ->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu')
                ->with('error', 'Phiên xem trước đã hết hạn. Vui lòng chọn file Excel.');
        }

        if ((int) ($preview['meta']['will_update'] ?? 0) === 0) {
            return redirect()
                ->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.preview')
                ->with('error', 'Không có học viên nào cần cập nhật trên PM bản cũ.');
        }

        try {
            $fullPath = Storage::disk('local')->path($storedPath);
            $result = (new KetQuaTotNghiepBanCuUpdater())->applyFromFile($fullPath);
        } catch (Throwable $e) {
            return redirect()
                ->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.preview')
                ->with('error', 'Cập nhật thất bại: '.$e->getMessage());
        }

        $this->clearPendingImport($request);

        $msg = 'Đã ghi kết quả tốt nghiệp lên PM bản cũ cho '.$result['updated'].' học viên.';
        if ($result['skipped'] > 0) {
            $msg .= ' Bỏ qua '.$result['skipped'].' dòng không cập nhật.';
        }

        return redirect()
            ->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu')
            ->with('success', $msg);
    }

    public function confirmOne(Request $request): RedirectResponse
    {
        $request->validate([
            'so_cccd' => ['required', 'string', 'max:20'],
        ], [
            'so_cccd.required' => 'Nhập Số CCCD (cột E file Excel).',
        ]);

        $preview = $request->session()->get(self::SESSION_KEY);
        $storedPath = is_array($preview) ? ($preview['stored_path'] ?? null) : null;

        if (! is_string($storedPath) || $storedPath === '' || ! Storage::disk('local')->exists($storedPath)) {
            return redirect()
                ->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu')
                ->with('error', 'Phiên xem trước đã hết hạn. Vui lòng chọn file Excel.');
        }

        $cccd = trim((string) $request->input('so_cccd', ''));

        try {
            $result = (new KetQuaTotNghiepBanCuUpdater())->applyOneFromFile(
                Storage::disk('local')->path($storedPath),
                $cccd
            );
            $this->refreshPreviewAnalysis($request);
        } catch (Throwable $e) {
            return redirect()
                ->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.preview', ['test_cccd' => $cccd])
                ->with('error', 'Lưu thử thất bại: '.$e->getMessage());
        }

        $ten = $result['ho_ten'] !== '' ? $result['ho_ten'] : $result['so_cccd'];

        return redirect()
            ->route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.preview', ['test_cccd' => $result['so_cccd']])
            ->with('success', 'Đã lưu thử 1 học viên «'.$ten.'» ('.$result['ma_dk_cu'].') lên PM bản cũ. File vẫn giữ để nhập các HV còn lại.');
    }

    private function refreshPreviewAnalysis(Request $request): void
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['stored_path'])) {
            return;
        }

        $storedPath = (string) $preview['stored_path'];
        if (! Storage::disk('local')->exists($storedPath)) {
            return;
        }

        $analysis = (new KetQuaTotNghiepBanCuUpdater())->analyzeFromFile(
            Storage::disk('local')->path($storedPath)
        );

        $preview['meta'] = array_merge($preview['meta'] ?? [], $analysis['meta']);
        $preview['rows'] = $analysis['rows'];
        $request->session()->put(self::SESSION_KEY, $preview);
    }

    private function clearPendingImport(Request $request): void
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (is_array($preview) && ! empty($preview['stored_path'])) {
            Storage::disk('local')->delete((string) $preview['stored_path']);
        }

        $request->session()->forget(self::SESSION_KEY);
    }
}
