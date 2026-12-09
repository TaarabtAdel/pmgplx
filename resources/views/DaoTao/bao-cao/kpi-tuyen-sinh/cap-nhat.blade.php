@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Cập nhật KPI theo ngày')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker.min.css">
    <style>
        .kpi-ngay-group { width: 11.5rem; }
        .datepicker { font-size: .875rem; }
        .datepicker table tr td, .datepicker table tr th { width: 2rem; height: 2rem; }
    </style>
@endpush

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
            <form method="GET" id="form-chon-ngay" action="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.cap-nhat') }}" class="form-inline mb-3">
                <input type="hidden" name="nam" value="{{ $nam }}">
                <input type="hidden" name="quy" value="{{ $quy }}">
                <label class="mr-2 font-weight-bold" for="ngay-hien">Ngày</label>
                <div class="input-group input-group-sm kpi-ngay-group mr-2">
                    <input type="text" id="ngay-hien" class="form-control" autocomplete="off" placeholder="dd/mm/yyyy"
                           data-iso="{{ $ngay }}" data-min="{{ $tuNgay }}" data-max="{{ $denNgay }}">
                    <input type="hidden" name="ngay" id="ngay-chon" value="{{ $ngay }}">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-outline-secondary" id="ngay-mo" title="Chọn ngày">Lịch</button>
                    </div>
                </div>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/js/bootstrap-datepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/locales/bootstrap-datepicker.vi.min.js"></script>
<script>
(function () {
    var hien = document.getElementById('ngay-hien');
    var an = document.getElementById('ngay-chon');
    var form = document.getElementById('form-chon-ngay');
    if (hien && an && window.jQuery && jQuery.fn.datepicker) {
        function iso(d) {
            var m = d.getMonth() + 1;
            var day = d.getDate();
            return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
        }
        function tuNgay(s) {
            var p = (s || '').split('-');
            if (p.length !== 3) return undefined;
            return new Date(+p[0], +p[1] - 1, +p[2]);
        }
        var $hien = jQuery(hien);
        $hien.datepicker({
            format: 'dd/mm/yyyy',
            language: 'vi',
            autoclose: true,
            todayHighlight: true,
            todayBtn: 'linked',
            orientation: 'bottom auto',
            startDate: tuNgay(hien.getAttribute('data-min')),
            endDate: tuNgay(hien.getAttribute('data-max')),
            container: 'body'
        });
        var goc = hien.getAttribute('data-iso') || '';
        if (/^\d{4}-\d{2}-\d{2}$/.test(goc)) {
            var p = goc.split('-');
            $hien.datepicker('setDate', new Date(+p[0], +p[1] - 1, +p[2]));
        }
        $hien.on('changeDate', function (e) {
            if (!e.date) return;
            var moi = iso(e.date);
            if (moi === an.value) return;
            an.value = moi;
            if (form) form.submit();
        });
        var mo = document.getElementById('ngay-mo');
        if (mo) mo.addEventListener('click', function () { $hien.datepicker('show'); });
    }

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
