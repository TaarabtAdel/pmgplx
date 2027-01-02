<?php

namespace App\Http\Controllers;

use App\Support\HeThong\CayChucNang;
use App\Support\HeThong\PhanQuyenNguoiDung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CongVanController extends Controller
{
    private const SIGNED = 'Đã ký nhận';

    private const GROUPS = [
        'scan' => ['Bản scan', 'pdf,jpg,jpeg,png'],
        'tailieu' => ['Tài liệu liên quan', 'pdf,jpg,jpeg,png,doc,docx,xls,xlsx'],
    ];

    private function attachments()
    {
        return DB::connection('sqlsrv_manhlinh')->table('CongVanTep')->whereNull('NgayXoa');
    }

    private function register(Request $request): array
    {
        $loai = match (true) {
            $request->routeIs('vanthu.den.*') => 'den',
            $request->routeIs('vanthu.di.*') => 'di',
            $request->routeIs('vanthu.luu.*') => 'luu',
            default => abort(404),
        };
        $den = $loai === 'den';
        $prefix = "vanthu.$loai.";
        $title = ['den' => 'Công văn đến', 'di' => 'Công văn đi', 'luu' => 'Sổ lập lưu'][$loai];
        $statuses = $den ? ['Mới nhận', 'Đang xử lý', 'Đã hoàn thành'] : ['Chờ chuyển', 'Đã chuyển', self::SIGNED];
        $numberRule = ($loai === 'luu' || $request->route('id') === null) ? 'regex:/^[0-9]+$/D' : 'not_regex:~/~';
        $fields = ($den ? [
            'SoKyHieu' => ['Số, ký hiệu văn bản', 'text', 'required|string|max:100'],
        ] : [
            'So' => ['Số', 'text', "required|string|max:100|$numberRule"],
            'KyHieu' => ['Ký hiệu văn bản', 'text', 'nullable|string|max:100'],
        ]) + [
            'NgayBanHanh' => ['Ngày ban hành', 'date', 'required|date_format:Y-m-d'],
        ] + ($den ? [
            'CoQuan' => ['Cơ quan ban hành', 'text', 'required|string|max:255'],
            'NoiDung' => ['Nội dung công văn', 'textarea', 'required|string|max:10000'],
            'NgayNhan' => ['Ngày nhận', 'date', 'required|date_format:Y-m-d'],
            'NguoiNhan' => ['Người nhận', 'text', 'nullable|string|max:255'],
            'NguoiXuLy' => ['Người triển khai thực hiện', 'text', 'nullable|string|max:255'],
            'HanXuLy' => ['Hạn xử lý', 'date', 'nullable|date_format:Y-m-d'],
        ] : [
            'NguoiLap' => ['Người lập', 'text', 'nullable|string|max:255'],
            'NoiDung' => ['Tên loại và trích yếu nội dung văn bản', 'textarea', 'nullable|string|max:10000'],
            'NguoiKy' => ['Người ký', 'text', 'nullable|string|max:255'],
            'NoiNhan' => ['Nơi nhận văn bản', 'textarea', 'nullable|string|max:5000'],
            'DonViLuu' => ['Đơn vị nhận bản lưu', 'text', 'nullable|string|max:255'],
            'SoBan' => ['Số lượng bản', 'number', 'nullable|integer|min:1|max:999999'],
            'NgayChuyen' => ['Ngày chuyển', 'date', 'nullable|date_format:Y-m-d'],
            'KyNhan' => ['Ký nhận', 'text', 'nullable|string|max:255'],
        ]) + [
            'TrangThai' => ['Trạng thái', 'select', 'required|in:'.implode(',', $statuses)],
            'GhiChu' => ['Ghi chú', 'textarea', 'nullable|string|max:5000'],
        ];

        if ($loai === 'luu') {
            $fields['DonViLuu'][0] = 'Đơn vị, người nhận bản lưu';
        }

        return compact('loai', 'prefix', 'title', 'statuses', 'fields');
    }

    private function records(string $loai, bool $trash = false)
    {
        return DB::connection('sqlsrv_manhlinh')->table('CongVan')
            ->where('Loai', $loai)->whereNull('NgayXoa', 'and', $trash);
    }

    public function index(Request $request)
    {
        $meta = $this->register($request);
        $filter = $request->validate([
            'q' => 'nullable|string|max:150',
            'status' => ['nullable', Rule::in($meta['statuses'])],
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);
        $date = $meta['loai'] === 'den' ? 'NgayNhan' : 'NgayBanHanh';
        $canDelete = $meta['loai'] !== 'di' || PhanQuyenNguoiDung::coQuyen(CayChucNang::XOA_CONG_VAN);
        $trash = $request->routeIs($meta['prefix'].'trash');
        $query = $this->records($meta['loai'], $trash);
        if (isset($filter['q'])) {
            $term = '%'.strtr($filter['q'], ['[' => '[[]', '%' => '[%]', '_' => '[_]']).'%';
            $query->where(function ($query) use ($meta, $term) {
                $query->where('SoKyHieu', 'like', $term);
                foreach ($meta['fields'] as $key => [, $type]) {
                    if (in_array($key, ['So', 'KyHieu', 'SoKyHieu'], true)) {
                        continue;
                    }
                    if (in_array($type, ['text', 'textarea'])) {
                        $query->orWhere($key, 'like', $term);
                    }
                }
            });
        }
        if (isset($filter['status'])) {
            $query->where('TrangThai', $filter['status']);
        }
        if (isset($filter['from'])) {
            $query->where($date, '>=', $filter['from']);
        }
        if (isset($filter['to'])) {
            $query->where($date, '<=', $filter['to']);
        }
        $rows = $query->orderByDesc($trash ? 'NgayXoa' : $date)->orderByDesc('Id')->paginate(20)->withQueryString();

        $files = $this->attachments()->whereIn('CongVanId', $rows->pluck('Id'))
            ->orderBy('Id')->get()->groupBy('CongVanId');

        return view('VanThu.index', $meta + compact('rows', 'date', 'files', 'trash', 'canDelete'));
    }

    private function numberKey(string $symbol): ?string
    {
        $number = trim(explode('/', $symbol, 2)[0]);

        return ctype_digit($number) ? (ltrim($number, '0') ?: '0') : null;
    }

    private function nextNumber(string $loai): string
    {
        $used = [];
        $last = null;
        foreach ($this->records($loai)->orderByDesc('Id')->pluck('SoKyHieu') as $symbol) {
            $key = $this->numberKey($symbol);
            if ($key !== null) {
                $last ??= trim(explode('/', $symbol, 2)[0]);
                $used[$key] = true;
            }
        }
        $next = $last ?? '000';
        do {
            $next = bcadd($next, '1', 0);
        } while (isset($used[$next]));

        return str_pad($next, strlen($last ?? '000'), '0', STR_PAD_LEFT);
    }

    private function checkNumber(string $loai, string $symbol, ?int $id = null): void
    {
        $key = $this->numberKey($symbol);
        if ($key === null) {
            return;
        }
        // SQL Server uses UPDLOCK and HOLDLOCK until the surrounding transaction commits.
        $active = $this->records($loai)->lockForUpdate()->pluck('SoKyHieu', 'Id');
        if ($id !== null && isset($active[$id]) && $this->numberKey($active[$id]) === $key) {
            return; // Allow unrelated edits to legacy duplicates.
        }
        foreach ($active as $existing) {
            if ($this->numberKey($existing) === $key) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'So' => "Số công văn $key đã được sử dụng ($existing). Vui lòng kiểm tra lại sổ.",
                ]);
            }
        }
    }

    private function logAction(int $id, string $action, array $details = []): void
    {
        DB::connection('sqlsrv_manhlinh')->table('CongVanLog')->insert([
            'CongVanId' => $id, 'NguoiDungId' => auth()->id(), 'ThoiGian' => now(),
            'HanhDong' => $action, 'ChiTiet' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function history(Request $request, int $id)
    {
        $meta = $this->register($request);
        $db = DB::connection('sqlsrv_manhlinh');
        $item = $db->table('CongVan')->where('Loai', $meta['loai'])->where('Id', $id)->first() ?? abort(404);
        $logs = $db->table('CongVanLog as l')->leftJoin('NguoiDung as u', 'u.Id', '=', 'l.NguoiDungId')
            ->where('l.CongVanId', $id)->select('l.*', 'u.Ten')->orderByDesc('l.Id')->paginate(20);

        return view('VanThu.history', $meta + compact('item', 'logs'));
    }

    public function form(Request $request, ?int $id = null)
    {
        $meta = $this->register($request);
        $item = $id !== null ? $this->records($meta['loai'])->where('Id', $id)->first() ?? abort(404) : null;

        if ($item && $meta['loai'] !== 'den') {
            [$item->So, $item->KyHieu] = array_pad(explode('/', $item->SoKyHieu, 2), 2, null);
        }

        if ($meta['loai'] === 'di' && (!$item || !PhanQuyenNguoiDung::coQuyen(CayChucNang::KY_NHAN_CONG_VAN))) {
            $meta['statuses'] = ($item->TrangThai ?? null) === self::SIGNED
                ? [self::SIGNED]
                : array_diff($meta['statuses'], [self::SIGNED]);
        }

        $defaults = [];
        if (!$item && $meta['loai'] !== 'den') {
            $defaults['So'] = $this->nextNumber($meta['loai']);
            $defaults['KyHieu'] = 'QĐ-TTML';
            $defaults['SoBan'] = 1;
            if ($meta['loai'] === 'luu') {
                $defaults['NguoiKy'] = 'PGĐ';
            } else {
                $defaults['NoiNhan'] = '-PĐT; VT;';
            }
        }
        if ($meta['loai'] !== 'den') {
            $fields = $meta['fields'];
            $order = ['So', 'KyHieu', 'SoBan', 'NgayBanHanh', 'NguoiLap', 'NoiDung', 'NguoiKy', 'TrangThai'];
            if ($meta['loai'] === 'di') {
                $fields['NoiNhan'][1] = 'text';
                $order[] = 'NoiNhan';
                $order[] = 'GhiChu';
            }
            $meta['fields'] = [];
            foreach ($order as $key) {
                $meta['fields'][$key] = $fields[$key];
            }
        }
        $groups = self::GROUPS;
        $files = $item ? $this->attachments()->where('CongVanId', $id)->orderBy('Id')->get()->groupBy('Nhom') : collect();

        return view('VanThu.form', $meta + compact('item', 'groups', 'files', 'defaults'));
    }

    public function save(Request $request, ?int $id = null)
    {
        $meta = $this->register($request);
        if ($meta['loai'] === 'di' && $id === null) {
            $meta['fields']['TrangThai'][2] = ['required', Rule::in(array_diff($meta['statuses'], [self::SIGNED]))];
        }
        $rules = $labels = [];
        foreach ($meta['fields'] as $key => [$label, , $rule]) {
            $rules[$key] = $rule;
            $labels[$key] = $label;
        }
        foreach (self::GROUPS as $key => [$label, $extensions]) {
            $rules[$key] = 'sometimes|array|max:10';
            $rules[$key.'.*'] = "required|file|max:10240|mimes:$extensions";
            $labels[$key] = $labels[$key.'.*'] = $label;
        }
        $rules['remove'] = 'sometimes|array';
        $rules['remove.*'] = 'integer|min:1';
        $validated = $request->validate($rules, [
            'So.regex' => 'Ô Số chỉ được nhập chữ số.',
            'So.not_regex' => 'Nhập phần sau dấu / vào ô Ký hiệu văn bản.',
            'required' => 'Vui lòng nhập :attribute.',
            'mimes' => ':attribute chỉ nhận các định dạng :values.',
            'max.file' => ':attribute vượt quá 10 MB.',
            'max.array' => 'Mỗi nhóm chỉ được tải lên tối đa 10 tệp mỗi lần.',
            'uploaded' => 'Không tải được :attribute. Vui lòng kiểm tra giới hạn tải lên của máy chủ.',
        ], $labels);
        $data = array_intersect_key($validated, $meta['fields']);
        if ($meta['loai'] !== 'den') {
            $data['NoiDung'] ??= ''; // CongVan.NoiDung is NOT NULL.
            $symbol = ltrim($data['KyHieu'] ?? '', '/ ');
            $data['SoKyHieu'] = $data['So'].($symbol === '' ? '' : '/'.$symbol);
            if (mb_strlen($data['SoKyHieu']) > 100) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'KyHieu' => 'Số và ký hiệu, kể cả dấu /, không được vượt quá 100 ký tự.',
                ]);
            }
            unset($data['So'], $data['KyHieu']);
        }
        $loai = $meta['loai'];
        $db = DB::connection('sqlsrv_manhlinh');
        $uploads = [];
        try {
            foreach (self::GROUPS as $key => $_) {
                foreach ($validated[$key] ?? [] as $file) {
                    $path = $file->store("van-thu/$loai", 'local');
                    abort_unless($path, 500, 'Không lưu được tệp.');
                    $uploads[] = [
                        'Nhom' => $key,
                        'DuongDan' => $path,
                        'TenTep' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'NguoiTaoId' => auth()->id(),
                        'NgayTao' => now(),
                    ];
                }
            }
            $db->transaction(function () use ($id, $loai, $data, $validated, $uploads) {
                $query = $this->records($loai);
                if ($loai !== 'den') {
                    $this->checkNumber($loai, $data['SoKyHieu'], $id);
                }
                $details = [];
                $action = $id === null ? 'Tạo mới' : 'Cập nhật';
                if ($id !== null) {
                    $before = (clone $query)->where('Id', $id)->lockForUpdate()->first() ?? abort(404);
                    if ($loai === 'di' && $before->TrangThai !== $data['TrangThai']
                        && in_array(self::SIGNED, [$before->TrangThai, $data['TrangThai']], true)) {
                        abort_unless(PhanQuyenNguoiDung::coQuyen(CayChucNang::KY_NHAN_CONG_VAN), 403, 'Bạn không có quyền cập nhật ký nhận.');
                    }
                    abort_unless($query->where('Id', $id)->update([
                        'NguoiSuaId' => auth()->id(), 'NgayCapNhat' => now(),
                    ] + $data), 404);
                    if (!empty($validated['remove'])) {
                        $removed = $this->attachments()->where('CongVanId', $id)->whereIn('Id', $validated['remove']);
                        $details['Gỡ tệp'] = implode(', ', $removed->pluck('TenTep')->all());
                        $removed->update(['NgayXoa' => now(), 'NguoiXoaId' => auth()->id()]);
                    }
                } else {
                    $id = $query->insertGetId($data + [
                        'Loai' => $loai, 'NguoiTaoId' => auth()->id(), 'NgayTao' => now(),
                    ], 'Id');
                }
                foreach ($data as $field => $value) {
                    $old = $before->$field ?? null;
                    if ((string) $old !== (string) $value) {
                        $details[$field] = ($old ?? '—').' → '.($value ?? '—');
                    }
                }
                if ($uploads) {
                    $details['Thêm tệp'] = implode(', ', array_column($uploads, 'TenTep'));
                }
                $this->logAction($id, $action, $details);
                foreach ($uploads as $upload) {
                    $this->attachments()->insert(['CongVanId' => $id] + $upload);
                }
            });
        } catch (\Throwable $error) {
            if ($uploads) {
                Storage::disk('local')->delete(array_column($uploads, 'DuongDan'));
            }
            throw $error;
        }

        return redirect()->route($meta['prefix'].'index')->with('vanthu', 'Đã lưu công văn '.$data['SoKyHieu'].'.');
    }

    public function download(Request $request, int $id, int $tep)
    {
        $records = $this->records($this->register($request)['loai'])->select('Id');
        $file = $this->attachments()->whereIn('CongVanId', $records)
            ->where('CongVanId', $id)->where('Id', $tep)->first() ?? abort(404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->DuongDan), 404);
        $name = pathinfo($file->TenTep, PATHINFO_FILENAME).'.'.pathinfo($file->DuongDan, PATHINFO_EXTENSION);

        return $disk->download($file->DuongDan, $name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Request $request, int $id)
    {
        $meta = $this->register($request);
        if ($meta['loai'] === 'di') {
            abort_unless(PhanQuyenNguoiDung::coQuyen(CayChucNang::XOA_CONG_VAN), 403, 'Bạn không có quyền xoá công văn đi.');
        }
        DB::connection('sqlsrv_manhlinh')->transaction(function () use ($meta, $id) {
            abort_unless($this->records($meta['loai'])->where('Id', $id)
                ->update(['NgayXoa' => now(), 'NguoiSuaId' => auth()->id()]), 404);
            $this->logAction($id, 'Chuyển vào thùng rác');
        });

        return redirect()->route($meta['prefix'].'index')->with('vanthu', 'Đã chuyển công văn vào thùng rác.');
    }

    public function restore(Request $request, int $id)
    {
        $meta = $this->register($request);
        DB::connection('sqlsrv_manhlinh')->transaction(function () use ($meta, $id) {
            $query = $this->records($meta['loai'], true)->where('Id', $id);
            $item = (clone $query)->first() ?? abort(404);
            if ($meta['loai'] !== 'den') {
                $this->checkNumber($meta['loai'], $item->SoKyHieu);
            }
            abort_unless($query->where('SoKyHieu', $item->SoKyHieu)
                ->update(['NgayXoa' => null, 'NguoiSuaId' => auth()->id(), 'NgayCapNhat' => now()]), 404);
            $this->logAction($id, 'Khôi phục');
        });

        return redirect()->route($meta['prefix'].'trash')->with('vanthu', 'Đã khôi phục công văn.');
    }
}
