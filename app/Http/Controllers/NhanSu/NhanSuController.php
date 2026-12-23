<?php

namespace App\Http\Controllers\NhanSu;

use App\Http\Controllers\Controller;
use App\Models\NhanSu\NhanSu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToDeleteFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NhanSuController extends Controller
{
    public function index(Request $request): View
    {
        $filters = self::boLoc($request);
        $query = NhanSu::query();
        self::apLoc($query, $filters);

        $items = $query
            ->orderBy('HoTen')
            ->orderBy('Id')
            ->paginate(50)
            ->withQueryString();

        return view('NhanSu.quan-ly-nhan-vien', [
            'items' => $items,
            'filters' => $filters,
            'loaiOptions' => NhanSu::LOAI_NHAN_VIEN,
            'trashCount' => NhanSu::onlyTrashed()->count(),
        ]);
    }

    public function trash(Request $request): View
    {
        $filters = self::boLoc($request);
        $query = NhanSu::onlyTrashed();
        self::apLoc($query, $filters);

        $items = $query
            ->orderByDesc('NgayXoa')
            ->orderBy('Id')
            ->paginate(50)
            ->withQueryString();

        return view('NhanSu.thung-rac', [
            'items' => $items,
            'filters' => $filters,
            'loaiOptions' => NhanSu::LOAI_NHAN_VIEN,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateInput($request);

        NhanSu::query()->create([
            ...$data,
            'NguoiTaoId' => auth()->id(),
            'NgayTao' => now(),
            'NgayCapNhat' => now(),
        ]);

        return redirect()
            ->route('nhansu.quan-ly-nhan-vien.index')
            ->with('success', 'Đã thêm nhân viên '.$data['HoTen'].'.');
    }

    public function edit(Request $request, int $id): View
    {
        $item = NhanSu::query()->findOrFail($id);

        $hoSo = $request->query('tab') === 'ho-so';
        $data = [
            'item' => $item,
            'filters' => self::boLoc($request),
            'hoSo' => $hoSo,
        ];

        if ($hoSo) {
            $data['loaiHoSo'] = NhanSu::LOAI_HO_SO;
            $data['documents'] = $item->getConnection()->table('NhanSuHoSo')
                ->where('NhanSuId', $id)->orderByDesc('Id')->get();
        } else {
            $data['loaiOptions'] = NhanSu::LOAI_NHAN_VIEN;
        }

        return view('NhanSu.sua-nhan-vien', $data);
    }

    public function storeDocument(Request $request, int $id): RedirectResponse
    {
        $item = NhanSu::query()->findOrFail($id);
        $data = $request->validate([
            'loai_ho_so' => ['required', 'string', Rule::in(NhanSu::LOAI_HO_SO)],
            'ghi_chu' => ['nullable', 'string', 'max:200'],
            'tep' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'loai_ho_so.required' => 'Chọn loại hồ sơ.',
            'loai_ho_so.in' => 'Loại hồ sơ không hợp lệ.',
            'ghi_chu.max' => 'Tên hồ sơ không được vượt quá 200 ký tự.',
            'tep.required' => 'Chọn tệp hồ sơ.',
            'tep.mimes' => 'Chỉ nhận tệp PDF, JPG hoặc PNG.',
            'tep.max' => 'Tệp vượt quá 10 MB.',
        ]);

        $file = $data['tep'];
        $path = $file->store("nhan-su/$id", 'local');
        if (! $path) {
            return back()->withErrors(['tep' => 'Không lưu được tệp.'])->withInput();
        }

        try {
            $item->getConnection()->table('NhanSuHoSo')->insert([
                'NhanSuId' => $id,
                'LoaiHoSo' => $data['loai_ho_so'],
                'TenHoSo' => $data['ghi_chu'] ?? null,
                'TenTep' => mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 120)
                    .'.'.$file->extension(),
                'DuongDan' => $path,
                'NgayTao' => now(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('nhansu.quan-ly-nhan-vien.edit', [
            'id' => $id, 'tab' => 'ho-so', ...self::boLoc($request),
        ])->with('success', 'Đã thêm hồ sơ.');
    }

    public function downloadDocument(int $id, int $document): StreamedResponse
    {
        $item = NhanSu::query()->findOrFail($id);
        $row = $item->getConnection()->table('NhanSuHoSo')
            ->where('NhanSuId', $id)->where('Id', $document)->first();
        $disk = Storage::disk('local');
        abort_unless($row && $disk->exists($row->DuongDan), 404);

        return $disk->download($row->DuongDan, $row->TenTep, ['Cache-Control' => 'private, no-store']);
    }

    public function destroyDocument(Request $request, int $id, int $document): RedirectResponse
    {
        $db = NhanSu::query()->findOrFail($id)->getConnection();
        $redirect = redirect()->route('nhansu.quan-ly-nhan-vien.edit', [
            'id' => $id, 'tab' => 'ho-so', ...self::boLoc($request),
        ]);

        try {
            $db->transaction(function () use ($db, $id, $document) {
                $query = $db->table('NhanSuHoSo')->where('NhanSuId', $id)->where('Id', $document);
                $row = $query->lockForUpdate()->first();
                abort_unless($row, 404);

                $query->delete();
                if (! Storage::disk('local')->delete($row->DuongDan)) {
                    throw UnableToDeleteFile::atLocation($row->DuongDan);
                }
            });
        } catch (UnableToDeleteFile $e) {
            report($e);

            return $redirect->with('error', 'Không xóa được tệp. Vui lòng thử lại.');
        }

        return $redirect->with('success', 'Đã xóa hồ sơ.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = NhanSu::query()->findOrFail($id);
        $data = $this->validateInput($request, $item->Id);

        $item->fill($data);
        $item->NguoiSuaId = auth()->id();
        $item->NgayCapNhat = now();
        $item->save();

        return redirect()
            ->route('nhansu.quan-ly-nhan-vien.index', array_filter([
                'tu_khoa' => trim((string) $request->input('tu_khoa_loc', '')),
                'loai' => trim((string) $request->input('loai_loc', '')),
                'thoi_han' => trim((string) $request->input('thoi_han_loc', '')),
            ], static fn (string $v): bool => $v !== ''))
            ->with('success', 'Đã cập nhật nhân viên '.$data['HoTen'].'.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $item = NhanSu::query()->findOrFail($id);
        $ten = $item->HoTen;
        $item->delete();

        return redirect()
            ->route('nhansu.quan-ly-nhan-vien.index')
            ->with('success', 'Đã chuyển «'.$ten.'» vào thùng rác.');
    }

    public function restore(int $id): RedirectResponse
    {
        $item = NhanSu::onlyTrashed()->findOrFail($id);
        $ten = $item->HoTen;
        $item->restore();
        $item->NgayCapNhat = now();
        $item->NguoiSuaId = auth()->id();
        $item->save();

        return redirect()
            ->route('nhansu.quan-ly-nhan-vien.trash')
            ->with('success', 'Đã khôi phục «'.$ten.'».');
    }

    public function forceDestroy(int $id): RedirectResponse
    {
        $item = NhanSu::onlyTrashed()->findOrFail($id);
        $ten = $item->HoTen;
        $item->forceDelete();
        Storage::disk('local')->deleteDirectory("nhan-su/$id");

        return redirect()
            ->route('nhansu.quan-ly-nhan-vien.trash')
            ->with('success', 'Đã xoá vĩnh viễn «'.$ten.'».');
    }

    /**
     * @return array{
     *   HoTen: string, NgaySinh: ?string, CCCD: ?string, DiaChi: ?string,
     *   NgayHdThuViec: ?string, SoHdThuViec: ?string,
     *   NgayHdChinhThuc: ?string, SoHdChinhThuc: ?string,
     *   CoThoiHan: bool, LoaiNhanVien: string
     * }
     */
    private function validateInput(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'ho_ten' => trim((string) $request->input('ho_ten')),
            'cccd' => preg_replace('/\D+/', '', (string) $request->input('cccd')) ?: null,
            'dia_chi' => trim((string) $request->input('dia_chi')) ?: null,
            'so_hd_thu_viec' => trim((string) $request->input('so_hd_thu_viec')) ?: null,
            'so_hd_chinh_thuc' => trim((string) $request->input('so_hd_chinh_thuc')) ?: null,
        ]);

        $validated = $request->validate([
            'ho_ten' => ['required', 'string', 'max:200'],
            'ngay_sinh' => ['nullable', 'date'],
            'cccd' => [
                'nullable', 'string', 'max:20',
                Rule::unique('sqlsrv_manhlinh.NhanSu', 'CCCD')
                    ->whereNull('NgayXoa')
                    ->ignore($ignoreId, 'Id'),
            ],
            'dia_chi' => ['nullable', 'string', 'max:500'],
            'ngay_hd_thu_viec' => ['nullable', 'date'],
            'so_hd_thu_viec' => ['nullable', 'string', 'max:100'],
            'ngay_hd_chinh_thuc' => ['nullable', 'date'],
            'so_hd_chinh_thuc' => ['nullable', 'string', 'max:100'],
            'co_thoi_han' => ['nullable', 'boolean'],
            'loai_nhan_vien' => ['required', Rule::in(array_keys(NhanSu::LOAI_NHAN_VIEN))],
        ], [
            'ho_ten.required' => 'Nhập họ tên.',
            'cccd.unique' => 'CCCD đã tồn tại trên danh sách nhân sự.',
            'loai_nhan_vien.required' => 'Chọn loại nhân viên.',
        ]);

        return [
            'HoTen' => $validated['ho_ten'],
            'NgaySinh' => $validated['ngay_sinh'] ?? null,
            'CCCD' => $validated['cccd'] ?? null,
            'DiaChi' => $validated['dia_chi'] ?? null,
            'NgayHdThuViec' => $validated['ngay_hd_thu_viec'] ?? null,
            'SoHdThuViec' => $validated['so_hd_thu_viec'] ?? null,
            'NgayHdChinhThuc' => $validated['ngay_hd_chinh_thuc'] ?? null,
            'SoHdChinhThuc' => $validated['so_hd_chinh_thuc'] ?? null,
            'CoThoiHan' => (bool) ($validated['co_thoi_han'] ?? false),
            'LoaiNhanVien' => $validated['loai_nhan_vien'],
        ];
    }

    /** @return array{tu_khoa: string, loai: string, thoi_han: string} */
    private static function boLoc(Request $request): array
    {
        $loai = (string) $request->input('loai', '');
        $thoiHan = (string) $request->input('thoi_han', '');

        return [
            'tu_khoa' => trim((string) $request->input('tu_khoa', '')),
            'loai' => isset(NhanSu::LOAI_NHAN_VIEN[$loai]) ? $loai : '',
            'thoi_han' => in_array($thoiHan, ['0', '1'], true) ? $thoiHan : '',
        ];
    }

    /** @param  \Illuminate\Database\Eloquent\Builder<NhanSu>  $query */
    private static function apLoc($query, array $filters): void
    {
        if ($filters['tu_khoa'] !== '') {
            // Latin1_General_CI_AI: không phân biệt dấu (thanh ≈ thành).
            $like = '%'.$filters['tu_khoa'].'%';
            $query->where(function ($w) use ($like): void {
                $w->whereRaw('HoTen COLLATE Latin1_General_CI_AI LIKE ?', [$like])
                    ->orWhereRaw('CCCD COLLATE Latin1_General_CI_AI LIKE ?', [$like])
                    ->orWhereRaw('DiaChi COLLATE Latin1_General_CI_AI LIKE ?', [$like])
                    ->orWhereRaw('SoHdThuViec COLLATE Latin1_General_CI_AI LIKE ?', [$like])
                    ->orWhereRaw('SoHdChinhThuc COLLATE Latin1_General_CI_AI LIKE ?', [$like]);
            });
        }
        if ($filters['loai'] !== '') {
            $query->where('LoaiNhanVien', $filters['loai']);
        }
        if ($filters['thoi_han'] === '1') {
            $query->where('CoThoiHan', true);
        } elseif ($filters['thoi_han'] === '0') {
            $query->where('CoThoiHan', false);
        }
    }
}
