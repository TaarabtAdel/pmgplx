@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Tổng hợp danh sách chăm sóc')

@section('content')
    <div class="card card-panel">
        <div class="card-header">Chăm sóc học viên — tổng hợp xuất Excel</div>
        <div class="card-body">

            @if (session('error'))
                <div class="alert alert-danger py-2">{{ session('error') }}</div>
            @endif

            <p class="small text-muted mb-3">
                Chọn một hoặc nhiều khóa. File Excel: mỗi khóa một sheet, sắp xếp theo TT hồ sơ rồi họ tên.
            </p>

            <form method="POST" action="{{ route('tuyensinh.cshv.tong-hop.xuat') }}">
                @csrf
                <div class="form-group">
                    <label class="d-block mb-2">Khóa</label>
                    <div class="border rounded p-2 bg-light" style="max-height: 16rem; overflow: auto;">
                        <button type="button" class="btn btn-link btn-sm p-0 mb-2" id="cshv-khoa-all">Chọn tất cả</button>
                        <button type="button" class="btn btn-link btn-sm p-0 mb-2 ml-2" id="cshv-khoa-none">Bỏ chọn</button>
                        @foreach ($khoaOptions as $k)
                            <label class="d-block mb-1">
                                <input type="checkbox" name="khoas[]" value="{{ $k }}" class="cshv-khoa-chk">
                                {{ $k }}
                            </label>
                        @endforeach
                        @if ($khoaOptions->isEmpty())
                            <span class="text-muted small">Chưa có khóa trong dữ liệu.</span>
                        @endif
                    </div>
                </div>
                <button type="submit" class="btn btn-navy btn-sm" @disabled($khoaOptions->isEmpty())>
                    Xuất Excel tổng hợp
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var all = document.getElementById('cshv-khoa-all');
    var none = document.getElementById('cshv-khoa-none');
    if (all) all.addEventListener('click', function () {
        document.querySelectorAll('.cshv-khoa-chk').forEach(function (c) { c.checked = true; });
    });
    if (none) none.addEventListener('click', function () {
        document.querySelectorAll('.cshv-khoa-chk').forEach(function (c) { c.checked = false; });
    });
})();
</script>
@endpush