<?php

namespace App\Http\Controllers\PMGPLX;

use App\Http\Controllers\Controller;
use App\Models\PMGPLX\KhoaHoc;
use App\Support\PMGPLX\GanGiaoVienXeKhoa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GanGiaoVienXeKhoaController extends Controller
{
    public function index(Request $request): View
    {
        $khoaHocs = KhoaHoc::query()
            ->where('TrangThai', 1)
            ->orderByDesc('NgayKG')
            ->orderBy('TenKH')
            ->get(['MaKH', 'TenKH', 'NgayKG', 'NgayBG']);

        $maKh = trim((string) ($request->query('ma_kh') ?? old('ma_kh') ?? ''));
        $khoa = $maKh !== ''
            ? $khoaHocs->firstWhere('MaKH', $maKh)
            : null;

        $danhSach = ['giao_vien' => [], 'xe' => []];
        if ($khoa !== null) {
            $danhSach = GanGiaoVienXeKhoa::danhSachChoKhoa($maKh);
        }

        return view('PMGPLX.lich.gan-gv-xe', [
            'khoaHocs' => $khoaHocs,
            'maKh' => $maKh,
            'khoa' => $khoa,
            'giaoVien' => $danhSach['giao_vien'],
            'xe' => $danhSach['xe'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ma_kh' => ['required', 'string', 'max:50'],
            'ma_gv' => ['nullable', 'array'],
            'ma_gv.*' => ['string', 'max:50'],
            'loai_gv' => ['nullable', 'array'],
            'loai_gv.*' => ['nullable', 'string', 'max:10'],
            'ten_gv' => ['nullable', 'array'],
            'ten_gv.*' => ['nullable', 'string', 'max:200'],
            'bien_so' => ['nullable', 'array'],
            'bien_so.*' => ['string', 'max:30'],
        ]);

        $maKh = trim($data['ma_kh']);
        $khoa = KhoaHoc::query()->where('MaKH', $maKh)->first();
        if ($khoa === null) {
            return back()->with('error', 'Không tìm thấy khóa học.')->withInput();
        }

        try {
            $result = GanGiaoVienXeKhoa::dongBo(
                $maKh,
                $data['ma_gv'] ?? [],
                $data['loai_gv'] ?? [],
                $data['ten_gv'] ?? [],
                $data['bien_so'] ?? [],
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Lưu gán thất bại: '.$e->getMessage());
        }

        $parts = [];
        if ($result['gv_them'] > 0) {
            $parts[] = 'thêm '.$result['gv_them'].' GV';
        }
        if ($result['gv_xoa'] > 0) {
            $parts[] = 'bỏ '.$result['gv_xoa'].' GV';
        }
        if ($result['xe_them'] > 0) {
            $parts[] = 'thêm '.$result['xe_them'].' xe';
        }
        if ($result['xe_xoa'] > 0) {
            $parts[] = 'bỏ '.$result['xe_xoa'].' xe';
        }

        $msg = $parts !== []
            ? 'Đã cập nhật gán khóa '.$maKh.': '.implode(', ', $parts).'.'
            : 'Không thay đổi gán khóa '.$maKh.' (đã khớp danh sách chọn).';

        return redirect()
            ->route('pmgplx.lich.gan-gv-xe', ['ma_kh' => $maKh])
            ->with('success', $msg);
    }
}
