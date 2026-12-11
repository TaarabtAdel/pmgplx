<?php

namespace App\Http\Controllers\PMGPLX;

use App\Http\Controllers\Controller;
use App\Models\PMGPLX\DmMonHoc;
use App\Rules\ExcelUpload;
use App\Models\PMGPLX\KhoaHoc;
use App\Models\PMGPLX\KhoaHocGiaoVien;
use App\Models\PMGPLX\KhoaHocXeTap;
use App\Models\PMGPLX\XeTap;
use App\Support\PMGPLX\LichCalendar;
use App\Support\PMGPLX\LichExcelBienSo;
use App\Support\PMGPLX\LichExcelDiaDiem;
use App\Support\PMGPLX\LichExcelNoiDungSkip;
use App\Support\PMGPLX\LichExcelTimeParser;
use App\Support\DaoTao\DatPhanCongHocVienSaver;
use App\Support\PMGPLX\GiaoVienLichCrossKhoaChecker;
use App\Support\PMGPLX\GiaoVienXeGan;
use App\Support\PMGPLX\KiemTraGiaoVienNhapLich;
use App\Support\PMGPLX\LichGvMonHoc;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use JsonException;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class NhapLichTuFileController extends Controller
{
    private const TEN_MON_HOC = 'Thực hành lái xe';

    protected function sessionExcelKey(): string
    {
        return 'pmgplx.lich.nhap_file.excel';
    }

    protected function sessionSaveKey(): string
    {
        return 'pmgplx.lich.nhap_file.save';
    }

    protected function nhapRoutePrefix(): string
    {
        return 'pmgplx.lich.nhap-file.';
    }

    protected function nhapRouteName(string $suffix): string
    {
        return $this->nhapRoutePrefix().$suffix;
    }

    protected function isSlotReplaceImport(): bool
    {
        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function enrichImportViewData(array $data): array
    {
        return array_merge($data, [
            'isSlotReplaceImport' => $this->isSlotReplaceImport(),
            'nhapLichRoutes' => [
                'store' => route($this->nhapRouteName('store')),
                'preview' => route($this->nhapRouteName('preview')),
                'preview_gv' => route($this->nhapRouteName('preview-gv')),
                'preview_xe' => route($this->nhapRouteName('preview-xe')),
                'preview_db' => route($this->nhapRouteName('preview-db')),
                'to_gv' => route($this->nhapRouteName('to-gv')),
                'to_xe' => route($this->nhapRouteName('to-xe')),
                'to_db' => route($this->nhapRouteName('to-db')),
                'confirm' => route($this->nhapRouteName('confirm')),
                'cancel' => route($this->nhapRouteName('cancel')),
                'create' => route($this->nhapRouteName('create')),
            ],
        ]);
    }

    public const SUBMIT_CHUNK_SIZE = 500;

    /** Trên ngưỡng này gửi qua rows_json (tránh max_input_vars ~1000). */
    public const SUBMIT_CHUNK_MIN_ROWS = 120;

    /** Số cột Excel cho mỗi giáo viên: Thứ, Thời Gian, Số Giờ, Nội dung, Chi tiết, Bắt đầu, Kết thúc */
    private const COLS_PER_TEACHER = 7;

    private const COL_THU = 0;

    private const COL_NGAY = 1;

    private const COL_SO_GIO = 2;

    private const COL_NOI_DUNG = 3;

    private const COL_CHI_TIET = 4;

    private const COL_BAT_DAU = 5;

    private const COL_KET_THUC = 6;

    public function create(): View
    {
        return view('PMGPLX.lich.nhap-tu-file', $this->enrichImportViewData([]));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', new ExcelUpload(['csv']), 'max:10240'],
        ], [
            'file.required' => 'Vui lòng chọn file Excel.',
        ]);

        $file = $request->file('file');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            // formatData = false: lấy serial/DateTime gốc — tránh chuỗi M/D/Y từ định dạng ô Excel (vd. hiển thị 06/10 nhưng đọc thành 10/13).
            $rawRows = $sheet->toArray(null, true, false, false);

            $data = [];
            foreach ($rawRows as $row) {
                $normalized = [];
                foreach ($row as $colIndex => $value) {
                    $normalized[$colIndex] = $this->normalizeCell($value);
                }

                $isEmpty = collect($normalized)->every(fn ($v) => $v === null || $v === '');
                if ($isEmpty) {
                    continue;
                }

                $data[] = $normalized;
            }

            if (count($data) < 2) {
                return back()->with('error', 'File Excel không có dữ liệu lịch hợp lệ.');
            }

            $preview = $this->buildExcelPreview($data, $file->getClientOriginalName());
            if ($preview['teachers'] === []) {
                return back()->with('error', 'Không tìm thấy khối giáo viên (mỗi giáo viên cần '.self::COLS_PER_TEACHER.' cột).');
            }

            $dateErrors = $this->collectNgayImportErrors($preview);
            if ($dateErrors !== []) {
                $shown = array_slice($dateErrors, 0, 8);
                $msg = "Lỗi cột ngày (định dạng dd/mm/yyyy):\n".implode("\n", $shown);
                if (count($dateErrors) > count($shown)) {
                    $msg .= "\n… và ".(count($dateErrors) - count($shown)).' lỗi khác.';
                }

                return back()->with('error', $msg);
            }

            $request->session()->forget($this->sessionSaveKey());
            $request->session()->put($this->sessionExcelKey(), $preview);

            return redirect()->route($this->nhapRouteName('preview'));
        } catch (Throwable $e) {
            return back()->with('error', 'Không đọc được file Excel: '.$e->getMessage());
        }
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get($this->sessionExcelKey());
        if (! is_array($preview) || empty($preview['teachers'])) {
            return redirect()
                ->route($this->nhapRouteName('create'))
                ->with('error', 'Chưa có dữ liệu xem trước. Vui lòng chọn file Excel.');
        }

        $kiemTra = new KiemTraGiaoVienNhapLich;
        foreach ($preview['teachers'] as &$teacher) {
            $teacher['kiem_tra_gv'] = $kiemTra->kiemTra(
                (string) ($teacher['ma_gv'] ?? ''),
                (string) ($teacher['ten_gv'] ?? '')
            );
        }
        unset($teacher);

        return view('PMGPLX.lich.xem-truoc-nhap-file', $this->enrichImportViewData([
            'preview' => $preview,
            'offDayDeletes' => $this->resolveOffDayDeletes($this->buildOffDaySyncFromExcel($preview)),
        ]));
    }

    /** Excel preview → build GV/Xe rows → màn xem trước lịch GV */
    public function toGvPreview(Request $request): RedirectResponse
    {
        $excel = $request->session()->get($this->sessionExcelKey());
        if (! is_array($excel) || empty($excel['teachers'])) {
            return redirect()
                ->route($this->nhapRouteName('create'))
                ->with('error', 'Chưa có dữ liệu Excel. Vui lòng chọn file.');
        }

        $built = $this->buildSaveRows($excel);
        if ($built['gv_rows'] === [] && ($built['off_day_sync'] ?? []) === []) {
            return redirect()
                ->route($this->nhapRouteName('preview'))
                ->with('error', 'Không có buổi nào để lưu (toàn ngày nghỉ hoặc thiếu giờ/ngày).');
        }

        $request->session()->put($this->sessionSaveKey(), $built);

        return redirect()->route($this->nhapRouteName('preview-gv'));
    }

    public function previewGv(Request $request): View|RedirectResponse
    {
        $save = $request->session()->get($this->sessionSaveKey());
        if (! is_array($save) || empty($save['gv_rows'])) {
            return redirect()
                ->route($this->nhapRouteName('preview'))
                ->with('error', 'Chưa có dữ liệu lịch giáo viên.');
        }

        $rows = $save['gv_rows'];
        $replaceMaKh = $this->maKhoaHocInImport($rows, []);
        $conflictCount = 0;
        $skipCount = 0;
        foreach ($rows as &$row) {
            $noiDung = (string) ($row['noi_dung'] ?? '');
            $chiTiet = (string) ($row['chi_tiet'] ?? '');
            $skip = LichExcelNoiDungSkip::isGvSkip($noiDung, $chiTiet);
            $row['skip_save'] = $skip;
            $row['will_update'] = false;

            if ($skip) {
                $row['conflict'] = false;
                $row['ghi_chu'] = LichExcelNoiDungSkip::gvSkipLabel();
                $skipCount++;

                continue;
            }

            $maKh = trim((string) ($row['MaKH'] ?? ''));
            $existingGv = $this->isSlotReplaceImport()
                ? $this->findGvLichSlotOnKhoa($maKh, $row['NgayBD'], $row['NgayKT'])
                : null;
            $ignoreMaLichLv = $existingGv !== null ? (int) $existingGv->MaLichLV : null;
            $crossKhoaHit = $this->gvCrossKhoaHit(
                $row['MaGV'],
                $maKh,
                $row['NgayBD'],
                $row['NgayKT'],
                $ignoreMaLichLv
            );
            $row['trung_chi_tiet'] = $crossKhoaHit !== null ? $this->moTaTrungGvKhoaKhac($crossKhoaHit) : '';
            if ($crossKhoaHit !== null) {
                $row['conflict'] = true;
                $row['ghi_chu'] = 'Trùng lịch GV '.$row['trung_chi_tiet'];
                $conflictCount++;
            } else {
                $bienSo = $this->bienSoTuDongHangImport($row);
                if ($bienSo !== '') {
                    $xeHit = GiaoVienLichCrossKhoaChecker::findOverlappingXeLich(
                        $row['MaGV'],
                        $bienSo,
                        $row['NgayBD'],
                        $row['NgayKT'],
                        $replaceMaKh
                    );
                    if ($xeHit !== null) {
                        $row['trung_chi_tiet'] = $this->moTaTrungXeKhoaKhac($xeHit);
                        $row['conflict'] = true;
                        $row['ghi_chu'] = $this->moTaTrungXeChungKhungGio($row['MaGV'], $xeHit);
                        $conflictCount++;
                    }
                }
            }

            if (empty($row['conflict'])) {
                if ($existingGv !== null) {
                    $row['conflict'] = false;
                    $row['will_update'] = true;
                    $row['ghi_chu'] = 'Thay GV theo khung giờ';
                } else {
                    $row['conflict'] = false;
                    $row['ghi_chu'] = $this->isSlotReplaceImport() ? 'Thêm buổi mới' : '';
                }
            }
        }
        unset($row);

        $conflictCount += GiaoVienLichCrossKhoaChecker::markCrossKhoaConflictsAmongImportRows($rows);
        $conflictCount += GiaoVienLichCrossKhoaChecker::markSharedXeConflictsAmongImportRows($rows);

        $save['gv_rows'] = $rows;
        $save['meta']['gv_conflict_count'] = $conflictCount;
        $save['meta']['gv_update_count'] = collect($rows)->where('will_update', true)->count();
        $save['meta']['gv_skip_count'] = $skipCount;
        $save['meta']['gv_ok_count'] = count($rows) - $conflictCount - $skipCount;
        $request->session()->put($this->sessionSaveKey(), $save);

        $monHocs = DmMonHoc::active()
            ->orderBy('MaMH')
            ->get(['MaMH', 'TenMH']);

        $defaultMaMonHoc = '';
        $defaultTenMonHoc = self::TEN_MON_HOC;
        foreach ($monHocs as $mh) {
            $ten = mb_strtolower(trim((string) $mh->TenMH));
            $tenPlain = strtr($ten, [
                'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
                'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
                'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
                'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
                'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
                'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
                'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
                'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
                'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
                'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
                'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
                'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
                'đ' => 'd',
            ]);
            if (str_contains($tenPlain, 'thuc hanh lai xe') || str_contains($ten, 'thực hành lái xe')) {
                $defaultMaMonHoc = trim((string) $mh->MaMH);
                $defaultTenMonHoc = trim((string) $mh->TenMH);
                break;
            }
        }

        foreach ($rows as &$row) {
            $selected = LichGvMonHoc::resolveSelected(
                $row['MaMonHoc'] ?? null,
                $row['TenMonHoc'] ?? null,
                LichGvMonHoc::normalizeMa($defaultMaMonHoc)
            );
            $row['MaMonHoc'] = $selected;
            $row['TenMonHoc'] = $selected !== null ? (string) $selected : '';
        }
        unset($row);

        $save['gv_rows'] = $rows;
        $request->session()->put($this->sessionSaveKey(), $save);

        return view('PMGPLX.lich.xem-truoc-nhap-file-gv', $this->enrichImportViewData([
            'preview' => $save,
            'rows' => $rows,
            'monHocs' => $monHocs,
            'defaultMaMonHoc' => $defaultMaMonHoc,
        ]));
    }

    /** Lưu chỉnh sửa GV → màn xem trước lịch xe */
    public function toXePreview(Request $request): RedirectResponse|JsonResponse
    {
        $save = $request->session()->get($this->sessionSaveKey());
        if (! is_array($save) || empty($save['gv_rows'])) {
            return redirect()->route($this->nhapRouteName('create'))
                ->with('error', 'Phiên xem trước đã hết hạn.');
        }

        if ($request->filled('rows_json')) {
            return $this->submitGvChunked($request, $save);
        }

        $submissionRows = $request->input('rows');
        if (is_array($submissionRows)) {
            foreach ($submissionRows as $index => $row) {
                if (is_array($row)) {
                    $submissionRows[$index]['NgayBD'] = $this->normalizeSubmissionDatetime($row['NgayBD'] ?? null);
                    $submissionRows[$index]['NgayKT'] = $this->normalizeSubmissionDatetime($row['NgayKT'] ?? null);
                }
            }
            $request->merge(['rows' => $submissionRows]);
        }

        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.MaKH' => ['required', 'string', 'max:50'],
            'rows.*.MaGV' => ['required', 'string', 'max:20'],
            'rows.*.TenGV' => ['required', 'string', 'max:255'],
            'rows.*.MaMonHoc' => ['required', 'integer'],
            'rows.*.NgayBD' => ['required', 'date'],
            'rows.*.NgayKT' => ['required', 'date'],
            'rows.*.source_key' => ['nullable', 'string'],
        ], $this->gvRowValidationMessages());

        $gvRows = $this->buildGvRowsFromSubmission($save, $validated['rows']);
        $xeRows = $this->buildXeRowsFromGvRows($save, $gvRows);

        $save['gv_rows'] = $gvRows;
        $save['xe_rows'] = $xeRows;
        $save['meta']['update_mode'] = false;
        unset($save['gv_chunk_merge']);
        $request->session()->put($this->sessionSaveKey(), $save);

        return redirect()->route($this->nhapRouteName('preview-xe'));
    }

    public function previewXe(Request $request): View|RedirectResponse
    {
        $save = $request->session()->get($this->sessionSaveKey());
        if (! is_array($save) || empty($save['xe_rows'])) {
            return redirect()
                ->route($this->nhapRouteName('preview-gv'))
                ->with('error', 'Chưa có dữ liệu lịch xe tập lái.');
        }

        $rows = $save['xe_rows'];
        $replaceMaKh = $this->maKhoaHocInImport($save['gv_rows'] ?? [], $rows);
        $conflictCount = 0;
        $updateCount = 0;
        $skipCount = 0;
        foreach ($rows as &$row) {
            $noiDung = (string) ($row['noi_dung'] ?? '');
            $chiTiet = (string) ($row['chi_tiet'] ?? '');
            $skip = LichExcelNoiDungSkip::isXeSkip($noiDung, $chiTiet);
            $row['skip_save'] = $skip;
            $row['will_update'] = false;

            if ($skip) {
                $row['conflict'] = false;
                $row['ghi_chu'] = LichExcelNoiDungSkip::xeSkipLabel($noiDung, $chiTiet);
                $skipCount++;

                continue;
            }

            $bienSo = trim((string) ($row['BienSoXe'] ?? ''));
            $maKhXe = trim((string) ($row['MaKH'] ?? ''));
            $existingXe = $this->isSlotReplaceImport()
                ? $this->findXeLichSlotOnKhoa($maKhXe, $row['NgayBD'], $row['NgayKT'])
                : null;
            $xeHit = $existingXe === null
                ? GiaoVienLichCrossKhoaChecker::findOverlappingXeLich(
                    $row['MaGV'],
                    $bienSo,
                    $row['NgayBD'],
                    $row['NgayKT'],
                    $replaceMaKh
                )
                : null;
            $row['trung_chi_tiet'] = $xeHit !== null ? $this->moTaTrungXeKhoaKhac($xeHit) : '';
            if ($xeHit !== null) {
                $row['conflict'] = true;
                $row['ghi_chu'] = $this->moTaTrungXeChungKhungGio($row['MaGV'], $xeHit);
                $conflictCount++;
            } elseif ($existingXe !== null) {
                $row['conflict'] = false;
                $row['will_update'] = true;
                $row['ghi_chu'] = 'Thay xe/GV theo khung giờ';
                $updateCount++;
            } else {
                $row['conflict'] = false;
                $row['ghi_chu'] = $bienSo === '' ? 'Chưa gắn xe' : ($this->isSlotReplaceImport() ? 'Thêm buổi mới' : '');
            }
        }
        unset($row);

        $conflictCount += GiaoVienLichCrossKhoaChecker::markCrossKhoaConflictsAmongImportRows($rows);
        $conflictCount += GiaoVienLichCrossKhoaChecker::markSharedXeConflictsAmongImportRows($rows);

        $save['xe_rows'] = $rows;
        $save['meta']['xe_conflict_count'] = $conflictCount;
        $save['meta']['xe_update_count'] = $updateCount;
        $save['meta']['xe_skip_count'] = $skipCount;
        $save['meta']['xe_ok_count'] = count($rows) - $conflictCount - $skipCount;
        $request->session()->put($this->sessionSaveKey(), $save);

        $xeTaps = XeTap::query()->orderBy('BienSoXe')->pluck('BienSoXe');

        return view('PMGPLX.lich.xem-truoc-nhap-file-xe', $this->enrichImportViewData([
            'preview' => $save,
            'rows' => $rows,
            'xeTaps' => $xeTaps,
            'diaDiems' => array_values(array_filter(
                array_unique(array_merge(KhoaHoc::$DIA_DIEM, LichExcelDiaDiem::options())),
                fn ($v) => $v !== ''
            )),
        ]));
    }

    /** Cập nhật chỉnh sửa xe → màn preview mảng sẽ lưu DB */
    public function toDbPreview(Request $request): RedirectResponse|JsonResponse
    {
        $save = $request->session()->get($this->sessionSaveKey());
        if (! is_array($save) || empty($save['xe_rows'])) {
            return redirect()
                ->route($this->nhapRouteName('create'))
                ->with('error', 'Chưa có dữ liệu để xác nhận.');
        }

        if ($request->filled('rows_json')) {
            return $this->submitXeChunked($request, $save);
        }

        $submissionRows = $request->input('rows');
        if (is_array($submissionRows)) {
            foreach ($submissionRows as $index => $row) {
                if (is_array($row)) {
                    $submissionRows[$index]['NgayBD'] = $this->normalizeSubmissionDatetime($row['NgayBD'] ?? null);
                    $submissionRows[$index]['NgayKT'] = $this->normalizeSubmissionDatetime($row['NgayKT'] ?? null);
                }
            }
            $request->merge(['rows' => $submissionRows]);
        }

        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.MaKH' => ['required', 'string', 'max:50'],
            'rows.*.MaGV' => ['required', 'string', 'max:20'],
            'rows.*.TenGV' => ['required', 'string', 'max:255'],
            'rows.*.BienSoXe' => ['nullable', 'string', 'max:50'],
            'rows.*.DiaDiem' => ['nullable', 'string', 'max:255'],
            'rows.*.NgayBD' => ['required', 'date'],
            'rows.*.NgayKT' => ['required', 'date'],
            'rows.*.source_key' => ['nullable', 'string'],
        ], $this->xeRowValidationMessages());

        $built = $this->buildXeRowsFromDbSubmission($save, $validated['rows']);
        if (isset($built['error'])) {
            return redirect()
                ->route($this->nhapRouteName('preview-xe'))
                ->withErrors(['rows' => $built['error']])
                ->withInput();
        }

        $save['gv_rows'] = $built['gv_rows'];
        $save['xe_rows'] = $built['xe_rows'];
        $save['meta']['update_mode_xe'] = false;
        $save['db_payload'] = $this->buildDbPayload(
            $built['gv_rows'],
            $built['xe_rows'],
            false,
            false,
            $save['off_day_sync'] ?? []
        );
        unset($save['xe_chunk_merge']);
        $request->session()->put($this->sessionSaveKey(), $save);

        return redirect()->route($this->nhapRouteName('preview-db'));
    }

    public function previewDb(Request $request): View|RedirectResponse
    {
        $save = $request->session()->get($this->sessionSaveKey());
        if (! is_array($save) || empty($save['db_payload'])) {
            return redirect()
                ->route($this->nhapRouteName('preview-xe'))
                ->with('error', 'Chưa có dữ liệu preview lưu DB.');
        }

        return view('PMGPLX.lich.xem-truoc-nhap-file-db', $this->enrichImportViewData([
            'preview' => $save,
            'payload' => $save['db_payload'],
        ]));
    }

    /** Xác nhận cuối — ghi lịch GV và xe vào DB */
    public function confirm(Request $request): RedirectResponse
    {
        $save = $request->session()->get($this->sessionSaveKey());
        if (! is_array($save) || empty($save['db_payload'])) {
            return redirect()
                ->route($this->nhapRouteName('create'))
                ->with('error', 'Chưa có dữ liệu để xác nhận.');
        }

        $payload = $save['db_payload'];
        $gvRows = $payload['lich_giao_vien'] ?? [];
        $xeRows = $payload['lich_xe_tap'] ?? [];
        $gvDeleteRows = $payload['lich_giao_vien_xoa'] ?? [];
        $xeDeleteRows = $payload['lich_xe_tap_xoa'] ?? [];
        $gvSkipPreview = count($payload['lich_giao_vien_bo_qua'] ?? []);
        $xeSkipPreview = count($payload['lich_xe_tap_bo_qua'] ?? []);

        $trungKhoaRows = array_values(array_filter(
            $payload['lich_giao_vien_bo_qua'] ?? [],
            static fn (array $r): bool => ($r['_trung_khoa'] ?? '') !== ''
        ));
        if ($trungKhoaRows !== []) {
            $lines = [];
            foreach (array_slice($trungKhoaRows, 0, 10) as $skipRow) {
                $lines[] = sprintf(
                    '• GV %s (%s) — khóa %s, %s: %s',
                    trim((string) ($skipRow['TenGV'] ?? '')),
                    trim((string) ($skipRow['MaGV'] ?? '')),
                    trim((string) ($skipRow['MaKH'] ?? '')),
                    $this->nhanKhungGio($skipRow['NgayBD'] ?? '', $skipRow['NgayKT'] ?? ''),
                    preg_replace('/^Trùng lịch GV /u', 'trùng ', preg_replace('/ \(không lưu được\)$/u', '', (string) $skipRow['_skip_reason']))
                );
            }
            if (count($trungKhoaRows) > 10) {
                $lines[] = '… và '.(count($trungKhoaRows) - 10).' buổi trùng khác.';
            }

            return redirect()
                ->route($this->nhapRouteName('preview-db'))
                ->with(
                    'error',
                    'Không lưu được: '.count($trungKhoaRows).' buổi trùng lịch giáo viên với khóa khác. '
                        ."Sửa Excel hoặc lịch PMGPLX trước khi xác nhận.\n".implode("\n", $lines)
                );
        }

        if ($gvRows === [] && $xeRows === [] && $gvDeleteRows === [] && $xeDeleteRows === []) {
            return redirect()
                ->route($this->nhapRouteName('preview-db'))
                ->with('error', 'Không có buổi nào đủ điều kiện lưu.');
        }

        $crossKhoaErrors = GiaoVienLichCrossKhoaChecker::validateImportGvRowsForCrossKhoa($gvRows);
        if ($crossKhoaErrors !== []) {
            $detail = implode("\n", array_slice($crossKhoaErrors, 0, 8));
            if (count($crossKhoaErrors) > 8) {
                $detail .= "\n… và ".(count($crossKhoaErrors) - 8).' lỗi khác.';
            }

            return redirect()
                ->route($this->nhapRouteName('preview-db'))
                ->with('error', "Không lưu được: giáo viên trùng khung giờ giữa các khóa.\n".$detail);
        }

        $sharedXeErrors = GiaoVienLichCrossKhoaChecker::validateImportXeRowsForSharedVehicle($xeRows);
        if ($sharedXeErrors !== []) {
            $detail = implode("\n", array_slice($sharedXeErrors, 0, 8));
            if (count($sharedXeErrors) > 8) {
                $detail .= "\n… và ".(count($sharedXeErrors) - 8).' lỗi khác.';
            }

            return redirect()
                ->route($this->nhapRouteName('preview-db'))
                ->with('error', "Không lưu được: hai giáo viên khác nhau trùng khung giờ trên cùng một xe tập.\n".$detail);
        }

        $savedGv = 0;
        $updatedGv = 0;
        $savedXe = 0;
        $updatedXe = 0;
        $wipedGv = 0;
        $wipedXe = 0;
        $skippedGv = 0;
        $skippedXe = 0;
        $gan = ['gv' => 0, 'xe' => 0];
        $now = Carbon::now();
        $replaceMaKh = $payload['meta']['replace_ma_kh'] ?? $this->maKhoaHocInImport($gvRows, $xeRows);

        try {
            DB::beginTransaction();

            if (! $this->isSlotReplaceImport() && $replaceMaKh !== []) {
                // Xóa buổi lịch (có NgayBD); giữ dòng gán khóa (Is=1, không ngày).
                $wipedGv = KhoaHocGiaoVien::query()
                    ->whereIn('MaKH', $replaceMaKh)
                    ->whereNotNull('NgayBD')
                    ->delete();
                $wipedXe = KhoaHocXeTap::query()
                    ->whereIn('MaKH', $replaceMaKh)
                    ->whereNotNull('NgayBD')
                    ->delete();
            }

            foreach ($gvRows as $row) {
                $ngayBD = Carbon::parse($row['NgayBD']);
                $ngayKT = Carbon::parse($row['NgayKT']);
                $dbMon = LichGvMonHoc::dbFields($row['MaMonHoc'] ?? $row['TenMonHoc'] ?? null);
                $ignoreMaLichLv = ! empty($row['MaLichLV']) ? (int) $row['MaLichLV'] : null;

                if ($this->gvCrossKhoaConflict(
                    $row['MaGV'],
                    (string) ($row['MaKH'] ?? ''),
                    $row['NgayBD'],
                    $row['NgayKT'],
                    $ignoreMaLichLv
                )) {
                    throw ValidationException::withMessages([
                        'lich_gv' => 'Trùng lịch giáo viên giữa các khóa (kiểm tra lại preview).',
                    ]);
                }

                if (($row['_action'] ?? '') === 'update') {
                    $existing = ! empty($row['MaLichLV'])
                        ? KhoaHocGiaoVien::query()->find($row['MaLichLV'])
                        : $this->findGvLichSlotOnKhoa(
                            (string) ($row['MaKH'] ?? ''),
                            $row['NgayBD'],
                            $row['NgayKT']
                        );

                    if ($existing) {
                        $existing->update([
                            'MaKH' => $row['MaKH'],
                            'MaGV' => $row['MaGV'],
                            'TenGV' => $row['TenGV'],
                            'LoaiGV' => 'TH',
                            'GhiChu' => (string) ($row['GhiChu'] ?? ''),
                            'TrangThai' => 1,
                            'NgaySua' => $now,
                            'NgayBD' => $ngayBD,
                            'NgayKT' => $ngayKT,
                            'MaMonHoc' => $dbMon['MaMonHoc'],
                            'TenMonHoc' => $dbMon['TenMonHoc'],
                        ]);
                        $updatedGv++;

                        continue;
                    }

                    $skippedGv++;

                    continue;
                }

                KhoaHocGiaoVien::create([
                    'MaKH' => $row['MaKH'],
                    'MaGV' => $row['MaGV'],
                    'TenGV' => $row['TenGV'],
                    'LoaiGV' => 'TH',
                    'GhiChu' => (string) ($row['GhiChu'] ?? ''),
                    'TrangThai' => 1,
                    'NgayTao' => $now,
                    'NgaySua' => $now,
                    'NgayBD' => $ngayBD,
                    'NgayKT' => $ngayKT,
                    'IsKhoaHocGiaoVien' => 0,
                    'MaMonHoc' => $dbMon['MaMonHoc'],
                    'TenMonHoc' => $dbMon['TenMonHoc'],
                ]);

                $savedGv++;
            }

            foreach ($xeRows as $row) {
                $ngayBD = Carbon::parse($row['NgayBD']);
                $ngayKT = Carbon::parse($row['NgayKT']);
                $bienSoXe = trim((string) ($row['BienSoXe'] ?? ''));

                if ($bienSoXe === '') {
                    $skippedXe++;

                    continue;
                }

                if (($row['_action'] ?? '') === 'update') {
                    $existing = ! empty($row['MaLichSD'])
                        ? KhoaHocXeTap::query()->find($row['MaLichSD'])
                        : $this->findXeLichSlotOnKhoa(
                            (string) ($row['MaKH'] ?? ''),
                            $row['NgayBD'],
                            $row['NgayKT']
                        );

                    if ($existing) {
                        $existing->update([
                            'MaKH' => $row['MaKH'],
                            'BienSoXe' => $bienSoXe,
                            'MaGV' => $row['MaGV'],
                            'DiaDiem' => (string) ($row['DiaDiem'] ?? ''),
                            'GhiChu' => (string) ($row['GhiChu'] ?? ''),
                            'TrangThai' => 1,
                            'NgayBD' => $ngayBD,
                            'NgayKT' => $ngayKT,
                            'NgaySua' => $now,
                            'TenGV' => $row['TenGV'],
                        ]);
                        $updatedXe++;

                        continue;
                    }

                    $skippedXe++;

                    continue;
                }

                KhoaHocXeTap::create([
                    'MaKH' => $row['MaKH'],
                    'BienSoXe' => $bienSoXe,
                    'MaGV' => $row['MaGV'],
                    'DiaDiem' => (string) ($row['DiaDiem'] ?? ''),
                    'GhiChu' => (string) ($row['GhiChu'] ?? ''),
                    'TrangThai' => 1,
                    'NgayBD' => $ngayBD,
                    'NgayKT' => $ngayKT,
                    'NgayTao' => $now,
                    'NgaySua' => $now,
                    'IsKhoaHocXeTap' => 0,
                    'TenGV' => $row['TenGV'],
                ]);

                $savedXe++;
            }

            $gan = $this->ensureGanKhoaTuLichImport($gvRows, $xeRows, $now);

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return redirect()
                ->route($this->nhapRouteName('preview-db'))
                ->with('error', 'Lưu DB thất bại: '.$e->getMessage());
        }

        $request->session()->forget([$this->sessionExcelKey(), $this->sessionSaveKey()]);

        if ($savedGv === 0 && $savedXe === 0 && $updatedGv === 0 && $updatedXe === 0 && $wipedGv === 0 && $wipedXe === 0) {
            return redirect()
                ->route($this->nhapRouteName('create'))
                ->with(
                    'error',
                    "Không có buổi nào được lưu. Bỏ qua GV {$gvSkipPreview}, xe {$xeSkipPreview} (preview) + trùng lịch lúc lưu."
                );
        }

        $gvParts = [];
        if ($savedGv > 0) {
            $gvParts[] = "{$savedGv} mới";
        }
        if ($updatedGv > 0) {
            $gvParts[] = "{$updatedGv} cập nhật";
        }
        $msg = 'Đã lưu DB: GV '.($gvParts !== [] ? implode(', ', $gvParts) : '0').' buổi';
        $xeParts = [];
        if ($savedXe > 0) {
            $xeParts[] = "{$savedXe} mới";
        }
        if ($updatedXe > 0) {
            $xeParts[] = "{$updatedXe} cập nhật";
        }
        if ($xeParts !== []) {
            $msg .= ', xe '.implode(', ', $xeParts).' buổi';
        }
        $msg .= '.';
        if ($wipedGv > 0 || $wipedXe > 0) {
            $khoaLabel = $replaceMaKh !== [] ? implode(', ', $replaceMaKh) : '';
            $msg .= ' Đã xóa toàn bộ lịch cũ';
            if ($khoaLabel !== '') {
                $msg .= ' khóa '.$khoaLabel;
            }
            $msg .= ': GV '.number_format($wipedGv).', xe '.number_format($wipedXe).' buổi.';
        }
        if (($gan['gv'] ?? 0) > 0 || ($gan['xe'] ?? 0) > 0) {
            $msg .= ' Gán khóa (Is=1): '.($gan['gv'] ?? 0).' GV, '.($gan['xe'] ?? 0).' xe.';
        }
        $skipParts = [];
        if ($gvSkipPreview + $skippedGv > 0) {
            $skipParts[] = 'GV '.($gvSkipPreview + $skippedGv);
        }
        if ($xeSkipPreview + $skippedXe > 0) {
            $skipParts[] = 'xe '.($xeSkipPreview + $skippedXe);
        }
        if ($skipParts !== []) {
            $msg .= ' Bỏ qua '.implode(', ', $skipParts).'.';
        }

        return redirect()
            ->route($this->nhapRouteName('create'))
            ->with('success', $msg);
    }

    /**
     * Sau khi ghi buổi lịch (Is=0): bổ sung dòng gán khóa (Is=1, không ngày).
     * 1 GV → 1 dòng KhoaHoc_GiaoVien; 1 biển số → 1 dòng KhoaHoc_XeTap. Không xóa gán cũ (vd. GV LT).
     *
     * @param  list<array<string, mixed>>  $gvRows
     * @param  list<array<string, mixed>>  $xeRows
     * @return array{gv: int, xe: int}
     */
    private function ensureGanKhoaTuLichImport(array $gvRows, array $xeRows, Carbon $now): array
    {
        $gvByKhoa = [];
        foreach ($gvRows as $row) {
            if (($row['_action'] ?? '') === 'skip' || ! empty($row['_skip_reason'])) {
                continue;
            }
            $maKh = trim((string) ($row['MaKH'] ?? ''));
            $maGv = trim((string) ($row['MaGV'] ?? ''));
            if ($maKh === '' || $maGv === '') {
                continue;
            }
            $loai = trim((string) ($row['LoaiGV'] ?? 'TH'));
            if ($loai === '') {
                $loai = 'TH';
            }
            $gvByKhoa[$maKh][$maGv] = [
                'TenGV' => trim((string) ($row['TenGV'] ?? '')),
                'LoaiGV' => $loai,
            ];
        }

        // Lịch xe cũng mang MaGV — bổ sung nếu thiếu ở lịch GV.
        $xeByKhoa = [];
        foreach ($xeRows as $row) {
            if (($row['_action'] ?? '') === 'skip' || ! empty($row['_skip_reason'])) {
                continue;
            }
            $maKh = trim((string) ($row['MaKH'] ?? ''));
            $bienSo = LichExcelBienSo::normalize((string) ($row['BienSoXe'] ?? ''));
            if ($maKh === '' || $bienSo === '') {
                continue;
            }
            $xeByKhoa[$maKh][$bienSo] = true;

            $maGv = trim((string) ($row['MaGV'] ?? ''));
            if ($maGv !== '' && ! isset($gvByKhoa[$maKh][$maGv])) {
                $gvByKhoa[$maKh][$maGv] = [
                    'TenGV' => trim((string) ($row['TenGV'] ?? '')),
                    'LoaiGV' => 'TH',
                ];
            }
        }

        $addedGv = 0;
        $addedXe = 0;

        foreach ($gvByKhoa as $maKh => $gvs) {
            // PHP ép key số (vd. "44007026") thành int — phải ép lại string trước khi so/ghi MaGV varchar.
            $maKh = (string) $maKh;
            foreach ($gvs as $maGv => $meta) {
                $maGv = (string) $maGv;
                $exists = KhoaHocGiaoVien::query()
                    ->where('MaKH', $maKh)
                    ->where('MaGV', $maGv)
                    ->where('IsKhoaHocGiaoVien', 1)
                    ->whereNull('NgayBD')
                    ->exists();
                if ($exists) {
                    continue;
                }

                KhoaHocGiaoVien::create([
                    'MaKH' => $maKh,
                    'MaGV' => $maGv,
                    'TenGV' => $meta['TenGV'],
                    'LoaiGV' => $meta['LoaiGV'],
                    'GhiChu' => '',
                    'TrangThai' => 1,
                    'NgayTao' => $now,
                    'NgaySua' => $now,
                    'NgayBD' => null,
                    'NgayKT' => null,
                    'IsKhoaHocGiaoVien' => 1,
                    'MaMonHoc' => null,
                    'TenMonHoc' => null,
                ]);
                $addedGv++;
            }
        }

        foreach ($xeByKhoa as $maKh => $plates) {
            $maKh = (string) $maKh;
            foreach (array_keys($plates) as $bienSo) {
                $bienSo = (string) $bienSo;
                $exists = KhoaHocXeTap::query()
                    ->where('MaKH', $maKh)
                    ->where('IsKhoaHocXeTap', 1)
                    ->whereNull('NgayBD')
                    ->where(function ($q) use ($bienSo): void {
                        $q->where('BienSoXe', $bienSo)
                            ->orWhereRaw("REPLACE(BienSoXe, ' ', '') = ?", [str_replace(' ', '', $bienSo)]);
                    })
                    ->exists();
                if ($exists) {
                    continue;
                }

                KhoaHocXeTap::create([
                    'MaKH' => $maKh,
                    'BienSoXe' => $bienSo,
                    'MaGV' => null,
                    'TenGV' => null,
                    'DiaDiem' => '',
                    'GhiChu' => '',
                    'TrangThai' => 1,
                    'NgayBD' => null,
                    'NgayKT' => null,
                    'NgayTao' => $now,
                    'NgaySua' => $now,
                    'IsKhoaHocXeTap' => 1,
                ]);
                $addedXe++;
            }
        }

        return ['gv' => $addedGv, 'xe' => $addedXe];
    }

    /**
     * @param  array<string, mixed>  $excel
     * @return list<array{MaGV: string, MaKH: string, ngay: string, ten_gv: string}>
     */
    private function buildOffDaySyncFromExcel(array $excel): array
    {
        $items = [];
        $seen = [];

        foreach ($excel['teachers'] ?? [] as $gv) {
            $maGv = (string) ($gv['ma_gv'] ?? '');
            $maKh = (string) ($gv['ma_kh'] ?? '');
            $tenGv = (string) ($gv['ten_gv'] ?? '');

            if ($maGv === '' || $maKh === '') {
                continue;
            }

            foreach ($gv['rows'] ?? [] as $row) {
                if (empty($row['is_off'])) {
                    continue;
                }

                $date = LichExcelTimeParser::parseDate((string) ($row['ngay'] ?? ''));
                if ($date === null) {
                    continue;
                }

                $ngay = $date;
                $key = $maGv.'|'.$maKh.'|'.$ngay;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $items[] = [
                    'MaGV' => $maGv,
                    'MaKH' => $maKh,
                    'ngay' => $ngay,
                    'ten_gv' => $tenGv,
                ];
            }
        }

        return $items;
    }

    /**
     * @param  list<array{MaGV: string, MaKH: string, ngay: string, ten_gv?: string}>  $offDaySync
     * @return array{gv: list<array<string, mixed>>, xe: list<array<string, mixed>>, summary: list<array<string, mixed>>, gv_count: int, xe_count: int}
     */
    private function resolveOffDayDeletes(array $offDaySync): array
    {
        $gvDeletes = [];
        $xeDeletes = [];
        $summary = [];

        foreach ($offDaySync as $item) {
            $maGv = (string) ($item['MaGV'] ?? '');
            $maKh = (string) ($item['MaKH'] ?? '');
            $ngay = (string) ($item['ngay'] ?? '');

            if ($maGv === '' || $maKh === '' || $ngay === '') {
                continue;
            }

            $gvRecords = KhoaHocGiaoVien::query()
                ->where('MaGV', $maGv)
                ->where('MaKH', $maKh)
                ->where('IsKhoaHocGiaoVien', 0)
                ->whereDate('NgayBD', $ngay)
                ->orderBy('MaLichLV')
                ->get();

            $xeRecords = KhoaHocXeTap::query()
                ->where('MaGV', $maGv)
                ->where('MaKH', $maKh)
                ->where('IsKhoaHocXeTap', 0)
                ->whereDate('NgayBD', $ngay)
                ->orderBy('MaLichSD')
                ->get();

            foreach ($gvRecords as $record) {
                $gvDeletes[] = [
                    'MaLichLV' => $record->MaLichLV,
                    'MaGV' => $record->MaGV,
                    'MaKH' => $record->MaKH,
                    'TenGV' => $record->TenGV,
                    'NgayBD' => $record->NgayBD?->format('Y-m-d H:i:s'),
                    'NgayKT' => $record->NgayKT?->format('Y-m-d H:i:s'),
                    'ngay_off' => $ngay,
                ];
            }

            foreach ($xeRecords as $record) {
                $xeDeletes[] = [
                    'MaLichSD' => $record->MaLichSD,
                    'MaGV' => $record->MaGV,
                    'MaKH' => $record->MaKH,
                    'TenGV' => $record->TenGV,
                    'BienSoXe' => $record->BienSoXe,
                    'NgayBD' => $record->NgayBD?->format('Y-m-d H:i:s'),
                    'NgayKT' => $record->NgayKT?->format('Y-m-d H:i:s'),
                    'ngay_off' => $ngay,
                ];
            }

            if ($gvRecords->isNotEmpty() || $xeRecords->isNotEmpty()) {
                $summary[] = [
                    'MaGV' => $maGv,
                    'MaKH' => $maKh,
                    'ten_gv' => (string) ($item['ten_gv'] ?? ''),
                    'ngay' => $ngay,
                    'gv_count' => $gvRecords->count(),
                    'xe_count' => $xeRecords->count(),
                ];
            }
        }

        return [
            'gv' => $gvDeletes,
            'xe' => $xeDeletes,
            'summary' => $summary,
            'gv_count' => count($gvDeletes),
            'xe_count' => count($xeDeletes),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $gvRows
     * @param  list<array<string, mixed>>  $xeRows
     * @param  list<array{MaGV: string, MaKH: string, ngay: string, ten_gv?: string}>  $offDaySync
     * @return array<string, mixed>
     */
    protected function buildDbPayload(array $gvRows, array $xeRows, bool $updateModeGv = false, bool $updateModeXe = false, array $offDaySync = []): array
    {
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $replaceMaKh = $this->maKhoaHocInImport($gvRows, $xeRows);
        $replaceWipeGv = $this->isSlotReplaceImport() || $replaceMaKh === []
            ? 0
            : KhoaHocGiaoVien::query()->whereIn('MaKH', $replaceMaKh)->whereNotNull('NgayBD')->count();
        $replaceWipeXe = $this->isSlotReplaceImport() || $replaceMaKh === []
            ? 0
            : KhoaHocXeTap::query()->whereIn('MaKH', $replaceMaKh)->whereNotNull('NgayBD')->count();
        $lichGv = [];
        $lichGvSkip = [];
        $lichGvUpdate = [];
        $lichXe = [];
        $lichXeSkip = [];
        $lichXeUpdate = [];

        foreach ($gvRows as $row) {
            $maKh = trim((string) ($row['MaKH'] ?? ''));
            $existingGv = $this->isSlotReplaceImport()
                ? $this->findGvLichSlotOnKhoa($maKh, $row['NgayBD'], $row['NgayKT'])
                : null;
            $ignoreMaLichLv = $existingGv !== null ? (int) $existingGv->MaLichLV : null;
            $crossKhoaHit = $this->gvCrossKhoaHit(
                $row['MaGV'],
                $maKh,
                $row['NgayBD'],
                $row['NgayKT'],
                $ignoreMaLichLv
            );
            $dbMon = LichGvMonHoc::dbFields($row['MaMonHoc'] ?? $row['TenMonHoc'] ?? null);
            $record = [
                'MaKH' => $row['MaKH'],
                'MaGV' => $row['MaGV'],
                'TenGV' => $row['TenGV'],
                'LoaiGV' => 'TH',
                'GhiChu' => $this->ghiChuFromNoiDungChiTiet($row),
                'TrangThai' => 1,
                'NgayTao' => $now,
                'NgaySua' => $now,
                'NgayBD' => $row['NgayBD'],
                'NgayKT' => $row['NgayKT'],
                'IsKhoaHocGiaoVien' => 0,
                'MaMonHoc' => $dbMon['MaMonHoc'],
                'TenMonHoc' => $dbMon['TenMonHoc'],
            ];

            if ($crossKhoaHit !== null) {
                $record['_skip_reason'] = 'Trùng lịch GV '.$this->moTaTrungGvKhoaKhac($crossKhoaHit).' (không lưu được)';
                $record['_trung_khoa'] = $crossKhoaHit['ma_kh'];
                $lichGvSkip[] = $record;
            } elseif (LichExcelNoiDungSkip::isGvSkip(
                (string) ($row['noi_dung'] ?? ''),
                (string) ($row['chi_tiet'] ?? '')
            )) {
                $record['_skip_reason'] = LichExcelNoiDungSkip::gvSkipLabel();
                $lichGvSkip[] = $record;
            } elseif ($existingGv !== null) {
                $record['MaLichLV'] = $existingGv->MaLichLV;
                $record['_action'] = 'update';
                $lichGv[] = $record;
                $lichGvUpdate[] = $record;
            } else {
                $record['_action'] = 'insert';
                $lichGv[] = $record;
            }
        }

        foreach ($xeRows as $row) {
            $bienSo = trim((string) ($row['BienSoXe'] ?? ''));
            $maKhXe = trim((string) ($row['MaKH'] ?? ''));
            $existingXe = $this->isSlotReplaceImport()
                ? $this->findXeLichSlotOnKhoa($maKhXe, $row['NgayBD'], $row['NgayKT'])
                : null;
            $xeHit = $existingXe === null
                ? $this->findXeLichForUpdate($row['MaGV'], $bienSo, $row['NgayBD'], $row['NgayKT'], $replaceMaKh)
                : null;
            $record = [
                'MaKH' => $row['MaKH'],
                'BienSoXe' => $bienSo,
                'MaGV' => $row['MaGV'],
                'TenGV' => $row['TenGV'],
                'DiaDiem' => $row['DiaDiem'] ?? '',
                'GhiChu' => $this->ghiChuFromNoiDungChiTiet($row),
                'TrangThai' => 1,
                'NgayBD' => $row['NgayBD'],
                'NgayKT' => $row['NgayKT'],
                'NgayTao' => $now,
                'NgaySua' => $now,
                'IsKhoaHocXeTap' => 0,
            ];

            if ($xeHit !== null) {
                $record['_skip_reason'] = 'Trùng lịch xe/GV '.$this->moTaTrungXeKhoaKhac($xeHit).' (không lưu được)';
                $record['_trung_khoa'] = trim((string) $xeHit->MaKH);
                $lichXeSkip[] = $record;
            } elseif ($existingXe !== null) {
                $record['MaLichSD'] = $existingXe->MaLichSD;
                $record['_action'] = 'update';
                $lichXe[] = $record;
                $lichXeUpdate[] = $record;
            } elseif (LichExcelNoiDungSkip::isXeSkip(
                (string) ($row['noi_dung'] ?? ''),
                (string) ($row['chi_tiet'] ?? '')
            )) {
                $record['_skip_reason'] = LichExcelNoiDungSkip::xeSkipLabel(
                    (string) ($row['noi_dung'] ?? ''),
                    (string) ($row['chi_tiet'] ?? '')
                );
                $lichXeSkip[] = $record;
            } elseif ($bienSo === '') {
                $record['_skip_reason'] = 'Chưa gắn xe';
                $lichXeSkip[] = $record;
            } else {
                $record['_action'] = 'insert';
                $lichXe[] = $record;
            }
        }

        $offDeletes = $this->resolveOffDayDeletes($offDaySync);

        return [
            'lich_giao_vien' => $lichGv,
            'lich_giao_vien_bo_qua' => $lichGvSkip,
            'lich_giao_vien_cap_nhat' => $lichGvUpdate,
            'lich_giao_vien_xoa' => $offDeletes['gv'],
            'lich_xe_tap' => $lichXe,
            'lich_xe_tap_bo_qua' => $lichXeSkip,
            'lich_xe_tap_cap_nhat' => $lichXeUpdate,
            'lich_xe_tap_xoa' => $offDeletes['xe'],
            'off_day_sync' => $offDaySync,
            'meta' => [
                'gv_save' => count(array_filter($lichGv, fn ($r) => ($r['_action'] ?? '') === 'insert')),
                'gv_update' => count($lichGvUpdate),
                'gv_skip' => count($lichGvSkip),
                'gv_delete' => $offDeletes['gv_count'],
                'xe_save' => count(array_filter($lichXe, fn ($r) => ($r['_action'] ?? '') === 'insert')),
                'xe_update' => count($lichXeUpdate),
                'xe_skip' => count($lichXeSkip),
                'xe_delete' => $offDeletes['xe_count'],
                'off_day_summary' => $offDeletes['summary'],
                'update_mode' => $updateModeGv,
                'update_mode_xe' => $updateModeXe,
                'gv_cross_khoa_skip' => count(array_filter(
                    $lichGvSkip,
                    fn (array $r): bool => ($r['_trung_khoa'] ?? '') !== ''
                )),
                'replace_ma_kh' => $replaceMaKh,
                'replace_wipe_gv' => $replaceWipeGv,
                'replace_wipe_xe' => $replaceWipeXe,
                'slot_replace_import' => $this->isSlotReplaceImport(),
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $gvRows
     * @param  list<array<string, mixed>>  $xeRows
     * @return list<string>
     */
    private function maKhoaHocInImport(array $gvRows, array $xeRows): array
    {
        return collect($gvRows)
            ->pluck('MaKH')
            ->merge(collect($xeRows)->pluck('MaKH'))
            ->map(static fn ($ma): string => trim((string) $ma))
            ->filter(static fn (string $ma): bool => $ma !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function ghiChuFromNoiDungChiTiet(array $row): string
    {
        $text = LichExcelNoiDungSkip::format(
            (string) ($row['noi_dung'] ?? ''),
            (string) ($row['chi_tiet'] ?? '')
        );

        return $text === '—' ? '' : $text;
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget([$this->sessionExcelKey(), $this->sessionSaveKey()]);

        return redirect()->route($this->nhapRouteName('create'));
    }

    /**
     * @param  array<string, mixed>  $excel
     * @return array<string, mixed>
     */
    private function buildSaveRows(array $excel): array
    {
        $gvRows = [];
        $xeRows = [];
        $khoaHocCache = [];
        $seq = 0;

        $defaultMon = DmMonHoc::active()
            ->where(function ($q) {
                $q->where('TenMH', self::TEN_MON_HOC)
                    ->orWhere('TenMH', 'like', '%Thực hành lái xe%');
            })
            ->orderBy('MaMH')
            ->first(['MaMH', 'TenMH']);

        // Fallback: bỏ dấu so sánh trong PHP
        if (! $defaultMon) {
            $defaultMon = DmMonHoc::active()
                ->orderBy('MaMH')
                ->get(['MaMH', 'TenMH'])
                ->first(function ($mh) {
                    $plain = mb_strtolower((string) preg_replace('/\s+/', ' ', $mh->TenMH));
                    $plain = strtr($plain, [
                        'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
                        'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
                        'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
                        'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
                        'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
                        'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
                        'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
                        'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
                        'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
                        'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
                        'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
                        'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
                        'đ' => 'd',
                    ]);

                    return str_contains($plain, 'thuc hanh lai xe');
                });
        }

        $defaultMaMonHoc = LichGvMonHoc::normalizeMa($defaultMon->MaMH ?? null);
        $defaultTenMonHoc = (string) ($defaultMon->TenMH ?? self::TEN_MON_HOC);

        foreach ($excel['teachers'] as $gv) {
            $maKh = (string) ($gv['ma_kh'] ?? '');
            $maGv = (string) ($gv['ma_gv'] ?? '');
            $tenGv = (string) ($gv['ten_gv'] ?? '');
            $bienSoMacDinh = LichExcelBienSo::normalize((string) ($gv['bien_so_xe'] ?? ''));

            if ($maKh !== '' && ! isset($khoaHocCache[$maKh])) {
                $khoaHocCache[$maKh] = KhoaHoc::query()->where('MaKH', $maKh)->value('TenKH') ?? $maKh;
            }

            foreach ($gv['rows'] as $row) {
                if (! empty($row['is_off'])) {
                    continue;
                }

                $ngayRaw = trim((string) ($row['ngay'] ?? ''));
                if ($ngayRaw === '') {
                    continue;
                }
                $parsed = LichExcelTimeParser::parseDateDmY($ngayRaw);
                if (! $parsed['ok']) {
                    throw new \InvalidArgumentException($parsed['error'].' (ngày «'.$ngayRaw.'»).');
                }
                $date = $parsed['iso'];

                $slots = LichExcelTimeParser::expandSlots(
                    (string) ($row['bat_dau'] ?? ''),
                    (string) ($row['ket_thuc'] ?? '')
                );

                $noiDung = (string) ($row['noi_dung'] ?? '');
                $chiTiet = (string) ($row['chi_tiet'] ?? '');
                $diaDiem = LichExcelDiaDiem::resolve($noiDung, $chiTiet);
                $bienSoTuDong = LichExcelBienSo::extractFromTuDong($noiDung, $chiTiet);
                $bienSo = $bienSoTuDong ?? $bienSoMacDinh;

                foreach ($slots as $slot) {
                    $ngayBD = LichCalendar::combineDateAndTime($date, $slot['start']);
                    $ngayKT = LichCalendar::combineDateAndTime($date, $slot['end']);
                    if ($ngayKT->lte($ngayBD)) {
                        $ngayKT->addDay();
                    }

                    $key = 'r'.$seq++;
                    $gvRows[] = [
                        'MaKH' => $maKh,
                        'MaGV' => $maGv,
                        'TenGV' => $tenGv,
                        'TenMonHoc' => $defaultMaMonHoc !== null ? (string) $defaultMaMonHoc : '',
                        'MaMonHoc' => $defaultMaMonHoc,
                        'DiaDiem' => '',
                        'NgayBD' => $ngayBD->format('Y-m-d H:i:s'),
                        'NgayKT' => $ngayKT->format('Y-m-d H:i:s'),
                        'noi_dung' => $noiDung,
                        'chi_tiet' => $chiTiet,
                        'bien_so_xe' => $bienSo,
                        'skip_save' => LichExcelNoiDungSkip::isGvSkip($noiDung, $chiTiet),
                        'source_key' => $key,
                        'conflict' => false,
                        'ghi_chu' => '',
                    ];

                    $xeRows[] = [
                        'MaKH' => $maKh,
                        'MaGV' => $maGv,
                        'TenGV' => $tenGv,
                        'BienSoXe' => $bienSo,
                        'DiaDiem' => $diaDiem,
                        'NgayBD' => $ngayBD->format('Y-m-d H:i:s'),
                        'NgayKT' => $ngayKT->format('Y-m-d H:i:s'),
                        'noi_dung' => $noiDung,
                        'chi_tiet' => $chiTiet,
                        'skip_save' => LichExcelNoiDungSkip::isXeSkip($noiDung, $chiTiet),
                        'source_key' => $key,
                        'conflict' => false,
                        'ghi_chu' => '',
                    ];
                }
            }
        }

        $tenKhList = collect($gvRows)->pluck('MaKH')->unique()->map(
            fn ($ma) => ($khoaHocCache[$ma] ?? $ma).' ('.$ma.')'
        )->values()->all();

        $ngayList = collect($gvRows)
            ->map(fn ($r) => Carbon::parse($r['NgayBD'])->format('d/m/Y'))
            ->unique()
            ->values()
            ->all();

        return [
            'file_name' => $excel['file_name'] ?? '',
            'gv_rows' => $gvRows,
            'xe_rows' => $xeRows,
            'off_day_sync' => $this->buildOffDaySyncFromExcel($excel),
            'meta' => [
                'ten_mon_hoc' => self::TEN_MON_HOC,
                'khoa_hoc_list' => $tenKhList,
                'ngay_list' => $ngayList,
                'gv_count' => count($gvRows),
                'xe_count' => count($xeRows),
            ],
        ];
    }

    /**
     * @param  array{teachers: list<array<string, mixed>>}  $preview
     * @return list<string>
     */
    private function collectNgayImportErrors(array $preview): array
    {
        $errors = [];
        foreach ($preview['teachers'] as $teacher) {
            $gvLabel = 'Giáo viên '.($teacher['index'] ?? '?');
            if (($teacher['ten_gv'] ?? '') !== '') {
                $gvLabel .= ' («'.$teacher['ten_gv'].'»)';
            }
            $line = 0;
            foreach ($teacher['rows'] ?? [] as $row) {
                $line++;
                $raw = trim((string) ($row['ngay'] ?? ''));
                if ($raw === '') {
                    continue;
                }
                $parsed = LichExcelTimeParser::parseDateDmY($raw);
                if (! $parsed['ok']) {
                    $errors[] = $gvLabel.', dòng '.$line.': '.$parsed['error'].' (ô: «'.$raw.'»).';
                }
            }
        }

        return $errors;
    }

    /**
     * Chuẩn hóa cột ngày hiển thị dd/mm/yyyy khi dữ liệu hợp lệ.
     *
     * @param  array{teachers: list<array<string, mixed>>}  $preview
     */
    private function normalizeNgayInPreview(array &$preview): void
    {
        foreach ($preview['teachers'] as &$teacher) {
            foreach ($teacher['rows'] as &$row) {
                $raw = trim((string) ($row['ngay'] ?? ''));
                if ($raw === '') {
                    continue;
                }
                $parsed = LichExcelTimeParser::parseDateDmY($raw);
                if ($parsed['ok']) {
                    $row['ngay'] = $parsed['display'];
                }
            }
            unset($row);
        }
        unset($teacher);
    }

    /**
     * @param  list<list<mixed>>  $data
     * @return array{file_name: string, teachers: list<array<string, mixed>>, meta: array<string, int>}
     */
    private function buildExcelPreview(array $data, string $fileName): array
    {
        $header = $data[0];
        $body = array_slice($data, 1);

        $maxCols = 0;
        foreach ($data as $row) {
            $maxCols = max($maxCols, count($row));
        }

        $teacherCount = intdiv($maxCols, self::COLS_PER_TEACHER);
        $teachers = [];
        $okCount = 0;
        $offCount = 0;

        for ($t = 0; $t < $teacherCount; $t++) {
            $base = $t * self::COLS_PER_TEACHER;
            $rawTenXe = (string) ($header[$base + self::COL_NOI_DUNG] ?? '');
            [$tenGv, $bienSoXe] = $this->parseTenVaBienSo($rawTenXe);
            $rawMa = (string) ($header[$base + self::COL_CHI_TIET] ?? '');
            [$maGv, $maKh] = $this->parseMaGvVaMaKh($rawMa);

            $rows = [];
            foreach ($body as $row) {
                $thu = (string) ($row[$base + self::COL_THU] ?? '');
                $ngay = (string) ($row[$base + self::COL_NGAY] ?? '');
                $soGio = (string) ($row[$base + self::COL_SO_GIO] ?? '');
                $noiDung = (string) ($row[$base + self::COL_NOI_DUNG] ?? '');
                $chiTiet = (string) ($row[$base + self::COL_CHI_TIET] ?? '');
                $batDau = (string) ($row[$base + self::COL_BAT_DAU] ?? '');
                $ketThuc = (string) ($row[$base + self::COL_KET_THUC] ?? '');

                if ($thu === '' && $ngay === '' && $soGio === '' && $noiDung === '' && $chiTiet === '' && $batDau === '' && $ketThuc === '') {
                    continue;
                }

                // Ngày nghỉ: cột Nội dung và Chi tiết trống
                $isOff = trim($noiDung) === '' && trim($chiTiet) === '';
                if ($isOff) {
                    $offCount++;
                } else {
                    $okCount++;
                }

                $rows[] = [
                    'thu' => $thu,
                    'ngay' => $ngay,
                    'so_gio' => $soGio,
                    'noi_dung' => $noiDung,
                    'chi_tiet' => $chiTiet,
                    'bat_dau' => $batDau,
                    'ket_thuc' => $ketThuc,
                    'is_off' => $isOff,
                ];
            }

            if ($rows === [] && $tenGv === '' && $maGv === '' && $maKh === '') {
                continue;
            }

            $teachers[] = [
                'index' => $t + 1,
                'ten_gv' => $tenGv,
                'bien_so_xe' => $bienSoXe,
                'ten_xe_raw' => $rawTenXe,
                'ma_gv' => $maGv,
                'ma_kh' => $maKh,
                'ma_raw' => $rawMa,
                'rows' => $rows,
                'ok_count' => collect($rows)->where('is_off', false)->count(),
                'off_count' => collect($rows)->where('is_off', true)->count(),
            ];
        }

        $preview = [
            'file_name' => $fileName,
            'teachers' => $teachers,
            'meta' => [
                'teacher_count' => count($teachers),
                'ok_count' => $okCount,
                'off_count' => $offCount,
            ],
        ];

        $this->normalizeNgayInPreview($preview);

        return $preview;
    }

    private function normalizeSubmissionDatetime(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?$/', $text, $matches)) {
            $day = (int) $matches[1];
            $month = (int) $matches[2];
            $year = (int) $matches[3];
            $hour = isset($matches[4]) && $matches[4] !== '' ? (int) $matches[4] : 0;
            $minute = isset($matches[5]) ? (int) $matches[5] : 0;
            $second = isset($matches[6]) && $matches[6] !== '' ? (int) $matches[6] : 0;

            if (checkdate($month, $day, $year) && $hour <= 23 && $minute <= 59 && $second <= 59) {
                return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);
            }
        }

        try {
            return Carbon::parse($text)->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return $text;
        }
    }

    /** @return array<string, string> */
    private function gvRowValidationMessages(): array
    {
        return [
            'rows.*.MaKH.required' => 'Mã khóa học không được để trống.',
            'rows.*.MaGV.required' => 'Mã giáo viên không được để trống.',
            'rows.*.TenGV.required' => 'Tên giáo viên không được để trống.',
            'rows.*.MaMonHoc.required' => 'Vui lòng chọn môn học.',
            'rows.*.NgayBD.required' => 'Vui lòng chọn thời gian bắt đầu.',
            'rows.*.NgayKT.required' => 'Vui lòng chọn thời gian kết thúc.',
        ];
    }

    /** @return array<string, string> */
    private function xeRowValidationMessages(): array
    {
        return [
            'rows.*.MaKH.required' => 'Mã khóa học không được để trống.',
            'rows.*.MaGV.required' => 'Mã giáo viên không được để trống.',
            'rows.*.TenGV.required' => 'Tên giáo viên không được để trống.',
            'rows.*.NgayBD.required' => 'Vui lòng chọn thời gian bắt đầu.',
            'rows.*.NgayKT.required' => 'Vui lòng chọn thời gian kết thúc.',
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function buildGvRowsFromSubmission(array $save, array $rows): array
    {
        $gvRows = [];
        foreach ($rows as $i => $row) {
            $ngayBD = Carbon::parse($row['NgayBD']);
            $ngayKT = Carbon::parse($row['NgayKT']);
            if ($ngayKT->lte($ngayBD)) {
                $ngayKT = $ngayBD->copy()->addDay()->setTimeFromTimeString($ngayKT->format('H:i:s'));
            }

            $sourceKey = (string) ($row['source_key'] ?? '');
            $old = $save['gv_rows'][$i] ?? [];
            $maMonHoc = LichGvMonHoc::normalizeMa($row['MaMonHoc']);
            $dbMon = LichGvMonHoc::dbFields($maMonHoc);

            $noiDung = (string) ($old['noi_dung'] ?? '');
            $chiTiet = (string) ($old['chi_tiet'] ?? '');
            $skipGv = LichExcelNoiDungSkip::isGvSkip($noiDung, $chiTiet);

            $gvRows[] = [
                'MaKH' => trim($row['MaKH']),
                'MaGV' => trim($row['MaGV']),
                'TenGV' => trim($row['TenGV']),
                'MaMonHoc' => $maMonHoc,
                'TenMonHoc' => $dbMon['TenMonHoc'],
                'DiaDiem' => '',
                'NgayBD' => $ngayBD->format('Y-m-d H:i:s'),
                'NgayKT' => $ngayKT->format('Y-m-d H:i:s'),
                'noi_dung' => $noiDung,
                'chi_tiet' => $chiTiet,
                'bien_so_xe' => $old['bien_so_xe'] ?? '',
                'source_key' => $sourceKey !== '' ? $sourceKey : ($old['source_key'] ?? (string) $i),
                'skip_save' => $skipGv,
                'conflict' => false,
                'ghi_chu' => '',
            ];
        }

        return $gvRows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $gvRows
     * @return array<int, array<string, mixed>>
     */
    private function buildXeRowsFromGvRows(array $save, array $gvRows): array
    {
        $xeByKey = collect($save['xe_rows'] ?? [])->keyBy('source_key');
        $xeRows = [];
        foreach ($gvRows as $gv) {
            $key = $gv['source_key'];
            $oldXe = $xeByKey->get($key, []);
            $noiDung = (string) ($gv['noi_dung'] ?? '');
            $chiTiet = (string) ($gv['chi_tiet'] ?? '');
            $diaDiem = (string) ($oldXe['DiaDiem'] ?? LichExcelDiaDiem::resolve($noiDung));
            $bienSo = LichExcelBienSo::normalize((string) ($oldXe['BienSoXe'] ?? $gv['bien_so_xe'] ?? ''));
            $bienSoTuDong = LichExcelBienSo::extractFromTuDong($noiDung, $chiTiet);
            if ($bienSoTuDong !== null) {
                $bienSo = $bienSoTuDong;
            }

            $xeRows[] = [
                'MaKH' => $gv['MaKH'],
                'MaGV' => $gv['MaGV'],
                'TenGV' => $gv['TenGV'],
                'BienSoXe' => $bienSo,
                'DiaDiem' => $diaDiem,
                'NgayBD' => $gv['NgayBD'],
                'NgayKT' => $gv['NgayKT'],
                'noi_dung' => $noiDung,
                'chi_tiet' => $chiTiet,
                'skip_save' => LichExcelNoiDungSkip::isXeSkip($noiDung, $chiTiet),
                'source_key' => $key,
                'conflict' => false,
                'ghi_chu' => '',
            ];
        }

        return $xeRows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{gv_rows: array<int, array<string, mixed>>, xe_rows: array<int, array<string, mixed>>}|array{error: string}
     */
    private function buildXeRowsFromDbSubmission(array $save, array $rows): array
    {
        $xeRows = [];
        $oldXeByKey = collect($save['xe_rows'] ?? [])->keyBy('source_key');
        foreach ($rows as $i => $row) {
            $sourceKey = (string) ($row['source_key'] ?? '');
            $old = $oldXeByKey->get($sourceKey, $save['xe_rows'][$i] ?? []);
            $noiDung = (string) ($old['noi_dung'] ?? '');
            $chiTiet = (string) ($old['chi_tiet'] ?? '');
            $skipCabin = LichExcelNoiDungSkip::isXeSkip($noiDung, $chiTiet);

            if (! $skipCabin) {
                if (trim((string) ($row['BienSoXe'] ?? '')) === '') {
                    return ['error' => 'Vui lòng chọn xe tập cho các dòng không bị bỏ qua.'];
                }
                if (trim((string) ($row['DiaDiem'] ?? '')) === '') {
                    return ['error' => 'Vui lòng chọn địa điểm cho các dòng không bị bỏ qua.'];
                }
            }

            $ngayBD = Carbon::parse($row['NgayBD']);
            $ngayKT = Carbon::parse($row['NgayKT']);
            if ($ngayKT->lte($ngayBD)) {
                $ngayKT = $ngayBD->copy()->addDay()->setTimeFromTimeString($ngayKT->format('H:i:s'));
            }

            $xeRows[] = [
                'MaKH' => trim($row['MaKH']),
                'MaGV' => trim($row['MaGV']),
                'TenGV' => trim($row['TenGV']),
                'BienSoXe' => LichExcelBienSo::normalize(trim((string) ($row['BienSoXe'] ?? ''))),
                'DiaDiem' => trim((string) ($row['DiaDiem'] ?? '')),
                'NgayBD' => $ngayBD->format('Y-m-d H:i:s'),
                'NgayKT' => $ngayKT->format('Y-m-d H:i:s'),
                'noi_dung' => $noiDung,
                'chi_tiet' => $chiTiet,
                'skip_save' => $skipCabin,
                'source_key' => $sourceKey,
            ];
        }

        $xeByKey = collect($xeRows)->keyBy('source_key');
        $gvRows = [];
        foreach ($save['gv_rows'] as $gv) {
            $key = (string) ($gv['source_key'] ?? '');
            $xe = $xeByKey->get($key);
            if ($xe) {
                $gv['MaKH'] = $xe['MaKH'];
                $gv['MaGV'] = $xe['MaGV'];
                $gv['TenGV'] = $xe['TenGV'];
                $gv['NgayBD'] = $xe['NgayBD'];
                $gv['NgayKT'] = $xe['NgayKT'];
                $gv['bien_so_xe'] = $xe['BienSoXe'];
            }
            $gvRows[] = $gv;
        }

        return ['gv_rows' => $gvRows, 'xe_rows' => $xeRows];
    }

    private function submitGvChunked(Request $request, array $save): JsonResponse
    {
        try {
            $rows = json_decode((string) $request->input('rows_json'), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->json(['ok' => false, 'message' => 'Dữ liệu chunk không hợp lệ.'], 422);
        }

        if (! is_array($rows)) {
            return response()->json(['ok' => false, 'message' => 'Dữ liệu chunk không hợp lệ.'], 422);
        }

        foreach ($rows as $index => $row) {
            if (is_array($row)) {
                $rows[$index]['NgayBD'] = $this->normalizeSubmissionDatetime($row['NgayBD'] ?? null);
                $rows[$index]['NgayKT'] = $this->normalizeSubmissionDatetime($row['NgayKT'] ?? null);
            }
        }

        try {
            $validated = validator([
                'rows' => $rows,
            ], [
                'rows' => ['required', 'array', 'min:1'],
                'rows.*.MaKH' => ['required', 'string', 'max:50'],
                'rows.*.MaGV' => ['required', 'string', 'max:20'],
                'rows.*.TenGV' => ['required', 'string', 'max:255'],
                'rows.*.MaMonHoc' => ['required', 'integer'],
                'rows.*.NgayBD' => ['required', 'date'],
                'rows.*.NgayKT' => ['required', 'date'],
                'rows.*.source_key' => ['nullable', 'string'],
            ], $this->gvRowValidationMessages())->validate();
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Dữ liệu không hợp lệ.',
                'errors' => $e->errors(),
            ], 422);
        }

        $chunkIndex = max(0, (int) $request->input('chunk_index', 0));
        $chunkTotal = max(1, (int) $request->input('chunk_total', 1));
        $offset = $chunkIndex * self::SUBMIT_CHUNK_SIZE;

        if ($chunkIndex === 0) {
            unset($save['gv_chunk_merge']);
            $save['meta']['update_mode'] = false;
        }

        $merge = $save['gv_chunk_merge'] ?? [];
        foreach ($validated['rows'] as $j => $row) {
            $merge[$offset + $j] = $row;
        }
        $save['gv_chunk_merge'] = $merge;

        if (! $request->boolean('chunk_finalize')) {
            $request->session()->put($this->sessionSaveKey(), $save);

            return response()->json([
                'ok' => true,
                'chunk_index' => $chunkIndex,
                'chunk_total' => $chunkTotal,
                'merged' => count($merge),
            ]);
        }

        $expected = count($save['gv_rows']);
        if (count($merge) !== $expected) {
            return response()->json([
                'ok' => false,
                'message' => 'Thiếu dữ liệu sau khi gom chunk ('.count($merge).'/'.$expected.').',
            ], 422);
        }

        ksort($merge);
        unset($save['gv_chunk_merge']);

        $gvRows = $this->buildGvRowsFromSubmission($save, array_values($merge));
        $xeRows = $this->buildXeRowsFromGvRows($save, $gvRows);

        $save['gv_rows'] = $gvRows;
        $save['xe_rows'] = $xeRows;
        $request->session()->put($this->sessionSaveKey(), $save);

        return response()->json([
            'ok' => true,
            'redirect' => route($this->nhapRouteName('preview-xe')),
        ]);
    }

    private function submitXeChunked(Request $request, array $save): JsonResponse
    {
        try {
            $rows = json_decode((string) $request->input('rows_json'), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->json(['ok' => false, 'message' => 'Dữ liệu chunk không hợp lệ.'], 422);
        }

        if (! is_array($rows)) {
            return response()->json(['ok' => false, 'message' => 'Dữ liệu chunk không hợp lệ.'], 422);
        }

        foreach ($rows as $index => $row) {
            if (is_array($row)) {
                $rows[$index]['NgayBD'] = $this->normalizeSubmissionDatetime($row['NgayBD'] ?? null);
                $rows[$index]['NgayKT'] = $this->normalizeSubmissionDatetime($row['NgayKT'] ?? null);
            }
        }

        try {
            $validated = validator([
                'rows' => $rows,
            ], [
                'rows' => ['required', 'array', 'min:1'],
                'rows.*.MaKH' => ['required', 'string', 'max:50'],
                'rows.*.MaGV' => ['required', 'string', 'max:20'],
                'rows.*.TenGV' => ['required', 'string', 'max:255'],
                'rows.*.BienSoXe' => ['nullable', 'string', 'max:50'],
                'rows.*.DiaDiem' => ['nullable', 'string', 'max:255'],
                'rows.*.NgayBD' => ['required', 'date'],
                'rows.*.NgayKT' => ['required', 'date'],
                'rows.*.source_key' => ['nullable', 'string'],
            ], $this->xeRowValidationMessages())->validate();
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Dữ liệu không hợp lệ.',
                'errors' => $e->errors(),
            ], 422);
        }

        $chunkIndex = max(0, (int) $request->input('chunk_index', 0));
        $chunkTotal = max(1, (int) $request->input('chunk_total', 1));
        $offset = $chunkIndex * self::SUBMIT_CHUNK_SIZE;

        if ($chunkIndex === 0) {
            unset($save['xe_chunk_merge']);
            $save['meta']['update_mode_xe'] = false;
        }

        $merge = $save['xe_chunk_merge'] ?? [];
        foreach ($validated['rows'] as $j => $row) {
            $merge[$offset + $j] = $row;
        }
        $save['xe_chunk_merge'] = $merge;

        if (! $request->boolean('chunk_finalize')) {
            $request->session()->put($this->sessionSaveKey(), $save);

            return response()->json([
                'ok' => true,
                'chunk_index' => $chunkIndex,
                'chunk_total' => $chunkTotal,
                'merged' => count($merge),
            ]);
        }

        $expected = count($save['xe_rows']);
        if (count($merge) !== $expected) {
            return response()->json([
                'ok' => false,
                'message' => 'Thiếu dữ liệu sau khi gom chunk ('.count($merge).'/'.$expected.').',
            ], 422);
        }

        ksort($merge);
        unset($save['xe_chunk_merge']);

        $built = $this->buildXeRowsFromDbSubmission($save, array_values($merge));
        if (isset($built['error'])) {
            return response()->json(['ok' => false, 'message' => $built['error']], 422);
        }

        $save['gv_rows'] = $built['gv_rows'];
        $save['xe_rows'] = $built['xe_rows'];
        $save['db_payload'] = $this->buildDbPayload(
            $built['gv_rows'],
            $built['xe_rows'],
            false,
            false,
            $save['off_day_sync'] ?? []
        );
        $request->session()->put($this->sessionSaveKey(), $save);

        return response()->json([
            'ok' => true,
            'redirect' => route($this->nhapRouteName('preview-db')),
        ]);
    }

    private function gvCrossKhoaConflict(
        string $maGv,
        string $maKh,
        string $ngayBD,
        string $ngayKT,
        ?int $ignoreMaLichLv = null
    ): bool {
        return $this->gvCrossKhoaHit($maGv, $maKh, $ngayBD, $ngayKT, $ignoreMaLichLv) !== null;
    }

    /**
     * @return array{ma_kh: string, ngay_bd: string, ngay_kt: string, nguon: 'gv'|'xe', ma_lich: int}|null
     */
    private function gvCrossKhoaHit(
        string $maGv,
        string $maKh,
        string $ngayBD,
        string $ngayKT,
        ?int $ignoreMaLichLv = null
    ): ?array {
        return GiaoVienLichCrossKhoaChecker::findConflict($maGv, $ngayBD, $ngayKT, $maKh, $ignoreMaLichLv);
    }

    /** @var array<string, string> */
    private array $tenKhoaHocCache = [];

    private function nhanKhoaHoc(string $maKh): string
    {
        $maKh = trim($maKh);
        if (! array_key_exists($maKh, $this->tenKhoaHocCache)) {
            $this->tenKhoaHocCache[$maKh] = trim((string) KhoaHoc::query()->where('MaKH', $maKh)->value('TenKH'));
        }
        $ten = $this->tenKhoaHocCache[$maKh];
        $maHienThi = mb_strtoupper($maKh);

        return $ten !== '' && mb_strtoupper($ten) !== $maHienThi ? $ten.' ('.$maHienThi.')' : $maHienThi;
    }

    private function nhanKhungGio(mixed $ngayBd, mixed $ngayKt): string
    {
        try {
            $bd = Carbon::parse($ngayBd);
            $kt = Carbon::parse($ngayKt ?? $ngayBd);
        } catch (\Throwable) {
            return trim((string) $ngayBd).' – '.trim((string) $ngayKt);
        }

        return $bd->isSameDay($kt)
            ? $bd->format('d/m/Y H:i').' – '.$kt->format('H:i')
            : $bd->format('d/m/Y H:i').' – '.$kt->format('d/m/Y H:i');
    }

    /** @param  array{ma_kh: string, ngay_bd: string, ngay_kt: string, nguon: string}  $hit */
    private function moTaTrungGvKhoaKhac(array $hit): string
    {
        return sprintf(
            'khóa %s, %s %s',
            $this->nhanKhoaHoc($hit['ma_kh']),
            $hit['nguon'] === 'xe' ? 'lịch xe' : 'lịch GV',
            $this->nhanKhungGio($hit['ngay_bd'], $hit['ngay_kt'])
        );
    }

    private function moTaTrungXeKhoaKhac(KhoaHocXeTap $hit): string
    {
        return sprintf(
            'khóa %s, xe %s – GV %s, %s',
            $this->nhanKhoaHoc((string) $hit->MaKH),
            trim((string) $hit->BienSoXe),
            trim((string) ($hit->TenGV ?: $hit->MaGV)),
            $this->nhanKhungGio($hit->NgayBD, $hit->NgayKT)
        );
    }

    private function gvSameKhoaConflict(string $maGv, string $maKh, string $ngayBD, string $ngayKT): bool
    {
        return $this->findGvLichForUpdate($maGv, $maKh, $ngayBD, $ngayKT) !== null;
    }

    protected function findGvLichSlotOnKhoa(string $maKh, string $ngayBD, string $ngayKT): ?KhoaHocGiaoVien
    {
        $maKh = trim($maKh);
        if ($maKh === '') {
            return null;
        }

        $bd = Carbon::parse($ngayBD);
        $kt = Carbon::parse($ngayKT);

        $exact = KhoaHocGiaoVien::query()
            ->where('MaKH', $maKh)
            ->where('IsKhoaHocGiaoVien', 0)
            ->where('NgayBD', $bd)
            ->where('NgayKT', $kt)
            ->orderBy('MaLichLV')
            ->first();

        if ($exact !== null) {
            return $exact;
        }

        return KhoaHocGiaoVien::query()
            ->where('MaKH', $maKh)
            ->where('IsKhoaHocGiaoVien', 0)
            ->where('NgayBD', '<', $kt)
            ->where('NgayKT', '>', $bd)
            ->orderBy('MaLichLV')
            ->first();
    }

    protected function findXeLichSlotOnKhoa(string $maKh, string $ngayBD, string $ngayKT): ?KhoaHocXeTap
    {
        $maKh = trim($maKh);
        if ($maKh === '') {
            return null;
        }

        $bd = Carbon::parse($ngayBD);
        $kt = Carbon::parse($ngayKT);

        $exact = KhoaHocXeTap::query()
            ->where('MaKH', $maKh)
            ->where('IsKhoaHocXeTap', 0)
            ->where('NgayBD', $bd)
            ->where('NgayKT', $kt)
            ->orderBy('MaLichSD')
            ->first();

        if ($exact !== null) {
            return $exact;
        }

        return KhoaHocXeTap::query()
            ->where('MaKH', $maKh)
            ->where('IsKhoaHocXeTap', 0)
            ->where('NgayBD', '<', $kt)
            ->where('NgayKT', '>', $bd)
            ->orderBy('MaLichSD')
            ->first();
    }

    private function findGvLichForUpdate(string $maGv, string $maKh, string $ngayBD, string $ngayKT): ?KhoaHocGiaoVien
    {
        $bd = Carbon::parse($ngayBD);
        $kt = Carbon::parse($ngayKT);
        $maKh = trim($maKh);

        return KhoaHocGiaoVien::query()
            ->where('MaKH', $maKh)
            ->where('MaGV', $maGv)
            ->where('IsKhoaHocGiaoVien', 0)
            ->where('NgayBD', '<', $kt)
            ->where('NgayKT', '>', $bd)
            ->orderBy('MaLichLV')
            ->first();
    }

    /**
     * @param  list<string>  $excludeMaKh  Mã khóa sẽ bị thay lịch — bỏ qua trùng lịch cũ của các khóa này.
     */
    private function xeConflict(string $maGv, string $bienSoXe, string $ngayBD, string $ngayKT, array $excludeMaKh = []): bool
    {
        return $this->findXeLichForUpdate($maGv, $bienSoXe, $ngayBD, $ngayKT, $excludeMaKh) !== null;
    }

    /**
     * @param  list<string>  $excludeMaKh
     */
    private function findXeLichForUpdate(string $maGv, string $bienSoXe, string $ngayBD, string $ngayKT, array $excludeMaKh = []): ?KhoaHocXeTap
    {
        return GiaoVienLichCrossKhoaChecker::findOverlappingXeLich(
            $maGv,
            $bienSoXe,
            $ngayBD,
            $ngayKT,
            $excludeMaKh
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function bienSoTuDongHangImport(array $row): string
    {
        $plate = LichExcelBienSo::normalize((string) ($row['bien_so_xe'] ?? $row['BienSoXe'] ?? ''));
        if ($plate !== '') {
            return $plate;
        }

        $fromTuDong = LichExcelBienSo::extractFromTuDong(
            (string) ($row['noi_dung'] ?? ''),
            (string) ($row['chi_tiet'] ?? '')
        );
        if ($fromTuDong !== null && $fromTuDong !== '') {
            return $fromTuDong;
        }

        return LichExcelBienSo::normalize(
            GiaoVienXeGan::bienSoMacDinh((string) ($row['MaGV'] ?? ''))
        );
    }

    private function moTaTrungXeChungKhungGio(string $maGvImport, KhoaHocXeTap $hit): string
    {
        $a = DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGvImport);
        $b = DatPhanCongHocVienSaver::normalizeMaGiaoVien((string) $hit->MaGV);
        if ($a !== '' && $a === $b) {
            return 'Trùng lịch GV/xe '.$this->moTaTrungXeKhoaKhac($hit);
        }

        return 'Trùng xe '.LichExcelBienSo::normalize((string) $hit->BienSoXe)
            .' (GV '.$this->moTaTrungXeKhoaKhac($hit).')';
    }

    /** @return array{0: string, 1: string} */
    private function parseMaGvVaMaKh(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return ['', ''];
        }

        if (preg_match('/^([^-]+)-(.+)$/', $raw, $m)) {
            return [trim($m[1]), trim($m[2])];
        }

        return [$raw, ''];
    }

    /** @return array{0: string, 1: string} */
    private function parseTenVaBienSo(string $raw): array
    {
        $raw = trim(preg_replace("/\r\n|\r|\n/", "\n", $raw) ?? $raw);
        if ($raw === '') {
            return ['', ''];
        }

        if (preg_match('/^(.*?)\s*[-–]?\s*\n\s*([A-Z0-9\-]+(?:\.\d+)?)\s*$/iu', $raw, $m)
            && LichExcelBienSo::isLikelyPlate(trim($m[2]))) {
            $ten = trim($m[1]);
            $ten = (string) preg_replace('/[-–\s]+$/u', '', $ten);

            return [$ten, trim($m[2])];
        }

        if (preg_match('/^(.*?)\s*[-–]\s*([A-Z0-9\-]+(?:\.\d+)?)\s*$/iu', $raw, $m)
            && LichExcelBienSo::isLikelyPlate(trim($m[2]))) {
            return [trim($m[1]), trim($m[2])];
        }

        $parts = array_values(array_filter(
            array_map('trim', preg_split("/\n+/", $raw) ?: [$raw]),
            static fn ($part) => $part !== ''
        ));

        if (count($parts) >= 2 && LichExcelBienSo::isLikelyPlate($parts[count($parts) - 1])) {
            $bienSo = array_pop($parts);

            return [trim($this->joinNameLines($parts)), $bienSo];
        }

        return [$this->joinNameLines($parts !== [] ? $parts : [$raw]), ''];
    }

    /**
     * @param  list<string>  $parts
     */
    private function joinNameLines(array $parts): string
    {
        if ($parts === []) {
            return '';
        }

        $name = trim($parts[0]);
        for ($i = 1; $i < count($parts); $i++) {
            $chunk = trim($parts[$i]);
            if ($chunk === '') {
                continue;
            }

            // Tên bị xuống dòng giữa chữ (vd. "HOÀNG TRUNG H" + "À" → "HOÀNG TRUNG HÀ")
            if (mb_strlen($chunk) <= 2
                && ! str_contains($chunk, ' ')
                && preg_match('/\p{L}$/u', $name)) {
                $name .= $chunk;
            } else {
                $name .= ' '.$chunk;
            }
        }

        return trim(preg_replace('/\s+/u', ' ', $name) ?? $name);
    }

    private function normalizeCell(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        if (is_string($value)) {
            return trim($value);
        }

        if (is_int($value) || is_float($value)) {
            $serial = (float) $value;
            // Chỉ đổi serial ngày lịch (khoảng năm 2000–2100). Số giờ (1–24…) không được
            // nhầm thành 01/01/1900… — lỗi khiến cột "Số Giờ" hiện như ngày.
            if ($serial >= 36526 && $serial < 73051) {
                try {
                    $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($serial);

                    return $dt->format('d/m/Y');
                } catch (\Throwable) {
                    // giữ nguyên số nếu không phải serial ngày Excel
                }
            }
        }

        return $value;
    }
}
