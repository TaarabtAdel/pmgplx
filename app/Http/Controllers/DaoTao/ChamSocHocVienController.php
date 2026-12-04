<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Models\DaoTao\ChamSocHocVien;
use App\Models\DaoTao\ChamSocHocVienLog;
use App\Models\HeThong\NguoiDung;
use App\Support\DaoTao\ChamSocHocVienNhapExcel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChamSocHocVienController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($this->bangSanSang(), 503, 'Chưa có bảng ChamSocHocVien. Chạy migrate manhlinh.');

        $filters = $this->docBoLoc($request);
        $items = $this->queryTheoBoLoc($filters)
            ->orderByDesc('Ngay')
            ->orderBy('HoTen')
            ->paginate(50)
            ->withQueryString();

        $khoaOptions = ChamSocHocVien::query()
            ->whereNotNull('Khoa')
            ->where('Khoa', '!=', '')
            ->distinct()
            ->orderBy('Khoa')
            ->pluck('Khoa');
        $hangOptions = ChamSocHocVien::query()
            ->whereNotNull('Hang')
            ->where('Hang', '!=', '')
            ->distinct()
            ->orderBy('Hang')
            ->pluck('Hang');

        $sheets = session(ChamSocHocVienNhapExcel::SESSION_SHEETS);
        if (! is_array($sheets)) {
            $sheets = null;
        }

        return view('DaoTao.bao-cao.cham-soc-hoc-vien', [
            'items' => $items,
            'filters' => $filters,
            'khoaOptions' => $khoaOptions,
            'hangOptions' => $hangOptions,
            'sheets' => $sheets,
            'hasPendingFile' => is_string(session(ChamSocHocVienNhapExcel::SESSION_FILE))
                && is_file((string) session(ChamSocHocVienNhapExcel::SESSION_FILE)),
            'ttMoiOptions' => ChamSocHocVien::TRANG_THAI_MOI,
            'ttHoSoOptions' => ChamSocHocVien::TRANG_THAI_HO_SO,
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        abort_unless($this->bangSanSang(), 503);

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
        ]);

        return redirect()
            ->route('daotao.pdt.bc.cham-soc-hoc-vien', ['#nhap-file'])
            ->with('success', 'Đã tải file — chọn sheet bên dưới rồi nhập.');
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless($this->bangSanSang(), 503);

        $path = session(ChamSocHocVienNhapExcel::SESSION_FILE);
        if (! is_string($path) || ! is_file($path)) {
            return back()->with('error', 'Chưa có file tạm — tải Excel lên trước.');
        }

        $data = $request->validate([
            'sheets' => ['required', 'array', 'min:1'],
            'sheets.*' => ['integer', 'min:0'],
        ], [
            'sheets.required' => 'Chọn ít nhất một sheet để nhập.',
        ]);

        try {
            $ketQua = ChamSocHocVienNhapExcel::nhapSheets(
                $path,
                $data['sheets'],
                auth()->id() ? (int) auth()->id() : null
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Nhập thất bại: '.$e->getMessage());
        }

        $this->xoaFileTam();

        $msg = 'Nhập xong: thêm '.$ketQua['them'].', cập nhật '.$ketQua['cap_nhat']
            .', bỏ qua '.$ketQua['bo_qua'].' dòng (thiếu CCCD)'
            .', đánh dấu «Đã rút» '.($ketQua['da_rut'] ?? 0)
            .', reset TT mời (đổi khoá) '.($ketQua['reset_moi'] ?? 0).'.';
        if ($ketQua['loi'] !== []) {
            $msg .= ' Cảnh báo: '.implode(' ', $ketQua['loi']);
        }

        return redirect()
            ->route('daotao.pdt.bc.cham-soc-hoc-vien')
            ->with('success', $msg);
    }

    public function cancelUpload(): RedirectResponse
    {
        $this->xoaFileTam();

        return redirect()
            ->route('daotao.pdt.bc.cham-soc-hoc-vien')
            ->with('success', 'Đã hủy file nhập.');
    }

    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($this->bangSanSang(), 503);

        $row = ChamSocHocVien::query()->findOrFail($id);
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
            if ($ttHs !== '' && ! in_array($ttHs, ChamSocHocVien::TRANG_THAI_HO_SO, true)) {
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
        $tenNguoi = $this->tenNguoiDangNhap($nguoiId);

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

    public function logs(int $id): JsonResponse
    {
        abort_unless($this->bangSanSang(), 503);
        abort_unless($this->bangLogSanSang(), 503, 'Chưa có bảng ChamSocHocVienLog.');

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

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        abort_unless($this->bangSanSang(), 503);

        $filters = $this->docBoLoc($request);
        // Xuất toàn bộ kết quả lọc — không phân trang.
        $rows = $this->queryTheoBoLoc($filters)
            ->orderBy('Khoa')
            ->orderBy('HoTen')
            ->get();

        $tmp = storage_path('app/tmp/cham-soc-hv-'.uniqid('', true).'.xlsx');
        @mkdir(dirname($tmp), 0755, true);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Cham soc HV');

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
        $cotCuoi = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($soCot);

        $sheet->setCellValue('A1', 'Danh sách chăm sóc học viên');
        $sheet->setCellValue('A2', 'Bộ lọc: '.$this->moTaBoLoc($filters));
        $sheet->setCellValue(
            'A3',
            'Xuất lúc: '.now()->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s')
            .' · '.number_format($rows->count()).' học viên (toàn bộ kết quả lọc)'
        );
        foreach ([1, 2, 3] as $dong) {
            $sheet->mergeCells('A'.$dong.':'.$cotCuoi.$dong);
        }
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $dongTieuDe = 5;
        foreach ($cot as $i => [$nhan, $rong]) {
            $chu = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($chu.$dongTieuDe, $nhan);
            $sheet->getColumnDimension($chu)->setWidth($rong);
        }
        $sheet->getStyle('A'.$dongTieuDe.':'.$cotCuoi.$dongTieuDe)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1565C0'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getRowDimension($dongTieuDe)->setRowHeight(22);

        $r = $dongTieuDe + 1;
        foreach ($rows->values() as $i => $row) {
            $sheet->setCellValue('A'.$r, $i + 1);
            $sheet->setCellValue('B'.$r, $row->Ngay?->format('d/m/Y') ?? '');
            $sheet->setCellValue('C'.$r, (string) ($row->Hang ?? ''));
            $sheet->setCellValue('D'.$r, (string) ($row->Khoa ?? ''));
            $sheet->setCellValue('E'.$r, (string) ($row->HoTen ?? ''));
            $sheet->setCellValueExplicit('F'.$r, (string) $row->CCCD, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G'.$r, (string) ($row->SDT ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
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
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCCCCCC'],
                ],
            ],
            'alignment' => [
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        if ($cuoiDuLieu > $dongTieuDe) {
            foreach (['A', 'B', 'C', 'D', 'I', 'M'] as $c) {
                $sheet->getStyle($c.($dongTieuDe + 1).':'.$c.$cuoiDuLieu)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            }
            for ($i = $dongTieuDe + 1; $i <= $cuoiDuLieu; $i++) {
                if ($i % 2 === 0) {
                    $sheet->getStyle('A'.$i.':'.$cotCuoi.$i)->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFF5F8FC');
                }
            }
        }
        $sheet->freezePane('A'.($dongTieuDe + 1));
        $sheet->setAutoFilter('A'.$dongTieuDe.':'.$cotCuoi.$cuoiDuLieu);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($tmp);
        $spreadsheet->disconnectWorksheets();

        return response()->download($tmp, 'cham-soc-hoc-vien-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * @return array{q: string, khoa: string, hang: string, tt_moi: string, tt_hs: string}
     */
    private function docBoLoc(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'khoa' => trim((string) $request->query('khoa', '')),
            'hang' => trim((string) $request->query('hang', '')),
            'tt_moi' => trim((string) $request->query('tt_moi', '')),
            'tt_hs' => trim((string) $request->query('tt_hs', '')),
        ];
    }

    /**
     * @param  array{q: string, khoa: string, hang: string, tt_moi: string, tt_hs: string}  $filters
     */
    private function queryTheoBoLoc(array $filters): Builder
    {
        $query = ChamSocHocVien::query();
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
        if ($filters['tt_moi'] !== '') {
            if ($filters['tt_moi'] === '__empty__') {
                $query->where(function ($w): void {
                    $w->whereNull('TrangThaiMoiHV')->orWhere('TrangThaiMoiHV', '');
                });
            } else {
                $query->where('TrangThaiMoiHV', $filters['tt_moi']);
            }
        }
        if ($filters['tt_hs'] !== '') {
            if ($filters['tt_hs'] === '__empty__') {
                $query->where(function ($w): void {
                    $w->whereNull('TrangThaiHoSo')->orWhere('TrangThaiHoSo', '');
                });
            } else {
                $query->where('TrangThaiHoSo', $filters['tt_hs']);
            }
        }

        return $query;
    }

    /**
     * @param  array{q: string, khoa: string, hang: string, tt_moi: string, tt_hs: string}  $filters
     */
    private function moTaBoLoc(array $filters): string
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
        if ($filters['tt_moi'] !== '') {
            $parts[] = 'TT mời: '.($filters['tt_moi'] === '__empty__' ? 'trống' : $filters['tt_moi']);
        }
        if ($filters['tt_hs'] !== '') {
            $parts[] = 'TT hồ sơ: '.($filters['tt_hs'] === '__empty__' ? 'trống' : $filters['tt_hs']);
        }

        return $parts === [] ? 'tất cả' : implode(' · ', $parts);
    }

    /**
     * @param  array<string, string|null>  $cu
     * @param  array<string, string|null>  $doi
     */
    private function ghiLog(int $hvId, array $cu, array $doi, ?int $nguoiId, ?string $tenNguoi, Carbon $now): void
    {
        if (! $this->bangLogSanSang() || $doi === []) {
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

    private function tenNguoiDangNhap(?int $nguoiId): ?string
    {
        if ($nguoiId === null) {
            return null;
        }
        $user = auth()->user();
        if ($user instanceof NguoiDung && (int) $user->getKey() === $nguoiId) {
            $ten = trim((string) ($user->Ten ?? ''));

            return $ten !== '' ? $ten : ('#'.$nguoiId);
        }
        $ten = trim((string) (NguoiDung::query()->whereKey($nguoiId)->value('Ten') ?? ''));

        return $ten !== '' ? $ten : ('#'.$nguoiId);
    }

    private function bangSanSang(): bool
    {
        try {
            return Schema::connection('sqlsrv_manhlinh')->hasTable('ChamSocHocVien');
        } catch (\Throwable) {
            return false;
        }
    }

    private function bangLogSanSang(): bool
    {
        try {
            return Schema::connection('sqlsrv_manhlinh')->hasTable('ChamSocHocVienLog');
        } catch (\Throwable) {
            return false;
        }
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
        ]);
    }
}
