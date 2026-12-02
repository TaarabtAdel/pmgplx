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
                <div class="mb-2">
                    <button type="button" class="btn btn-link btn-sm p-0" id="cshv-khoa-all">Chọn tất cả</button>
                    <button type="button" class="btn btn-link btn-sm p-0 ml-2" id="cshv-khoa-none">Bỏ chọn</button>
                </div>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:2.5rem" class="text-center">
                                    <span class="sr-only">Chọn</span>
                                </th>
                                <th>Tên khoá</th>
                                <th class="text-center" style="width:8rem">Số học viên</th>
                                <th>Nhân viên phụ trách</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bangKhoa as $row)
                                <tr>
                                    <td class="text-center align-middle">
                                        <input type="checkbox"
                                               name="khoas[]"
                                               value="{{ $row['khoa'] }}"
                                               class="cshv-khoa-chk">
                                    </td>
                                    <td class="align-middle"><strong>{{ $row['khoa'] }}</strong></td>
                                    <td class="text-center align-middle">{{ number_format($row['so_hv']) }}</td>
                                    <td class="align-middle">
                                        @if (($row['nhan_vien'] ?? []) !== [])
                                            {{ implode(', ', $row['nhan_vien']) }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-muted text-center py-4">Chưa có khóa trong dữ liệu.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-navy btn-sm" @disabled($bangKhoa === [])>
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
