<?php

namespace App\Http\Controllers\PMGPLX;

use App\Http\Controllers\Controller;
use App\Rules\ExcelUpload;
use App\Support\PMGPLX\Jp2PhotoEncoder;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

class NhapHocVienTuFileController extends Controller
{
    private const SESSION_KEY = 'pmgplx.dm.hoc_vien.nhap_file.preview';

    private const PREVIEW_ROW_LIMIT = 50;

    public function create(): View
    {
        $khoaHocs = DB::connection('sqlsrv')
            ->table('KhoaHoc')
            ->orderByDesc('MaKH')
            ->get(['MaKH', 'TenKH']);

        return view('PMGPLX.danh-muc.hoc-vien-nhap-tu-file', compact('khoaHocs'));
    }

    public function convertImage(Request $request, Jp2PhotoEncoder $encoder): JsonResponse
    {
        $validated = $request->validate([
            'ma_khoa_hoc' => ['required', 'string', 'max:50'],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:10240'],
        ]);

        $db = DB::connection('sqlsrv');
        $khoaHoc = $db->table('KhoaHoc')->where('MaKH', $validated['ma_khoa_hoc'])->first(['MaKH']);
        if ($khoaHoc === null) {
            return response()->json(['message' => 'Khóa học không tồn tại.'], 422);
        }

        $uploadedFile = $request->file('image');
        $imageSize = @getimagesize($uploadedFile->getPathname());
        if ($imageSize === false || $imageSize[0] > 8000 || $imageSize[1] > 8000) {
            return response()->json(['message' => 'Ảnh không hợp lệ hoặc kích thước nguồn vượt quá 8000×8000.'], 422);
        }
        $fileStem = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        if (! preg_match('/^(\d{9,12})\s*[-–—]\s*.+$/u', $fileStem, $matches)) {
            return response()->json(['message' => 'Tên file cần theo dạng CCCD-Họ và tên, ví dụ 040188038842-Trương Thị Thúy Vân.jpg.'], 422);
        }
        $cccd = $matches[1];

        $learners = $db->table('NguoiLX as n')
            ->join('NguoiLX_HoSo as h', 'h.MaDK', '=', 'n.MaDK')
            ->where('h.MaKhoaHoc', $khoaHoc->MaKH)
            ->where('n.SoCMT', $cccd)
            ->distinct()
            ->get(['n.MaDK']);
        if ($learners->count() !== 1) {
            return response()->json([
                'message' => $learners->isEmpty()
                    ? 'Không tìm thấy CCCD trong khóa học đã chọn.'
                    : 'CCCD khớp nhiều mã đăng ký trong khóa học; cần kiểm tra thủ công.',
            ], $learners->isEmpty() ? 404 : 409);
        }

        $maDk = (string) $learners->first()->MaDK;
        $dossierQuery = $db->table('NguoiLX_HoSo')
            ->where('MaDK', $maDk)
            ->where('MaKhoaHoc', $khoaHoc->MaKH);
        if (! $dossierQuery->exists()) {
            return response()->json(['message' => 'Không tìm thấy hồ sơ của học viên trong khóa học.'], 404);
        }

        $uploadRoot = trim((string) config('pmgplx.anh.upload_root'));
        if ($uploadRoot === '') {
            return response()->json(['message' => 'Chưa cấu hình thư mục lưu ảnh GPLX.'], 503);
        }
        if (! preg_match('/^[A-Za-z0-9._-]+$/', (string) $khoaHoc->MaKH)
            || ! preg_match('/^[A-Za-z0-9._-]+$/', $maDk)) {
            return response()->json(['message' => 'Mã khóa học hoặc mã đăng ký không hợp lệ để tạo đường dẫn ảnh.'], 422);
        }

        $outputPath = rtrim($uploadRoot, DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.'CSDT'
            .DIRECTORY_SEPARATOR.$khoaHoc->MaKH
            .DIRECTORY_SEPARATOR.$maDk.'.jp2';
        $dbPath = 'C:\\GPLX\\CSDT\\'.$khoaHoc->MaKH.'\\'.$maDk.'.jp2';
        $hadPreviousImage = is_file($outputPath);
        $previousImage = $hadPreviousImage ? file_get_contents($outputPath) : null;

        try {
            $result = $encoder->encode($uploadedFile->getPathname(), $outputPath);
            $dossierQuery->update(['DuongDanAnh' => $dbPath]);
        } catch (Throwable $e) {
            report($e);
            if (is_string($previousImage)) {
                @file_put_contents($outputPath, $previousImage, LOCK_EX);
            } elseif (! $hadPreviousImage) {
                @unlink($outputPath);
            }

            return response()->json(['message' => 'Không xử lý được ảnh: '.$e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Đã chuyển đổi ảnh.',
            'cccd' => $cccd,
            'ma_dk' => $maDk,
            'output_name' => basename($outputPath),
            'bytes' => $result['bytes'],
            'width' => $result['width'],
            'height' => $result['height'],
        ]);
    }

    public function downloadCoursePhotos(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ma_khoa_hoc' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
            'delete_after_download' => ['nullable', 'in:1'],
        ], [
            'ma_khoa_hoc.required' => 'Vui lòng chọn khóa học trước khi tải thư mục ảnh.',
        ]);

        $maKhoaHoc = $validated['ma_khoa_hoc'];
        $uploadRoot = rtrim(trim((string) config('pmgplx.anh.upload_root')), DIRECTORY_SEPARATOR);
        $sourceDir = $uploadRoot.DIRECTORY_SEPARATOR.'CSDT'.DIRECTORY_SEPARATOR.$maKhoaHoc;

        if ($uploadRoot === '' || ! is_dir($sourceDir)) {
            return back()->with('error', 'Khóa học chưa có thư mục ảnh JP2 để tải.');
        }

        $tempDir = storage_path('app/temp/photo-download');
        if (! is_dir($tempDir) && ! mkdir($tempDir, 0755, true) && ! is_dir($tempDir)) {
            return back()->with('error', 'Không tạo được thư mục ZIP tạm.');
        }

        $zipPath = $tempDir.'/'.'anh-khoa-'.$maKhoaHoc.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Không tạo được file ZIP thư mục ảnh.');
        }

        $fileCount = 0;
        foreach (glob($sourceDir.DIRECTORY_SEPARATOR.'*.jp2') ?: [] as $photoPath) {
            if (is_file($photoPath) && $zip->addFile($photoPath, $maKhoaHoc.DIRECTORY_SEPARATOR.basename($photoPath))) {
                $fileCount++;
            }
        }
        if (! $zip->close()) {
            @unlink($zipPath);

            return back()->with('error', 'Không đóng được file ZIP thư mục ảnh.');
        }
        if ($fileCount === 0) {
            @unlink($zipPath);

            return back()->with('error', 'Khóa học chưa có file ảnh JP2 để tải.');
        }

        if (($validated['delete_after_download'] ?? null) === '1') {
            foreach (glob($sourceDir.DIRECTORY_SEPARATOR.'*.jp2') ?: [] as $photoPath) {
                @unlink($photoPath);
            }
            @rmdir($sourceDir);
        }

        return response()->download($zipPath, $maKhoaHoc.'.zip')->deleteFileAfterSend(true);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'ma_khoa_hoc' => ['required', 'string', 'max:50'],
            'file' => ['required', 'file', new ExcelUpload(['csv']), 'max:10240'],
        ], [
            'ma_khoa_hoc.required' => 'Vui lòng chọn khóa học.',
            'file.required' => 'Vui lòng chọn file Excel.',
        ]);

        $db = DB::connection('sqlsrv');
        $khoaHoc = $db->table('KhoaHoc')
            ->where('MaKH', $request->string('ma_khoa_hoc')->trim()->toString())
            ->first(['MaKH', 'TenKH', 'HangGPLX', 'HangDT']);

        if ($khoaHoc === null) {
            return back()->withInput()->withErrors(['ma_khoa_hoc' => 'Khóa học không tồn tại.']);
        }

        $file = $request->file('file');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rawRows = $sheet->toArray(null, true, true, false);
            $unformattedRows = $sheet->toArray(null, true, false, false);
            $header = $this->findHeader($rawRows);
            if ($header === null) {
                return back()->withInput()->with('error', 'Không tìm thấy hàng tiêu đề có cột “Họ và tên học viên” và “Ngày sinh”.');
            }

            [$headerRow, $columns] = $header;
            $missing = $this->missingRequiredColumns($columns);
            if ($missing !== []) {
                return back()->withInput()->with('error', 'File thiếu cột bắt buộc: '.implode(', ', $missing).'.');
            }

            $sourceRows = [];
            foreach (array_slice($rawRows, $headerRow + 1, null, true) as $index => $row) {
                if (collect($row)->every(fn ($value) => $this->normalizeCell($value) === null || $this->normalizeCell($value) === '')) {
                    continue;
                }
                $sourceRows[] = [
                    'row_number' => $index + 1,
                    'cells' => $row,
                    'unformatted_cells' => $unformattedRows[$index] ?? [],
                ];
            }

            if ($sourceRows === []) {
                return back()->with('error', 'File Excel không có dữ liệu.');
            }

            $dvhcRows = $db->table('DM_DVHC')->get(['MaDvhc', 'MaDVQL', 'TenDvhc', 'TenDayDu']);
            $dvhcMap = $this->buildDvhcMap($dvhcRows);
            $mappedRows = [];
            foreach ($sourceRows as $source) {
                $mapped = $this->mapRow($source['cells'], $source['unformatted_cells'], $columns, $dvhcMap, $khoaHoc);
                $mapped['row_number'] = $source['row_number'];
                $mapped['errors'] = $mapped['errors'] ?? [];
                $mappedRows[] = $mapped;
            }

            $cccds = collect($mappedRows)
                ->map(fn (array $row) => trim((string) ($row['nguoi_lx']['SoCMT'] ?? '')))
                ->filter()
                ->unique()
                ->values();
            $existingPeople = $cccds->isEmpty()
                ? collect()
                : $db->table('NguoiLX')->whereIn('SoCMT', $cccds)->get(['MaDK', 'SoCMT'])->groupBy('SoCMT');
            $existingMaDks = $existingPeople->flatten(1)->pluck('MaDK')->unique()->values();
            $existingDossiers = $existingMaDks->isEmpty()
                ? collect()
                : $db->table('NguoiLX_HoSo')
                    ->whereIn('MaDK', $existingMaDks)
                    ->orderByDesc('SoHoSo')
                    ->get(['MaDK', 'SoHoSo', 'MaKhoaHoc', 'DuongDanAnh'])
                    ->groupBy('MaDK');

            $prefix = '44007-'.now()->format('Ymd');
            $lastMaDk = $db->table('NguoiLX')
                ->where('MaDK', 'like', $prefix.'-%')
                ->orderByDesc('MaDK')
                ->value('MaDK');
            $nextSequence = $this->sequenceFromMaDk($lastMaDk, $prefix) + 1;
            $nextSoHoSo = (int) $db->table('NguoiLX_HoSo')
                ->where('MaKhoaHoc', $khoaHoc->MaKH)
                ->selectRaw('MAX(TRY_CONVERT(int, SoHoSo)) as max_so_ho_so')
                ->value('max_so_ho_so') + 1;

            $rows = [];
            $seenInFile = [];
            $previewIndex = 0;
            foreach ($mappedRows as $mapped) {
                $cccd = trim((string) ($mapped['nguoi_lx']['SoCMT'] ?? ''));
                $matches = $cccd !== '' ? $existingPeople->get($cccd, collect()) : collect();

                if ($cccd !== '' && isset($seenInFile[$cccd])) {
                    $mapped['operation'] = 'conflict';
                    $mapped['ma_dk'] = $seenInFile[$cccd]['ma_dk'];
                    $mapped['so_ho_so'] = $seenInFile[$cccd]['so_ho_so'];
                    $mapped['errors'][] = 'Số CCCD bị lặp trong file (dòng '.$seenInFile[$cccd]['row_number'].').';
                } elseif ($matches->count() > 1) {
                    $mapped['operation'] = 'conflict';
                    $mapped['ma_dk'] = null;
                    $mapped['so_ho_so'] = null;
                    $mapped['manual_required'] = true;
                    $mapped['conflict_candidates'] = $matches->map(function (object $match) use ($existingDossiers): array {
                        $maDk = (string) $match->MaDK;
                        $dossiers = $existingDossiers->get($maDk, collect());

                        return [
                            'ma_dk' => $maDk,
                            'dossiers' => $dossiers->map(fn (object $dossier): array => [
                                'MaKhoaHoc' => (string) $dossier->MaKhoaHoc,
                                'SoHoSo' => (string) $dossier->SoHoSo,
                            ])->values()->all(),
                        ];
                    })->values()->all();
                } elseif ($matches->count() === 1) {
                    $mapped['ma_dk'] = (string) $matches->first()->MaDK;
                    $dossier = $existingDossiers->get($mapped['ma_dk'], collect())->first();
                    if ($dossier !== null) {
                        $mapped['existing_ma_khoa_hoc'] = (string) $dossier->MaKhoaHoc;
                        $mapped['existing_so_ho_so'] = (string) $dossier->SoHoSo;
                        $mapped['ho_so']['DuongDanAnh'] = $dossier->DuongDanAnh;
                        if ((string) $dossier->MaKhoaHoc === (string) $khoaHoc->MaKH) {
                            $mapped['operation'] = 'update';
                            $mapped['so_ho_so'] = (string) $dossier->SoHoSo;
                        } else {
                            $mapped['operation'] = 'move';
                            $mapped['so_ho_so'] = str_pad((string) $nextSoHoSo++, 3, '0', STR_PAD_LEFT);
                        }
                    } else {
                        $mapped['operation'] = 'enroll';
                        $mapped['so_ho_so'] = str_pad((string) $nextSoHoSo++, 3, '0', STR_PAD_LEFT);
                    }
                } else {
                    if ($nextSequence > 999999) {
                        return back()->with('error', 'Đã vượt quá số thứ tự MaDK tối đa trong ngày.');
                    }
                    $mapped['operation'] = 'insert';
                    $mapped['ma_dk'] = $prefix.'-'.str_pad((string) $nextSequence++, 6, '0', STR_PAD_LEFT);
                    $mapped['so_ho_so'] = str_pad((string) $nextSoHoSo++, 3, '0', STR_PAD_LEFT);
                }

                if ($cccd !== '' && ! isset($seenInFile[$cccd])) {
                    $seenInFile[$cccd] = [
                        'row_number' => $mapped['row_number'],
                        'ma_dk' => $mapped['ma_dk'],
                        'so_ho_so' => $mapped['so_ho_so'],
                    ];
                }
                $mapped['preview_index'] = $previewIndex++;
                $mapped['nguoi_lx']['MaDK'] = $mapped['ma_dk'];
                $mapped['ho_so']['MaDK'] = $mapped['ma_dk'];
                $mapped['ho_so']['SoHoSo'] = $mapped['so_ho_so'];
                if (in_array($mapped['operation'], ['insert', 'enroll'], true)) {
                    $mapped['ho_so']['DuongDanAnh'] = 'C:\\GPLX\\CSDT\\'.$khoaHoc->MaKH.'\\'.$mapped['ma_dk'].'.jp2';
                }
                $mapped['giay_to'] = ($mapped['operation'] === 'conflict')
                    ? []
                    : $this->giayToRows($mapped['ma_dk'], $mapped['so_ho_so']);
                $rows[] = $mapped;
            }

            $request->session()->put(self::SESSION_KEY, [
                'file_name' => $file->getClientOriginalName(),
                'rows' => $rows,
                'khoa_hoc' => ['MaKH' => $khoaHoc->MaKH, 'TenKH' => $khoaHoc->TenKH],
            ]);

            return redirect()->route('pmgplx.dm.hoc-vien.nhap-file.preview');
        } catch (Throwable $e) {
            return back()->with('error', 'Không đọc được file Excel: '.$e->getMessage());
        }
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate([
            'limit' => ['required', 'in:1,all'],
            'selected_ma_dk' => ['nullable', 'array'],
            'selected_ma_dk.*' => ['nullable', 'string', 'max:50'],
        ]);
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()->route('pmgplx.dm.hoc-vien.nhap-file.create')
                ->with('error', 'Phiên xem trước đã hết hạn. Vui lòng tải lại file.');
        }

        $rows = $request->input('limit') === '1' ? array_slice($preview['rows'], 0, 1) : $preview['rows'];
        $selectedMaDks = $request->input('selected_ma_dk', []);
        foreach ($rows as $rowIndex => $row) {
            if (! empty($row['errors'])) {
                return redirect()->route('pmgplx.dm.hoc-vien.nhap-file.preview')
                    ->with('error', 'Không thể lưu: vui lòng xử lý các lỗi trong dữ liệu được chọn trước.');
            }
        }

        $db = DB::connection('sqlsrv');
        $targetCourse = (string) $preview['khoa_hoc']['MaKH'];
        try {
            foreach ($rows as $rowIndex => $row) {
                if (($row['operation'] ?? null) !== 'conflict') {
                    continue;
                }

                $selectionKey = (string) ($row['preview_index'] ?? $rowIndex);
                $selectedMaDk = trim((string) ($selectedMaDks[$selectionKey] ?? ''));
                $allowedMaDks = array_column($row['conflict_candidates'] ?? [], 'ma_dk');
                if ($selectedMaDk === '' || ! in_array($selectedMaDk, $allowedMaDks, true)) {
                    throw new \RuntimeException('Vui lòng chọn mã đăng ký thủ công cho CCCD trùng.');
                }

                $rows[$rowIndex] = $this->resolveManualConflict($db, $row, $selectedMaDk, $targetCourse);
            }
        } catch (Throwable $e) {
            return redirect()->route('pmgplx.dm.hoc-vien.nhap-file.preview')
                ->with('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Không thể kiểm tra mã đăng ký được chọn.');
        }

        $counts = ['added' => 0, 'updated' => 0, 'enrolled' => 0, 'moved' => 0];
        try {
            $db->transaction(function () use ($db, $rows, &$counts): void {
                foreach ($rows as $row) {
                    $person = $db->table('NguoiLX')
                        ->where('MaDK', $row['ma_dk'])
                        ->lockForUpdate()
                        ->first(['MaDK', 'SoCMT']);
                    $personPayload = $row['nguoi_lx'];
                    unset($personPayload['MaDK'], $personPayload['NgayTao']);

                    if (in_array($row['operation'], ['insert', 'enroll'], true)) {
                        $row['ho_so']['SoNamLX'] = 0;
                        $row['ho_so']['SoKmLXAnToan'] = 0;
                    }

                    if ($row['operation'] === 'insert') {
                        $sameCccd = $db->table('NguoiLX')
                            ->where('SoCMT', $row['nguoi_lx']['SoCMT'])
                            ->exists();
                        if ($person !== null || $sameCccd) {
                            throw new \RuntimeException('Dữ liệu CCCD vừa thay đổi. Vui lòng tải lại file để xem trước lại.');
                        }
                        $db->table('NguoiLX')->insert($row['nguoi_lx']);
                        $db->table('NguoiLX_HoSo')->insert($row['ho_so']);
                        $db->table('NguoiLXHS_GiayTo')->insert($row['giay_to']);
                        $counts['added']++;
                        continue;
                    }

                    if (! in_array($row['operation'], ['update', 'move', 'enroll'], true)) {
                        throw new \RuntimeException('Dòng nhập có trạng thái không hợp lệ.');
                    }
                    if ($person === null || (string) $person->SoCMT !== (string) $row['nguoi_lx']['SoCMT']) {
                        throw new \RuntimeException('Học viên trùng CCCD vừa thay đổi. Vui lòng tải lại file để xem trước lại.');
                    }
                    $db->table('NguoiLX')->where('MaDK', $row['ma_dk'])->update($personPayload);

                    if (in_array($row['operation'], ['update', 'move'], true)) {
                        $oldCourse = $row['operation'] === 'move'
                            ? $row['existing_ma_khoa_hoc']
                            : $row['ho_so']['MaKhoaHoc'];
                        $existingDossier = $db->table('NguoiLX_HoSo')
                            ->where('MaDK', $row['ma_dk'])
                            ->where('MaKhoaHoc', $oldCourse)
                            ->where('SoHoSo', $row['existing_so_ho_so'])
                            ->lockForUpdate()
                            ->exists();
                        if (! $existingDossier) {
                            throw new \RuntimeException('Hồ sơ khóa học vừa thay đổi. Vui lòng tải lại file để xem trước lại.');
                        }
                        $dossierPayload = $row['ho_so'];
                        unset($dossierPayload['MaDK'], $dossierPayload['NgayTao']);
                        if ($row['operation'] === 'update') {
                            unset($dossierPayload['SoHoSo']);
                        }
                        $db->table('NguoiLX_HoSo')
                            ->where('MaDK', $row['ma_dk'])
                            ->where('MaKhoaHoc', $oldCourse)
                            ->update($dossierPayload);
                        if ($row['operation'] === 'move') {
                            $db->table('NguoiLXHS_GiayTo')
                                ->where('MaDK', $row['ma_dk'])
                                ->where('SoHoSo', $row['existing_so_ho_so'])
                                ->update(['SoHoSo' => $row['so_ho_so']]);
                            $counts['moved']++;
                        } else {
                            $counts['updated']++;
                        }
                        continue;
                    }

                    $alreadyHasDossier = $db->table('NguoiLX_HoSo')->where('MaDK', $row['ma_dk'])->exists();
                    if ($alreadyHasDossier) {
                        throw new \RuntimeException('Hồ sơ học viên vừa được tạo. Vui lòng tải lại file để xem trước lại.');
                    }
                    $db->table('NguoiLX_HoSo')->insert($row['ho_so']);
                    $db->table('NguoiLXHS_GiayTo')->insert($row['giay_to']);
                    $counts['enrolled']++;
                }
            });
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('pmgplx.dm.hoc-vien.nhap-file.preview')
                ->with('error', 'Chưa lưu được dữ liệu. Chi tiết lỗi đã được ghi vào log để kiểm tra.');
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('pmgplx.dm.hoc-vien.index')
            ->with('success', 'Khóa '.$preview['khoa_hoc']['MaKH'].': thêm '.$counts['added'].', cập nhật '.$counts['updated'].', chuyển khóa '.$counts['moved'].', ghi danh '.$counts['enrolled'].' học viên.');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()
                ->route('pmgplx.dm.hoc-vien.nhap-file.create')
                ->with('error', 'Chưa có dữ liệu xem trước. Vui lòng chọn file Excel.');
        }

        $rows = $preview['rows'];
        $limit = self::PREVIEW_ROW_LIMIT;

        return view('PMGPLX.danh-muc.hoc-vien-xem-truoc-nhap-file', [
            'preview' => $preview,
            'displayRows' => array_slice($rows, 0, $limit),
            'displayLimit' => $limit,
            'totalRows' => count($rows),
            'errorCount' => count(array_filter($rows, fn (array $row) => $row['errors'] !== [])),
            'manualConflictCount' => count(array_filter($rows, fn (array $row) => ($row['manual_required'] ?? false) === true)),
        ]);
    }

    private function resolveManualConflict(object $db, array $row, string $selectedMaDk, string $targetCourse): array
    {
        $cccd = (string) ($row['nguoi_lx']['SoCMT'] ?? '');
        $person = $db->table('NguoiLX')
            ->where('MaDK', $selectedMaDk)
            ->first(['MaDK', 'SoCMT']);
        if ($person === null || (string) $person->SoCMT !== $cccd) {
            throw new \RuntimeException('Mã đăng ký được chọn không còn khớp CCCD. Vui lòng tải lại file để xem trước lại.');
        }

        $dossiers = $db->table('NguoiLX_HoSo')
            ->where('MaDK', $selectedMaDk)
            ->orderByDesc('SoHoSo')
            ->get(['MaDK', 'SoHoSo', 'MaKhoaHoc', 'DuongDanAnh']);
        $sameCourse = $dossiers->first(fn (object $dossier): bool => (string) $dossier->MaKhoaHoc === $targetCourse);

        $row['ma_dk'] = $selectedMaDk;
        $row['nguoi_lx']['MaDK'] = $selectedMaDk;
        $row['ho_so']['MaDK'] = $selectedMaDk;
        if ($sameCourse !== null) {
            $row['operation'] = 'update';
            $row['so_ho_so'] = (string) $sameCourse->SoHoSo;
            $row['existing_ma_khoa_hoc'] = $targetCourse;
            $row['existing_so_ho_so'] = (string) $sameCourse->SoHoSo;
            $row['ho_so']['SoHoSo'] = $row['so_ho_so'];
            $row['ho_so']['DuongDanAnh'] = $sameCourse->DuongDanAnh;
        } elseif (! $dossiers->isEmpty()) {
            $dossier = $dossiers->first();
            $nextSoHoSo = (int) $db->table('NguoiLX_HoSo')
                ->where('MaKhoaHoc', $targetCourse)
                ->selectRaw('MAX(TRY_CONVERT(int, SoHoSo)) as max_so_ho_so')
                ->value('max_so_ho_so') + 1;
            $row['operation'] = 'move';
            $row['existing_ma_khoa_hoc'] = (string) $dossier->MaKhoaHoc;
            $row['existing_so_ho_so'] = (string) $dossier->SoHoSo;
            $row['so_ho_so'] = str_pad((string) $nextSoHoSo, 3, '0', STR_PAD_LEFT);
            $row['ho_so']['SoHoSo'] = $row['so_ho_so'];
            $row['ho_so']['DuongDanAnh'] = $dossier->DuongDanAnh;
        } else {
            $nextSoHoSo = (int) $db->table('NguoiLX_HoSo')
                ->where('MaKhoaHoc', $targetCourse)
                ->selectRaw('MAX(TRY_CONVERT(int, SoHoSo)) as max_so_ho_so')
                ->value('max_so_ho_so') + 1;
            $row['operation'] = 'enroll';
            $row['so_ho_so'] = str_pad((string) $nextSoHoSo, 3, '0', STR_PAD_LEFT);
            $row['ho_so']['SoHoSo'] = $row['so_ho_so'];
        }

        $row['manual_required'] = false;
        $row['giay_to'] = $this->giayToRows($selectedMaDk, (string) $row['so_ho_so']);

        return $row;
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('pmgplx.dm.hoc-vien.nhap-file.create');
    }

    private function normalizeCell(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }

    /** @return array{0: int, 1: array<string, int>}|null */
    private function findHeader(array $rows): ?array
    {
        foreach (array_slice($rows, 0, 20, true) as $rowIndex => $row) {
            $headers = array_map(fn ($value) => $this->normalizeHeader((string) $value), $row);
            $columns = [];
            foreach ($this->headerPatterns() as $key => $patterns) {
                foreach ($headers as $columnIndex => $header) {
                    foreach ($patterns as $pattern) {
                        $matches = in_array($pattern, ['ngay cap', 'noi cap', 'noi cap g'], true)
                            ? $header === $pattern
                            : str_contains($header, $pattern);
                        if ($matches) {
                            $columns[$key] = $columnIndex;
                            break 2;
                        }
                    }
                }
            }
            if (isset($columns['name'], $columns['birth_date'])) {
                return [$rowIndex, $columns];
            }
        }

        return null;
    }

    /** @return array<string, list<string>> */
    private function headerPatterns(): array
    {
        return [
            'name' => ['ho va ten hoc vien'],
            'birth_date' => ['ngay sinh'],
            'birth_place' => ['noi dang ky khai sinh'],
            'residence' => ['noi cu tru'],
            'cccd' => ['so cccd'],
            'cccd_issue_date' => ['ngay cap cccd', 'ngay cap cmnd', 'ngay cap'],
            'cccd_issue_place' => ['noi cap cccd', 'noi cap cmnd', 'noi cap g', 'noi cap'],
            'gender' => ['gioi tinh'],
            'license_number' => ['so gplx neu co', 'so gplx'],
            'license_class' => ['hang gplx neu co', 'hang gplx'],
            'license_issuer' => ['ma noi cap gplx', 'ma don vi cap gplx'],
            'license_issue_date' => ['ngay cap gplx'],
            'license_pass_date' => ['ngay trung tuyen gplx', 'ngay trung tuyen'],
        ];
    }

    /** @param array<string, int> $columns
     *  @return list<string>
     */
    private function missingRequiredColumns(array $columns): array
    {
        $required = [
            'name' => 'Họ và tên học viên',
            'birth_date' => 'Ngày sinh',
            'birth_place' => 'NƠI ĐĂNG KÝ KHAI SINH',
            'residence' => 'NƠI CƯ TRÚ',
            'cccd' => 'Số CCCD',
            'cccd_issue_place' => 'NƠI CẤP',
        ];

        return array_values(array_map(
            fn (string $key) => $required[$key],
            array_keys(array_diff_key($required, $columns))
        ));
    }

    private function normalizeHeader(string $value): string
    {
        $value = mb_strtolower(Str::ascii(trim($value)));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '');
    }

    private function buildDvhcMap(iterable $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $entry = [
                'MaDvhc' => trim((string) $row->MaDvhc),
                'MaDVQL' => trim((string) $row->MaDVQL),
                'TenDayDu' => trim((string) $row->TenDayDu),
            ];
            $name = $this->normalizePlace((string) $row->TenDvhc);
            $parts = explode(',', $this->normalizePlace($entry['TenDayDu']));
            $keys = [$this->normalizePlace($entry['MaDvhc']), $name];
            if (count($parts) > 1 && $name !== '') {
                $parts[0] = $name;
                $keys[] = implode(',', $parts);
                if (count($parts) > 2) {
                    $keys['withoutDistrict'] = $name.','.end($parts);
                }
            }
            foreach ($keys as $kind => $key) {
                if ($key === '') {
                    continue;
                }
                // Never let row order decide between different administrative units.
                foreach (['exact' => $key, 'ascii' => Str::ascii($key)] as $type => $index) {
                    if ($kind === 'withoutDistrict') {
                        $type .= '_without_district';
                    }
                    if (array_key_exists($index, $map[$type] ?? []) && $map[$type][$index] !== $entry) {
                        $map[$type][$index] = null;
                    } else {
                        $map[$type][$index] = $entry;
                    }
                }
            }
        }

        return $map;
    }

    private function normalizePlace(string $value): string
    {
        $parts = explode(',', mb_strtolower($value));
        foreach ($parts as $i => $part) {
            $part = trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $part));
            if ($i > 0) {
                $part = preg_replace('/^(tỉnh|tinh|t|thành phố|thanh pho|tp|huyện|huyen|h|quận|quan|q|thị xã|thi xa|tx) /u', '', $part);
            } else {
                $part = preg_replace(['/^x /', '/^p /', '/^tt /'], ['xã ', 'phường ', 'thị trấn '], $part);
            }
            $parts[$i] = $part;
        }

        return rtrim(implode(',', $parts), ',');
    }

    private function findDvhc(array $map, string $place): ?array
    {
        $key = $this->normalizePlace($place);
        // Prefer matching all address levels before omitting a district.
        $types = ['exact', 'exact_without_district'];
        if (Str::isAscii($place)) {
            $types[] = 'ascii';
            $types[] = 'ascii_without_district';
        }
        foreach ($types as $type) {
            $index = str_starts_with($type, 'ascii') ? Str::ascii($key) : $key;
            if (array_key_exists($index, $map[$type] ?? [])) {
                return $map[$type][$index];
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function mapRow(array $cells, array $unformattedCells, array $columns, array $dvhcMap, object $khoaHoc): array
    {
        $value = fn (string $key): mixed => isset($columns[$key])
            ? $this->normalizeCell($cells[$columns[$key]] ?? null)
            : null;
        $rawValue = fn (string $key): mixed => isset($columns[$key])
            ? ($unformattedCells[$columns[$key]] ?? null)
            : null;
        $dateValue = function (string $key) use ($cells, $unformattedCells, $columns): ?Carbon {
            $column = $columns[$key] ?? null;
            if ($column === null) {
                return null;
            }
            $unformatted = $unformattedCells[$column] ?? null;
            if (is_numeric($unformatted) && (float) $unformatted > 1000 && (float) $unformatted < 100000) {
                return $this->parseDate($unformatted);
            }

            return $this->parseDate($cells[$column] ?? null);
        };
        $fullName = preg_replace('/\s+/u', ' ', trim((string) $value('name'))) ?? '';
        $nameParts = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $name = (string) array_pop($nameParts);
        $hoDem = implode(' ', $nameParts);
        $errors = [];
        if ($fullName === '' || $name === '') {
            $errors[] = 'Thiếu họ và tên học viên.';
        }

        $birthDate = $dateValue('birth_date');
        if ($birthDate === null) {
            $errors[] = 'Ngày sinh không hợp lệ.';
        }
        $cccd = $this->nullableString($value('cccd'));
        if ($cccd === null) {
            $errors[] = 'Thiếu số CCCD.';
        }
        $birthPlace = trim((string) $value('birth_place'));
        $residence = trim((string) $value('residence'));
        $birthDvhc = $this->findDvhc($dvhcMap, $birthPlace);
        $residenceDvhc = $this->findDvhc($dvhcMap, $residence);
        if ($birthPlace === '') {
            $errors[] = 'Thiếu NƠI ĐĂNG KÝ KHAI SINH.';
        } elseif ($birthDvhc === null) {
            $errors[] = 'Không xác định được duy nhất NƠI ĐĂNG KÝ KHAI SINH trong DM_DVHC.';
        }
        if ($residence === '') {
            $errors[] = 'Thiếu NƠI CƯ TRÚ.';
        } elseif ($residenceDvhc === null) {
            $errors[] = 'Không xác định được duy nhất NƠI CƯ TRÚ trong DM_DVHC.';
        }

        $cccdIssueDate = $dateValue('cccd_issue_date');
        $licenseIssueDate = $dateValue('license_issue_date');
        $licensePassDate = $dateValue('license_pass_date');
        $licenseNumber = $this->normalizeLicenseNumber($rawValue('license_number'), $value('license_number'));
        $licenseIssuer = $value('license_issuer');
        if ($licenseNumber !== null && blank($licenseIssuer)) {
            $errors[] = 'Đã có số GPLX nhưng thiếu mã đơn vị cấp GPLX.';
        }
        $cccdIssuePlace = $this->normalizeIssuePlace(
            $rawValue('cccd_issue_place'),
            $value('cccd_issue_place')
        );
        $now = now()->format('Y-m-d H:i:s');
        $gender = $this->mapGender((string) $value('gender'));
        return [
            'errors' => $errors,
            'dvhc_names' => [
                'NoiTT' => $birthDvhc['TenDayDu'] ?? '',
                'NoiCT' => $residenceDvhc['TenDayDu'] ?? '',
            ],
            'nguoi_lx' => [
                'DonViNhanHSo' => '44007',
                'HoDemNLX' => $hoDem,
                'TenNLX' => $name,
                'HoVaTen' => $fullName,
                'MaQuocTich' => 'VNM',
                'NgaySinh' => $birthDate?->format('Ymd'),
                'NoiTT' => '',
                'NoiTT_MaDVHC' => $birthDvhc['MaDvhc'] ?? null,
                'NoiTT_MaDVQL' => $birthDvhc['MaDVQL'] ?? null,
                'NoiCT' => '',
                'NoiCT_MaDVHC' => $residenceDvhc['MaDvhc'] ?? null,
                'NoiCT_MaDVQL' => $residenceDvhc['MaDVQL'] ?? null,
                'SO_CMND_CU' => null,
                'SoCMT' => $cccd,
                'NgayCapCMT' => $cccdIssueDate?->format('Y-m-d'),
                'NoiCapCMT' => $cccdIssuePlace,
                'NgayTao' => $now,
                'NgaySua' => $now,
                'GioiTinh' => $gender,
                'HoVaTenIn' => $fullName,
            ],
            'ho_so' => [
                'MaCSDT' => '44007',
                'MaSoGTVT' => '44',
                'MaDVNhanHSo' => '44007',
                'NgayNhanHSo' => $now,
                'MaLoaiHs' => 2,
                'TT_XuLy' => '03',
                'DuongDanAnh' => null,
                'NgayThuNhanAnh' => $now,
                'SoGPLXDaCo' => $licenseNumber,
                'HangGPLXDaCo' => $value('license_class') ?: null,
                'DonViCapGPLXDaCo' => filled($licenseIssuer) ? $licenseIssuer : null,
                'NgayCapGPLXDaCo' => $licenseIssueDate?->format('Ymd'),
                'NgayTTGPLXDaCo' => $licensePassDate?->format('Ymd'),
                'GiayCNSK' => 1,
                'MaKhoaHoc' => $khoaHoc->MaKH,
                'HangGPLX' => $khoaHoc->HangGPLX,
                'HangDaoTao' => $khoaHoc->HangDT,
                'NgayTao' => $now,
                'NgaySua' => $now,
                'MaHTCap' => 'CM_VN',
                'TrangThai' => 1,
                'CHON_IN_GPLX' => 1,
            ],
        ];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->startOfDay();
        }
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $text = trim((string) $value);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $text, $matches)) {
            return $this->makeDate((int) $matches[1], (int) $matches[2], (int) $matches[3]);
        }
        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $text, $matches)) {
            return $this->makeDate((int) $matches[3], (int) $matches[2], (int) $matches[1]);
        }
        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $text, $matches)) {
            return $this->makeDate((int) $matches[1], (int) $matches[2], (int) $matches[3]);
        }

        if (is_numeric($text) && (float) $text > 1000 && (float) $text < 100000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $text))->startOfDay();
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    private function makeDate(int $year, int $month, int $day): ?Carbon
    {
        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return Carbon::create($year, $month, $day)->startOfDay();
    }

    private function normalizeLicenseNumber(mixed $rawValue, mixed $formattedValue): ?string
    {
        $value = $rawValue ?? $formattedValue;
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value) && is_finite($value) && floor($value) === $value) {
            return number_format($value, 0, '.', '');
        }

        $text = trim((string) $value);
        if (preg_match('/^([+-]?\d+)\.0+$/', $text, $matches)) {
            return $matches[1];
        }

        return $text;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function normalizeIssuePlace(mixed $rawValue, mixed $formattedValue): ?string
    {
        $raw = $this->nullableString($rawValue);
        $formatted = $this->nullableString($formattedValue);

        if (is_numeric($rawValue) && (float) $rawValue === 0.0 && $formatted !== null && preg_match('/^0+$/', $formatted)) {
            return $formatted;
        }

        return $raw ?? $formatted;
    }

    private function mapGender(string $value): string
    {
        return match (mb_strtolower(Str::ascii(trim($value)))) {
            'nam', 'm', 'male' => 'M',
            'nu', 'f', 'female' => 'F',
            default => 'U',
        };
    }

    private function sequenceFromMaDk(?string $maDk, string $prefix): int
    {
        if ($maDk === null || ! preg_match('/^'.preg_quote($prefix, '/').('-(\d{6})').'$/', $maDk, $matches)) {
            return 0;
        }

        return (int) $matches[1];
    }

    /** @return array<int, array<string, mixed>> */
    private function giayToRows(string $maDk, string $soHoSo): array
    {
        $names = [
            1 => 'Đơn đề nghị học, sát hạch để cấp giấy phép lái xe theo mẫu quy định tại Phụ lục XI',
            2 => 'Bản sao chụp giấy chứng minh nhân dân hoặc hộ chiếu còn thời hạn',
            3 => 'Giấy chứng nhận sức khoẻ do cơ sở y tế có thẩm quyền cấp theo quy định',
        ];

        $rows = [];
        foreach ($names as $maGt => $tenGt) {
            $rows[] = ['MaGT' => $maGt, 'MaDK' => $maDk, 'SoHoSo' => $soHoSo, 'TenGT' => $tenGt, 'TrangThai' => 1];
        }

        return $rows;
    }
}
