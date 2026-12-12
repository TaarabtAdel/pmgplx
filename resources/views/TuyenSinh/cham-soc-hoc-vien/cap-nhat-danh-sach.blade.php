@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Cập nhật danh sách chăm sóc')

@push('styles')
<style>
    .cshv-sheet-list { max-height: 14rem; overflow: auto; border: 1px solid #dee2e6; background: #fff; padding: .5rem .75rem; }
</style>
@endpush

@section('content')
    <div class="card card-panel" id="nhap-file">
        <div class="card-header">Chăm sóc học viên — cập nhật danh sách từ Excel</div>
        <div class="card-body">

            <p class="small text-muted mb-3">
                File Excel: <code>STT, NGÀY, HẠNG, KHÓA, HỌ TÊN, CCCD, SĐT, TUYỂN SINH</code>
                (+ <code>NGÀY SINH</code> / <code>ĐỊA CHỈ</code> nếu có). Nhiều sheet → chọn sheet trước khi nhập.
                Nhập lại theo <strong>CCCD + Khóa</strong>: cập nhật thông tin danh sách, <strong>không đổi</strong>
                trạng thái mời / hồ sơ / ghi chú. Cùng CCCD ở khóa khác sẽ được thêm thành bản ghi riêng.
            </p>

            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger py-2">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('tuyensinh.cshv.cap-nhat-danh-sach.upload') }}" enctype="multipart/form-data" class="form-row align-items-end mb-3">
                @csrf
                <div class="form-group col-md-6 mb-0">
                    <label for="file">File Excel (.xlsx)</label>
                    <input type="file" name="file" id="file" class="form-control-file" accept=".xlsx,.xls" required>
                </div>
                <div class="form-group col-md-3 mb-0">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Tải lên &amp; xem sheet</button>
                </div>
            </form>

            @if ($hasPendingFile && is_array($sheets))
                <form method="POST" action="{{ route('tuyensinh.cshv.cap-nhat-danh-sach.import') }}" class="border rounded p-3 bg-light">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Chọn sheet để nhập</strong>
                        <div>
                            <button type="button" class="btn btn-link btn-sm p-0 mr-2" id="cshv-sheet-all">Chọn tất cả</button>
                            <button type="button" class="btn btn-link btn-sm p-0" id="cshv-sheet-none">Bỏ chọn</button>
                        </div>
                    </div>
                    <div class="cshv-sheet-list mb-2">
                        @foreach ($sheets as $sh)
                            <label class="d-block mb-1">
                                <input type="checkbox" name="sheets[]" value="{{ $sh['index'] }}" class="cshv-sheet-chk" checked>
                                <code>{{ $sh['name'] }}</code>
                                <span class="text-muted small">(~{{ $sh['rows'] }} dòng dữ liệu)</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-navy btn-sm"
                            onclick="return confirm('Nhập các sheet đã chọn? CCCD trùng trong cùng khóa sẽ cập nhật thông tin; khác khóa sẽ thêm bản ghi riêng.');">
                        Nhập sheet đã chọn
                    </button>
                    <a href="{{ route('tuyensinh.cshv.cap-nhat-danh-sach.cancel-upload') }}" class="btn btn-outline-secondary btn-sm">Hủy file</a>
                </form>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var all = document.getElementById('cshv-sheet-all');
    var none = document.getElementById('cshv-sheet-none');
    if (all) all.addEventListener('click', function () {
        document.querySelectorAll('.cshv-sheet-chk').forEach(function (c) { c.checked = true; });
    });
    if (none) none.addEventListener('click', function () {
        document.querySelectorAll('.cshv-sheet-chk').forEach(function (c) { c.checked = false; });
    });
})();
</script>
@endpush