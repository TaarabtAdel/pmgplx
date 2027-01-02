<?php

use App\Http\Controllers\DaoTao\BaoCaoDatTruotController;
use App\Http\Controllers\DaoTao\BaoCaoHocVienTheoDiaPhuongController;
use App\Http\Controllers\DaoTao\BaoCaoLuuLuongDaoTaoController as DaoTaoBaoCaoLuuLuongDaoTaoController;
use App\Http\Controllers\DaoTao\BaoCaoTienDoDaoTaoController;
use App\Http\Controllers\DaoTao\CapNhatGPLXHocVienController;
use App\Http\Controllers\DaoTao\ChuyenDoiAnhController;
use App\Http\Controllers\DaoTao\DanhSachPhanCongDaoTaoController;
use App\Http\Controllers\DaoTao\DanhSachPhanCongTuLichController;
use App\Http\Controllers\DaoTao\DanhSachPhanCongTuLichTongHopController;
use App\Http\Controllers\DaoTao\Dat\DanhSachDatDSPhienController;
use App\Http\Controllers\DaoTao\Dat\DanhSachPhanCongHocVienController;
use App\Http\Controllers\DaoTao\Dat\DieuKienCanhBaoController;
use App\Http\Controllers\DaoTao\Dat\DieuKienDatController;
use App\Http\Controllers\DaoTao\Dat\DieuKienDoPhienController;
use App\Http\Controllers\DaoTao\Dat\DoPhienAnhController;
use App\Http\Controllers\DaoTao\Dat\DoPhienTuyenDuongController;
use App\Http\Controllers\DaoTao\Dat\DoPhienVoiLichXeController;
use App\Http\Controllers\DaoTao\Dat\GiaoVienDayThayController;
use App\Http\Controllers\DaoTao\Dat\NhapFileDatDSPhienController;
use App\Http\Controllers\DaoTao\Dat\NhapFileKetQuaCucController;
use App\Http\Controllers\DaoTao\Dat\NhapFilePhanCongHocVienController;
use App\Http\Controllers\DaoTao\Dat\PhanLoaiPhienController;
use App\Http\Controllers\DaoTao\Dat\TheoDoiDatController;
use App\Http\Controllers\DaoTao\Dat\TongHopDatHocVienController;
use App\Http\Controllers\DaoTao\Dat\XeDayThayController;
use App\Http\Controllers\DaoTao\KpiTuyenSinhController;
use App\Http\Controllers\DaoTao\KpiTuyenSinhXepHangController;
use App\Http\Controllers\DaoTao\NhapFileInBangTenController;
use App\Http\Controllers\DaoTao\NhapFileSdtSaleHocVienController;
use App\Http\Controllers\DaoTao\NhapFileSoPhanCongGiaoVienController;
use App\Http\Controllers\DaoTao\NhapFileTienDoDaoTaoController;
use App\Http\Controllers\DaoTao\NhapKetQuaDaoTaoController;
use App\Http\Controllers\DaoTao\NhapKetQuaSatHachController;
use App\Http\Controllers\DaoTao\NhapThuTienController;
use App\Http\Controllers\DaoTao\NhapKetQuaTotNghiepBanCuController;
use App\Http\Controllers\DaoTao\NhapXmlBienBanTongHopController;
use App\Http\Controllers\DaoTao\ThuTienHocVienController;
use App\Http\Controllers\HeThong\NguoiDungController;
use App\Http\Controllers\HeThong\PhanQuyenController;
use App\Http\Controllers\HeThong\VaiTroController;
use App\Http\Controllers\NhanSu\NhanSuController;
use App\Http\Controllers\PMGPLX\DanhSachLichGiaoVienController;
use App\Http\Controllers\PMGPLX\DanhSachLichXeTapController;
use App\Http\Controllers\PMGPLX\DoTrongLichGiaoVienController;
use App\Http\Controllers\PMGPLX\DoTrungLichGiaoVienController;
use App\Http\Controllers\PMGPLX\GanGiaoVienXeKhoaController;
use App\Http\Controllers\PMGPLX\NhapLichThayTheTuFileController;
use App\Http\Controllers\PMGPLX\NhapLichTuFileController;
use App\Http\Controllers\PMGPLX\TaoLichDayLyThuyetController;
use App\Http\Controllers\PMGPLX\TaoLichTapHangLoatController;
use App\Http\Controllers\PMGPLXOLD\DanhSachHocVienController as OldDanhSachHocVienController;
use App\Http\Controllers\TrangChuController;
use App\Http\Controllers\TrungTam\DanhSachGiaoVienController as TrungTamDanhSachGiaoVienController;
use App\Http\Controllers\TrungTam\DanhSachXeTapLaiController as TrungTamDanhSachXeTapLaiController;
use App\Http\Controllers\TrungTam\GopGiaoVienController;
use App\Http\Controllers\TuyenSinh\ChamSocHocVienController as TuyenSinhChamSocHocVienController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TrangChuController::class, 'index'])->name('home');

require base_path('routes/pmgplx_danh_muc.php');

Route::prefix('pmgplx')->name('pmgplx.')->group(function () {
    Route::get('/lich/giao-vien', [DanhSachLichGiaoVienController::class, 'index'])
        ->name('lich.gv.index');
    Route::delete('/lich/giao-vien/theo-khoa', [DanhSachLichGiaoVienController::class, 'destroyTheoKhoa'])
        ->name('lich.gv.destroy-theo-khoa');
    Route::delete('/lich/giao-vien/{maLichLv}', [DanhSachLichGiaoVienController::class, 'destroy'])
        ->whereNumber('maLichLv')
        ->name('lich.gv.destroy');
    Route::get('/lich/giao-vien/do-trung', [DoTrungLichGiaoVienController::class, 'show'])
        ->name('lich.gv.do-trung');
    Route::get('/lich/giao-vien/do-trong', [DoTrongLichGiaoVienController::class, 'show'])
        ->name('lich.gv.do-trong');
    Route::get('/lich/giao-vien/do-trong/xuat-excel', [DoTrongLichGiaoVienController::class, 'export'])
        ->name('lich.gv.do-trong.export');

    Route::get('/lich/xe-tap', [DanhSachLichXeTapController::class, 'index'])
        ->name('lich.xe.index');
    Route::delete('/lich/xe-tap/theo-khoa', [DanhSachLichXeTapController::class, 'destroyTheoKhoa'])
        ->name('lich.xe.destroy-theo-khoa');
    Route::patch('/lich/xe-tap/{maLichSd}', [DanhSachLichXeTapController::class, 'update'])
        ->whereNumber('maLichSd')
        ->name('lich.xe.update');
    Route::delete('/lich/xe-tap/{maLichSd}', [DanhSachLichXeTapController::class, 'destroy'])
        ->whereNumber('maLichSd')
        ->name('lich.xe.destroy');

    Route::get('/lich/ly-thuyet', [TaoLichDayLyThuyetController::class, 'create'])
        ->name('lich.ly-thuyet.create');
    Route::post('/lich/ly-thuyet', [TaoLichDayLyThuyetController::class, 'store'])
        ->name('lich.ly-thuyet.store');
    Route::get('/lich/ly-thuyet/xem-truoc', [TaoLichDayLyThuyetController::class, 'preview'])
        ->name('lich.ly-thuyet.preview');
    Route::post('/lich/ly-thuyet/xac-nhan', [TaoLichDayLyThuyetController::class, 'confirm'])
        ->name('lich.ly-thuyet.confirm');
    Route::get('/lich/ly-thuyet/huy', [TaoLichDayLyThuyetController::class, 'cancel'])
        ->name('lich.ly-thuyet.cancel');

    Route::get('/lich/thuc-hanh', [TaoLichTapHangLoatController::class, 'create'])
        ->name('lich.thuc-hanh.create');
    Route::post('/lich/thuc-hanh', [TaoLichTapHangLoatController::class, 'store'])
        ->name('lich.thuc-hanh.store');
    Route::get('/lich/thuc-hanh/xem-truoc', [TaoLichTapHangLoatController::class, 'preview'])
        ->name('lich.thuc-hanh.preview');
    Route::post('/lich/thuc-hanh/xac-nhan', [TaoLichTapHangLoatController::class, 'confirm'])
        ->name('lich.thuc-hanh.confirm');
    Route::get('/lich/thuc-hanh/huy', [TaoLichTapHangLoatController::class, 'cancel'])
        ->name('lich.thuc-hanh.cancel');

    Route::get('/lich/nhap-tu-file', [NhapLichTuFileController::class, 'create'])
        ->name('lich.nhap-file.create');
    Route::post('/lich/nhap-tu-file', [NhapLichTuFileController::class, 'store'])
        ->name('lich.nhap-file.store');
    Route::get('/lich/nhap-tu-file/xem-truoc', [NhapLichTuFileController::class, 'preview'])
        ->name('lich.nhap-file.preview');
    Route::post('/lich/nhap-tu-file/xem-truoc-gv', [NhapLichTuFileController::class, 'toGvPreview'])
        ->name('lich.nhap-file.to-gv');
    Route::get('/lich/nhap-tu-file/lich-giao-vien', [NhapLichTuFileController::class, 'previewGv'])
        ->name('lich.nhap-file.preview-gv');
    Route::post('/lich/nhap-tu-file/lich-xe', [NhapLichTuFileController::class, 'toXePreview'])
        ->name('lich.nhap-file.to-xe');
    Route::get('/lich/nhap-tu-file/lich-xe', [NhapLichTuFileController::class, 'previewXe'])
        ->name('lich.nhap-file.preview-xe');
    Route::post('/lich/nhap-tu-file/xem-truoc-db', [NhapLichTuFileController::class, 'toDbPreview'])
        ->name('lich.nhap-file.to-db');
    Route::get('/lich/nhap-tu-file/xem-truoc-db', [NhapLichTuFileController::class, 'previewDb'])
        ->name('lich.nhap-file.preview-db');
    Route::post('/lich/nhap-tu-file/xac-nhan', [NhapLichTuFileController::class, 'confirm'])
        ->name('lich.nhap-file.confirm');
    Route::get('/lich/nhap-tu-file/huy', [NhapLichTuFileController::class, 'cancel'])
        ->name('lich.nhap-file.cancel');

    Route::get('/lich/gan-gv-xe', [GanGiaoVienXeKhoaController::class, 'index'])
        ->name('lich.gan-gv-xe');
    Route::post('/lich/gan-gv-xe', [GanGiaoVienXeKhoaController::class, 'store'])
        ->name('lich.gan-gv-xe.store');

    Route::get('/lich/nhap-thay-the', [NhapLichThayTheTuFileController::class, 'create'])
        ->name('lich.nhap-thay-the.create');
    Route::post('/lich/nhap-thay-the', [NhapLichThayTheTuFileController::class, 'store'])
        ->name('lich.nhap-thay-the.store');
    Route::get('/lich/nhap-thay-the/xem-truoc', [NhapLichThayTheTuFileController::class, 'preview'])
        ->name('lich.nhap-thay-the.preview');
    Route::post('/lich/nhap-thay-the/xem-truoc-gv', [NhapLichThayTheTuFileController::class, 'toGvPreview'])
        ->name('lich.nhap-thay-the.to-gv');
    Route::get('/lich/nhap-thay-the/lich-giao-vien', [NhapLichThayTheTuFileController::class, 'previewGv'])
        ->name('lich.nhap-thay-the.preview-gv');
    Route::post('/lich/nhap-thay-the/lich-xe', [NhapLichThayTheTuFileController::class, 'toXePreview'])
        ->name('lich.nhap-thay-the.to-xe');
    Route::get('/lich/nhap-thay-the/lich-xe', [NhapLichThayTheTuFileController::class, 'previewXe'])
        ->name('lich.nhap-thay-the.preview-xe');
    Route::post('/lich/nhap-thay-the/xem-truoc-db', [NhapLichThayTheTuFileController::class, 'toDbPreview'])
        ->name('lich.nhap-thay-the.to-db');
    Route::get('/lich/nhap-thay-the/xem-truoc-db', [NhapLichThayTheTuFileController::class, 'previewDb'])
        ->name('lich.nhap-thay-the.preview-db');
    Route::post('/lich/nhap-thay-the/xac-nhan', [NhapLichThayTheTuFileController::class, 'confirm'])
        ->name('lich.nhap-thay-the.confirm');
    Route::get('/lich/nhap-thay-the/huy', [NhapLichThayTheTuFileController::class, 'cancel'])
        ->name('lich.nhap-thay-the.cancel');
});

Route::prefix('daotao')->name('daotao.')->group(function () {
    Route::get('/phong-dao-tao/bao-cao/luu-luong-dao-tao', [DaoTaoBaoCaoLuuLuongDaoTaoController::class, 'index'])
        ->name('pdt.bc.luu-luong-dao-tao');
    Route::get('/phong-dao-tao/bao-cao/ti-le-dat-truot', [BaoCaoDatTruotController::class, 'index'])
        ->name('pdt.bc.ti-le-dat-truot');
    Route::post('/phong-dao-tao/bao-cao/ti-le-dat-truot', [BaoCaoDatTruotController::class, 'store'])
        ->name('pdt.bc.ti-le-dat-truot.store');
    Route::get('/phong-dao-tao/bao-cao/hoc-vien-theo-dia-phuong', [BaoCaoHocVienTheoDiaPhuongController::class, 'index'])
        ->name('pdt.bc.hoc-vien-theo-dia-phuong');
    Route::get('/phong-dao-tao/bao-cao/tien-do-dao-tao', [BaoCaoTienDoDaoTaoController::class, 'index'])
        ->name('pdt.bc.tien-do-dao-tao');
    Route::post('/phong-dao-tao/bao-cao/tien-do-dao-tao/ten-khoa-tam', [BaoCaoTienDoDaoTaoController::class, 'storeTenKhoaTam'])
        ->name('pdt.bc.tien-do-dao-tao.ten-khoa-tam.store');
    Route::post('/phong-dao-tao/bao-cao/tien-do-dao-tao/loai-khoa', [BaoCaoTienDoDaoTaoController::class, 'storeLoaiKhoa'])
        ->name('pdt.bc.tien-do-dao-tao.loai-khoa.store');
    Route::put('/phong-dao-tao/bao-cao/tien-do-dao-tao/loai-khoa/{id}', [BaoCaoTienDoDaoTaoController::class, 'updateLoaiKhoa'])
        ->name('pdt.bc.tien-do-dao-tao.loai-khoa.update');
    Route::delete('/phong-dao-tao/bao-cao/tien-do-dao-tao/loai-khoa/{id}', [BaoCaoTienDoDaoTaoController::class, 'destroyLoaiKhoa'])
        ->name('pdt.bc.tien-do-dao-tao.loai-khoa.destroy');
    Route::post('/phong-dao-tao/bao-cao/tien-do-dao-tao/loai-khoa-thuc-te', [BaoCaoTienDoDaoTaoController::class, 'storeLoaiKhoaThucTe'])
        ->name('pdt.bc.tien-do-dao-tao.loai-khoa-thuc-te.store');
    Route::post('/phong-dao-tao/bao-cao/tien-do-dao-tao/tang-xe', [BaoCaoTienDoDaoTaoController::class, 'storeTangXe'])
        ->name('pdt.bc.tien-do-dao-tao.tang-xe.store');
    Route::delete('/phong-dao-tao/bao-cao/tien-do-dao-tao/tang-xe/{id}', [BaoCaoTienDoDaoTaoController::class, 'destroyTangXe'])
        ->name('pdt.bc.tien-do-dao-tao.tang-xe.destroy');
    Route::post('/phong-dao-tao/bao-cao/tien-do-dao-tao/ngay-nghi', [BaoCaoTienDoDaoTaoController::class, 'storeNgayNghi'])
        ->name('pdt.bc.tien-do-dao-tao.ngay-nghi.store');
    Route::put('/phong-dao-tao/bao-cao/tien-do-dao-tao/ngay-nghi/{id}', [BaoCaoTienDoDaoTaoController::class, 'updateNgayNghi'])
        ->name('pdt.bc.tien-do-dao-tao.ngay-nghi.update');
    Route::delete('/phong-dao-tao/bao-cao/tien-do-dao-tao/ngay-nghi/{id}', [BaoCaoTienDoDaoTaoController::class, 'destroyNgayNghi'])
        ->name('pdt.bc.tien-do-dao-tao.ngay-nghi.destroy');
    Route::get('/phong-dao-tao/bao-cao/thu-tien-hoc-vien', [ThuTienHocVienController::class, 'index'])
        ->name('pdt.bc.thu-tien-hoc-vien');
    Route::get('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/tim-hoc-vien', [ThuTienHocVienController::class, 'timHocVienOptions'])
        ->name('pdt.bc.thu-tien-hoc-vien.tim-hoc-vien');
    Route::post('/phong-dao-tao/bao-cao/thu-tien-hoc-vien', [ThuTienHocVienController::class, 'store'])
        ->name('pdt.bc.thu-tien-hoc-vien.store');
    Route::get('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/xuat-excel', [ThuTienHocVienController::class, 'export'])
        ->name('pdt.bc.thu-tien-hoc-vien.export');
    Route::post('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/hang-loat', [ThuTienHocVienController::class, 'hangLoat'])
        ->name('pdt.bc.thu-tien-hoc-vien.hang-loat');
    Route::put('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/{thuTien}', [ThuTienHocVienController::class, 'update'])
        ->whereNumber('thuTien')
        ->name('pdt.bc.thu-tien-hoc-vien.update');
    Route::get('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/{thuTien}/giao-dich', [ThuTienHocVienController::class, 'giaoDich'])
        ->whereNumber('thuTien')
        ->name('pdt.bc.thu-tien-hoc-vien.giao-dich');
    Route::post('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/{thuTien}/giao-dich', [ThuTienHocVienController::class, 'themGiaoDich'])
        ->whereNumber('thuTien')
        ->name('pdt.bc.thu-tien-hoc-vien.giao-dich.store');
    Route::post('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/{thuTien}/lan-thi', [ThuTienHocVienController::class, 'themLanThi'])
        ->whereNumber('thuTien')
        ->name('pdt.bc.thu-tien-hoc-vien.lan-thi.store');
    Route::delete('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/{thuTien}/lan-thi/{khoan}', [ThuTienHocVienController::class, 'huyLanThi'])
        ->whereNumber('thuTien')
        ->whereIn('khoan', ['ly_thuyet', 'sa_hinh', 'duong'])
        ->name('pdt.bc.thu-tien-hoc-vien.lan-thi.destroy');
    Route::delete('/phong-dao-tao/bao-cao/thu-tien-hoc-vien/{thuTien}/giao-dich/{giaoDich}', [ThuTienHocVienController::class, 'xoaGiaoDich'])
        ->whereNumber('thuTien')
        ->whereNumber('giaoDich')
        ->name('pdt.bc.thu-tien-hoc-vien.giao-dich.destroy');
    // URL cũ → Tuyển Sinh / chăm sóc học viên
    Route::redirect('/phong-dao-tao/bao-cao/cham-soc-hoc-vien', '/tuyen-sinh/cham-soc-hoc-vien/danh-sach-cham-soc')
        ->name('pdt.bc.cham-soc-hoc-vien');

    Route::get('/phong-dao-tao/bao-cao/kpi-tuyen-sinh', [KpiTuyenSinhController::class, 'index'])
        ->name('pdt.bc.kpi-tuyen-sinh');
    Route::get('/phong-dao-tao/bao-cao/kpi-tuyen-sinh/xep-hang', [KpiTuyenSinhXepHangController::class, 'index'])
        ->name('pdt.bc.kpi-tuyen-sinh.xep-hang');
    Route::post('/phong-dao-tao/bao-cao/kpi-tuyen-sinh/xep-hang', [KpiTuyenSinhXepHangController::class, 'store'])
        ->name('pdt.bc.kpi-tuyen-sinh.xep-hang.store');
    Route::get('/phong-dao-tao/bao-cao/kpi-tuyen-sinh/phan-bo', [KpiTuyenSinhController::class, 'phanBo'])
        ->name('pdt.bc.kpi-tuyen-sinh.phan-bo');
    Route::post('/phong-dao-tao/bao-cao/kpi-tuyen-sinh/phan-bo', [KpiTuyenSinhController::class, 'luuPhanBo'])
        ->name('pdt.bc.kpi-tuyen-sinh.phan-bo.store');
    Route::get('/phong-dao-tao/bao-cao/kpi-tuyen-sinh/cap-nhat', [KpiTuyenSinhController::class, 'capNhat'])
        ->name('pdt.bc.kpi-tuyen-sinh.cap-nhat');
    Route::post('/phong-dao-tao/bao-cao/kpi-tuyen-sinh/cap-nhat', [KpiTuyenSinhController::class, 'luuCapNhat'])
        ->name('pdt.bc.kpi-tuyen-sinh.cap-nhat.store');
    Route::get('/phong-dao-tao/bao-cao/kpi-tuyen-sinh/thong-ke', [KpiTuyenSinhController::class, 'thongKe'])
        ->name('pdt.bc.kpi-tuyen-sinh.thong-ke');

    Route::get('/phong-dao-tao/bao-cao/cap-nhat-gplx', [CapNhatGPLXHocVienController::class, 'index'])
        ->name('pdt.bc.cap-nhat-gplx');
    Route::get('/phong-dao-tao/bao-cao/cap-nhat-gplx/tim-hoc-vien', [CapNhatGPLXHocVienController::class, 'timHocVienOptions'])
        ->name('pdt.bc.cap-nhat-gplx.tim-hoc-vien');
    Route::post('/phong-dao-tao/bao-cao/cap-nhat-gplx', [CapNhatGPLXHocVienController::class, 'store'])
        ->name('pdt.bc.cap-nhat-gplx.store');
    Route::get('/phong-dao-tao/bao-cao/cap-nhat-gplx/xuat-excel', [CapNhatGPLXHocVienController::class, 'export'])
        ->name('pdt.bc.cap-nhat-gplx.export');
    Route::post('/phong-dao-tao/bao-cao/cap-nhat-gplx/hang-loat', [CapNhatGPLXHocVienController::class, 'hangLoat'])
        ->name('pdt.bc.cap-nhat-gplx.hang-loat');
    Route::put('/phong-dao-tao/bao-cao/cap-nhat-gplx/{gplx}', [CapNhatGPLXHocVienController::class, 'update'])
        ->whereNumber('gplx')
        ->name('pdt.bc.cap-nhat-gplx.update');
    Route::get('/phong-dao-tao/cong-cu-nhap/chuyen-doi-anh', [ChuyenDoiAnhController::class, 'create'])
        ->name('pdt.cong-cu-nhap.chuyen-doi-anh');
    Route::post('/phong-dao-tao/cong-cu-nhap/chuyen-doi-anh/chuyen-doi', [ChuyenDoiAnhController::class, 'convert'])
        ->name('pdt.cong-cu-nhap.chuyen-doi-anh.convert');

    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-tien-do-dao-tao', [NhapFileTienDoDaoTaoController::class, 'create'])
        ->name('pdt.cong-cu-nhap.nhap-file-tien-do-dao-tao');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-file-tien-do-dao-tao', [NhapFileTienDoDaoTaoController::class, 'store'])
        ->name('pdt.cong-cu-nhap.nhap-file-tien-do-dao-tao.store');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-tien-do-dao-tao/xem-truoc', [NhapFileTienDoDaoTaoController::class, 'preview'])
        ->name('pdt.cong-cu-nhap.nhap-file-tien-do-dao-tao.preview');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-file-tien-do-dao-tao/xac-nhan', [NhapFileTienDoDaoTaoController::class, 'confirm'])
        ->name('pdt.cong-cu-nhap.nhap-file-tien-do-dao-tao.confirm');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-tien-do-dao-tao/huy', [NhapFileTienDoDaoTaoController::class, 'cancel'])
        ->name('pdt.cong-cu-nhap.nhap-file-tien-do-dao-tao.cancel');

    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-sdt-sale-hoc-vien', [NhapFileSdtSaleHocVienController::class, 'create'])
        ->name('pdt.cong-cu-nhap.nhap-file-sdt-sale-hoc-vien');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-file-sdt-sale-hoc-vien', [NhapFileSdtSaleHocVienController::class, 'store'])
        ->name('pdt.cong-cu-nhap.nhap-file-sdt-sale-hoc-vien.store');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-sdt-sale-hoc-vien/xem-truoc', [NhapFileSdtSaleHocVienController::class, 'preview'])
        ->name('pdt.cong-cu-nhap.nhap-file-sdt-sale-hoc-vien.preview');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-file-sdt-sale-hoc-vien/xac-nhan', [NhapFileSdtSaleHocVienController::class, 'confirm'])
        ->name('pdt.cong-cu-nhap.nhap-file-sdt-sale-hoc-vien.confirm');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-sdt-sale-hoc-vien/huy', [NhapFileSdtSaleHocVienController::class, 'cancel'])
        ->name('pdt.cong-cu-nhap.nhap-file-sdt-sale-hoc-vien.cancel');

    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-so-phan-cong-giao-vien', [NhapFileSoPhanCongGiaoVienController::class, 'create'])
        ->name('pdt.cong-cu-nhap.nhap-file-so-phan-cong-giao-vien');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-file-so-phan-cong-giao-vien', [NhapFileSoPhanCongGiaoVienController::class, 'store'])
        ->name('pdt.cong-cu-nhap.nhap-file-so-phan-cong-giao-vien.store');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-so-phan-cong-giao-vien/xem-truoc', [NhapFileSoPhanCongGiaoVienController::class, 'preview'])
        ->name('pdt.cong-cu-nhap.nhap-file-so-phan-cong-giao-vien.preview');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-file-so-phan-cong-giao-vien/xac-nhan', [NhapFileSoPhanCongGiaoVienController::class, 'confirm'])
        ->name('pdt.cong-cu-nhap.nhap-file-so-phan-cong-giao-vien.confirm');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-so-phan-cong-giao-vien/huy', [NhapFileSoPhanCongGiaoVienController::class, 'cancel'])
        ->name('pdt.cong-cu-nhap.nhap-file-so-phan-cong-giao-vien.cancel');

    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-in-bang-ten', [NhapFileInBangTenController::class, 'create'])
        ->name('pdt.cong-cu-nhap.nhap-file-in-bang-ten');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-file-in-bang-ten', [NhapFileInBangTenController::class, 'store'])
        ->name('pdt.cong-cu-nhap.nhap-file-in-bang-ten.store');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-in-bang-ten/xem-truoc', [NhapFileInBangTenController::class, 'preview'])
        ->name('pdt.cong-cu-nhap.nhap-file-in-bang-ten.preview');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-in-bang-ten/in', [NhapFileInBangTenController::class, 'printSheet'])
        ->name('pdt.cong-cu-nhap.nhap-file-in-bang-ten.print');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-file-in-bang-ten/huy', [NhapFileInBangTenController::class, 'cancel'])
        ->name('pdt.cong-cu-nhap.nhap-file-in-bang-ten.cancel');

    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-dao-tao', [NhapKetQuaDaoTaoController::class, 'create'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-dao-tao');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-dao-tao', [NhapKetQuaDaoTaoController::class, 'store'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-dao-tao.store');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-dao-tao/xem-truoc', [NhapKetQuaDaoTaoController::class, 'preview'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-dao-tao.preview');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-dao-tao/xac-nhan', [NhapKetQuaDaoTaoController::class, 'confirm'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-dao-tao.confirm');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-dao-tao/luu-thu-mot', [NhapKetQuaDaoTaoController::class, 'confirmOne'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-dao-tao.confirm-one');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-dao-tao/huy', [NhapKetQuaDaoTaoController::class, 'cancel'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-dao-tao.cancel');

    Route::match(['get', 'post'], '/phong-dao-tao/cong-cu-nhap/nhap-thu-tien', [NhapThuTienController::class, 'index'])
        ->name('pdt.cong-cu-nhap.nhap-thu-tien');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-thu-tien/xac-nhan', [NhapThuTienController::class, 'confirm'])
        ->name('pdt.cong-cu-nhap.nhap-thu-tien.confirm');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-sat-hach', [NhapKetQuaSatHachController::class, 'create'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-sat-hach');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-sat-hach/mau', [NhapKetQuaSatHachController::class, 'downloadMau'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-sat-hach.mau');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-sat-hach', [NhapKetQuaSatHachController::class, 'store'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-sat-hach.store');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-sat-hach/xem-truoc', [NhapKetQuaSatHachController::class, 'preview'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-sat-hach.preview');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-sat-hach/xac-nhan', [NhapKetQuaSatHachController::class, 'confirm'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-sat-hach.confirm');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-sat-hach/huy', [NhapKetQuaSatHachController::class, 'cancel'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-sat-hach.cancel');

    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-tot-nghiep-vao-phan-mem-cu', [NhapKetQuaTotNghiepBanCuController::class, 'create'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-tot-nghiep-vao-phan-mem-cu', [NhapKetQuaTotNghiepBanCuController::class, 'store'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.store');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-tot-nghiep-vao-phan-mem-cu/xem-truoc', [NhapKetQuaTotNghiepBanCuController::class, 'preview'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.preview');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-tot-nghiep-vao-phan-mem-cu/xac-nhan', [NhapKetQuaTotNghiepBanCuController::class, 'confirm'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.confirm');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-tot-nghiep-vao-phan-mem-cu/luu-thu-mot', [NhapKetQuaTotNghiepBanCuController::class, 'confirmOne'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.confirm-one');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-ket-qua-tot-nghiep-vao-phan-mem-cu/huy', [NhapKetQuaTotNghiepBanCuController::class, 'cancel'])
        ->name('pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.cancel');

    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-xml-bien-ban', [NhapXmlBienBanTongHopController::class, 'create'])
        ->name('pdt.cong-cu-nhap.nhap-xml-bien-ban');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-xml-bien-ban', [NhapXmlBienBanTongHopController::class, 'store'])
        ->name('pdt.cong-cu-nhap.nhap-xml-bien-ban.store');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-xml-bien-ban/xuat-tong/bat-dau', [NhapXmlBienBanTongHopController::class, 'exportTongStart'])
        ->name('pdt.cong-cu-nhap.nhap-xml-bien-ban.export-tong.start');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-xml-bien-ban/xuat-tong/add', [NhapXmlBienBanTongHopController::class, 'exportTongAdd'])
        ->name('pdt.cong-cu-nhap.nhap-xml-bien-ban.export-tong.add');
    Route::post('/phong-dao-tao/cong-cu-nhap/nhap-xml-bien-ban/xuat-tong/pdf-step', [NhapXmlBienBanTongHopController::class, 'exportTongPdfStep'])
        ->name('pdt.cong-cu-nhap.nhap-xml-bien-ban.export-tong.pdf-step');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-xml-bien-ban/xuat-tong/tai/{job}', [NhapXmlBienBanTongHopController::class, 'exportTongDownload'])
        ->where('job', '[0-9a-fA-F-]{36}')
        ->name('pdt.cong-cu-nhap.nhap-xml-bien-ban.export-tong.download');
    Route::get('/phong-dao-tao/cong-cu-nhap/nhap-xml-bien-ban/{id}/xuat', [NhapXmlBienBanTongHopController::class, 'export'])
        ->whereNumber('id')
        ->name('pdt.cong-cu-nhap.nhap-xml-bien-ban.export');

    Route::get('/phong-dao-tao/phan-cong-dao-tao/danh-sach', [DanhSachPhanCongDaoTaoController::class, 'index'])
        ->name('pdt.phan-cong-dao-tao.danh-sach');
    Route::get('/phong-dao-tao/phan-cong-dao-tao/danh-sach-tu-lich', [DanhSachPhanCongTuLichController::class, 'index'])
        ->name('pdt.phan-cong-dao-tao.danh-sach-tu-lich');
    Route::get('/phong-dao-tao/phan-cong-dao-tao/danh-sach-tu-lich-tong-hop', [DanhSachPhanCongTuLichTongHopController::class, 'index'])
        ->name('pdt.phan-cong-dao-tao.danh-sach-tu-lich-tong-hop');
    Route::get('/phong-dao-tao/phan-cong-dao-tao/danh-sach-tu-lich-tong-hop/xuat-excel', [DanhSachPhanCongTuLichTongHopController::class, 'export'])
        ->name('pdt.phan-cong-dao-tao.danh-sach-tu-lich-tong-hop.export');

    Route::get('/phong-dao-tao/dat/do-phien-anh', [DoPhienAnhController::class, 'index'])
        ->name('pdt.dat.do-phien-anh');
    Route::post('/phong-dao-tao/dat/do-phien-anh/luu-duong-dan', [DoPhienAnhController::class, 'luuDuongDan'])
        ->name('pdt.dat.do-phien-anh.luu-duong-dan');
    Route::post('/phong-dao-tao/dat/do-phien-anh/xoa-duong-dan', [DoPhienAnhController::class, 'xoaDuongDan'])
        ->name('pdt.dat.do-phien-anh.xoa-duong-dan');
    Route::post('/phong-dao-tao/dat/do-phien-anh/tai-anh/{id}', [DoPhienAnhController::class, 'taiAnh'])
        ->name('pdt.dat.do-phien-anh.tai-anh');
    Route::get('/phong-dao-tao/dat/do-phien-anh/anh/{id}/{thang}/{ngay}/{ten}', [DoPhienAnhController::class, 'xemAnh'])
        ->where([
            'id' => '[0-9]+',
            'thang' => '[0-9]{2}',
            'ngay' => '[0-9]{2}',
            'ten' => '[0-9]{2}-[0-9]{2}-[0-9]{2}\.(jpe?g|png|webp|JPE?G|PNG|WEBP)',
        ])
        ->name('pdt.dat.do-phien-anh.xem-anh');
    Route::get('/phong-dao-tao/dat/do-phien-tuyen-duong', [DoPhienTuyenDuongController::class, 'index'])
        ->name('pdt.dat.do-phien-tuyen-duong');
    Route::post('/phong-dao-tao/dat/do-phien-tuyen-duong/luu-bearer', [DoPhienTuyenDuongController::class, 'luuBearerToken'])
        ->name('pdt.dat.do-phien-tuyen-duong.luu-bearer');
    Route::post('/phong-dao-tao/dat/do-phien-tuyen-duong/xoa-bearer', [DoPhienTuyenDuongController::class, 'xoaBearerToken'])
        ->name('pdt.dat.do-phien-tuyen-duong.xoa-bearer');
    Route::post('/phong-dao-tao/dat/do-phien-tuyen-duong/tien-hanh-do/{id}', [DoPhienTuyenDuongController::class, 'tienHanhDo'])
        ->name('pdt.dat.do-phien-tuyen-duong.tien-hanh-do');
    Route::get('/phong-dao-tao/dat/do-phien-lich-xe', [DoPhienVoiLichXeController::class, 'index'])
        ->name('pdt.dat.do-phien-lich-xe');
    Route::get('/phong-dao-tao/dat/do-phien-lich-xe/xuat-excel', [DoPhienVoiLichXeController::class, 'export'])
        ->name('pdt.dat.do-phien-lich-xe.export');
    Route::get('/phong-dao-tao/dat/quan-ly-phien', [DanhSachDatDSPhienController::class, 'index'])
        ->name('pdt.dat.quan-ly-phien');
    Route::get('/phong-dao-tao/dat/tong-hop-hoc-vien', [TongHopDatHocVienController::class, 'index'])
        ->name('pdt.dat.tong-hop-hoc-vien');
    Route::get('/phong-dao-tao/dat/tong-hop-hoc-vien/xuat-excel', [TongHopDatHocVienController::class, 'export'])
        ->name('pdt.dat.tong-hop-hoc-vien.export');
    Route::get('/phong-dao-tao/dat/theo-doi', [TheoDoiDatController::class, 'index'])
        ->name('pdt.dat.theo-doi');
    Route::get('/phong-dao-tao/dat/theo-doi/xuat-excel', [TheoDoiDatController::class, 'export'])
        ->name('pdt.dat.theo-doi.export');
    Route::get('/phong-dao-tao/dat/quan-ly-phien/xuat-excel', [DanhSachDatDSPhienController::class, 'export'])
        ->name('pdt.dat.quan-ly-phien.export');
    Route::get('/phong-dao-tao/dat/quan-ly-phien/hoc-vien-options', [DanhSachDatDSPhienController::class, 'timHocVienOptions'])
        ->name('pdt.dat.quan-ly-phien.hoc-vien-options');
    Route::post('/phong-dao-tao/dat/quan-ly-phien/phan-loai', [DanhSachDatDSPhienController::class, 'ganPhanLoai'])
        ->name('pdt.dat.quan-ly-phien.phan-loai');

    Route::get('/phong-dao-tao/dat/phan-loai-phien', [PhanLoaiPhienController::class, 'index'])
        ->name('pdt.dat.phan-loai-phien');
    Route::post('/phong-dao-tao/dat/phan-loai-phien', [PhanLoaiPhienController::class, 'store'])
        ->name('pdt.dat.phan-loai-phien.store');
    Route::put('/phong-dao-tao/dat/phan-loai-phien/{id}', [PhanLoaiPhienController::class, 'update'])
        ->name('pdt.dat.phan-loai-phien.update');
    Route::delete('/phong-dao-tao/dat/phan-loai-phien/{id}', [PhanLoaiPhienController::class, 'destroy'])
        ->name('pdt.dat.phan-loai-phien.destroy');

    Route::get('/phong-dao-tao/dat/dieu-kien-canh-bao', [DieuKienCanhBaoController::class, 'index'])
        ->name('pdt.dat.dieu-kien-canh-bao');
    Route::put('/phong-dao-tao/dat/dieu-kien-canh-bao', [DieuKienCanhBaoController::class, 'update'])
        ->name('pdt.dat.dieu-kien-canh-bao.update');

    Route::get('/phong-dao-tao/dat/dieu-kien-do-phien', [DieuKienDoPhienController::class, 'index'])
        ->name('pdt.dat.dieu-kien-do-phien');
    Route::put('/phong-dao-tao/dat/dieu-kien-do-phien', [DieuKienDoPhienController::class, 'update'])
        ->name('pdt.dat.dieu-kien-do-phien.update');

    Route::get('/phong-dao-tao/dat/dieu-kien-dat', [DieuKienDatController::class, 'index'])
        ->name('pdt.dat.dieu-kien-dat');
    Route::post('/phong-dao-tao/dat/dieu-kien-dat', [DieuKienDatController::class, 'store'])
        ->name('pdt.dat.dieu-kien-dat.store');
    Route::put('/phong-dao-tao/dat/dieu-kien-dat/{id}', [DieuKienDatController::class, 'update'])
        ->name('pdt.dat.dieu-kien-dat.update');
    Route::delete('/phong-dao-tao/dat/dieu-kien-dat/{id}', [DieuKienDatController::class, 'destroy'])
        ->name('pdt.dat.dieu-kien-dat.destroy');

    // Đã chuyển sang QLĐT Ô TÔ (routes/qldtoto.php) — giữ link cũ.
    Route::get('/phong-dao-tao/dat/lich-thuc-hanh/{duongDan?}', fn () => redirect('/qldt-oto/lich-du-kien/thuc-hanh', 301))
        ->where('duongDan', '.*');

    Route::get('/phong-dao-tao/dat/nhap-du-lieu-phien', [NhapFileDatDSPhienController::class, 'create'])
        ->name('pdt.dat.nhap-du-lieu-phien');
    Route::post('/phong-dao-tao/dat/nhap-du-lieu-phien', [NhapFileDatDSPhienController::class, 'store'])
        ->name('pdt.dat.nhap-du-lieu-phien.store');
    Route::get('/phong-dao-tao/dat/nhap-du-lieu-phien/xem-truoc', [NhapFileDatDSPhienController::class, 'preview'])
        ->name('pdt.dat.nhap-du-lieu-phien.preview');
    Route::post('/phong-dao-tao/dat/nhap-du-lieu-phien/xac-nhan', [NhapFileDatDSPhienController::class, 'confirm'])
        ->name('pdt.dat.nhap-du-lieu-phien.confirm');
    Route::get('/phong-dao-tao/dat/nhap-du-lieu-phien/huy', [NhapFileDatDSPhienController::class, 'cancel'])
        ->name('pdt.dat.nhap-du-lieu-phien.cancel');

    Route::get('/phong-dao-tao/dat/nhap-ket-qua-cuc', [NhapFileKetQuaCucController::class, 'create'])
        ->name('pdt.dat.nhap-ket-qua-cuc');
    Route::post('/phong-dao-tao/dat/nhap-ket-qua-cuc', [NhapFileKetQuaCucController::class, 'store'])
        ->name('pdt.dat.nhap-ket-qua-cuc.store');
    Route::get('/phong-dao-tao/dat/nhap-ket-qua-cuc/xem-truoc', [NhapFileKetQuaCucController::class, 'preview'])
        ->name('pdt.dat.nhap-ket-qua-cuc.preview');
    Route::post('/phong-dao-tao/dat/nhap-ket-qua-cuc/xac-nhan', [NhapFileKetQuaCucController::class, 'confirm'])
        ->name('pdt.dat.nhap-ket-qua-cuc.confirm');
    Route::get('/phong-dao-tao/dat/nhap-ket-qua-cuc/huy', [NhapFileKetQuaCucController::class, 'cancel'])
        ->name('pdt.dat.nhap-ket-qua-cuc.cancel');

    Route::get('/phong-dao-tao/dat/phan-cong-hoc-vien', [DanhSachPhanCongHocVienController::class, 'index'])
        ->name('pdt.dat.phan-cong-hoc-vien');
    Route::post('/phong-dao-tao/dat/phan-cong-hoc-vien/them', [DanhSachPhanCongHocVienController::class, 'themPhanCong'])
        ->name('pdt.dat.phan-cong-hoc-vien.them');
    Route::post('/phong-dao-tao/dat/phan-cong-hoc-vien/xoa-theo-khoa', [DanhSachPhanCongHocVienController::class, 'destroyByCourse'])
        ->name('pdt.dat.phan-cong-hoc-vien.destroy-by-course');
    Route::post('/phong-dao-tao/dat/phan-cong-hoc-vien/{id}/xoa', [DanhSachPhanCongHocVienController::class, 'destroy'])
        ->whereNumber('id')
        ->name('pdt.dat.phan-cong-hoc-vien.destroy');

    Route::get('/phong-dao-tao/dat/giao-vien-day-thay', [GiaoVienDayThayController::class, 'index'])
        ->name('pdt.dat.giao-vien-day-thay');
    Route::post('/phong-dao-tao/dat/giao-vien-day-thay', [GiaoVienDayThayController::class, 'store'])
        ->name('pdt.dat.giao-vien-day-thay.store');
    Route::delete('/phong-dao-tao/dat/giao-vien-day-thay/{id}', [GiaoVienDayThayController::class, 'destroy'])
        ->name('pdt.dat.giao-vien-day-thay.destroy');
    Route::get('/phong-dao-tao/dat/giao-vien-day-thay/ap-dung-lich-xem-truoc', [GiaoVienDayThayController::class, 'previewApplyLich'])
        ->name('pdt.dat.giao-vien-day-thay.preview-apply-lich');
    Route::post('/phong-dao-tao/dat/giao-vien-day-thay/ap-dung-lich', [GiaoVienDayThayController::class, 'applyLich'])
        ->name('pdt.dat.giao-vien-day-thay.apply-lich');
    Route::post('/phong-dao-tao/dat/giao-vien-day-thay/{id}/ap-dung-lich', [GiaoVienDayThayController::class, 'applyKhaiBaoLich'])
        ->name('pdt.dat.giao-vien-day-thay.apply-khai-bao-lich');

    Route::get('/phong-dao-tao/dat/xe-day-thay', [XeDayThayController::class, 'index'])
        ->name('pdt.dat.xe-day-thay');
    Route::post('/phong-dao-tao/dat/xe-day-thay', [XeDayThayController::class, 'store'])
        ->name('pdt.dat.xe-day-thay.store');
    Route::delete('/phong-dao-tao/dat/xe-day-thay/{id}', [XeDayThayController::class, 'destroy'])
        ->name('pdt.dat.xe-day-thay.destroy');
    Route::get('/phong-dao-tao/dat/xe-day-thay/ap-dung-lich-xem-truoc', [XeDayThayController::class, 'previewApplyLich'])
        ->name('pdt.dat.xe-day-thay.preview-apply-lich');
    Route::post('/phong-dao-tao/dat/xe-day-thay/ap-dung-lich', [XeDayThayController::class, 'applyLich'])
        ->name('pdt.dat.xe-day-thay.apply-lich');
    Route::post('/phong-dao-tao/dat/xe-day-thay/{id}/ap-dung-lich', [XeDayThayController::class, 'applyKhaiBaoLich'])
        ->name('pdt.dat.xe-day-thay.apply-khai-bao-lich');

    Route::get('/phong-dao-tao/dat/nhap-phan-cong-hoc-vien', [NhapFilePhanCongHocVienController::class, 'create'])
        ->name('pdt.dat.nhap-phan-cong-hoc-vien');
    Route::post('/phong-dao-tao/dat/nhap-phan-cong-hoc-vien/luu', [NhapFilePhanCongHocVienController::class, 'saveManual'])
        ->name('pdt.dat.nhap-phan-cong-hoc-vien.save');
    Route::post('/phong-dao-tao/dat/nhap-phan-cong-hoc-vien', [NhapFilePhanCongHocVienController::class, 'store'])
        ->name('pdt.dat.nhap-phan-cong-hoc-vien.store');
    Route::get('/phong-dao-tao/dat/nhap-phan-cong-hoc-vien/xem-truoc', [NhapFilePhanCongHocVienController::class, 'preview'])
        ->name('pdt.dat.nhap-phan-cong-hoc-vien.preview');
    Route::post('/phong-dao-tao/dat/nhap-phan-cong-hoc-vien/xac-nhan', [NhapFilePhanCongHocVienController::class, 'confirm'])
        ->name('pdt.dat.nhap-phan-cong-hoc-vien.confirm');
    Route::get('/phong-dao-tao/dat/nhap-phan-cong-hoc-vien/huy', [NhapFilePhanCongHocVienController::class, 'cancel'])
        ->name('pdt.dat.nhap-phan-cong-hoc-vien.cancel');
});

Route::prefix('trung-tam')->name('trungtam.')->group(function () {
    Route::get('/giao-vien', [TrungTamDanhSachGiaoVienController::class, 'index'])
        ->name('giao-vien.danh-sach');
    Route::get('/giao-vien/gop', [GopGiaoVienController::class, 'create'])
        ->name('giao-vien.gop');
    Route::post('/giao-vien/gop', [GopGiaoVienController::class, 'store'])
        ->name('giao-vien.gop.store');
    Route::get('/xe-tap-lai', [TrungTamDanhSachXeTapLaiController::class, 'index'])
        ->name('xe-tap-lai.danh-sach');
});

Route::prefix('tuyen-sinh')->name('tuyensinh.')->group(function () {
    Route::prefix('cham-soc-hoc-vien')->name('cshv.')->group(function () {
        Route::get('/tien-do-cham-soc', [TuyenSinhChamSocHocVienController::class, 'tienDo'])
            ->name('tien-do');
        Route::get('/danh-sach-da-rut', [TuyenSinhChamSocHocVienController::class, 'daRut'])
            ->name('da-rut');
        Route::get('/danh-sach-da-rut/xuat-excel', [TuyenSinhChamSocHocVienController::class, 'exportDaRut'])
            ->name('da-rut.export');
        Route::get('/cap-nhat-danh-sach', [TuyenSinhChamSocHocVienController::class, 'capNhatDanhSach'])
            ->name('cap-nhat-danh-sach');
        Route::post('/cap-nhat-danh-sach/upload', [TuyenSinhChamSocHocVienController::class, 'upload'])
            ->name('cap-nhat-danh-sach.upload');
        Route::post('/cap-nhat-danh-sach/import', [TuyenSinhChamSocHocVienController::class, 'import'])
            ->name('cap-nhat-danh-sach.import');
        Route::get('/cap-nhat-danh-sach/huy-upload', [TuyenSinhChamSocHocVienController::class, 'cancelUpload'])
            ->name('cap-nhat-danh-sach.cancel-upload');
        Route::get('/tong-hop-danh-sach', [TuyenSinhChamSocHocVienController::class, 'tongHop'])
            ->name('tong-hop');
        Route::post('/tong-hop-danh-sach/xuat', [TuyenSinhChamSocHocVienController::class, 'tongHopXuat'])
            ->name('tong-hop.xuat');
        Route::get('/phan-cong-khoa', [TuyenSinhChamSocHocVienController::class, 'phanCongKhoa'])
            ->name('phan-cong-khoa');
        Route::post('/phan-cong-khoa', [TuyenSinhChamSocHocVienController::class, 'phanCongLuu'])
            ->name('phan-cong-khoa.luu');
        Route::get('/danh-sach-cham-soc', [TuyenSinhChamSocHocVienController::class, 'danhSach'])
            ->name('danh-sach');
        Route::get('/danh-sach-cham-soc/xuat-excel', [TuyenSinhChamSocHocVienController::class, 'export'])
            ->name('danh-sach.export');
        Route::get('/danh-sach-cham-soc/tai-anh', [TuyenSinhChamSocHocVienController::class, 'taiAnh'])
            ->name('danh-sach.tai-anh');
        Route::get('/danh-sach-cham-soc/{id}/log', [TuyenSinhChamSocHocVienController::class, 'logs'])
            ->whereNumber('id')
            ->name('danh-sach.logs');
        Route::put('/danh-sach-cham-soc/{id}', [TuyenSinhChamSocHocVienController::class, 'update'])
            ->whereNumber('id')
            ->name('danh-sach.update');
        Route::post('/danh-sach-cham-soc/{id}/anh', [TuyenSinhChamSocHocVienController::class, 'uploadAnh'])
            ->whereNumber('id')
            ->name('danh-sach.anh.store');
        Route::delete('/danh-sach-cham-soc/{id}/anh', [TuyenSinhChamSocHocVienController::class, 'xoaAnh'])
            ->whereNumber('id')
            ->name('danh-sach.anh.xoa');
        Route::get('/danh-sach-cham-soc/{id}/anh', [TuyenSinhChamSocHocVienController::class, 'xemAnh'])
            ->whereNumber('id')
            ->name('danh-sach.anh');
    });
});

Route::prefix('nhan-su')->name('nhansu.')->group(function () {
    Route::get('/quan-ly-nhan-vien', [NhanSuController::class, 'index'])
        ->name('quan-ly-nhan-vien.index');
    Route::get('/quan-ly-nhan-vien/thung-rac', [NhanSuController::class, 'trash'])
        ->name('quan-ly-nhan-vien.trash');
    Route::post('/quan-ly-nhan-vien', [NhanSuController::class, 'store'])
        ->name('quan-ly-nhan-vien.store');
    Route::get('/quan-ly-nhan-vien/{id}/sua', [NhanSuController::class, 'edit'])
        ->whereNumber('id')->name('quan-ly-nhan-vien.edit');
    Route::post('/quan-ly-nhan-vien/{id}/ho-so', [NhanSuController::class, 'storeDocument'])
        ->whereNumber('id')->name('quan-ly-nhan-vien.documents.store');
    Route::get('/quan-ly-nhan-vien/{id}/ho-so/{document}', [NhanSuController::class, 'downloadDocument'])
        ->whereNumber(['id', 'document'])->name('quan-ly-nhan-vien.documents.download');
    Route::delete('/quan-ly-nhan-vien/{id}/ho-so/{document}', [NhanSuController::class, 'destroyDocument'])
        ->whereNumber(['id', 'document'])->name('quan-ly-nhan-vien.documents.destroy');
    Route::put('/quan-ly-nhan-vien/{id}', [NhanSuController::class, 'update'])
        ->whereNumber('id')
        ->name('quan-ly-nhan-vien.update');
    Route::delete('/quan-ly-nhan-vien/{id}', [NhanSuController::class, 'destroy'])
        ->whereNumber('id')
        ->name('quan-ly-nhan-vien.destroy');
    Route::post('/quan-ly-nhan-vien/{id}/khoi-phuc', [NhanSuController::class, 'restore'])
        ->whereNumber('id')
        ->name('quan-ly-nhan-vien.restore');
    Route::delete('/quan-ly-nhan-vien/{id}/xoa-vinh-vien', [NhanSuController::class, 'forceDestroy'])
        ->whereNumber('id')
        ->name('quan-ly-nhan-vien.force-destroy');
});

Route::prefix('he-thong')->name('hethong.')->group(function () {
    Route::get('/nguoi-dung', [NguoiDungController::class, 'index'])
        ->name('nguoi-dung.index');
    Route::post('/nguoi-dung', [NguoiDungController::class, 'store'])
        ->name('nguoi-dung.store');
    Route::put('/nguoi-dung/{id}', [NguoiDungController::class, 'update'])
        ->whereNumber('id')
        ->name('nguoi-dung.update');
    Route::delete('/nguoi-dung/{id}', [NguoiDungController::class, 'destroy'])
        ->whereNumber('id')
        ->name('nguoi-dung.destroy');

    Route::get('/vai-tro', [VaiTroController::class, 'index'])
        ->name('vai-tro.index');
    Route::post('/vai-tro', [VaiTroController::class, 'store'])
        ->name('vai-tro.store');
    Route::put('/vai-tro/{id}', [VaiTroController::class, 'update'])
        ->whereNumber('id')
        ->name('vai-tro.update');
    Route::delete('/vai-tro/{id}', [VaiTroController::class, 'destroy'])
        ->whereNumber('id')
        ->name('vai-tro.destroy');

    Route::get('/vai-tro/phan-quyen', [PhanQuyenController::class, 'index'])
        ->name('phan-quyen.index');
    Route::put('/vai-tro/phan-quyen', [PhanQuyenController::class, 'update'])
        ->name('phan-quyen.update');
});

Route::prefix('pmgplxold')->name('pmgplxold.')->group(function () {
    Route::redirect('/', '/pmgplxold/danh-muc/hoc-vien');

    Route::get('/danh-muc/hoc-vien', [OldDanhSachHocVienController::class, 'index'])
        ->name('dm.hoc-vien.index');
    Route::match(['get', 'post'], '/danh-muc/hoc-vien/xuat-excel', [OldDanhSachHocVienController::class, 'export'])
        ->name('dm.hoc-vien.export');
});

foreach (['den' => 'cong-van-den', 'di' => 'cong-van-di', 'luu' => 'so-lap-luu'] as $loai => $slug) {
    Route::prefix("van-thu/$slug")->name("vanthu.$loai.")
        ->controller(\App\Http\Controllers\CongVanController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/thung-rac', 'index')->name('trash');
            Route::get('/{id}/lich-su', 'history')->whereNumber('id')->name('history');
            Route::post('/{id}/khoi-phuc', 'restore')->whereNumber('id')->name('restore');
            Route::get('/them', 'form')->name('create');
            Route::post('/', 'save')->name('store');
            Route::get('/{id}/sua', 'form')->whereNumber('id')->name('edit');
            Route::put('/{id}', 'save')->whereNumber('id')->name('update');
            Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            Route::get('/{id}/tep/{tep}', 'download')->whereNumber(['id', 'tep'])->name('download');
        });
}
