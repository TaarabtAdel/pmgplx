<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CongVanController extends Controller
{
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
        $den = $request->routeIs('vanthu.den.*');
        $loai = $den ? 'den' : 'di';
        $prefix = "vanthu.$loai.";
        $title = $den ? 'Công văn đến' : 'Công văn đi';
        $statuses = $den ? ['Mới nhận', 'Đang xử lý', 'Đã hoàn thành'] : ['Chờ chuyển', 'Đã chuyển', 'Đã ký nhận'];
        $fields = ($den ? [
            'SoKyHieu' => ['Số, ký hiệu văn bản', 'text', 'required|string|max:100'],
        ] : [
            'So' => ['Số', 'text', 'required|string|max:100|not_regex:~/~'],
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
            'NoiDung' => ['Tên loại và trích yếu nội dung văn bản', 'textarea', 'required|string|max:10000'],
            'NguoiKy' => ['Người ký', 'text', 'nullable|string|max:255'],
            'NoiNhan' => ['Nơi nhận văn bản', 'textarea', 'required|string|max:5000'],
            'DonViLuu' => ['Đơn vị nhận bản lưu', 'text', 'nullable|string|max:255'],
            'SoBan' => ['Số lượng bản', 'number', 'nullable|integer|min:1|max:999999'],
            'NgayChuyen' => ['Ngày chuyển', 'date', 'nullable|date_format:Y-m-d'],
            'KyNhan' => ['Ký nhận', 'text', 'nullable|string|max:255'],
        ]) + [
            'TrangThai' => ['Trạng thái', 'select', 'required|in:'.implode(',', $statuses)],
            'GhiChu' => ['Ghi chú', 'textarea', 'nullable|string|max:5000'],
        ];

        return compact('loai', 'prefix', 'title', 'statuses', 'fields');
    }

    private function records(string $loai)
    {
        return DB::connection('sqlsrv_manhlinh')->table('CongVan')
            ->where('Loai', $loai)->whereNull('NgayXoa');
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
        $query = $this->records($meta['loai']);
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
        $rows = $query->orderByDesc($date)->orderByDesc('Id')->paginate(20)->withQueryString();

        $files = $this->attachments()->whereIn('CongVanId', $rows->pluck('Id'))
            ->orderBy('Id')->get()->groupBy('CongVanId');

        return view('VanThu.index', $meta + compact('rows', 'date', 'files'));
    }

    public function form(Request $request, ?int $id = null)
    {
        $meta = $this->register($request);
        $item = $id !== null ? $this->records($meta['loai'])->where('Id', $id)->first() ?? abort(404) : null;

        if ($item && $meta['loai'] === 'di') {
            [$item->So, $item->KyHieu] = array_pad(explode('/', $item->SoKyHieu, 2), 2, null);
        }

        $groups = self::GROUPS;
        $files = $item ? $this->attachments()->where('CongVanId', $id)->orderBy('Id')->get()->groupBy('Nhom') : collect();

        return view('VanThu.form', $meta + compact('item', 'groups', 'files'));
    }

    public function save(Request $request, ?int $id = null)
    {
        $meta = $this->register($request);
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
            'So.not_regex' => 'Nhập phần sau dấu / vào ô Ký hiệu văn bản.',
            'required' => 'Vui lòng nhập :attribute.',
            'mimes' => ':attribute chỉ nhận các định dạng :values.',
            'max.file' => ':attribute vượt quá 10 MB.',
            'max.array' => 'Mỗi nhóm chỉ được tải lên tối đa 10 tệp mỗi lần.',
            'uploaded' => 'Không tải được :attribute. Vui lòng kiểm tra giới hạn tải lên của máy chủ.',
        ], $labels);
        $data = array_intersect_key($validated, $meta['fields']);
        if ($meta['loai'] === 'di') {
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
                if ($id !== null) {
                    abort_unless($query->where('Id', $id)->update([
                        'NguoiSuaId' => auth()->id(), 'NgayCapNhat' => now(),
                    ] + $data), 404);
                    if (!empty($validated['remove'])) {
                        $this->attachments()->where('CongVanId', $id)->whereIn('Id', $validated['remove'])
                            ->update(['NgayXoa' => now(), 'NguoiXoaId' => auth()->id()]);
                    }
                } else {
                    $id = $query->insertGetId($data + [
                        'Loai' => $loai, 'NguoiTaoId' => auth()->id(), 'NgayTao' => now(),
                    ], 'Id');
                }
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
        abort_unless($this->records($meta['loai'])->where('Id', $id)
            ->update(['NgayXoa' => now(), 'NguoiSuaId' => auth()->id()]), 404);

        return redirect()->route($meta['prefix'].'index')->with('vanthu', 'Đã xóa công văn khỏi sổ.');
    }
}
