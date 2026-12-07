@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Phân bổ KPI theo ban')

@section('content')
    @include('DaoTao.bao-cao.kpi-tuyen-sinh.partials.nav', ['tab' => 'phan-bo', 'nam' => $nam, 'quy' => $quy])

    @include('DaoTao.bao-cao.kpi-tuyen-sinh.partials.loc-quy', [
        'action' => route('daotao.pdt.bc.kpi-tuyen-sinh.phan-bo'),
        'nam' => $nam,
        'quy' => $quy,
        'namOptions' => $namOptions,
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
        <div class="card-header">
            Phân bổ mục tiêu / ngày — Quý {{ $quyNhan }}/{{ $nam }}
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3">
                Danh sách ban cố định. <strong>Mục tiêu mỗi ngày</strong> = tổng các ô bên dưới.
                <strong>KPI cả quý</strong> = mục tiêu mỗi ngày × {{ \App\Support\DaoTao\KpiTuyenSinh::KPI_SO_NGAY }}.
            </p>

            <form method="POST" action="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.phan-bo.store') }}" id="form-phan-bo">
                @csrf
                <input type="hidden" name="nam" value="{{ $nam }}">
                <input type="hidden" name="quy" value="{{ $quy }}">

                <div class="table-responsive">
                    <table class="table table-bordered table-sm" style="max-width: 36rem;">
                        <thead class="thead-light">
                        <tr>
                            <th>Ban</th>
                            <th style="width: 8rem;">Mục tiêu / ngày</th>
                            <th style="width: 7rem;">%</th>
                            <th style="width: 9rem;">KPI quý</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($bans as $key => $ten)
                            <tr>
                                <td>{{ $ten }}</td>
                                <td>
                                    <input type="number" min="0" max="999" step="1"
                                           class="form-control form-control-sm text-right o-phan-bo"
                                           name="phan_bo[{{ $key }}]"
                                           value="{{ old('phan_bo.'.$key, $phanBo[$key]) }}"
                                           required>
                                </td>
                                <td class="text-right o-pct" data-key="{{ $key }}">—</td>
                                <td class="text-right o-kpi" data-key="{{ $key }}">—</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            <th>Tổng (mục tiêu mỗi ngày)</th>
                            <th class="text-right" id="tong-ngay">{{ $mucTieuNgay }}</th>
                            <th class="text-right">100%</th>
                            <th class="text-right" id="tong-kpi">{{ number_format($kpiCaQuy, 0, ',', '.') }}</th>
                        </tr>
                        </tfoot>
                    </table>
                </div>

                <button type="submit" class="btn btn-primary btn-sm">Lưu phân bổ</button>
                <a href="{{ route('daotao.pdt.bc.kpi-tuyen-sinh', ['nam' => $nam, 'quy' => $quy]) }}" class="btn btn-outline-secondary btn-sm">Về tổng quan</a>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var KPI_SO_NGAY = {{ \App\Support\DaoTao\KpiTuyenSinh::KPI_SO_NGAY }};
    var inputs = document.querySelectorAll('.o-phan-bo');
    function fmt(n) { return (n || 0).toLocaleString('vi-VN'); }
    function recalc() {
        var tong = 0;
        inputs.forEach(function (el) { tong += Math.max(0, parseInt(el.value, 10) || 0); });
        document.getElementById('tong-ngay').textContent = tong;
        document.getElementById('tong-kpi').textContent = fmt(tong * KPI_SO_NGAY);
        inputs.forEach(function (el) {
            var key = el.name.match(/\[(.+)\]/)[1];
            var v = Math.max(0, parseInt(el.value, 10) || 0);
            var pct = tong > 0 ? (v * 100 / tong) : 0;
            var pctEl = document.querySelector('.o-pct[data-key="' + key + '"]');
            var kpiEl = document.querySelector('.o-kpi[data-key="' + key + '"]');
            if (pctEl) pctEl.textContent = pct.toFixed(1).replace('.', ',') + '%';
            if (kpiEl) kpiEl.textContent = fmt(v * KPI_SO_NGAY);
        });
    }
    inputs.forEach(function (el) { el.addEventListener('input', recalc); });
    recalc();
})();
</script>
@endpush
