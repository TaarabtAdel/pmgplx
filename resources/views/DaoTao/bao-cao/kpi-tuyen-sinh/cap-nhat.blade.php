@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Cập nhật KPI theo ngày')

@section('content')
    @include('DaoTao.bao-cao.kpi-tuyen-sinh.partials.nav', ['tab' => 'cap-nhat', 'nam' => $nam, 'quy' => $quy])

    @include('DaoTao.bao-cao.kpi-tuyen-sinh.partials.loc-quy', [
        'action' => route('daotao.pdt.bc.kpi-tuyen-sinh.cap-nhat'),
        'nam' => $nam,
        'quy' => $quy,
        'namOptions' => $namOptions,
        'hidden' => ['ngay' => $ngay],
    ])

    @if (session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card card-panel">
        <div class="card-header d-flex align-items-center flex-wrap">
            <span class="mr-auto">Cập nhật số hồ sơ — Quý {{ $quyNhan }}/{{ $nam }}</span>
            <span class="small text-muted">Khoảng quý: {{ \Carbon\Carbon::parse($tuNgay)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($denNgay)->format('d/m/Y') }}</span>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.cap-nhat') }}" class="form-inline mb-3">
                <input type="hidden" name="nam" value="{{ $nam }}">
                <input type="hidden" name="quy" value="{{ $quy }}">
                <label class="mr-2 font-weight-bold" for="ngay-chon">Ngày</label>
                <input type="date" name="ngay" id="ngay-chon" class="form-control form-control-sm mr-2"
                       value="{{ $ngay }}" min="{{ $tuNgay }}" max="{{ $denNgay }}"
                       onchange="this.form.submit()">
                <button type="submit" class="btn btn-sm btn-outline-primary">Chọn</button>
            </form>

            <div class="mb-3">
                <span class="badge badge-{{ $dat ? 'success' : 'danger' }} p-2">
                    Tổng ngày: <strong>{{ $tongNgay }}</strong>
                    / mục tiêu {{ $mucTieuNgay }}
                    — {{ $mucTieuNgay <= 0 ? 'Chưa có mục tiêu' : ($dat ? 'Đạt' : 'Không đạt') }}
                </span>
            </div>

            <form method="POST" action="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.cap-nhat.store') }}">
                @csrf
                <input type="hidden" name="nam" value="{{ $nam }}">
                <input type="hidden" name="quy" value="{{ $quy }}">
                <input type="hidden" name="ngay" value="{{ $ngay }}">

                <div class="table-responsive">
                    <table class="table table-bordered table-sm" style="max-width: 32rem;">
                        <thead class="thead-light">
                        <tr>
                            <th>Ban</th>
                            <th style="width: 8rem;">Mục tiêu / ngày</th>
                            <th style="width: 9rem;">Thực nhận</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($bans as $key => $ten)
                            <tr>
                                <td>{{ $ten }}</td>
                                <td class="text-right text-muted">{{ $phanBo[$key] }}</td>
                                <td>
                                    <input type="number" min="0" max="9999" step="1"
                                           class="form-control form-control-sm text-right o-so"
                                           name="so[{{ $key }}]"
                                           value="{{ old('so.'.$key, $soTheoBan[$key]) }}"
                                           required>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            <th>Tổng</th>
                            <th class="text-right">{{ $mucTieuNgay }}</th>
                            <th class="text-right" id="tong-thuc">{{ $tongNgay }}</th>
                        </tr>
                        </tfoot>
                    </table>
                </div>

                <button type="submit" class="btn btn-primary btn-sm">Lưu</button>
                <button type="submit" name="sang_hom_sau" value="1" class="btn btn-success btn-sm">Lưu &amp; sang ngày tiếp</button>
                <a href="{{ route('daotao.pdt.bc.kpi-tuyen-sinh', ['nam' => $nam, 'quy' => $quy]) }}" class="btn btn-outline-secondary btn-sm">Về tổng quan</a>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var inputs = document.querySelectorAll('.o-so');
    var tongEl = document.getElementById('tong-thuc');
    function recalc() {
        var tong = 0;
        inputs.forEach(function (el) { tong += Math.max(0, parseInt(el.value, 10) || 0); });
        if (tongEl) tongEl.textContent = tong;
    }
    inputs.forEach(function (el) { el.addEventListener('input', recalc); });
})();
</script>
@endpush
