@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Nhập kết quả tốt nghiệp vào phần mềm cũ')

@section('content')
    <div class="card card-panel">
        <div class="card-header">Nhập kết quả tốt nghiệp vào phần mềm cũ</div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="alert alert-info">
                Upload file Excel <strong>kèm theo Quyết định hoàn thành khoá</strong>
                (vd. <code>kem-quyet-dinh-hoan-thanh-….xlsx</code> xuất từ QLĐT).
                Hệ thống xem trước toàn bộ dòng, đối chiếu <strong>Số CCCD</strong> (cột E) với học viên trên
                <strong>PMGPLX bản cũ</strong>, rồi ghi:
                <ul class="mb-0 mt-2 small">
                    <li><code>SoCCN</code> ← cột G (vd. <code>B.01-1604</code>); <code>SoGiayCNTN</code> ← tách 2 ô PM cũ (<code>B.01-|1604</code>)</li>
                    <li><code>SoSoTN</code> = <code>01</code> (số sổ CNTN mặc định) · <code>SoQuyetDinhTN</code> ← số QĐ dòng A2 (vd. <code>884/QĐ-TTML</code>)</li>
                    <li><code>NgayVaoSoTN</code> + <code>NgayRaQDTN</code> + <code>NgayInGiayTN</code> ← cùng ngày trên dòng kèm QĐ (vd. 22/11/2026)</li>
                    <li><code>TT_XuLy</code> = <code>09</code> (đạt tốt nghiệp)</li>
                    <li>Cột F «Số GCN HT» chỉ xem trước, <strong>không ghi</strong> vào PM cũ</li>
                </ul>
            </div>

            <form method="POST" action="{{ route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="form-group col-md-6 px-0">
                    <label for="file">Chọn file Excel</label>
                    <input type="file" name="file" id="file" class="form-control-file"
                           accept=".xls,.xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                           required>
                    @error('file')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-navy btn-lg">Xem trước dữ liệu</button>
            </form>
        </div>
    </div>
@endsection
