<?php

namespace App\Http\Controllers\TuyenSinh;

use App\Http\Controllers\Controller;
use App\Models\DaoTao\ChamSocHocVien;
use App\Models\DaoTao\ChamSocHocVienLog;
use App\Models\DaoTao\ChamSocPhanCongKhoa;
use App\Models\HeThong\NguoiDung;
use App\Support\DaoTao\ChamSocHocVienBoTro;
use App\Support\DaoTao\ChamSocHocVienNhapExcel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ChamSocHocVienController extends Controller
{
    public function tienDo(): View
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503, 'Chưa có bảng ChamSocHocVien. Chạy migrate manhlinh.');

        $khoas = ChamSocHocVienBoTro::danhSachKhoa();
        $aggMoi = $this->demTheoKhoaVaCot('TrangThaiMoiHV');
        $aggHs = $this->demTheoKhoaVaCot('TrangThaiHoSo');
        $nvTheoKhoa = $this->tenNhanVienTheoKhoa();

        $rows = [];
        $tongMoi = array_fill_keys(array_merge(ChamSocHocVien::TRANG_THAI_MOI, ['__empty__']), 0);
        $tongHs = array_fill_keys(array_merge(ChamSocHocVien::TRANG_THAI_HO_SO, ['__empty__']), 0);
        $tongAll = 0;

        foreach ($khoas as $khoa) {
            $k = (string) $khoa;
            $moi = $this->layDemKhoa($aggMoi, $k, ChamSocHocVien::TRANG_THAI_MOI);
            $hs = $this->layDemKhoa($aggHs, $k, ChamSocHocVien::TRANG_THAI_HO_SO);
            $tong = array_sum($moi);
            foreach ($moi as $key => $v) {
                $tongMoi[$key] = ($tongMoi[$key] ?? 0) + $v;
            }
            foreach ($hs as $key => $v) {
                $tongHs[$key] = ($tongHs[$key] ?? 0) + $v;
            }
            $tongAll += $tong;
            $rows[] = [
                'khoa' => $k,
                'nhan_vien' => $nvTheoKhoa[$k] ?? [],
                'tt_moi' => $moi,
                'tt_hs' => $hs,
                'tong' => $tong,
            ];
        }

        return view('TuyenSinh.cham-soc-hoc-vien.tien-do', [
            'rows' => $rows,
            'tongMoi' => $tongMoi,
            'tongHs' => $tongHs,
            'tongAll' => $tongAll,
            'ttMoiOptions' => ChamSocHocVien::TRANG_THAI_MOI,
            'ttHoSoOptions' => ChamSocHocVien::TRANG_THAI_HO_SO,
        ]);
    }

    public function daRut(Request $request): View
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $filters = $this->docBoLocDaRut($request);
        $items = $this->queryDaRut($filters)
            ->orderByDesc('NgayCapNhat')
            ->orderBy('HoTen')
            ->paginate(50)
            ->withQueryString();

        return view('TuyenSinh.cham-soc-hoc-vien.da-rut', [
            'items' => $items,
            'filters' => $filters,
            'khoaOptions' => ChamSocHocVienBoTro::danhSachKhoa(),
            'hangOptions' => ChamSocHocVienBoTro::danhSachHang(),
        ]);
    }

    public function exportDaRut(Request $request): BinaryFileResponse|RedirectResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $filters = $this->docBoLocDaRut($request);
        $rows = $this->queryDaRut($filters)
            ->orderBy('Khoa')
            ->orderBy('HoTen')
            ->get();

        return $this->taiExcelDanhSach($rows, 'Danh sách đã rút', $this->moTaBoLocDaRut($filters), 'cham-soc-da-rut');
    }

    public function capNhatDanhSach(): View
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $sheets = session(ChamSocHocVienNhapExcel::SESSION_SHEETS);
        if (! is_array($sheets)) {
            $sheets = null;
        }
        $importedSheets = session(ChamSocHocVienNhapExcel::SESSION_IMPORTED_SHEETS, []);

        return view('TuyenSinh.cham-soc-hoc-vien.cap-nhat-danh-sach', [
            'sheets' => $sheets,
            'importedSheets' => is_array($importedSheets) ? $importedSheets : [],
            'hasPendingFile' => is_string(session(ChamSocHocVienNhapExcel::SESSION_FILE))
                && is_file((string) session(ChamSocHocVienNhapExcel::SESSION_FILE)),
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ], [
            'file.required' => 'Chọn file Excel.',
            'file.mimes' => 'Chỉ nhận file .xlsx / .xls.',
        ]);

        $this->xoaFileTam();

        $dir = storage_path('app/tmp/cham-soc-hv');
        @mkdir($dir, 0755, true);
        $path = $dir.'/'.uniqid('import-', true).'.xlsx';
        $request->file('file')->move(dirname($path), basename($path));

        try {
            $sheets = ChamSocHocVienNhapExcel::lietKeSheet($path);
        } catch (\Throwable $e) {
            @unlink($path);

            return back()->with('error', 'Không đọc được file: '.$e->getMessage());
        }

        if ($sheets === []) {
            @unlink($path);

            return back()->with('error', 'File không có sheet nào.');
        }

        session([
            ChamSocHocVienNhapExcel::SESSION_FILE => $path,
            ChamSocHocVienNhapExcel::SESSION_SHEETS => $sheets,
            ChamSocHocVienNhapExcel::SESSION_IMPORTED_SHEETS => [],
        ]);

        return redirect()
            ->route('tuyensinh.cshv.cap-nhat-danh-sach', ['#nhap-file'])
            ->with('success', 'Đã tải file — chọn sheet bên dưới rồi nhập.');
    }

    public function import(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $path = session(ChamSocHocVienNhapExcel::SESSION_FILE);
        if (! is_string($path) || ! is_file($path)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Chưa có file tạm — tải Excel lên trước.'], 404);
            }

            return back()->with('error', 'Chưa có file tạm — tải Excel lên trước.');
        }

        $data = $request->validate([
            'sheet' => ['required', 'integer', 'min:0'],
        ], [
            'sheet.required' => 'Chọn một sheet để nhập.',
        ]);

        $sheets = session(ChamSocHocVienNhapExcel::SESSION_SHEETS, []);
        $sheetIndex = (int) $data['sheet'];
        $sheetIndexes = array_map(fn ($sheet) => (int) $sheet['index'], is_array($sheets) ? $sheets : []);
        if (! in_array($sheetIndex, $sheetIndexes, true)) {
            return response()->json(['message' => 'Sheet không hợp lệ hoặc file đã thay đổi.'], 422);
        }

        try {
            $ketQua = ChamSocHocVienNhapExcel::nhapSheets(
                $path,
                [$sheetIndex],
                auth()->id() ? (int) auth()->id() : null
            );
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Nhập thất bại: '.$e->getMessage()], 422);
            }

            return back()->with('error', 'Nhập thất bại: '.$e->getMessage());
        }

        $importedSheets = session(ChamSocHocVienNhapExcel::SESSION_IMPORTED_SHEETS, []);
        $importedSheets = array_values(array_unique(array_merge(
            is_array($importedSheets) ? $importedSheets : [],
            [$sheetIndex]
        )));
        session([ChamSocHocVienNhapExcel::SESSION_IMPORTED_SHEETS => $importedSheets]);

        $complete = array_diff($sheetIndexes, $importedSheets) === [];
        if ($complete) {
            $this->xoaFileTam();
        }

        $msg = 'Nhập xong: thêm '.$ketQua['them'].', cập nhật '.$ketQua['cap_nhat']
            .', bỏ qua '.$ketQua['bo_qua'].' dòng (thiếu CCCD)'
            .', đánh dấu «Đã rút» '.$ketQua['da_rut']
            .', reset TT mời (đổi khoá) '.$ketQua['reset_moi'].'.';
        if ($ketQua['loi'] !== []) {
            $msg .= ' Cảnh báo: '.implode(' ', $ketQua['loi']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $msg,
                'importedSheets' => $importedSheets,
                'complete' => $complete,
            ]);
        }

        return redirect()
            ->route('tuyensinh.cshv.cap-nhat-danh-sach')
            ->with('success', $msg);
    }

    public function cancelUpload(): RedirectResponse
    {
        $this->xoaFileTam();

        return redirect()
            ->route('tuyensinh.cshv.cap-nhat-danh-sach')
            ->with('success', 'Đã hủy file nhập.');
    }

    public function tongHop(): View
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $khoaOptions = ChamSocHocVienBoTro::danhSachKhoa();
        $nvTheoKhoa = $this->tenNhanVienTheoKhoa();
        $soHvTheoKhoa = ChamSocHocVien::query()
            ->whereNotNull('Khoa')
            ->where('Khoa', '!=', '')
            ->selectRaw('Khoa, COUNT(*) AS c')
            ->groupBy('Khoa')
            ->pluck('c', 'Khoa')
            ->map(fn ($c) => (int) $c);

        $bangKhoa = [];
        foreach ($khoaOptions as $khoa) {
            $k = (string) $khoa;
            $bangKhoa[] = [
                'khoa' => $k,
                'so_hv' => (int) ($soHvTheoKhoa[$k] ?? 0),
                'nhan_vien' => $nvTheoKhoa[$k] ?? [],
            ];
        }

        return view('TuyenSinh.cham-soc-hoc-vien.tong-hop', [
            'bangKhoa' => $bangKhoa,
        ]);
    }

    public function tongHopXuat(Request $request): BinaryFileResponse|RedirectResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $data = $request->validate([
            'khoas' => ['required', 'array', 'min:1'],
            'khoas.*' => ['string', 'max:120'],
        ], [
            'khoas.required' => 'Chọn ít nhất một khóa.',
        ]);

        $khoas = array_values(array_unique(array_map(
            fn ($k) => trim((string) $k),
            $data['khoas']
        )));
        $khoas = array_values(array_filter($khoas, fn ($k) => $k !== ''));

        if ($khoas === []) {
            return back()->with('error', 'Chọn ít nhất một khóa hợp lệ.');
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);
        $first = true;

        foreach ($khoas as $tenKhoa) {
            $rows = ChamSocHocVien::query()
                ->where('Khoa', $tenKhoa)
                ->get()
                ->sortBy([
                    fn ($a) => ChamSocHocVien::THU_TU_TT_HO_SO[$a->TrangThaiHoSo ?? ''] ?? 99,
                    fn ($a) => mb_strtolower((string) ($a->HoTen ?? ''), 'UTF-8'),
                ])
                ->values();

            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($this->tenSheetExcel($tenKhoa));
            $this->dienSheetDanhSach(
                $sheet,
                'Tổng hợp chăm sóc — khóa '.$tenKhoa,
                'Khóa: '.$tenKhoa.' · '.number_format($rows->count()).' học viên',
                $rows
            );
            if ($first) {
                $spreadsheet->setActiveSheetIndex($spreadsheet->getIndex($sheet));
                $first = false;
            }
        }

        $tmp = storage_path('app/tmp/cham-soc-tong-hop-'.uniqid('', true).'.xlsx');
        @mkdir(dirname($tmp), 0755, true);
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmp);
        $spreadsheet->disconnectWorksheets();

        return response()->download($tmp, 'cham-soc-tong-hop-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend(true);
    }

    public function phanCongKhoa(): View
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);
        abort_unless(ChamSocHocVienBoTro::bangPhanCongSanSang(), 503, 'Chưa có bảng ChamSocPhanCongKhoa.');

        $users = NguoiDung::query()->orderBy('Ten')->get();
        $khoaOptions = ChamSocHocVienBoTro::danhSachKhoa();

        $soHvTheoKhoa = ChamSocHocVien::query()
            ->whereNotNull('Khoa')
            ->where('Khoa', '!=', '')
            ->where(function ($w): void {
                $w->whereNull('TrangThaiHoSo')
                    ->orWhere('TrangThaiHoSo', '!=', ChamSocHocVien::TRANG_THAI_HO_SO_DA_RUT);
            })
            ->selectRaw('Khoa, COUNT(*) AS c')
            ->groupBy('Khoa')
            ->pluck('c', 'Khoa')
            ->map(fn ($c) => (int) $c);

        $phanCong = [];
        foreach (
            ChamSocPhanCongKhoa::query()->orderBy('Khoa')->get()->groupBy('NguoiDungId') as $userId => $items
        ) {
            $phanCong[(int) $userId] = $items->pluck('Khoa')->map(fn ($k) => (string) $k)->values()->all();
        }

        $soHvTheoNhanVien = [];
        foreach ($users as $user) {
            $uid = (int) $user->getKey();
            $khoas = $phanCong[$uid] ?? [];
            $so = 0;
            foreach ($khoas as $k) {
                $so += (int) ($soHvTheoKhoa[$k] ?? 0);
            }
            $soHvTheoNhanVien[$uid] = $so;
        }

        return view('TuyenSinh.cham-soc-hoc-vien.phan-cong-khoa', [
            'users' => $users,
            'khoaOptions' => $khoaOptions,
            'phanCong' => $phanCong,
            'soHvTheoKhoa' => $soHvTheoKhoa,
            'soHvTheoNhanVien' => $soHvTheoNhanVien,
        ]);
    }

    public function phanCongLuu(Request $request): RedirectResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);
        abort_unless(ChamSocHocVienBoTro::bangPhanCongSanSang(), 503);

        $raw = $request->input('assignments', []);
        if (! is_array($raw)) {
            $raw = [];
        }

        $nguoiGanId = auth()->id() ? (int) auth()->id() : null;
        $now = Carbon::now();
        $khoaHopLe = ChamSocHocVienBoTro::danhSachKhoa()->flip();

        foreach ($raw as $userId => $khoas) {
            $userId = (int) $userId;
            if ($userId <= 0) {
                continue;
            }
            if (! is_array($khoas)) {
                $khoas = [];
            }
            $khoas = array_values(array_unique(array_filter(array_map(
                fn ($k) => trim((string) $k),
                $khoas
            ), fn ($k) => $k !== '' && $khoaHopLe->has($k))));

            ChamSocPhanCongKhoa::query()->where('NguoiDungId', $userId)->delete();

            foreach ($khoas as $khoa) {
                ChamSocPhanCongKhoa::query()->create([
                    'NguoiDungId' => $userId,
                    'Khoa' => $khoa,
                    'NguoiGanId' => $nguoiGanId,
                    'NgayGan' => $now,
                ]);
            }
        }

        return redirect()
            ->route('tuyensinh.cshv.phan-cong-khoa')
            ->with('success', 'Đã lưu phân công khóa.');
    }

    public function danhSach(Request $request): View
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $filters = ChamSocHocVienBoTro::docBoLoc($request);
        $items = $this->queryDanhSachChamSoc($filters);
        $this->sapXepTheoTenViet($items);
        $items = $items->paginate(50)->withQueryString();

        $khoaOptions = ChamSocHocVienBoTro::danhSachKhoa();
        $khoasPc = ChamSocHocVienBoTro::khoaDuocPhanCong();
        if (is_array($khoasPc)) {
            $khoaOptions = $khoaOptions->intersect($khoasPc)->values();
        }

        return view('TuyenSinh.cham-soc-hoc-vien.danh-sach', [
            'items' => $items,
            'filters' => $filters,
            'khoaOptions' => $khoaOptions,
            'hangOptions' => ChamSocHocVienBoTro::danhSachHang(),
            'ttMoiOptions' => ChamSocHocVien::TRANG_THAI_MOI,
            'ttHoSoOptions' => ChamSocHocVien::TRANG_THAI_HO_SO_CHAM_SOC,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $row = ChamSocHocVien::query()->findOrFail($id);
        if ($row->TrangThaiHoSo === ChamSocHocVien::TRANG_THAI_HO_SO_DA_RUT) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Học viên đã rút — không cập nhật tại đây.'], 422);
            }

            return back()->with('error', 'Học viên đã rút.');
        }

        // AJAX trên danh sách chăm sóc: không kiểm tra phân công khóa.
        if (! $request->expectsJson() && ! $this->choPhepSuaTheoPhanCong($row)) {
            return back()->with('error', 'Không được phân công khóa này.');
        }

        $data = $request->validate([
            'TrangThaiMoiHV' => ['sometimes', 'nullable', 'string', 'max:80'],
            'TrangThaiHoSo' => ['sometimes', 'nullable', 'string', 'max:120'],
            'GhiChu' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        $cu = [
            ChamSocHocVienLog::TRUONG_TT_MOI => $row->TrangThaiMoiHV,
            ChamSocHocVienLog::TRUONG_TT_HO_SO => $row->TrangThaiHoSo,
            ChamSocHocVienLog::TRUONG_GHI_CHU => $row->GhiChu,
        ];
        $doi = [];

        if (array_key_exists('TrangThaiMoiHV', $data)) {
            $ttMoi = trim((string) ($data['TrangThaiMoiHV'] ?? ''));
            if ($ttMoi !== '' && ! in_array($ttMoi, ChamSocHocVien::TRANG_THAI_MOI, true)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Trạng thái mời không hợp lệ.'], 422);
                }

                return back()->with('error', 'Trạng thái mời không hợp lệ.')->withInput();
            }
            $moi = $ttMoi !== '' ? $ttMoi : null;
            if ((string) ($cu[ChamSocHocVienLog::TRUONG_TT_MOI] ?? '') !== (string) ($moi ?? '')) {
                $doi[ChamSocHocVienLog::TRUONG_TT_MOI] = $moi;
            }
            $row->TrangThaiMoiHV = $moi;
        }

        if (array_key_exists('TrangThaiHoSo', $data)) {
            $ttHs = trim((string) ($data['TrangThaiHoSo'] ?? ''));
            if ($ttHs !== '' && ! in_array($ttHs, ChamSocHocVien::TRANG_THAI_HO_SO_CHAM_SOC, true)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Trạng thái hồ sơ không hợp lệ.'], 422);
                }

                return back()->with('error', 'Trạng thái hồ sơ không hợp lệ.')->withInput();
            }
            $moi = $ttHs !== '' ? $ttHs : null;
            if ((string) ($cu[ChamSocHocVienLog::TRUONG_TT_HO_SO] ?? '') !== (string) ($moi ?? '')) {
                $doi[ChamSocHocVienLog::TRUONG_TT_HO_SO] = $moi;
            }
            $row->TrangThaiHoSo = $moi;
        }

        if (array_key_exists('GhiChu', $data)) {
            $moi = trim((string) ($data['GhiChu'] ?? '')) ?: null;
            if ((string) ($cu[ChamSocHocVienLog::TRUONG_GHI_CHU] ?? '') !== (string) ($moi ?? '')) {
                $doi[ChamSocHocVienLog::TRUONG_GHI_CHU] = $moi;
            }
            $row->GhiChu = $moi;
        }

        $now = Carbon::now();
        $nguoiId = auth()->id() ? (int) auth()->id() : null;
        $tenNguoi = ChamSocHocVienBoTro::tenNguoi($nguoiId);

        if ($doi !== []) {
            $row->NgayCapNhat = $now;
            $row->NgaySua = $now;
            $row->NguoiSuaId = $nguoiId;
            $row->save();
            $this->ghiLog($row->Id, $cu, $doi, $nguoiId, $tenNguoi, $now);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'NgayCapNhat' => $row->NgayCapNhat?->format('d/m/Y H:i'),
                'NguoiCapNhat' => $tenNguoi,
            ]);
        }

        return back()->with('success', 'Đã cập nhật trạng thái «'.$row->HoTen.'».');
    }

    public function uploadAnh(Request $request, int $id): JsonResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $row = ChamSocHocVien::query()->findOrFail($id);
        $request->validate([
            'anh' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $file = $request->file('anh');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $cccd = preg_replace('/[^0-9A-Za-z]/', '', (string) $row->CCCD) ?? '';
        if ($cccd === '') {
            return response()->json([
                'message' => 'Học viên chưa có CCCD, không lưu được ảnh.',
            ], 422);
        }

        $dir = storage_path('app/cham-soc-hoc-vien');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ten = $this->tenAnhThe($cccd, (string) $row->HoTen, $ext);
        $tenCu = basename((string) ($row->anh_the ?? ''));
        foreach (glob($dir.'/'.$row->Id.'.*') ?: [] as $cu) {
            if (is_file($cu)) {
                @unlink($cu);
            }
        }
        foreach (glob($dir.'/'.$cccd.'.*') ?: [] as $cu) {
            if (is_file($cu)) {
                @unlink($cu);
            }
        }
        foreach (glob($dir.'/'.$cccd.' - *.*') ?: [] as $cu) {
            if (is_file($cu)) {
                @unlink($cu);
            }
        }
        if ($tenCu !== '' && $tenCu !== $ten) {
            $this->xoaFileAnhNeuKhongDung($tenCu, $row->Id);
        }
        $file->move($dir, $ten);

        $row->anh_the = $ten;
        $row->NgaySua = Carbon::now();
        $row->NguoiSuaId = auth()->id() ? (int) auth()->id() : null;
        $row->save();

        return response()->json([
            'ok' => true,
            'url' => route('tuyensinh.cshv.danh-sach.anh', ['id' => $row->Id, 'v' => time()]),
        ]);
    }

    public function xoaAnh(int $id): JsonResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $row = ChamSocHocVien::query()->findOrFail($id);
        $ten = basename((string) ($row->anh_the ?? ''));
        $row->anh_the = null;
        $row->NgaySua = Carbon::now();
        $row->NguoiSuaId = auth()->id() ? (int) auth()->id() : null;
        $row->save();

        if ($ten !== '') {
            $this->xoaFileAnhNeuKhongDung($ten, $row->Id);
        }

        return response()->json(['ok' => true]);
    }

    private function xoaFileAnhNeuKhongDung(string $ten, int $truId): void
    {
        $ten = basename($ten);
        if ($ten === '' || $ten === '.' || $ten === '..') {
            return;
        }
        $conDung = ChamSocHocVien::query()
            ->where('anh_the', $ten)
            ->where('Id', '!=', $truId)
            ->exists();
        if ($conDung) {
            return;
        }
        $path = storage_path('app/cham-soc-hoc-vien/'.$ten);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function xemAnh(int $id): BinaryFileResponse
    {
        $row = ChamSocHocVien::query()->findOrFail($id);
        $ten = basename((string) ($row->anh_the ?? ''));
        $path = storage_path('app/cham-soc-hoc-vien/'.$ten);
        abort_unless($ten !== '' && is_file($path), 404);

        return response()->file($path, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function logs(int $id): JsonResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);
        abort_unless(ChamSocHocVienBoTro::bangLogSanSang(), 503, 'Chưa có bảng ChamSocHocVienLog.');

        ChamSocHocVien::query()->findOrFail($id);

        $items = ChamSocHocVienLog::query()
            ->where('ChamSocHocVienId', $id)
            ->orderByDesc('NgayCapNhat')
            ->orderByDesc('Id')
            ->limit(200)
            ->get()
            ->map(fn (ChamSocHocVienLog $log): array => [
                'truong' => $log->Truong,
                'nhan' => $log->nhanTruong(),
                'gia_tri_cu' => $log->GiaTriCu,
                'gia_tri_moi' => $log->GiaTriMoi,
                'nguoi' => $log->TenNguoiCapNhat ?: '—',
                'ngay' => $log->NgayCapNhat?->format('d/m/Y H:i:s') ?? '—',
            ]);

        $moiNhat = [];
        foreach ([
            ChamSocHocVienLog::TRUONG_TT_MOI,
            ChamSocHocVienLog::TRUONG_TT_HO_SO,
            ChamSocHocVienLog::TRUONG_GHI_CHU,
        ] as $truong) {
            $last = $items->firstWhere('truong', $truong);
            $moiNhat[$truong] = $last ? [
                'nhan' => $last['nhan'],
                'nguoi' => $last['nguoi'],
                'ngay' => $last['ngay'],
                'gia_tri_moi' => $last['gia_tri_moi'],
            ] : null;
        }

        return response()->json([
            'ok' => true,
            'items' => $items->values(),
            'moi_nhat' => $moiNhat,
        ]);
    }

    private function tenAnhThe(string $cccd, string $hoTen, string $ext): string
    {
        $hoTen = preg_replace('/\s+/u', ' ', trim($hoTen)) ?? '';
        $hoTen = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/u', '-', $hoTen) ?? '';
        $hoTen = trim($hoTen, " .-");
        return $hoTen !== ''
            ? $cccd.' - '.$hoTen.'.'.$ext
            : $cccd.'.'.$ext;
    }

    public function taiAnh(Request $request): BinaryFileResponse|JsonResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $batchSize = 30;
        $query = $this->queryDanhSachChamSoc(ChamSocHocVienBoTro::docBoLoc($request))
            ->whereNotNull('anh_the')
            ->where('anh_the', '<>', '');

        // Chốt danh sách ID để các phần không bị lệch khi dữ liệu thay đổi.
        if (! $request->has('ids')) {
            $ids = $query->orderBy('Id')->pluck('Id')->map(fn ($id) => (string) $id);
            if ($ids->isEmpty()) {
                return response()->json(['message' => 'Không có ảnh 3x4 theo bộ lọc hiện tại.'], 422);
            }

            return response()->json(['parts' => array_chunk($ids->all(), $batchSize)])
                ->header('Cache-Control', 'private, no-store');
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:'.$batchSize],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $rows = $query->whereIn('Id', $validated['ids'])->orderBy('Id')
            ->get(['CCCD', 'HoTen', 'anh_the']);

        $tmp = tempnam(sys_get_temp_dir(), 'anh-3x4-');
        abort_if($tmp === false, 500);

        try {
            $zip = new ZipArchive;
            abort_unless($zip->open($tmp, ZipArchive::OVERWRITE) === true, 500);
            $counts = [];
            foreach ($rows as $row) {
                $file = basename((string) $row->anh_the);
                $path = storage_path('app/cham-soc-hoc-vien/'.$file);
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ! is_file($path) || ! is_readable($path)) {
                    continue;
                }

                $cccd = preg_replace('/[^0-9A-Za-z]/', '', (string) $row->CCCD) ?: 'Chua co CCCD';
                $name = $this->tenAnhThe($cccd, (string) $row->HoTen, $ext);
                $base = pathinfo($name, PATHINFO_FILENAME);
                while ($zip->locateName($name) !== false) {
                    $counts[$base] = ($counts[$base] ?? 1) + 1;
                    $name = $base.' ('.$counts[$base].').'.$ext;
                }
                abort_unless($zip->addFile($path, $name, 0, 0, ZipArchive::FL_ENC_UTF_8), 500);
                $zip->setCompressionName($name, ZipArchive::CM_STORE);
            }

            $empty = $zip->numFiles === 0;
            abort_unless($zip->close(), 500);
            if ($empty) {
                return response()->json(['message' => 'Không còn ảnh đọc được trong phần này.'], 422);
            }

            $response = response()->download($tmp, 'anh-3x4.zip', ['Content-Type' => 'application/zip'])
                ->setPrivate()->deleteFileAfterSend(true);

            return $response;
        } finally {
            unset($zip);
            if (! isset($response) && is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        abort_unless(ChamSocHocVienBoTro::bangSanSang(), 503);

        $filters = ChamSocHocVienBoTro::docBoLoc($request);
        $rows = $this->queryDanhSachChamSoc($filters)
            ->orderBy('Khoa')
            ->orderBy('HoTen')
            ->get();

        return $this->taiExcelDanhSach(
            $rows,
            'Danh sách chăm sóc học viên',
            ChamSocHocVienBoTro::moTaBoLoc($filters),
            'cham-soc-hoc-vien'
        );
    }

    /**
     * @param  array{q: string, khoa: string, hang: string}  $filters
     */
    private function queryDaRut(array $filters): Builder
    {
        $query = ChamSocHocVien::query()->where('TrangThaiHoSo', ChamSocHocVien::TRANG_THAI_HO_SO_DA_RUT);
        if ($filters['q'] !== '') {
            $q = $filters['q'];
            $query->where(function ($w) use ($q): void {
                $w->where('HoTen', 'like', '%'.$q.'%')
                    ->orWhere('CCCD', 'like', '%'.$q.'%')
                    ->orWhere('SDT', 'like', '%'.$q.'%')
                    ->orWhere('TuyenSinh', 'like', '%'.$q.'%');
            });
        }
        if ($filters['khoa'] !== '') {
            $query->where('Khoa', $filters['khoa']);
        }
        if ($filters['hang'] !== '') {
            $query->where('Hang', $filters['hang']);
        }

        return $query;
    }

    /**
     * @return array{q: string, khoa: string, hang: string}
     */
    private function docBoLocDaRut(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'khoa' => trim((string) $request->query('khoa', '')),
            'hang' => trim((string) $request->query('hang', '')),
        ];
    }

    /**
     * @param  array{q: string, khoa: string, hang: string}  $filters
     */
    private function moTaBoLocDaRut(array $filters): string
    {
        $parts = [];
        if ($filters['q'] !== '') {
            $parts[] = 'Tìm «'.$filters['q'].'»';
        }
        if ($filters['hang'] !== '') {
            $parts[] = 'Hạng '.$filters['hang'];
        }
        if ($filters['khoa'] !== '') {
            $parts[] = 'Khóa '.$filters['khoa'];
        }

        return $parts === [] ? 'tất cả đã rút' : implode(' · ', $parts);
    }

    /**
     * @param  array{q: string, khoa: string, hang: string, tt_moi: string, tt_hs: list<string>}  $filters
     */
    private function queryDanhSachChamSoc(array $filters): Builder
    {
        $query = ChamSocHocVienBoTro::queryTheoBoLoc($filters);
        $query = ChamSocHocVienBoTro::apDungPhanCong($query);
        $query->where(function ($w): void {
            $w->whereNull('TrangThaiHoSo')
                ->orWhere('TrangThaiHoSo', '<>', ChamSocHocVien::TRANG_THAI_HO_SO_DA_RUT);
        });

        return $query;
    }

    /** Sắp theo tên (từ cuối) rồi họ đệm — thứ tự ABC tiếng Việt. */
    private function sapXepTheoTenViet(Builder $query): void
    {
        $ten = "CASE WHEN NULLIF(LTRIM(RTRIM(HoTen)), '') IS NULL THEN N'zzz'
            WHEN CHARINDEX(N' ', LTRIM(RTRIM(HoTen))) = 0 THEN LTRIM(RTRIM(HoTen))
            ELSE RIGHT(LTRIM(RTRIM(HoTen)), CHARINDEX(N' ', REVERSE(LTRIM(RTRIM(HoTen))) + N' ') - 1)
        END";
        $query->orderByRaw($ten.' COLLATE Vietnamese_100_CI_AI')
            ->orderByRaw('HoTen COLLATE Vietnamese_100_CI_AI');
    }

    private function choPhepSuaTheoPhanCong(ChamSocHocVien $row): bool
    {
        $khoas = ChamSocHocVienBoTro::khoaDuocPhanCong();
        if ($khoas === null) {
            return true;
        }
        $khoa = trim((string) ($row->Khoa ?? ''));

        return $khoa !== '' && in_array($khoa, $khoas, true);
    }

    /**
     * @return array<string, list<string>> Khoa => danh sách tên NV được phân công
     */
    private function tenNhanVienTheoKhoa(): array
    {
        if (! ChamSocHocVienBoTro::bangPhanCongSanSang()) {
            return [];
        }

        $rows = ChamSocPhanCongKhoa::query()
            ->orderBy('Khoa')
            ->get(['NguoiDungId', 'Khoa']);
        if ($rows->isEmpty()) {
            return [];
        }

        $tenTheoId = NguoiDung::query()
            ->whereIn('Id', $rows->pluck('NguoiDungId')->unique()->values()->all())
            ->pluck('Ten', 'Id')
            ->map(fn ($t) => trim((string) $t));

        $out = [];
        foreach ($rows as $r) {
            $khoa = trim((string) $r->Khoa);
            if ($khoa === '') {
                continue;
            }
            $ten = trim((string) ($tenTheoId[(int) $r->NguoiDungId] ?? ''));
            if ($ten === '') {
                $ten = '#'.(int) $r->NguoiDungId;
            }
            $out[$khoa] ??= [];
            if (! in_array($ten, $out[$khoa], true)) {
                $out[$khoa][] = $ten;
            }
        }

        return $out;
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function demTheoKhoaVaCot(string $cot): array
    {
        $out = [];
        $rows = ChamSocHocVien::query()
            ->selectRaw('Khoa, '.$cot.' as tt, COUNT(*) as c')
            ->whereNotNull('Khoa')
            ->where('Khoa', '!=', '')
            ->groupBy('Khoa', $cot)
            ->get();

        foreach ($rows as $r) {
            $khoa = (string) $r->Khoa;
            $tt = $r->tt;
            $key = ($tt === null || $tt === '') ? '__empty__' : (string) $tt;
            $out[$khoa][$key] = (int) $r->c;
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, int>>  $agg
     * @param  list<string>  $options
     * @return array<string, int>
     */
    private function layDemKhoa(array $agg, string $khoa, array $options): array
    {
        $src = $agg[$khoa] ?? [];
        $dem = ['__empty__' => (int) ($src['__empty__'] ?? 0)];
        foreach ($options as $opt) {
            $dem[$opt] = (int) ($src[$opt] ?? 0);
        }

        return $dem;
    }

    private function tenSheetExcel(string $ten): string
    {
        $t = preg_replace('/[\[\]\:\*\?\/\\\\]/', ' ', $ten) ?? $ten;
        $t = trim($t) !== '' ? trim($t) : 'Khoa';

        return mb_substr($t, 0, 31, 'UTF-8');
    }

    /**
     * @param  Collection<int, ChamSocHocVien>|iterable<int, ChamSocHocVien>  $rows
     */
    private function dienSheetDanhSach($sheet, string $tieuDe, string $dongPhu, $rows): void
    {
        $cot = [
            ['STT', 5],
            ['Ngày', 12],
            ['Hạng', 8],
            ['Khóa', 10],
            ['Họ tên', 26],
            ['CCCD', 16],
            ['SĐT', 14],
            ['Tuyển sinh', 18],
            ['Ngày sinh', 12],
            ['TT mời HV', 18],
            ['TT hồ sơ', 16],
            ['Ghi chú', 28],
            ['Ngày cập nhật', 16],
        ];
        $soCot = count($cot);
        $cotCuoi = Coordinate::stringFromColumnIndex($soCot);

        $sheet->setCellValue('A1', $tieuDe);
        $sheet->setCellValue('A2', $dongPhu);
        $sheet->setCellValue(
            'A3',
            'Xuất lúc: '.now()->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s')
        );
        foreach ([1, 2, 3] as $dong) {
            $sheet->mergeCells('A'.$dong.':'.$cotCuoi.$dong);
        }
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $dongTieuDe = 5;
        foreach ($cot as $i => [$nhan, $rong]) {
            $chu = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($chu.$dongTieuDe, $nhan);
            $sheet->getColumnDimension($chu)->setWidth($rong);
        }
        $sheet->getStyle('A'.$dongTieuDe.':'.$cotCuoi.$dongTieuDe)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1565C0'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getRowDimension($dongTieuDe)->setRowHeight(22);

        $r = $dongTieuDe + 1;
        foreach (collect($rows)->values() as $i => $row) {
            $sheet->setCellValue('A'.$r, $i + 1);
            $sheet->setCellValue('B'.$r, $row->Ngay?->format('d/m/Y') ?? '');
            $sheet->setCellValue('C'.$r, (string) ($row->Hang ?? ''));
            $sheet->setCellValue('D'.$r, (string) ($row->Khoa ?? ''));
            $sheet->setCellValue('E'.$r, (string) ($row->HoTen ?? ''));
            $sheet->setCellValueExplicit('F'.$r, (string) $row->CCCD, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G'.$r, (string) ($row->SDT ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue('H'.$r, (string) ($row->TuyenSinh ?? ''));
            $sheet->setCellValue('I'.$r, $row->NgaySinh?->format('d/m/Y') ?? '');
            $sheet->setCellValue('J'.$r, (string) ($row->TrangThaiMoiHV ?? ''));
            $sheet->setCellValue('K'.$r, (string) ($row->TrangThaiHoSo ?? ''));
            $sheet->setCellValue('L'.$r, (string) ($row->GhiChu ?? ''));
            $sheet->setCellValue('M'.$r, $row->NgayCapNhat?->format('d/m/Y H:i') ?? '');
            $r++;
        }

        $cuoiDuLieu = max($r - 1, $dongTieuDe);
        $sheet->getStyle('A'.$dongTieuDe.':'.$cotCuoi.$cuoiDuLieu)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCCCCCC'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        if ($cuoiDuLieu > $dongTieuDe) {
            foreach (['A', 'B', 'C', 'D', 'I', 'M'] as $c) {
                $sheet->getStyle($c.($dongTieuDe + 1).':'.$c.$cuoiDuLieu)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            for ($i = $dongTieuDe + 1; $i <= $cuoiDuLieu; $i++) {
                if ($i % 2 === 0) {
                    $sheet->getStyle('A'.$i.':'.$cotCuoi.$i)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFF5F8FC');
                }
            }
        }
        $sheet->freezePane('A'.($dongTieuDe + 1));
        $sheet->setAutoFilter('A'.$dongTieuDe.':'.$cotCuoi.$cuoiDuLieu);
    }

    /**
     * @param  Collection<int, ChamSocHocVien>|iterable<int, ChamSocHocVien>  $rows
     */
    private function taiExcelDanhSach($rows, string $tieuDe, string $moTaLoc, string $tenFile): BinaryFileResponse
    {
        $tmp = storage_path('app/tmp/cham-soc-hv-'.uniqid('', true).'.xlsx');
        @mkdir(dirname($tmp), 0755, true);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Cham soc HV');

        $dongPhu = 'Bộ lọc: '.$moTaLoc.' · '.number_format(collect($rows)->count()).' học viên';
        $this->dienSheetDanhSach($sheet, $tieuDe, $dongPhu, $rows);

        $writer = new Xlsx($spreadsheet);
        $writer->save($tmp);
        $spreadsheet->disconnectWorksheets();

        return response()->download($tmp, $tenFile.'-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * @param  array<string, string|null>  $cu
     * @param  array<string, string|null>  $doi
     */
    private function ghiLog(int $hvId, array $cu, array $doi, ?int $nguoiId, ?string $tenNguoi, Carbon $now): void
    {
        if (! ChamSocHocVienBoTro::bangLogSanSang() || $doi === []) {
            return;
        }

        $rows = [];
        foreach ($doi as $truong => $moi) {
            $rows[] = [
                'ChamSocHocVienId' => $hvId,
                'Truong' => $truong,
                'GiaTriCu' => $this->rutGonLog($cu[$truong] ?? null),
                'GiaTriMoi' => $this->rutGonLog($moi),
                'NguoiCapNhatId' => $nguoiId,
                'TenNguoiCapNhat' => $tenNguoi,
                'NgayCapNhat' => $now,
            ];
        }
        ChamSocHocVienLog::query()->insert($rows);
    }

    private function rutGonLog(?string $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }

        return mb_substr($v, 0, 1000, 'UTF-8');
    }

    private function xoaFileTam(): void
    {
        $path = session(ChamSocHocVienNhapExcel::SESSION_FILE);
        if (is_string($path) && is_file($path)) {
            @unlink($path);
        }
        session()->forget([
            ChamSocHocVienNhapExcel::SESSION_FILE,
            ChamSocHocVienNhapExcel::SESSION_SHEETS,
            ChamSocHocVienNhapExcel::SESSION_IMPORTED_SHEETS,
        ]);
    }
}