<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Models\PMGPLX\KhoaHoc;
use App\Models\PMGPLX\NguoiLX;
use App\Support\DaoTao\DatKhoaHocSelectOptions;
use App\Support\DaoTao\DatPhanCongHocVienSaver;
use App\Support\DaoTao\DatPhanCongTheoKhoaPresenter as PhanCong;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BaoCaoDatTruotController extends Controller
{
    public function index(Request $request)
    {
        $course = $request->validate(['ma_khoa_hoc' => 'nullable|string|max:100'])['ma_khoa_hoc'] ?? '';
        $courses = DatKhoaHocSelectOptions::fromPmgplx();
        $groups = collect();
        $results = [];
        if ($course !== '') {
            $students = PhanCong::hocVienQuery($course)->get()->uniqueStrict('MaDK');
            $teachers = [];
            foreach ($students->chunk(800) as $chunk) {
                $teachers += PhanCong::phanCongByRowKey($chunk);
            }
            $groups = $students->map(function ($student) use ($teachers, $course) {
                $id = trim($student->MaDK);
                $teacher = $teachers[DatPhanCongHocVienSaver::rowKeyForPhanCong($course, $id)] ?? null;

                return [
                    'id' => $id,
                    'name' => $student->HoVaTen ?: trim($student->HoDemNLX.' '.$student->TenNLX),
                    'cccd' => $student->SoCMT,
                    'teacherId' => $teacher['ma_giao_vien'] ?? '',
                    'teacher' => $teacher['ten_giao_vien'] ?? 'Chưa phân công',
                ];
            })->sortBy('teacher')->groupBy('teacherId');

            foreach (DB::connection('sqlsrv_manhlinh')->table('KetQuaThiKhoaHoc')->where('MaKhoaHoc', $course)->get() as $row) {
                $results[$row->MaHocVien][$row->Mon] = $row->KetQua;
            }
        }

        $annual = $course === '' ? $this->annual($request) : null;

        return view('DaoTao.bao-cao.ti-le-dat-truot', compact('course', 'courses', 'groups', 'results', 'annual'));
    }

    private function annual(Request $request): array
    {
        $filters = $request->validate([
            'nam' => 'nullable|integer|between:1900,9999',
            'khoa' => 'nullable|array',
            'khoa.*' => 'string|max:100',
        ]);
        $options = KhoaHoc::query()->whereNotNull('MaKH')->where('MaKH', '!=', '')
            ->orderByDesc('NgayKG')->orderByDesc('MaKH')->get(['MaKH', 'TenKH', 'NgayKG'])->toBase()->keyBy('MaKH');
        $years = $options->map(fn ($item) => $item->NgayKG?->year)->filter()->unique()->values();
        $year = (int) ($filters['nam'] ?? ($years->contains(now()->year) ? now()->year : $years->first() ?? now()->year));
        $years = $years->merge([now()->year, $year])->unique()->sortDesc();
        $selected = isset($filters['khoa'])
            ? $options->only($filters['khoa'])
            : $options->filter(fn ($item) => $item->NgayKG?->year === $year);
        $rows = [];
        $teachers = [];
        $empty = ['total' => 0, 'lt' => ['dat' => 0, 'truot' => 0, 'vang' => 0], 'sh' => ['dat' => 0, 'truot' => 0, 'vang' => 0]];
        $total = $empty;

        foreach ($selected->keys()->chunk(300) as $codes) {
            $students = NguoiLX::query()->from('NguoiLX as n')
                ->join('NguoiLX_HoSo as h', 'h.MaDK', '=', 'n.MaDK')
                ->whereIn('h.MaKhoaHoc', $codes)->distinct()->toBase()
                ->get(['h.MaKhoaHoc', 'n.MaDK'])->groupBy('MaKhoaHoc');
            $results = DB::connection('sqlsrv_manhlinh')->table('KetQuaThiKhoaHoc')
                ->whereIn('MaKhoaHoc', $codes)->whereNotNull('KetQua')->get()->groupBy('MaKhoaHoc');

            foreach ($codes as $code) {
                $members = $students->get($code, collect());
                $rows[$code] = $empty;
                $assignments = [];
                foreach ($members->chunk(800) as $chunk) {
                    $assignments += PhanCong::phanCongByRowKey($chunk);
                }
                $marks = $results->get($code, collect())->groupBy('MaHocVien');
                foreach ($members as $member) {
                    $id = trim($member->MaDK);
                    $teacher = $assignments[DatPhanCongHocVienSaver::rowKeyForPhanCong($code, $id)] ?? null;
                    $key = $teacher['ma_giao_vien'] ?? '';
                    $teachers[$key] ??= ['name' => $teacher['ten_giao_vien'] ?? 'Chưa phân công'] + $empty;
                    $teachers[$key]['total']++;
                    $rows[$code]['total']++;
                    $total['total']++;
                    foreach ($marks->get($id, []) as $mark) {
                        $rows[$code][$mark->Mon][$mark->KetQua]++;
                        $teachers[$key][$mark->Mon][$mark->KetQua]++;
                        $total[$mark->Mon][$mark->KetQua]++;
                    }
                }
            }
        }
        $teachers = collect($teachers)->sortBy('name');

        return compact('years', 'year', 'options', 'selected', 'rows', 'teachers', 'total');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'ma_khoa_hoc' => 'required|string|max:100',
            'changes' => 'required|array',
            'changes.*.id' => 'required|string|max:100',
            'changes.*.subject' => 'required|in:lt,sh',
            'changes.*.result' => 'present|nullable|in:vang,dat,truot',
        ]);
        $course = $data['ma_khoa_hoc'];
        $ids = PhanCong::hocVienQuery($course)->get()->mapWithKeys(fn ($s) => [trim($s->MaDK) => true]);
        $rows = [];
        foreach ($data['changes'] as $change) {
            if (!$ids->has($change['id'])) {
                throw ValidationException::withMessages(['changes' => 'Học viên không thuộc khoá đã chọn.']);
            }
            $rows[] = [
                'MaKhoaHoc' => $course,
                'MaHocVien' => $change['id'],
                'Mon' => $change['subject'],
                'KetQua' => $change['result'],
                'NgayCapNhat' => now(),
            ];
        }

        $db = DB::connection('sqlsrv_manhlinh');
        $db->transaction(function () use ($db, $rows) {
            foreach (array_chunk($rows, 300) as $batch) {
                $db->table('KetQuaThiKhoaHoc')->upsert($batch, ['MaKhoaHoc', 'MaHocVien', 'Mon'], ['KetQua', 'NgayCapNhat']);
            }
        });

        return response()->json(['saved' => count($rows)]);
    }
}
