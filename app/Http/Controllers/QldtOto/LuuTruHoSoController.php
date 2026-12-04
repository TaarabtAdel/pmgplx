<?php

namespace App\Http\Controllers\QldtOto;

use App\Http\Controllers\Controller;
use App\Models\PMGPLX\KhoaHoc;
use App\Support\MenuQldt;
use App\Support\QldtOto\BaoCaoDangKyKhoaHoc;
use App\Support\QldtOto\LuuTruHoSoDocx;
use App\Support\QldtOto\QuyetDinhHocVienForm;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LuuTruHoSoController extends Controller
{
    /** @var array<string, string> slug menu → loại mẫu */
    public const SLUG_LOAI = [
        '4-luu-tru-ho-so-quan-ly-dao-tao' => LuuTruHoSoDocx::LOAI_QLDT,
        '4-luu-tru-ho-so-ktm' => LuuTruHoSoDocx::LOAI_KTM,
        '4-luu-tru-ho-so-so-sach' => LuuTruHoSoDocx::LOAI_SO_SACH,
    ];

    /** Redirect cũ. */
    public const SLUG = '4-luu-tru-ho-so';

    public function index(Request $request, ?string $trang = null): View|RedirectResponse
    {
        $slug = $trang ?? (string) $request->route('trang', self::SLUG);
        if ($slug === self::SLUG) {
            return redirect()->route(MenuQldt::ROUTE_PREFIX.MenuQldt::tenRouteTrang('4-luu-tru-ho-so-quan-ly-dao-tao').'.index');
        }

        $loai = self::SLUG_LOAI[$slug] ?? null;
        abort_if($loai === null, 404);

        $trangMenu = MenuQldt::timTrang($slug);
        abort_if($trangMenu === null, 404);

        $maKh = BaoCaoDangKyKhoaHoc::maKhTuQuery($request->query('ma_kh'));
        $khoa = $maKh !== '' ? KhoaHoc::query()->find($maKh) : null;

        $form = self::formMacDinh($loai);
        if ($khoa instanceof KhoaHoc) {
            $form = array_merge($form, self::formTuKhoa($loai, $khoa));
        }
        // Giữ lại giá trị đã nhập khi đổi khóa / lỗi validate.
        foreach (array_keys($form) as $key) {
            if (old($key) !== null) {
                $form[$key] = old($key);
            }
        }

        return view('QldtOto.luu-tru-ho-so', [
            'item' => $trangMenu['item'],
            'duongDan' => $trangMenu['duong_dan'],
            'khoaOptions' => QuyetDinhHocVienForm::khoaOptions(),
            'maKh' => $maKh,
            'loai' => $loai,
            'slug' => $slug,
            'loaiMeta' => LuuTruHoSoDocx::LOAI[$loai],
            'form' => $form,
            'routeIndex' => MenuQldt::ROUTE_PREFIX.MenuQldt::tenRouteTrang($slug).'.index',
            'routeExport' => MenuQldt::ROUTE_PREFIX.MenuQldt::tenRouteTrang($slug).'.export',
        ]);
    }

    public function export(Request $request, ?string $trang = null): BinaryFileResponse|RedirectResponse
    {
        $slug = $trang ?? (string) $request->route('trang', '');
        $loaiTuSlug = self::SLUG_LOAI[$slug] ?? null;

        $loaiKeys = array_keys(LuuTruHoSoDocx::LOAI);
        $data = $request->validate([
            'loai' => ['required', Rule::in($loaiKeys)],
            'ma_kh' => ['nullable', 'string', 'max:50'],
            'hang' => ['required', 'string', 'max:40'],
            'khoa_so' => ['required', 'string', 'max:20'],
            'hang_khoa' => ['nullable', 'string', 'max:40'],
            'so_dang_ky' => ['required', 'string', 'max:40'],
            'so_luu_tru' => ['required', 'string', 'max:50'],
            'so_ho_so' => ['nullable', 'string', 'max:40'],
            'tap_so' => ['required', 'string', 'max:10'],
            'ngay_dang_ky' => ['required', 'date'],
            'ngay_nop_luu' => ['required', 'date'],
            'so_qd_lap' => ['required', 'regex:/^\d+$/', 'max:10'],
            'so_qd_luu' => ['required', 'regex:/^\d+$/', 'max:10'],
            'lanh_dao' => ['required', 'string', 'max:80'],
            'chuc_vu_lanh_dao' => ['nullable', 'string', 'max:80'],
            'giao_vien' => ['required', 'string', 'max:80'],
            'nguoi_dang_ky' => ['nullable', 'string', 'max:80'],
            'nguoi_nop_luu' => ['nullable', 'string', 'max:80'],
            'chuc_vu_gv' => ['nullable', 'string', 'max:80'],
            'phong' => ['nullable', 'string', 'max:80'],
            'ly_do_ket_thuc' => ['nullable', 'string', 'max:120'],
            'tinh_trang_ho_so' => ['nullable', 'string', 'max:80'],
            'tong_so' => ['nullable', 'string', 'max:20'],
            'tu_den' => ['nullable', 'string', 'max:40'],
            'thoi_han_nam' => ['nullable', 'integer', 'min:1', 'max:20'],
        ], [
            'so_qd_lap.regex' => 'Số QĐ lập chỉ gồm chữ số.',
            'so_qd_luu.regex' => 'Số QĐ lưu chỉ gồm chữ số.',
        ]);

        if ($loaiTuSlug !== null) {
            $data['loai'] = $loaiTuSlug;
        }
        if (trim((string) ($data['nguoi_dang_ky'] ?? '')) === '') {
            $data['nguoi_dang_ky'] = $data['giao_vien'];
        }
        if (trim((string) ($data['nguoi_nop_luu'] ?? '')) === '') {
            $data['nguoi_nop_luu'] = $data['giao_vien'];
        }

        $tmp = storage_path('app/tmp/luu-tru-ho-so-'.uniqid('', true).'.docx');
        try {
            LuuTruHoSoDocx::generate($data['loai'], $data, $tmp);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Xuất Word thất bại: '.$e->getMessage());
        }

        $ten = 'luu-tru-ho-so-'.$data['loai'].'-'.$data['so_dang_ky'].'.docx';
        $ten = preg_replace('/[^\p{L}\p{N}\-_.]+/u', '_', $ten) ?: 'luu-tru-ho-so.docx';

        return response()->download($tmp, $ten)->deleteFileAfterSend(true);
    }

    /** @return array<string, string|int> */
    private static function formMacDinh(string $loai): array
    {
        $cfg = LuuTruHoSoDocx::LOAI[$loai];
        $today = now()->format('Y-m-d');
        $goiY = LuuTruHoSoDocx::goiYTuHangKhoa($loai, 'C1', '06', now());

        return [
            'loai' => $loai,
            'ma_kh' => '',
            'hang' => 'C1',
            'khoa_so' => '06',
            'hang_khoa' => $goiY['hang_khoa'],
            'so_dang_ky' => $goiY['so_dk'],
            'so_luu_tru' => $goiY['so_luu'],
            'so_ho_so' => $goiY['so_hs_ngan'],
            'tap_so' => $cfg['mau']['tap_so'],
            'ngay_dang_ky' => $today,
            'ngay_nop_luu' => $today,
            'so_qd_lap' => $cfg['mau']['so_qd_lap'],
            'so_qd_luu' => $cfg['mau']['so_qd_luu'],
            'lanh_dao' => LuuTruHoSoDocx::LANH_DAO_MAC_DINH,
            'chuc_vu_lanh_dao' => LuuTruHoSoDocx::CHUC_VU_LD_MAC_DINH,
            'giao_vien' => LuuTruHoSoDocx::GV_MAC_DINH,
            'nguoi_dang_ky' => LuuTruHoSoDocx::GV_MAC_DINH,
            'nguoi_nop_luu' => LuuTruHoSoDocx::GV_MAC_DINH,
            'chuc_vu_gv' => $loai === LuuTruHoSoDocx::LOAI_SO_SACH
                ? 'Tổ trưởng tổ quản lý đào tạo'
                : LuuTruHoSoDocx::CHUC_VU_GV_MAC_DINH,
            'phong' => LuuTruHoSoDocx::PHONG_MAC_DINH,
            'ly_do_ket_thuc' => 'Kết thúc khóa học',
            'tinh_trang_ho_so' => 'Tốt',
            'tong_so' => $cfg['mau']['tong_so_chu'] ?? '',
            'tu_den' => $cfg['mau']['tu_den'] ?? '',
            'thoi_han_nam' => 3,
        ];
    }

    /** @return array<string, string|int> */
    private static function formTuKhoa(string $loai, KhoaHoc $khoa): array
    {
        $hang = BaoCaoDangKyKhoaHoc::nhanHangTuKhoa($khoa);
        if ($hang === '—') {
            $hang = trim((string) ($khoa->HangDT ?? $khoa->HangGPLX ?? 'C1')) ?: 'C1';
        }
        $khoaSo = BaoCaoDangKyKhoaHoc::soKhoaTuTen($khoa->TenKH) ?? '';
        if ($khoaSo === '') {
            if (preg_match('/K(\d+)\s*$/i', (string) $khoa->MaKH, $m)) {
                $khoaSo = $m[1];
            }
        }
        $ngayDk = $khoa->NgayKG instanceof Carbon ? $khoa->NgayKG : now();
        $ngayNop = $khoa->NgayBG instanceof Carbon ? $khoa->NgayBG : now();
        $goiY = LuuTruHoSoDocx::goiYTuHangKhoa($loai, $hang, $khoaSo !== '' ? $khoaSo : '0', $ngayDk);
        $base = self::formMacDinh($loai);

        return array_merge($base, [
            'ma_kh' => (string) $khoa->MaKH,
            'hang' => $hang,
            'khoa_so' => $goiY['khoa_pad'],
            'hang_khoa' => $goiY['hang_khoa'],
            'so_dang_ky' => $goiY['so_dk'],
            'so_luu_tru' => $goiY['so_luu'],
            'so_ho_so' => $goiY['so_hs_ngan'],
            'ngay_dang_ky' => $ngayDk->format('Y-m-d'),
            'ngay_nop_luu' => $ngayNop->format('Y-m-d'),
        ]);
    }
}
