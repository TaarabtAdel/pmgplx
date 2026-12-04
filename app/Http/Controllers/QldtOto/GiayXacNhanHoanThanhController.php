<?php

namespace App\Http\Controllers\QldtOto;

use App\Http\Controllers\Controller;
use App\Models\PMGPLX\KhoaHoc;
use App\Support\MenuQldt;
use App\Support\QldtOto\BaoCaoDangKyKhoaHoc;
use App\Support\QldtOto\BaoCaoDeNghiSatHachData;
use App\Support\QldtOto\DanhSachKemQuyetDinhHoanThanhExcelExporter;
use App\Support\QldtOto\GiayXacNhanHoanThanhDocx;
use App\Support\QldtOto\GiayXacNhanHoanThanhTongPdfSession;
use App\Support\QldtOto\QuyetDinhHocVienForm;
use App\Support\SatHach\BienBanTongPdfExporter;
use App\Support\SatHach\Utf8;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class GiayXacNhanHoanThanhController extends Controller
{
    public const SLUG = '3-giay-xac-nhan-hoan-thanh-cua-hv';

    public function index(Request $request): View
    {
        $trang = MenuQldt::timTrang(self::SLUG);
        abort_if($trang === null, 404);

        $maKh = BaoCaoDangKyKhoaHoc::maKhTuQuery($request->query('ma_kh'));
        $khoa = $maKh !== '' ? KhoaHoc::query()->find($maKh) : null;

        $hocVien = [];
        $form = null;
        if ($khoa instanceof KhoaHoc) {
            $hangCode = BaoCaoDangKyKhoaHoc::nhanHangTuKhoa($khoa);
            $hangNhan = GiayXacNhanHoanThanhDocx::nhanHangGiay($hangCode);
            $ngayKg = $khoa->NgayKG ? Carbon::parse($khoa->NgayKG)->format('Y-m-d') : '';
            $ngayBg = $khoa->NgayBG ? Carbon::parse($khoa->NgayBG)->format('Y-m-d') : $ngayKg;
            $tuNgay = old('tu_ngay', $ngayKg);
            $denNgay = old('den_ngay', $ngayBg);
            $soNgay = ($tuNgay !== '' && $denNgay !== '')
                ? GiayXacNhanHoanThanhDocx::soNgayHoc($tuNgay, $denNgay)
                : (int) ($khoa->ThoiGianDT ?? 0);

            $hocVien = BaoCaoDeNghiSatHachData::hocVien((string) $khoa->MaKH);
            foreach ($hocVien as &$hv) {
                $hv['ngay_sinh_fm'] = BaoCaoDeNghiSatHachData::ngay($hv['ngay_sinh']);
                $hv['so_giay_ht'] = DanhSachKemQuyetDinhHoanThanhExcelExporter::soGiayXacNhanHt($hv['ma_dk'], $hangCode);
            }
            unset($hv);

            $form = [
                'ma_kh' => (string) $khoa->MaKH,
                'ten_kh' => (string) ($khoa->TenKH ?? ''),
                'hang_code' => $hangCode,
                'hang_nhan' => old('hang_nhan', $hangNhan),
                'tu_ngay' => $tuNgay,
                'den_ngay' => $denNgay,
                'so_ngay' => old('so_ngay', (string) $soNgay),
                'ngay_quyet_dinh' => old('ngay_quyet_dinh', now()->format('Y-m-d')),
                'giam_doc' => old('giam_doc', GiayXacNhanHoanThanhDocx::GIAM_DOC_MAC_DINH),
            ];
        }

        return view('QldtOto.giay-xac-nhan-hoan-thanh', [
            'item' => $trang['item'],
            'duongDan' => $trang['duong_dan'],
            'khoaOptions' => QuyetDinhHocVienForm::khoaOptions(),
            'maKh' => $maKh,
            'hocVien' => $hocVien,
            'form' => $form,
        ]);
    }

    public function exportMot(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $this->validateXuat($request);
        $maDk = trim((string) $request->input('ma_dk', ''));
        if ($maDk === '') {
            return back()->withInput()->with('error', 'Chưa chọn học viên.');
        }

        try {
            $hv = $this->timHocVien($validated['ma_kh'], $maDk);
            $out = sys_get_temp_dir().'/'.uniqid('gxnht-', true).'.docx';
            $this->xuatMotHocVien($hv, $validated, $out);

            return response()->download($out, GiayXacNhanHoanThanhDocx::tenFile($maDk))->deleteFileAfterSend(true);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function exportTongStart(Request $request): JsonResponse
    {
        try {
            $validated = $this->validateXuat($request);
            $maDks = $this->danhSachMaDkChon($request, $validated['ma_kh']);
            if ($maDks === []) {
                return $this->jsonTong(['message' => 'Chưa chọn học viên nào.'], 422);
            }

            BienBanTongPdfExporter::assertLibreOfficeAvailable();

            $map = collect(BaoCaoDeNghiSatHachData::hocVien($validated['ma_kh']))->keyBy('ma_dk');
            $items = [];
            foreach ($maDks as $ma) {
                $row = $map->get($ma);
                $items[] = [
                    'ma' => $ma,
                    'ten' => Utf8::sanitize((string) ($row['ho_ten'] ?? $ma)),
                ];
            }

            @ini_set('memory_limit', '512M');
            $job = GiayXacNhanHoanThanhTongPdfSession::start($validated['ma_kh'], $validated, $items);

            return $this->jsonTong([
                'job_id' => $job['id'],
                'total' => count($job['items']),
                'items' => $job['items'],
            ]);
        } catch (Throwable $e) {
            return $this->jsonTong(['message' => Utf8::sanitize($e->getMessage()) ?: 'Không bắt đầu được phiên xuất.'], 500);
        }
    }

    public function exportTongAdd(Request $request): JsonResponse
    {
        $jobId = trim((string) $request->input('job_id', ''));
        if ($jobId === '') {
            return $this->jsonTong(['message' => 'Thiếu phiên xuất.'], 422);
        }

        try {
            @ini_set('memory_limit', '512M');
            @set_time_limit(0);

            $job = GiayXacNhanHoanThanhTongPdfSession::load($jobId);
            $items = $job['items'] ?? [];
            $total = count($items);
            $done = (int) ($job['done'] ?? 0);
            if ($total === 0) {
                return $this->jsonTong(['message' => 'Không có học viên để xuất.'], 422);
            }
            if ($done >= $total) {
                if (($job['phase'] ?? '') === 'pdf') {
                    return $this->jsonTong($this->pdfPhaseProgressPayload($job));
                }
                if (is_file((string) ($job['combined_pdf'] ?? ''))) {
                    return $this->jsonTong($this->finishedTongPayload($job, $jobId));
                }

                return $this->jsonTong(['message' => 'Phiên xuất đã hoàn tất.'], 422);
            }

            $ma = trim((string) $request->input('ma', ''));
            if ($ma === '') {
                $ma = (string) ($items[$done]['ma'] ?? '');
            }
            $expected = (string) ($items[$done]['ma'] ?? '');
            if ($ma === '' || ($expected !== '' && $ma !== $expected)) {
                return $this->jsonTong(['message' => 'Thứ tự xuất không khớp phiên.'], 422);
            }

            $opts = (array) ($job['opts'] ?? []);
            $hv = $this->timHocVien((string) $job['ma_khoa_hoc'], $ma);
            $dir = GiayXacNhanHoanThanhTongPdfSession::dir($jobId);
            $pages = GiayXacNhanHoanThanhTongPdfSession::pagesDir($dir);
            @mkdir($pages, 0755, true);
            $docx = $pages.DIRECTORY_SEPARATOR.sprintf('%04d-%s', $done + 1, GiayXacNhanHoanThanhDocx::tenFile($ma));
            $this->xuatMotHocVien($hv, $opts, $docx);

            $files = $job['files'] ?? [];
            $files[] = $docx;
            $job['files'] = $files;
            $job['done'] = $done + 1;

            if ($job['done'] >= $total) {
                BienBanTongPdfExporter::assertLibreOfficeAvailable();
                $job['phase'] = 'pdf';
                $job['pdf_done'] = 0;
                $job['pdf_files'] = [];
                GiayXacNhanHoanThanhTongPdfSession::save($job);

                return $this->jsonTong(array_merge([
                    'done' => $job['done'],
                    'total' => $total,
                    'name' => Utf8::sanitize((string) ($items[$done]['ten'] ?? $ma)),
                ], $this->pdfPhaseProgressPayload($job)));
            }

            GiayXacNhanHoanThanhTongPdfSession::save($job);

            return $this->jsonTong([
                'done' => $job['done'],
                'total' => $total,
                'name' => Utf8::sanitize((string) ($items[$done]['ten'] ?? $ma)),
            ]);
        } catch (Throwable $e) {
            return $this->jsonTong(['message' => Utf8::sanitize($e->getMessage()) ?: 'Xuất Word thất bại.'], 500);
        }
    }

    public function exportTongPdfStep(Request $request): JsonResponse
    {
        $jobId = trim((string) $request->input('job_id', ''));
        if ($jobId === '') {
            return $this->jsonTong(['message' => 'Thiếu phiên xuất.'], 422);
        }

        try {
            @ini_set('memory_limit', '512M');
            @set_time_limit(0);

            $job = GiayXacNhanHoanThanhTongPdfSession::load($jobId);
            if (($job['phase'] ?? '') !== 'pdf') {
                if (is_file((string) ($job['combined_pdf'] ?? ''))) {
                    return $this->jsonTong($this->finishedTongPayload($job, $jobId));
                }

                return $this->jsonTong(['message' => 'Phiên không ở bước chuyển PDF.'], 422);
            }

            /** @var list<string> $docxFiles */
            $docxFiles = $job['files'] ?? [];
            $pdfTotal = count($docxFiles);
            $pdfDone = (int) ($job['pdf_done'] ?? 0);
            if ($pdfTotal === 0) {
                return $this->jsonTong(['message' => 'Không có file Word để chuyển PDF.'], 422);
            }

            $dir = GiayXacNhanHoanThanhTongPdfSession::dir($jobId);
            $exporter = new BienBanTongPdfExporter();

            if ($pdfDone < $pdfTotal) {
                $batchSize = BienBanTongPdfExporter::pdfBatchSize();
                $chunk = array_slice($docxFiles, $pdfDone, $batchSize);
                $newPdfs = $exporter->convertDocxBatch($chunk, $dir);
                /** @var list<string> $pdfFiles */
                $pdfFiles = $job['pdf_files'] ?? [];
                foreach ($newPdfs as $pdfPath) {
                    $pdfFiles[] = $pdfPath;
                }
                $job['pdf_files'] = $pdfFiles;
                $job['pdf_done'] = $pdfDone + count($chunk);
                GiayXacNhanHoanThanhTongPdfSession::save($job);

                $items = $job['items'] ?? [];
                $lastIdx = min($job['pdf_done'] - 1, $pdfTotal - 1);
                $label = Utf8::sanitize((string) ($items[$lastIdx]['ten'] ?? $items[$lastIdx]['ma'] ?? ''));

                return $this->jsonTong(array_merge(
                    $this->pdfPhaseProgressPayload($job),
                    ['name' => $label, 'pdf_batch' => count($chunk)]
                ));
            }

            /** @var list<string> $pdfFiles */
            $pdfFiles = $job['pdf_files'] ?? [];
            $exporter->mergePdfs($pdfFiles, (string) $job['combined_pdf']);
            $job['phase'] = 'done';
            GiayXacNhanHoanThanhTongPdfSession::save($job);

            return $this->jsonTong(array_merge(
                [
                    'done' => (int) ($job['done'] ?? $pdfTotal),
                    'total' => $pdfTotal,
                    'phase' => 'done',
                    'pdf_done' => $pdfTotal,
                    'pdf_total' => $pdfTotal,
                    'status' => 'Đang gộp PDF…',
                ],
                $this->downloadMeta($jobId)
            ));
        } catch (Throwable $e) {
            return $this->jsonTong(['message' => Utf8::sanitize($e->getMessage()) ?: 'Chuyển PDF thất bại.'], 500);
        }
    }

    public function exportTongDownload(string $job): BinaryFileResponse|RedirectResponse
    {
        try {
            $session = GiayXacNhanHoanThanhTongPdfSession::load($job);
        } catch (Throwable $e) {
            return redirect()
                ->route('qldtoto.'.MenuQldt::tenRouteTrang(self::SLUG).'.index')
                ->with('error', $e->getMessage());
        }

        $pdf = (string) ($session['combined_pdf'] ?? '');
        if (! is_file($pdf)) {
            return redirect()
                ->route('qldtoto.'.MenuQldt::tenRouteTrang(self::SLUG).'.index')
                ->with('error', 'Chưa có file PDF tổng.');
        }

        $safe = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($session['ma_khoa_hoc'] ?? 'khoa')) ?: 'khoa';

        return response()->download($pdf, 'giay-xac-nhan-ht-'.$safe.'.pdf');
    }

    /**
     * @return array<string, string>
     */
    private function validateXuat(Request $request): array
    {
        return $request->validate([
            'ma_kh' => ['required', 'string', 'max:50'],
            'hang_nhan' => ['required', 'string', 'max:80'],
            'tu_ngay' => ['required', 'date'],
            'den_ngay' => ['required', 'date'],
            'so_ngay' => ['required', 'integer', 'min:0', 'max:9999'],
            'ngay_quyet_dinh' => ['required', 'date'],
            'giam_doc' => ['required', 'string', 'max:120'],
        ]);
    }

    /**
     * @return list<string>
     */
    private function danhSachMaDkChon(Request $request, string $maKh): array
    {
        $chiChon = array_values(array_filter(array_map('strval', (array) $request->input('ma_dk_chon', []))));
        $tatCa = array_column(BaoCaoDeNghiSatHachData::hocVien($maKh), 'ma_dk');
        if ($chiChon === []) {
            return $tatCa;
        }

        $choPhep = array_flip($tatCa);

        return array_values(array_filter($chiChon, fn (string $m) => isset($choPhep[$m])));
    }

    /**
     * @return array{ma_dk: string, ho_ten: string, ngay_sinh: string, so_cmnd: string, dat: bool, ...}
     */
    private function timHocVien(string $maKh, string $maDk): array
    {
        foreach (BaoCaoDeNghiSatHachData::hocVien($maKh) as $hv) {
            if ($hv['ma_dk'] === $maDk) {
                return $hv;
            }
        }

        throw new \InvalidArgumentException('Không tìm thấy học viên trong khoá.');
    }

    /**
     * @param  array<string, mixed>  $hv
     * @param  array<string, mixed>  $opts
     */
    private function xuatMotHocVien(array $hv, array $opts, string $out): void
    {
        $hangCode = BaoCaoDangKyKhoaHoc::nhanHangTuKhoa(
            KhoaHoc::query()->find((string) ($opts['ma_kh'] ?? ''))
        );

        GiayXacNhanHoanThanhDocx::generate([
            'so_giay' => DanhSachKemQuyetDinhHoanThanhExcelExporter::soGiayXacNhanHt(
                (string) $hv['ma_dk'],
                $hangCode
            ),
            'ho_ten' => (string) ($hv['ho_ten'] ?? ''),
            'ngay_sinh' => BaoCaoDeNghiSatHachData::ngay($hv['ngay_sinh'] ?? null),
            'so_cccd' => (string) ($hv['so_cmnd'] ?? ''),
            'hang_nhan' => (string) ($opts['hang_nhan'] ?? ''),
            'so_ngay' => (int) ($opts['so_ngay'] ?? 0),
            'tu_ngay' => Carbon::parse((string) $opts['tu_ngay'])->format('d/m/Y'),
            'den_ngay' => Carbon::parse((string) $opts['den_ngay'])->format('d/m/Y'),
            'ngay_ky' => (string) ($opts['ngay_quyet_dinh'] ?? $opts['ngay_ky'] ?? ''),
            'giam_doc' => (string) ($opts['giam_doc'] ?? GiayXacNhanHoanThanhDocx::GIAM_DOC_MAC_DINH),
        ], $out);
    }

    /**
     * @param  array<string, mixed>  $job
     * @return array<string, mixed>
     */
    private function finishedTongPayload(array $job, string $jobId): array
    {
        $total = count($job['items'] ?? []);

        return array_merge([
            'done' => (int) ($job['done'] ?? $total),
            'total' => $total,
        ], $this->downloadMeta($jobId));
    }

    /** @return array<string, string> */
    private function downloadMeta(string $jobId): array
    {
        return [
            'download_url' => route('qldtoto.'.MenuQldt::tenRouteTrang(self::SLUG).'.export-tong.download', $jobId),
            'download_kind' => 'pdf',
        ];
    }

    /**
     * @param  array<string, mixed>  $job
     * @return array<string, mixed>
     */
    private function pdfPhaseProgressPayload(array $job): array
    {
        /** @var list<string> $docxFiles */
        $docxFiles = $job['files'] ?? [];
        $pdfTotal = count($docxFiles);
        $pdfDone = (int) ($job['pdf_done'] ?? 0);
        $total = count($job['items'] ?? []);
        $batch = BienBanTongPdfExporter::pdfBatchSize();
        $nextFrom = $pdfDone + 1;
        $nextTo = min($pdfDone + $batch, $pdfTotal);

        return [
            'done' => (int) ($job['done'] ?? $total),
            'total' => $total,
            'phase' => 'pdf',
            'pdf_done' => $pdfDone,
            'pdf_total' => $pdfTotal,
            'pdf_batch_size' => $batch,
            'status' => $pdfDone >= $pdfTotal
                ? 'Đang gộp file PDF tổng…'
                : 'Đang chuyển PDF '.$nextFrom.'–'.$nextTo.'/'.$pdfTotal.' (LibreOffice)…',
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function jsonTong(array $data, int $status = 200): JsonResponse
    {
        return response()->json(
            $data,
            $status,
            [],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
