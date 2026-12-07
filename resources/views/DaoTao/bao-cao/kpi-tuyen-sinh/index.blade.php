@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Bảng KPI Tuyển sinh')

@push('styles')
<style>
    .kpi-ts-wrap {
        --kpi-navy: #0b2a4a;
        --kpi-navy-2: #13406e;
        --kpi-gold: #e8b923;
        --kpi-ok: #1f8a4c;
        --kpi-bad: #c62828;
        background: #f3f6fa;
        border: 1px solid #c5d0dc;
        border-radius: .35rem;
        overflow: hidden;
    }
    .kpi-ts-hero {
        background: linear-gradient(120deg, var(--kpi-navy) 0%, var(--kpi-navy-2) 60%, #0a3d66 100%);
        color: #fff;
        text-align: center;
        padding: 1.1rem 1rem .95rem;
    }
    .kpi-ts-hero .brand { font-size: .85rem; opacity: .9; margin-bottom: .25rem; }
    .kpi-ts-hero h1 {
        font-size: 1.35rem; font-weight: 800; letter-spacing: .04em;
        margin: 0 0 .35rem; text-transform: uppercase; color: var(--kpi-gold);
    }
    .kpi-ts-hero .slogan { font-size: .9rem; font-style: italic; opacity: .92; }
    .kpi-ts-body { padding: 1rem; }
    .kpi-ts-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
        gap: .65rem;
        margin-bottom: 1rem;
    }
    .kpi-ts-card {
        background: #fff;
        border: 1px solid #d5dee8;
        border-radius: .3rem;
        padding: .65rem .75rem;
        text-align: center;
    }
    .kpi-ts-card .label { font-size: .72rem; text-transform: uppercase; color: #5a6b7a; font-weight: 700; letter-spacing: .03em; }
    .kpi-ts-card .value { font-size: 1.45rem; font-weight: 800; color: var(--kpi-navy); line-height: 1.2; }
    .kpi-ts-card .sub { font-size: .75rem; color: #6c757d; }
    .kpi-ts-card.ban .value { font-size: 1.15rem; }
    .kpi-ts-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 17rem;
        gap: 1rem;
        align-items: start;
    }
    @media (max-width: 991px) {
        .kpi-ts-grid { grid-template-columns: 1fr; }
    }
    .kpi-ts-table-wrap {
        background: #fff;
        border: 1px solid #d5dee8;
        border-radius: .3rem;
        max-height: 36rem;
        overflow: auto;
    }
    .kpi-ts-table { margin: 0; font-size: .85rem; }
    .kpi-ts-table thead th {
        position: sticky; top: 0; z-index: 1;
        background: var(--kpi-navy); color: #fff; white-space: nowrap;
        font-weight: 700; border-color: #1a3f66;
    }
    .kpi-ts-table tfoot td {
        position: sticky; bottom: 0;
        background: #e8eef5; font-weight: 700;
    }
    .kpi-ts-table td, .kpi-ts-table th { vertical-align: middle; text-align: center; }
    .kpi-ts-table td.ngay { text-align: left; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .kpi-ts-table tbody tr { cursor: pointer; }
    .kpi-ts-table tbody tr:hover { background-color: #f3f7fb; }
    .kpi-ts-table tbody tr.hom-nay { background-color: #fff3cd !important; }
    .kpi-ts-table tbody tr.hom-nay td.ngay { font-weight: 800; color: #0b2a4a; }
    .kpi-ts-table tbody tr.hom-nay td.ngay::after {
        content: ' · hôm nay';
        font-weight: 600;
        font-size: .72rem;
        color: #856404;
    }
    .kpi-ts-table tbody tr.selected { background-color: #dcf2e1 !important; color: #212529; }
    .kpi-ts-table tbody tr.selected td { box-shadow: inset 0 1px 0 #b7e1c1, inset 0 -1px 0 #b7e1c1; }
    .kpi-ts-table tbody tr.hom-nay.selected { background-color: #d4edda !important; }
    .kpi-ts-badge-ok { color: var(--kpi-ok); font-weight: 700; }
    .kpi-ts-badge-bad { color: var(--kpi-bad); font-weight: 700; }
    .kpi-ts-side { display: grid; gap: .75rem; }
    .kpi-ts-panel {
        background: #fff;
        border: 1px solid #d5dee8;
        border-radius: .3rem;
        padding: .85rem .9rem;
    }
    .kpi-ts-panel h3 {
        font-size: .85rem; text-transform: uppercase; letter-spacing: .04em;
        color: var(--kpi-navy); font-weight: 800; margin: 0 0 .65rem;
        border-bottom: 2px solid var(--kpi-gold); padding-bottom: .35rem;
    }
    .kpi-ts-gauge {
        --p: 0;
        width: 8.5rem; height: 8.5rem; margin: .25rem auto .5rem;
        border-radius: 50%;
        background: conic-gradient(var(--kpi-ok) calc(var(--p) * 1%), #dde5ee 0);
        display: grid; place-items: center;
        box-shadow: inset 0 0 0 .55rem #fff;
    }
    .kpi-ts-gauge .inner {
        width: 5.6rem; height: 5.6rem; border-radius: 50%;
        background: #fff; display: grid; place-items: center; text-align: center;
    }
    .kpi-ts-gauge .pct { font-size: 1.35rem; font-weight: 800; color: var(--kpi-navy); line-height: 1.1; }
    .kpi-ts-gauge .pct-sub { font-size: .68rem; color: #6c757d; }
    .kpi-ts-rank { margin: 0; padding: 0; list-style: none; }
    .kpi-ts-rank li { margin-bottom: .55rem; }
    .kpi-ts-rank .meta { display: flex; justify-content: space-between; font-size: .78rem; margin-bottom: .15rem; }
    .kpi-ts-rank .bar {
        height: .55rem; background: #e6ecf2; border-radius: 99px; overflow: hidden;
    }
    .kpi-ts-rank .bar > span {
        display: block; height: 100%; background: linear-gradient(90deg, #1f6fb2, #e8b923);
        border-radius: 99px;
    }
    .kpi-ts-note {
        font-size: .78rem; color: #5a6b7a; background: #fff;
        border: 1px dashed #c5d0dc; border-radius: .3rem; padding: .65rem .75rem; margin-top: 1rem;
    }
</style>
@endpush

@section('content')
    @include('DaoTao.bao-cao.kpi-tuyen-sinh.partials.nav', ['tab' => 'tong-quan', 'nam' => $baoCao['nam'], 'quy' => $baoCao['quy']])

    @include('DaoTao.bao-cao.kpi-tuyen-sinh.partials.loc-quy', [
        'action' => route('daotao.pdt.bc.kpi-tuyen-sinh'),
        'nam' => $baoCao['nam'],
        'quy' => $baoCao['quy'],
        'namOptions' => $namOptions,
    ])

    @if (session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif

    <div class="kpi-ts-wrap">
        <div class="kpi-ts-hero">
            <div class="brand">Trung tâm đào tạo · Sát hạch lái xe Mạnh Linh</div>
            <h1>Bảng KPI Tuyển sinh hằng ngày — Quý {{ $baoCao['quy_nhan'] }}/{{ $baoCao['nam'] }}</h1>
            <div class="slogan">Cùng nỗ lực vì mục tiêu chung!</div>
        </div>

        <div class="kpi-ts-body">
            <div class="kpi-ts-summary">
                <div class="kpi-ts-card">
                    <div class="label">Mục tiêu mỗi ngày</div>
                    <div class="value">{{ number_format($baoCao['muc_tieu_moi_ngay'], 0, ',', '.') }}</div>
                    <div class="sub">hồ sơ / ngày</div>
                </div>
                <div class="kpi-ts-card">
                    <div class="label">KPI cả quý</div>
                    <div class="value">{{ number_format($baoCao['kpi_ca_quy'], 0, ',', '.') }}</div>
                    <div class="sub">= mục tiêu ngày × {{ \App\Support\DaoTao\KpiTuyenSinh::KPI_SO_NGAY }}</div>
                </div>
                @foreach ($baoCao['bans'] as $key => $ten)
                    <div class="kpi-ts-card ban">
                        <div class="label">{{ $ten }}</div>
                        <div class="value">{{ $baoCao['phan_bo'][$key] }}/ngày</div>
                        <div class="sub">{{ $baoCao['phan_tram_phan_bo'][$key] }}% · KPI quý {{ number_format($baoCao['kpi_ban_quy'][$key], 0, ',', '.') }}</div>
                    </div>
                @endforeach
            </div>

            <div class="kpi-ts-grid">
                <div class="kpi-ts-table-wrap">
                    <table class="table table-sm table-bordered kpi-ts-table mb-0">
                        <thead>
                        <tr>
                            <th>Ngày</th>
                            @foreach ($baoCao['bans'] as $ten)
                                <th>{{ $ten }}</th>
                            @endforeach
                            <th>Tổng thực nhận</th>
                            <th>Kết quả</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php $homNay = now()->toDateString(); @endphp
                        @foreach ($baoCao['hang'] as $row)
                            <tr data-ngay="{{ $row['ngay'] }}" class="{{ $row['ngay'] === $homNay ? 'hom-nay' : '' }}">
                                <td class="ngay">{{ $row['ngay_hien_thi'] }}</td>
                                @foreach ($baoCao['bans'] as $key => $_)
                                    <td>{{ $row['theo_ban'][$key] }}</td>
                                @endforeach
                                <td><strong>{{ $row['tong'] }}</strong></td>
                                <td>
                                    @if ($row['dat'] === true)
                                        <span class="kpi-ts-badge-ok">✓ Đạt</span>
                                    @elseif ($row['dat'] === false)
                                        <span class="kpi-ts-badge-bad">✗ Không đạt</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            <td class="ngay">Tổng Quý {{ $baoCao['quy_nhan'] }}</td>
                            @foreach ($baoCao['bans'] as $key => $_)
                                <td>{{ number_format($baoCao['tong_theo_ban'][$key], 0, ',', '.') }}</td>
                            @endforeach
                            <td>{{ number_format($baoCao['tong_ho_so_quy'], 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="kpi-ts-side">
                    <div class="kpi-ts-panel">
                        <h3>Tổng hợp kết quả</h3>
                        <div class="text-center mb-2">
                            <div class="small text-muted">Tổng số hồ sơ Quý {{ $baoCao['quy_nhan'] }}</div>
                            <div style="font-size:1.25rem;font-weight:800;color:#0b2a4a;">
                                {{ number_format($baoCao['tong_ho_so_quy'], 0, ',', '.') }}
                                <span style="font-size:.85rem;font-weight:600;color:#6c757d;">
                                    / {{ number_format($baoCao['kpi_ca_quy'], 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                        <div class="kpi-ts-gauge" style="--p: {{ min(100, max(0, $baoCao['ti_le_hoan_thanh'])) }}">
                            <div class="inner">
                                <div>
                                    <div class="pct">{{ number_format($baoCao['ti_le_hoan_thanh'], 1, ',', '.') }}%</div>
                                    <div class="pct-sub">Hoàn thành</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="kpi-ts-panel">
                        <h3>Xếp hạng đơn vị</h3>
                        <ul class="kpi-ts-rank">
                            @foreach ($baoCao['xep_hang'] as $i => $item)
                                <li>
                                    <div class="meta">
                                        <span><strong>{{ $i + 1 }}. {{ $item['ten'] }}</strong></span>
                                        <span>{{ number_format($item['ti_le'], 1, ',', '.') }}%</span>
                                    </div>
                                    <div class="bar"><span style="width: {{ min(100, max(0, $item['ti_le'])) }}%"></span></div>
                                    <div class="small text-muted">{{ $item['tong'] }} / {{ $item['kpi'] }} hồ sơ</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="kpi-ts-note">
                <strong>Quy định:</strong>
                Đạt nếu tổng thực nhận ngày ≥ mục tiêu mỗi ngày;
                Không đạt nếu nhỏ hơn.
                KPI cả quý = mục tiêu mỗi ngày × {{ \App\Support\DaoTao\KpiTuyenSinh::KPI_SO_NGAY }}.
                Đơn vị chưa đạt cần báo cáo lý do và kế hoạch bù ngày hôm sau.
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var table = document.querySelector('.kpi-ts-table');
    var wrap = document.querySelector('.kpi-ts-table-wrap');
    if (!table) return;

    table.addEventListener('click', function (e) {
        var tr = e.target.closest('tbody tr');
        if (!tr || !table.contains(tr)) return;
        table.querySelectorAll('tbody tr.selected').forEach(function (r) {
            if (r !== tr) r.classList.remove('selected');
        });
        tr.classList.toggle('selected');
    });

    var homNay = table.querySelector('tbody tr.hom-nay');
    if (homNay && wrap) {
        requestAnimationFrame(function () {
            var wrapRect = wrap.getBoundingClientRect();
            var rowRect = homNay.getBoundingClientRect();
            var delta = (rowRect.top + rowRect.height / 2) - (wrapRect.top + wrapRect.height / 2);
            wrap.scrollTop = Math.max(0, wrap.scrollTop + delta);
        });
    }
})();
</script>
@endpush
