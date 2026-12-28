<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Models\DaoTao\ThuTienHocVien;
use App\Models\DaoTao\ThuTienHocVienGiaoDich;
use App\Models\PMGPLX\NguoiLX;
use App\Rules\ExcelUpload;
use App\Support\DaoTao\ThuTienExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class NhapThuTienController extends Controller
{
    private const ROUTE = 'daotao.pdt.cong-cu-nhap.nhap-thu-tien';

    public function index(Request $request)
    {
        $rows = [];
        $token = null;
        if ($request->isMethod('post')) {
            $request->session()->forget('thu_tien_preview');
            $request->validate(['file' => ['required', 'file', 'max:10240', new ExcelUpload]]);
            try {
                $rows = ThuTienExcel::read($request->file('file')->path());
            } catch (Throwable $e) {
                report($e);

                return back()->withErrors(['file' => 'Không đọc được dữ liệu. Kiểm tra các cột CCCD, Khoản nộp, Số tiền.']);
            }
            $token = Str::random(32);
            $request->session()->put('thu_tien_preview', compact('token', 'rows'));

            return to_route(self::ROUTE, ['preview' => 1]);
        }
        if ($request->boolean('preview') && ($preview = $request->session()->get('thu_tien_preview'))) {
            $token = $preview['token'];
            $rows = $this->matchRows($preview['rows']);
            $request->session()->put('thu_tien_preview.matched', $rows);
        } else {
            $request->session()->forget('thu_tien_preview');
        }
        $valid = collect($rows)->whereStrict('error', '');

        return view('DaoTao.cong-cu-nhap.nhap-thu-tien', compact('rows', 'valid', 'token'));
    }

    private function matchRows(array $rows): array
    {
        $matches = $seen = [];
        foreach (array_chunk($rows, 500) as $chunk) {
            $people = NguoiLX::whereIn('SoCMT', collect($chunk)->whereStrict('error', '')->pluck('cccd'))
                ->get(['MaDK', 'SoCMT', 'HoVaTen'])->keyBy(fn ($p) => trim($p->MaDK));
            foreach ($people->keys()->chunk(500) as $codes) {
                foreach (ThuTienHocVien::whereIn('MaDK', $codes)->get(['Id', 'MaDK']) as $record) {
                    $person = $people->get(trim($record->MaDK));
                    if ($person) {
                        $matches[trim($person->SoCMT)][$record->Id] = $person->HoVaTen;
                    }
                }
            }
            foreach (ThuTienHocVienGiaoDich::whereIn('MaNhap', array_column($chunk, 'hash'))->pluck('MaNhap') as $hash) {
                $seen[$hash] = 'Đã nhập';
            }
        }
        foreach ($rows as &$row) {
            if ($row['error']) {
                continue;
            }
            unset($row['id'], $row['name']);
            $found = $matches[$row['cccd']] ?? [];
            $row['error'] = $seen[$row['hash']] ?? match (count($found)) {
                0 => 'Chưa có trong danh sách thu tiền',
                1 => '',
                default => 'Khớp nhiều hồ sơ',
            };
            if (count($found) === 1) {
                $row['name'] = reset($found);
            }
            if (! $row['error']) {
                $row['id'] = array_key_first($found);
                $seen[$row['hash']] = 'Trùng trong file';
            }
        }

        return $rows;
    }

    public function confirm(Request $request)
    {
        $preview = $request->session()->get('thu_tien_preview');
        if (! $preview || $preview['token'] !== $request->input('token')) {
            return to_route(self::ROUTE)->withErrors(['file' => 'Vui lòng xem trước lại file.']);
        }
        $target = $request->input('target');
        $valid = collect($preview['matched'] ?? [])->whereStrict('error', '')
            ->filter(fn ($row) => $target === 'all' || $target === (string) $row['id'])
            ->values()->all();
        if (! $valid || array_column($this->matchRows($valid), 'id') !== array_column($valid, 'id')) {
            return to_route(self::ROUTE, ['preview' => 1])->withErrors(['file' => 'Dữ liệu đã thay đổi. Vui lòng xem trước lại.']);
        }
        DB::connection('sqlsrv_manhlinh')->transaction(function () use ($valid) {
            foreach ($valid as $row) {
                $student = ThuTienHocVien::lockForUpdate()->findOrFail($row['id']);
                $entry = $student->giaoDichs()->make([
                    'Khoan' => $row['key'], 'SoTien' => (int) $row['amount'],
                    'Nguon' => ThuTienHocVienGiaoDich::THU_CONG,
                    'NoiDung' => 'Cập nhật từ file thu tiền',
                    'NguoiTaoId' => auth()->id(), 'NgayTao' => now(),
                ]);
                $entry->MaNhap = $row['hash'];
                $entry->save();
                $student->forceFill(['NgayCapNhat' => now()])->save();
            }
        });
        $request->session()->put('thu_tien_preview.token', Str::random(32));

        return to_route(self::ROUTE, ['preview' => 1])->with('success', 'Đã nộp '.count($valid).' khoản, tổng '.number_format(array_sum(array_column($valid, 'amount')), 0, ',', '.').' đ.');
    }
}
