<?php

namespace App\Http\Controllers\QldtOto;

use App\Http\Controllers\Controller;
use App\Models\PMGPLX\GiaoVien;
use App\Models\PMGPLX\KhoaHoc;
use App\Support\MenuQldt;
use App\Support\QldtOto\BaoCaoDangKyKhoaHoc;
use App\Support\QldtOto\BienBanPhanCongToChamDocx;
use App\Support\QldtOto\DanhSachHocSinhLaiXeHocVien;
use App\Support\QldtOto\KemQdToChucKtmDanhSachHocVienExcelExporter;
use App\Support\QldtOto\LichSuXuatMoLai;
use App\Support\QldtOto\QuyetDinhHocVienForm;
use App\Support\QldtOto\QuyetDinhToChucKiemTraKetThucMonDocx;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class QuyetDinhToChucKiemTraBbPhanCongController extends Controller
{
    private const SLUG = '2-quyet-dinh-to-chuc-kiem-tra-ket-thuc-mon-bien-ban-phan-cong';

    public function index(Request $request): View
    {
        $trang = MenuQldt::timTrang(self::SLUG);
        abort_if($trang === null, 404);

        $khoas = BaoCaoDangKyKhoaHoc::khoaTuMaRaw($request->query('ma_kh'));
        $maKhChon = array_map(static fn (KhoaHoc $k) => (string) $k->MaKH, $khoas);

        $form = null;
        $dsKhoaHv = [];
        $thamSoLichSu = LichSuXuatMoLai::thamSoTuRequest($request);
        if ($khoas === [] && $thamSoLichSu !== []) {
            $maTuLs = LichSuXuatMoLai::maKhTuThamSoVaDong($thamSoLichSu);
            if ($maTuLs !== []) {
                $khoas = BaoCaoDangKyKhoaHoc::khoaTuMaRaw($maTuLs);
                $maKhChon = array_map(static fn (KhoaHoc $k) => (string) $k->MaKH, $khoas);
            }
        }

        if ($khoas !== []) {
            $gop = BaoCaoDangKyKhoaHoc::hopNhatNhieuKhoa($khoas);
            foreach ($khoas as $khoa) {
                $dsKhoaHv[] = [
                    'ma_kh' => (string) $khoa->MaKH,
                    'ten_kh' => (string) $khoa->TenKH,
                    'hoc_vien' => DanhSachHocSinhLaiXeHocVien::dongXuat((string) $khoa->MaKH),
                ];
            }
            $form = [
                'ma_kh' => $gop['ma_kh'],
                'so_qd' => '',
                'ngay_quyet_dinh' => now()->format('Y-m-d'),
                'ngay_lap' => now()->format('Y-m-d'),
                'hang' => $gop['hang'],
                'khoa_so' => $gop['khoa_so'],
                'so_hv' => (string) $gop['so_hv'],
                'ghi_thi_lai' => QuyetDinhToChucKiemTraKetThucMonDocx::GHI_THI_LAI_MAC_DINH,
                'gio_1' => '07h',
                'ngay_1' => '',
                'co_lan_2' => true,
                'gio_2' => '07h',
                'ngay_2' => '',
                'dia_diem' => QuyetDinhToChucKiemTraKetThucMonDocx::DIA_DIEM_MAC_DINH,
                'giam_doc' => QuyetDinhToChucKiemTraKetThucMonDocx::GIAM_DOC_MAC_DINH,
                'ngay_kiem_tra' => '',
                'pho_truong_phong' => BienBanPhanCongToChamDocx::PHO_TRUONG_PHONG_MAC_DINH,
                'nv' => array_map(
                    fn ($ten) => ['ten' => $ten, 'nguoi' => [['xung' => 'Ông', 'ten' => '']]],
                    BienBanPhanCongToChamDocx::NHIEM_VU_MAC_DINH
                ),
            ];
            $form = LichSuXuatMoLai::tronForm($form, $thamSoLichSu);
        }

        return view('QldtOto.quyet-dinh-to-chuc-ktm-bb-phan-cong', [
            'item' => $trang['item'],
            'duongDan' => $trang['duong_dan'],
            'khoaOptions' => QuyetDinhHocVienForm::khoaOptions(),
            'maKhChon' => $maKhChon,
            'form' => $form,
            'dsKhoaHv' => $dsKhoaHv,
            'chonTuLichSu' => is_array($thamSoLichSu['chon'] ?? null) ? $thamSoLichSu['chon'] : null,
            'giaoVien' => $form === null ? [] : self::giaoVienGoiY(),
            'xungOptions' => BienBanPhanCongToChamDocx::XUNG,
        ]);
    }

    public function exportQuyetDinh(Request $request): BinaryFileResponse|RedirectResponse
    {
        $data = $this->validateChung($request);
        $khoas = BaoCaoDangKyKhoaHoc::khoaTuMaRaw($data['ma_kh']);
        $qd = $this->payloadQuyetDinh($data, $khoas, $this->chonTuRequest($request));
        $tmp = storage_path('app/tmp/qd-to-chuc-ktm-'.uniqid('', true).'.docx');
        try {
            QuyetDinhToChucKiemTraKetThucMonDocx::generate($qd, $tmp);
        } catch (\Throwable $e) {
            return back()->with('error', 'Xuất Quyết định thất bại: '.$e->getMessage())->withInput();
        }

        return $this->download($tmp, 'quyet-dinh-to-chuc-ktm-'.$this->safeMa($data['ma_kh']).'.docx');
    }

    public function exportBienBan(Request $request): BinaryFileResponse|RedirectResponse
    {
        $data = $this->validateChung($request);
        $bb = $this->payloadBienBan($data);
        $tmp = storage_path('app/tmp/bb-phan-cong-ktm-'.uniqid('', true).'.docx');
        try {
            BienBanPhanCongToChamDocx::generate($bb, $tmp);
        } catch (\Throwable $e) {
            return back()->with('error', 'Xuất Biên bản thất bại: '.$e->getMessage())->withInput();
        }

        return $this->download($tmp, 'bien-ban-phan-cong-to-cham-'.$this->safeMa($data['ma_kh']).'.docx');
    }

    public function exportCaHai(
        Request $request,
        KemQdToChucKtmDanhSachHocVienExcelExporter $exporter,
    ): BinaryFileResponse|RedirectResponse {
        $data = $this->validateChung($request);
        $chonData = $request->validate([
            'chon' => ['required', 'array', 'min:1'],
            'chon.*' => ['array'],
            'chon.*.*' => ['string', 'max:50'],
        ], [
            'chon.required' => 'Chọn ít nhất một học viên trong danh sách.',
        ]);
        $data['chon'] = $chonData['chon'];

        $khoas = BaoCaoDangKyKhoaHoc::khoaTuMaRaw($data['ma_kh']);
        if ($khoas === []) {
            return back()->withErrors(['ma_kh' => 'Chưa chọn khoá hợp lệ.'])->withInput();
        }

        $chon = [];
        foreach ($data['chon'] as $ma => $ids) {
            $chon[trim((string) $ma)] = array_values(array_filter(array_map(
                static fn ($v) => trim((string) $v),
                (array) $ids
            )));
        }

        $qdPath = storage_path('app/tmp/qd-to-chuc-ktm-'.uniqid('', true).'.docx');
        $bbPath = storage_path('app/tmp/bb-phan-cong-ktm-'.uniqid('', true).'.docx');
        $xlsxPath = storage_path('app/tmp/kem-qd-ktm-ds-hv-'.uniqid('', true).'.xlsx');
        $zipPath = storage_path('app/tmp/qd-bb-ds-ktm-'.uniqid('', true).'.zip');

        try {
            $hocVien = KemQdToChucKtmDanhSachHocVienExcelExporter::gopHocVienDaChon($khoas, $chon);
            if ($hocVien === []) {
                return back()->withErrors(['chon' => 'Không còn học viên sau khi loại trừ.'])->withInput();
            }

            $ngay = Carbon::parse($data['ngay_quyet_dinh']);
            $meta = [
                'tieu_de' => KemQdToChucKtmDanhSachHocVienExcelExporter::tieuDeTuForm($data['hang'], $data['khoa_so']),
                'dong_quyet_dinh' => KemQdToChucKtmDanhSachHocVienExcelExporter::dongQuyetDinhTuForm(
                    trim($data['so_qd']),
                    $ngay,
                    trim($data['hang']),
                    trim($data['khoa_so']),
                ),
            ];

            QuyetDinhToChucKiemTraKetThucMonDocx::generate($this->payloadQuyetDinh($data, $khoas, $chon), $qdPath);
            BienBanPhanCongToChamDocx::generate($this->payloadBienBan($data), $bbPath);
            $exporter->generate($meta, $hocVien, $xlsxPath);
        } catch (\Throwable $e) {
            @unlink($qdPath);
            @unlink($bbPath);
            @unlink($xlsxPath);

            return back()->with('error', 'Xuất file thất bại: '.$e->getMessage())->withInput();
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($qdPath);
            @unlink($bbPath);
            @unlink($xlsxPath);

            return back()->with('error', 'Không tạo được file ZIP.')->withInput();
        }
        $safe = $this->safeMa($data['ma_kh']);
        $zip->addFile($qdPath, 'quyet-dinh-to-chuc-ktm-'.$safe.'.docx');
        $zip->addFile($bbPath, 'bien-ban-phan-cong-to-cham-'.$safe.'.docx');
        $zip->addFile($xlsxPath, 'kem-qd-to-chuc-ktm-danh-sach-hv-'.$safe.'.xlsx');
        $zip->close();
        @unlink($qdPath);
        @unlink($bbPath);
        @unlink($xlsxPath);

        return $this->download($zipPath, 'qd-bb-ds-ktm-'.$safe.'.zip');
    }

    public function exportDanhSachHocVien(
        Request $request,
        KemQdToChucKtmDanhSachHocVienExcelExporter $exporter,
    ): BinaryFileResponse|RedirectResponse {
        $data = $request->validate([
            'ma_kh' => ['required', 'string', 'max:500'],
            'so_qd' => ['required', 'regex:/^\d+$/', 'max:10'],
            'ngay_quyet_dinh' => ['required', 'date'],
            'hang' => ['required', 'string', 'max:120'],
            'khoa_so' => ['nullable', 'string', 'max:40'],
            'chon' => ['required', 'array', 'min:1'],
            'chon.*' => ['array'],
            'chon.*.*' => ['string', 'max:50'],
        ], [
            'so_qd.regex' => 'Số quyết định chỉ gồm chữ số.',
            'chon.required' => 'Chọn ít nhất một học viên trong danh sách.',
        ]);

        $khoas = BaoCaoDangKyKhoaHoc::khoaTuMaRaw($data['ma_kh']);
        if ($khoas === []) {
            return back()->withErrors(['ma_kh' => 'Chưa chọn khoá hợp lệ.'])->withInput();
        }
        $data['khoa_so'] = $this->khoaSoTuMaKh((string) $data['ma_kh'], (string) ($data['khoa_so'] ?? ''));

        $ngay = Carbon::parse($data['ngay_quyet_dinh']);
        $meta = [
            'tieu_de' => KemQdToChucKtmDanhSachHocVienExcelExporter::tieuDeTuForm($data['hang'], $data['khoa_so']),
            'dong_quyet_dinh' => KemQdToChucKtmDanhSachHocVienExcelExporter::dongQuyetDinhTuForm(
                trim($data['so_qd']),
                $ngay,
                trim($data['hang']),
                trim($data['khoa_so']),
            ),
        ];

        $chon = [];
        foreach ($data['chon'] as $ma => $ids) {
            $chon[trim((string) $ma)] = array_values(array_filter(array_map(
                static fn ($v) => trim((string) $v),
                (array) $ids
            )));
        }

        try {
            $hocVien = KemQdToChucKtmDanhSachHocVienExcelExporter::gopHocVienDaChon($khoas, $chon);
            if ($hocVien === []) {
                return back()->withErrors(['chon' => 'Không còn học viên sau khi loại trừ.'])->withInput();
            }

            $safe = $this->safeMa($data['ma_kh']);

            return $exporter->download($meta, $hocVien, 'kem-qd-to-chuc-ktm-danh-sach-hv-'.$safe.'.xlsx');
        } catch (\Throwable $e) {
            return back()->with('error', 'Xuất danh sách học viên thất bại: '.$e->getMessage())->withInput();
        }
    }

    /** @return array<string, mixed> */
    private function validateChung(Request $request): array
    {
        $data = $request->validate([
            'ma_kh' => ['required', 'string', 'max:500'],
            'so_qd' => ['required', 'regex:/^\d+$/', 'max:10'],
            'ngay_quyet_dinh' => ['required', 'date'],
            'ngay_lap' => ['required', 'date'],
            'hang' => ['required', 'string', 'max:120'],
            'khoa_so' => ['nullable', 'string', 'max:40'],
            'so_hv' => ['required', 'integer', 'min:1'],
            'ghi_thi_lai' => ['nullable', 'string', 'max:300'],
            'gio_1' => ['required', 'string', 'max:20'],
            'ngay_1' => ['required', 'date'],
            'co_lan_2' => ['nullable', 'boolean'],
            'gio_2' => ['nullable', 'string', 'max:20'],
            'ngay_2' => ['nullable', 'date'],
            'dia_diem' => ['required', 'string', 'max:400'],
            'giam_doc' => ['required', 'string', 'max:100'],
            'ngay_kiem_tra' => ['required', 'date'],
            'pho_truong_phong' => ['required', 'string', 'max:100'],
            'nv' => ['required', 'array', 'min:1'],
            'nv.*.ten' => ['required', 'string', 'max:500'],
            'nv.*.nguoi' => ['nullable', 'array'],
            'nv.*.nguoi.*.xung' => ['required', Rule::in(BienBanPhanCongToChamDocx::XUNG)],
            'nv.*.nguoi.*.ten' => ['nullable', 'string', 'max:100'],
        ], [
            'so_qd.regex' => 'Số quyết định chỉ gồm chữ số.',
            'ngay_kiem_tra.required' => 'Chọn ngày kiểm tra (biên bản).',
            'nv.required' => 'Cần ít nhất một nhiệm vụ.',
            'nv.*.ten.required' => 'Nhập tên nhiệm vụ.',
        ]);

        if (! empty($data['co_lan_2'])) {
            $request->validate([
                'gio_2' => ['required', 'string', 'max:20'],
                'ngay_2' => ['required', 'date'],
            ]);
        }

        $data['co_lan_2'] = ! empty($data['co_lan_2']);
        $data['ghi_thi_lai'] = trim((string) ($data['ghi_thi_lai'] ?? ''));
        $data['khoa_so'] = $this->khoaSoTuMaKh((string) $data['ma_kh'], (string) ($data['khoa_so'] ?? ''));

        return $data;
    }

    private function khoaSoTuMaKh(string $maKhRaw, string $fallback = ''): string
    {
        $khoas = BaoCaoDangKyKhoaHoc::khoaTuMaRaw($maKhRaw);
        if ($khoas !== []) {
            $so = trim((string) (BaoCaoDangKyKhoaHoc::hopNhatNhieuKhoa($khoas)['khoa_so'] ?? ''));
            if ($so !== '') {
                return $so;
            }
        }

        $fallback = trim($fallback);
        if ($fallback === '') {
            throw ValidationException::withMessages([
                'ma_kh' => 'Không suy ra được số khóa từ mã khóa đã chọn.',
            ]);
        }

        return $fallback;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{nhiem_vu: list<array{ten: string, nguoi: list<array{xung: string, ten: string}>}>}
     */
    private function parseNhiemVu(array $data): array
    {
        $nhiemVu = [];
        foreach (array_values($data['nv']) as $i => $nv) {
            $nguoi = [];
            foreach ($nv['nguoi'] ?? [] as $ng) {
                $ten = trim((string) ($ng['ten'] ?? ''));
                if ($ten !== '') {
                    $nguoi[] = ['xung' => $ng['xung'], 'ten' => preg_replace('/\s+/u', ' ', $ten)];
                }
            }
            if ($nguoi === []) {
                throw ValidationException::withMessages([
                    'nv' => 'Nhiệm vụ '.($i + 1).' chưa có người thực hiện — thêm người hoặc bỏ nhiệm vụ đó.',
                ]);
            }
            $nhiemVu[] = ['ten' => trim($nv['ten']), 'nguoi' => $nguoi];
        }

        return $nhiemVu;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<\App\Models\PMGPLX\KhoaHoc>  $khoas
     * @param  array<string, list<string>>|null  $chon
     * @return array<string, mixed>
     */
    private function payloadQuyetDinh(array $data, array $khoas = [], ?array $chon = null): array
    {
        $soHvTheoMa = null;
        if (is_array($chon) && $chon !== []) {
            $soHvTheoMa = [];
            foreach ($chon as $ma => $ids) {
                $soHvTheoMa[trim((string) $ma)] = count(array_filter((array) $ids, static fn ($v) => trim((string) $v) !== ''));
            }
        }

        $hang = trim((string) $data['hang']);
        $ghi = (string) ($data['ghi_thi_lai'] ?? '');

        return [
            'so_qd' => trim($data['so_qd']),
            'ngay_quyet_dinh' => $data['ngay_quyet_dinh'],
            'so_hv' => $data['so_hv'],
            'hang' => $hang,
            'khoa_so' => trim($data['khoa_so']),
            'ghi_thi_lai' => $ghi,
            'mo_ta_tieu_de' => QuyetDinhToChucKiemTraKetThucMonDocx::moTaTieuDe($khoas, $hang, $ghi),
            'mo_ta_dieu_1' => QuyetDinhToChucKiemTraKetThucMonDocx::moTaDieu1(
                $khoas,
                (int) $data['so_hv'],
                $soHvTheoMa,
                $hang
            ),
            'gio_1' => trim($data['gio_1']),
            'ngay_1' => $data['ngay_1'],
            'co_lan_2' => $data['co_lan_2'],
            'gio_2' => $data['gio_2'] ?? '',
            'ngay_2' => $data['ngay_2'] ?? '',
            'dia_diem' => trim($data['dia_diem']),
            'giam_doc' => trim($data['giam_doc']),
        ];
    }

    /** @return array<string, list<string>>|null */
    private function chonTuRequest(Request $request): ?array
    {
        $raw = $request->input('chon');
        if (! is_array($raw) || $raw === []) {
            return null;
        }
        $chon = [];
        foreach ($raw as $ma => $ids) {
            $chon[trim((string) $ma)] = array_values(array_filter(array_map(
                static fn ($v) => trim((string) $v),
                (array) $ids
            )));
        }

        return $chon;
    }

    /** @param  array<string, mixed>  $data */
    private function payloadBienBan(array $data): array
    {
        return [
            'ngay_lap' => $data['ngay_lap'],
            'hang' => trim($data['hang']),
            'khoa_so' => trim($data['khoa_so']),
            'so_qd' => trim($data['so_qd']),
            'ngay_qd' => $data['ngay_quyet_dinh'],
            'ngay_kiem_tra' => $data['ngay_kiem_tra'],
            'pho_truong_phong' => trim($data['pho_truong_phong']),
            'nhiem_vu' => $this->parseNhiemVu($data),
        ];
    }

    private function safeMa(string $maKh): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $maKh) ?: 'khoa';
    }

    private function download(string $tmp, string $name): BinaryFileResponse
    {
        return response()->download($tmp, $name)->deleteFileAfterSend(true);
    }

    /** @return list<array{ten: string, xung: string}> */
    private static function giaoVienGoiY(): array
    {
        return GiaoVien::query()
            ->where('TrangThai', 1)
            ->orderBy('TenGV')
            ->orderBy('HoTenDem')
            ->get(['HoTenDem', 'TenGV', 'GioiTinh'])
            ->map(fn (GiaoVien $gv) => [
                'ten' => $gv->ho_ten,
                'xung' => strtoupper(trim((string) $gv->GioiTinh)) === 'F' ? 'Bà' : 'Ông',
            ])
            ->filter(fn ($gv) => $gv['ten'] !== '')
            ->unique('ten')
            ->values()
            ->all();
    }
}
