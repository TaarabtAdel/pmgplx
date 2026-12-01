@extends('PMGPLX.layouts.quan-ly')

@section('title', $item['title'])

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-white border py-2 small mb-3">
            <li class="breadcrumb-item"><a href="{{ route('qldtoto.index') }}">QLĐT Ô TÔ</a></li>
            @foreach (array_slice($duongDan, 1) as $buoc)
                <li class="breadcrumb-item">{{ $buoc }}</li>
            @endforeach
            <li class="breadcrumb-item active" aria-current="page">{{ $item['title'] }}</li>
        </ol>
    </nav>

    <div class="card card-panel">
        <div class="card-header">{{ $item['title'] }}</div>
        <div class="card-body">
            <div class="alert alert-info small py-2 mb-3">
                Điền form bên dưới → <strong>Xuất Word</strong> sẽ thay tên, hạng, khóa, số QĐ, ngày… vào mẫu
                <code>{{ basename($loaiMeta['goc']) }}</code>
                (B10 bìa · B1 QĐ lập · B2 thống kê · B6 định hạn · QĐ lưu).
            </div>

            @if (session('error'))
                <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2 small">
                    <ul class="mb-0 pl-3">
                        @foreach ($errors->all() as $msg)
                            <li>{{ $msg }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Chọn khóa để gợi ý hạng / ngày / số ĐK --}}
            <form method="GET" action="{{ route($routeIndex) }}" class="border rounded p-3 bg-light mb-3">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-8 mb-0">
                        <label for="ma_kh">Chọn khóa PMGPLX (gợi ý hạng, số khóa, ngày KG/BG)</label>
                        <select class="form-control form-control-sm" id="ma_kh" name="ma_kh">
                            <option value="">— Không chọn, điền tay —</option>
                            @foreach ($khoaOptions as $kh)
                                <option value="{{ $kh->MaKH }}" @selected($maKh === $kh->MaKH)>
                                    {{ $kh->TenKH }} ({{ $kh->MaKH }})
                                    @if ($kh->HangDT) — {{ $kh->HangDT }} @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2 mb-0">
                        <button type="submit" class="btn btn-sm btn-outline-primary btn-block">Nạp gợi ý</button>
                    </div>
                </div>
            </form>

            @php $v = fn (string $key) => old($key, $form[$key] ?? ''); @endphp

            <form method="POST" action="{{ route($routeExport) }}" id="form-luu-tru-ho-so">
                @csrf
                <input type="hidden" name="loai" value="{{ $loai }}">
                <input type="hidden" name="ma_kh" value="{{ $v('ma_kh') }}">

                <h6 class="font-weight-bold text-uppercase small text-muted mb-2">1. Hạng · khóa (thay vào mẫu)</h6>
                <div class="form-row">
                    <div class="form-group col-md-2">
                        <label for="hang">Hạng ĐT <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="hang" name="hang"
                               value="{{ $v('hang') }}" required maxlength="40" placeholder="C1 / B / B.01">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="khoa_so">Số khóa <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="khoa_so" name="khoa_so"
                               value="{{ $v('khoa_so') }}" required maxlength="20" placeholder="06">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="hang_khoa">Mã in (Hạng+Khóa)</label>
                        <input type="text" class="form-control form-control-sm" id="hang_khoa" name="hang_khoa"
                               value="{{ $v('hang_khoa') }}" maxlength="40" placeholder="C1K06">
                        <small class="form-text text-muted">VD: C1K06, B01K39</small>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="tap_so">Tập số <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="tap_so" name="tap_so"
                               value="{{ $v('tap_so') }}" required maxlength="10">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="so_dang_ky">Số đăng ký <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="so_dang_ky" name="so_dang_ky"
                               value="{{ $v('so_dang_ky') }}" required maxlength="40" placeholder="{{ $loaiMeta['prefix'] }}26…">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="so_luu_tru">Số lưu trữ <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="so_luu_tru" name="so_luu_tru"
                               value="{{ $v('so_luu_tru') }}" required maxlength="50" placeholder="NL- …">
                    </div>
                </div>

                <h6 class="font-weight-bold text-uppercase small text-muted mb-2 mt-2">2. Ngày · số QĐ</h6>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label for="ngay_dang_ky">Ngày đăng ký / lập <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="ngay_dang_ky" name="ngay_dang_ky"
                               value="{{ $v('ngay_dang_ky') }}" required>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="ngay_nop_luu">Ngày nộp lưu / kết thúc <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="ngay_nop_luu" name="ngay_nop_luu"
                               value="{{ $v('ngay_nop_luu') }}" required>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="so_qd_lap">Số QĐ lập <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="so_qd_lap" name="so_qd_lap"
                                   value="{{ $v('so_qd_lap') }}" required inputmode="numeric">
                            <div class="input-group-append"><span class="input-group-text">/QĐ-TTML</span></div>
                        </div>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="so_qd_luu">Số QĐ lưu <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="so_qd_luu" name="so_qd_luu"
                                   value="{{ $v('so_qd_luu') }}" required inputmode="numeric">
                            <div class="input-group-append"><span class="input-group-text">/QĐ-TTML</span></div>
                        </div>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="so_ho_so">Số hồ sơ (B6)</label>
                        <input type="text" class="form-control form-control-sm" id="so_ho_so" name="so_ho_so"
                               value="{{ $v('so_ho_so') }}" maxlength="40">
                    </div>
                </div>

                <h6 class="font-weight-bold text-uppercase small text-muted mb-2 mt-2">3. Người ký · lập · nộp lưu</h6>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label for="lanh_dao">Lãnh đạo ký QĐ <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="lanh_dao" name="lanh_dao"
                               value="{{ $v('lanh_dao') }}" required maxlength="80">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="chuc_vu_lanh_dao">Chức vụ lãnh đạo</label>
                        <input type="text" class="form-control form-control-sm" id="chuc_vu_lanh_dao" name="chuc_vu_lanh_dao"
                               value="{{ $v('chuc_vu_lanh_dao') }}" maxlength="80">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="giao_vien">GV/NV lập hồ sơ <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="giao_vien" name="giao_vien"
                               value="{{ $v('giao_vien') }}" required maxlength="80">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="chuc_vu_gv">Chức vụ GV/NV</label>
                        <input type="text" class="form-control form-control-sm" id="chuc_vu_gv" name="chuc_vu_gv"
                               value="{{ $v('chuc_vu_gv') }}" maxlength="80">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label for="nguoi_dang_ky">Người đăng ký (bìa)</label>
                        <input type="text" class="form-control form-control-sm" id="nguoi_dang_ky" name="nguoi_dang_ky"
                               value="{{ $v('nguoi_dang_ky') }}" maxlength="80">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="nguoi_nop_luu">Người nộp lưu (bìa)</label>
                        <input type="text" class="form-control form-control-sm" id="nguoi_nop_luu" name="nguoi_nop_luu"
                               value="{{ $v('nguoi_nop_luu') }}" maxlength="80">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="phong">Phòng / Tổ</label>
                        <input type="text" class="form-control form-control-sm" id="phong" name="phong"
                               value="{{ $v('phong') }}" maxlength="80">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="ly_do_ket_thuc">Lý do kết thúc</label>
                        <input type="text" class="form-control form-control-sm" id="ly_do_ket_thuc" name="ly_do_ket_thuc"
                               value="{{ $v('ly_do_ket_thuc') }}" maxlength="120">
                    </div>
                </div>

                <h6 class="font-weight-bold text-uppercase small text-muted mb-2 mt-2">4. Bảo quản · thống kê</h6>
                <div class="form-row">
                    <div class="form-group col-md-2">
                        <label for="thoi_han_nam">Thời hạn (năm)</label>
                        <input type="number" class="form-control form-control-sm" id="thoi_han_nam" name="thoi_han_nam"
                               value="{{ $v('thoi_han_nam') }}" min="1" max="20">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="tinh_trang_ho_so">Tình trạng hồ sơ</label>
                        <input type="text" class="form-control form-control-sm" id="tinh_trang_ho_so" name="tinh_trang_ho_so"
                               value="{{ $v('tinh_trang_ho_so') }}" maxlength="80">
                    </div>
                    @if ($loai === 'ktm')
                        <div class="form-group col-md-2">
                            <label for="tong_so">Tổng số bài / hồ sơ</label>
                            <input type="text" class="form-control form-control-sm" id="tong_so" name="tong_so"
                                   value="{{ $v('tong_so') }}" maxlength="20">
                        </div>
                        <div class="form-group col-md-2">
                            <label for="tu_den">Từ số → đến số</label>
                            <input type="text" class="form-control form-control-sm" id="tu_den" name="tu_den"
                                   value="{{ $v('tu_den') }}" maxlength="40" placeholder="1- 48">
                        </div>
                    @elseif ($loai === 'so-sach')
                        <div class="form-group col-md-2">
                            <label for="tong_so">Tổng số sổ</label>
                            <input type="text" class="form-control form-control-sm" id="tong_so" name="tong_so"
                                   value="{{ $v('tong_so') }}" maxlength="20">
                        </div>
                    @endif
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-navy">Xuất Word — {{ $loaiMeta['label'] }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var hang = document.getElementById('hang');
    var khoa = document.getElementById('khoa_so');
    var hangKhoa = document.getElementById('hang_khoa');
    var soDk = document.getElementById('so_dang_ky');
    var soLuu = document.getElementById('so_luu_tru');
    var soHs = document.getElementById('so_ho_so');
    var ngayDk = document.getElementById('ngay_dang_ky');
    var gv = document.getElementById('giao_vien');
    var ndk = document.getElementById('nguoi_dang_ky');
    var nnl = document.getElementById('nguoi_nop_luu');
    var loai = @json($loai);
    var prefix = @json($loaiMeta['prefix'] ?? 'QL');

    function pad2(s) {
        s = String(s || '').replace(/\D/g, '') || '0';
        return s.length >= 2 ? s.slice(-2) : ('0' + s).slice(-2);
    }
    function hangCode(h) {
        return String(h || '').toUpperCase().replace(/[\s._-]+/g, '');
    }
    function syncMa() {
        var hc = hangCode(hang && hang.value);
        var kp = pad2(khoa && khoa.value);
        if (!hc) return;
        var hk = hc + 'K' + kp;
        if (hangKhoa) hangKhoa.value = hk;
        var yy = '26';
        if (ngayDk && ngayDk.value && ngayDk.value.length >= 4) yy = ngayDk.value.slice(2, 4);
        var dk = prefix + yy + hk;
        if (soDk) soDk.value = dk;
        if (soLuu) soLuu.value = 'NL- ' + dk;
        if (soHs) soHs.value = loai === 'ktm' ? ('KT' + hk) : dk;
    }
    function syncNguoi() {
        if (!gv) return;
        if (ndk && (!ndk.dataset.touched || ndk.value === '')) ndk.value = gv.value;
        if (nnl && (!nnl.dataset.touched || nnl.value === '')) nnl.value = gv.value;
    }
    [hang, khoa, ngayDk].forEach(function (el) {
        if (!el) return;
        el.addEventListener('change', syncMa);
        el.addEventListener('input', syncMa);
    });
    if (gv) {
        gv.addEventListener('input', syncNguoi);
        gv.addEventListener('change', syncNguoi);
    }
    [ndk, nnl].forEach(function (el) {
        if (!el) return;
        el.addEventListener('input', function () { el.dataset.touched = '1'; });
    });
})();
</script>
@endpush
