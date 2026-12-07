@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Thống kê KPI Tuyển sinh')

@php
    $f = $thongKe['filters'];
    $namTQ = $thongKe['nam_tong_quan'];
    $chinh = $thongKe['chinh'];
    $ssA = $thongKe['so_sanh_a'];
    $ssB = $thongKe['so_sanh_b'];
    $deltaKy = $thongKe['delta_tong'];
    $deltaKyPct = $thongKe['delta_pct'];
    $fmt = fn (int|float $n): string => number_format($n, $n == (int) $n ? 0 : 1, ',', '.');
@endphp

@push('styles')
<style>
    .kpi-dash { --navy:#0b2a4a; --navy2:#13406e; --gold:#e8b923; --ok:#1f8a4c; --bad:#c62828; --muted:#6c7a89; }
    .kpi-dash-hero {
        background: linear-gradient(120deg, var(--navy) 0%, var(--navy2) 55%, #0a3d66 100%);
        color: #fff; border-radius: .35rem; padding: 1rem 1.15rem; margin-bottom: .85rem;
    }
    .kpi-dash-hero h1 { font-size: 1.2rem; font-weight: 800; margin: 0 0 .2rem; color: var(--gold); text-transform: uppercase; letter-spacing: .03em; }
    .kpi-dash-hero .sub { opacity: .9; font-size: .88rem; }
    .kpi-dash-filters {
        background: #fff; border: 1px solid #d5dee8; border-radius: .35rem;
        padding: .85rem 1rem .35rem; margin-bottom: .85rem;
    }
    .kpi-dash-filters .form-group label { font-size: .75rem; font-weight: 700; text-transform: uppercase; color: #5a6b7a; letter-spacing: .03em; }
    .kpi-dash-section {
        background: #f7f9fc; border: 1px solid #d5dee8; border-radius: .4rem;
        padding: .9rem 1rem 1rem; margin-bottom: 1.1rem;
    }
    .kpi-dash-section.compare {
        background: #fffaf0; border-color: #e8d4a8;
    }
    .kpi-dash-section-title {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem;
        margin-bottom: .75rem; padding-bottom: .45rem;
        border-bottom: 2px solid var(--gold);
    }
    .kpi-dash-section.compare .kpi-dash-section-title { border-bottom-color: #c9952a; }
    .kpi-dash-section-title h2 {
        margin: 0; font-size: 1rem; font-weight: 800; color: var(--navy);
        text-transform: uppercase; letter-spacing: .04em;
    }
    .kpi-dash-section-title .tag {
        font-size: .75rem; font-weight: 700; color: #fff; background: var(--navy);
        border-radius: 99px; padding: .2rem .65rem;
    }
    .kpi-dash-section.compare .kpi-dash-section-title .tag { background: #9a6b12; }
    .kpi-dash-kpis {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(11.5rem, 1fr));
        gap: .65rem; margin-bottom: .85rem;
    }
    .kpi-dash-kpi {
        background: #fff; border: 1px solid #d5dee8; border-radius: .35rem;
        padding: .75rem .85rem; position: relative; overflow: hidden;
    }
    .kpi-dash-kpi::before {
        content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
        background: var(--gold);
    }
    .kpi-dash-kpi .label { font-size: .7rem; text-transform: uppercase; color: var(--muted); font-weight: 700; letter-spacing: .04em; }
    .kpi-dash-kpi .value { font-size: 1.45rem; font-weight: 800; color: var(--navy); line-height: 1.15; margin: .15rem 0; }
    .kpi-dash-kpi .hint { font-size: .75rem; color: var(--muted); }
    .kpi-dash-kpi .delta.up { color: var(--ok); font-weight: 700; }
    .kpi-dash-kpi .delta.down { color: var(--bad); font-weight: 700; }
    .kpi-dash-kpi .delta.flat { color: var(--muted); font-weight: 600; }
    .kpi-dash-grid {
        display: grid; grid-template-columns: 1.4fr 1fr; gap: .85rem; margin-bottom: .85rem;
    }
    .kpi-dash-grid-2 {
        display: grid; grid-template-columns: 1fr 1fr; gap: .85rem; margin-bottom: .85rem;
    }
    @media (max-width: 1100px) {
        .kpi-dash-grid, .kpi-dash-grid-2 { grid-template-columns: 1fr; }
    }
    .kpi-dash-card {
        background: #fff; border: 1px solid #d5dee8; border-radius: .35rem; padding: .85rem 1rem 1rem;
    }
    .kpi-dash-card h3 {
        font-size: .82rem; text-transform: uppercase; letter-spacing: .04em; font-weight: 800;
        color: var(--navy); margin: 0 0 .75rem; padding-bottom: .4rem;
        border-bottom: 1px solid #e5ebf1;
    }
    .kpi-dash-card .chart-box { position: relative; height: 280px; }
    .kpi-dash-card .chart-box.sm { height: 240px; }
    .kpi-dash-compare {
        display: grid; grid-template-columns: 1fr auto 1fr; gap: .75rem; align-items: stretch;
        margin-bottom: .85rem;
    }
    @media (max-width: 900px) { .kpi-dash-compare { grid-template-columns: 1fr; } }
    .kpi-dash-year-box {
        background: #fff; border: 1px solid #d5dee8; border-radius: .35rem; padding: .85rem 1rem;
    }
    .kpi-dash-year-box .yr { font-size: .75rem; font-weight: 800; text-transform: uppercase; color: var(--muted); }
    .kpi-dash-year-box .big { font-size: 1.6rem; font-weight: 800; color: var(--navy); }
    .kpi-dash-vs {
        display: flex; align-items: center; justify-content: center;
        font-weight: 800; color: #fff; background: var(--navy); border-radius: 50%;
        width: 2.5rem; height: 2.5rem; margin: auto; font-size: .75rem;
    }
    .kpi-dash-table { font-size: .85rem; margin: 0; }
    .kpi-dash-table th { background: #0b2a4a; color: #fff; white-space: nowrap; }
    .kpi-dash-table td, .kpi-dash-table th { vertical-align: middle; text-align: right; }
    .kpi-dash-table td:first-child, .kpi-dash-table th:first-child { text-align: left; }
    .kpi-dash-pill {
        display: inline-block; padding: .15rem .45rem; border-radius: 99px;
        font-size: .72rem; font-weight: 700;
    }
    .kpi-dash-pill.ok { background: #e6f6ec; color: var(--ok); }
    .kpi-dash-pill.bad { background: #fdecea; color: var(--bad); }
    .kpi-dash-note { font-size: .78rem; color: var(--muted); margin: 0 0 .75rem; }
</style>
@endpush

@section('content')
<div class="kpi-dash">
    @include('DaoTao.bao-cao.kpi-tuyen-sinh.partials.nav', ['tab' => 'thong-ke', 'nam' => $f['nam'], 'quy' => $f['quy']])

    <div class="kpi-dash-hero">
        <h1>Dashboard thống kê tuyển sinh</h1>
        <div class="sub">Tổng quan trong năm <strong>{{ $f['nam'] }}</strong> · So sánh năm để riêng phía dưới</div>
    </div>

    <form method="GET" action="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.thong-ke') }}" class="kpi-dash-filters" id="form-kpi-tong-quan">
        {{-- Giữ bộ lọc so sánh khi đổi tổng quan --}}
        <input type="hidden" name="nam_a" value="{{ $f['nam_a'] }}">
        <input type="hidden" name="nam_b" value="{{ $f['nam_b'] }}">
        <input type="hidden" name="ss_che_do" value="{{ $f['ss_che_do'] }}">
        <input type="hidden" name="ss_quy" value="{{ $f['ss_quy'] }}">
        <input type="hidden" name="ss_thang" value="{{ $f['ss_thang'] }}">
        <input type="hidden" name="ss_tu_ngay" value="{{ $f['ss_tu_ngay'] }}">
        <input type="hidden" name="ss_den_ngay" value="{{ $f['ss_den_ngay'] }}">

        <div class="form-row">
            <div class="form-group col-md-2">
                <label for="nam">Năm tổng quan</label>
                <select name="nam" id="nam" class="form-control form-control-sm">
                    @foreach ($namOptions as $y)
                        <option value="{{ $y }}" @selected((int)$f['nam'] === (int)$y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-2">
                <label for="che_do">Xem chi tiết kỳ</label>
                <select name="che_do" id="che_do" class="form-control form-control-sm">
                    <option value="nam" @selected($f['che_do'] === 'nam')>Cả năm</option>
                    <option value="quy" @selected($f['che_do'] === 'quy')>Theo quý</option>
                    <option value="thang" @selected($f['che_do'] === 'thang')>Theo tháng</option>
                    <option value="khoang" @selected($f['che_do'] === 'khoang')>Khoảng ngày</option>
                </select>
            </div>
            <div class="form-group col-md-2 loc-quy" @if($f['che_do'] !== 'quy') style="display:none" @endif>
                <label for="quy">Quý</label>
                <select name="quy" id="quy" class="form-control form-control-sm">
                    @foreach ([1=>'I',2=>'II',3=>'III',4=>'IV'] as $q=>$lb)
                        <option value="{{ $q }}" @selected((int)$f['quy'] === $q)>Quý {{ $lb }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-2 loc-thang" @if($f['che_do'] !== 'thang') style="display:none" @endif>
                <label for="thang">Tháng</label>
                <select name="thang" id="thang" class="form-control form-control-sm">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected((int)$f['thang'] === $m)>Tháng {{ $m }}</option>
                    @endfor
                </select>
            </div>
            <div class="form-group col-md-2 loc-khoang" @if($f['che_do'] !== 'khoang') style="display:none" @endif>
                <label for="tu_ngay">Từ ngày</label>
                <input type="date" name="tu_ngay" id="tu_ngay" class="form-control form-control-sm" value="{{ $f['tu_ngay'] }}">
            </div>
            <div class="form-group col-md-2 loc-khoang" @if($f['che_do'] !== 'khoang') style="display:none" @endif>
                <label for="den_ngay">Đến ngày</label>
                <input type="date" name="den_ngay" id="den_ngay" class="form-control form-control-sm" value="{{ $f['den_ngay'] }}">
            </div>
            <div class="form-group col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-sm btn-primary btn-block mb-3">Áp dụng</button>
            </div>
        </div>
    </form>

    {{-- ========== TỔNG QUAN TRONG NĂM ========== --}}
    <section class="kpi-dash-section">
        <div class="kpi-dash-section-title">
            <h2>Tổng quan trong năm {{ $f['nam'] }}</h2>
            <span class="tag">01/01 → 31/12/{{ $f['nam'] }}</span>
        </div>

        <div class="kpi-dash-kpis">
            <div class="kpi-dash-kpi">
                <div class="label">Tổng hồ sơ cả năm</div>
                <div class="value">{{ $fmt($namTQ['tong']) }}</div>
                <div class="hint">{{ $namTQ['so_ngay_co_dl'] }} ngày có dữ liệu</div>
            </div>
            <div class="kpi-dash-kpi">
                <div class="label">TB / ngày có DL</div>
                <div class="value">{{ $fmt($namTQ['tb_ngay']) }}</div>
                <div class="hint">Trên toàn năm {{ $f['nam'] }}</div>
            </div>
            <div class="kpi-dash-kpi">
                <div class="label">Số ngày có dữ liệu</div>
                <div class="value">{{ $namTQ['so_ngay_co_dl'] }}</div>
                <div class="hint">/ {{ $namTQ['so_ngay'] }} ngày trong năm</div>
            </div>
        </div>

        <div class="kpi-dash-grid">
            <div class="kpi-dash-card">
                <h3>Hồ sơ theo tháng — năm {{ $f['nam'] }}</h3>
                <div class="chart-box"><canvas id="chartNamTheoThang"></canvas></div>
            </div>
            <div class="kpi-dash-card">
                <h3>Tỷ trọng theo ban — năm {{ $f['nam'] }}</h3>
                <div class="chart-box"><canvas id="chartNamTyTrong"></canvas></div>
            </div>
        </div>

        <div class="kpi-dash-grid">
            <div class="kpi-dash-card">
                <h3>Theo ban — năm {{ $f['nam'] }}</h3>
                <div class="chart-box sm"><canvas id="chartNamTheoBan"></canvas></div>
            </div>
            <div class="kpi-dash-card">
                <h3>Chi tiết ban — năm {{ $f['nam'] }}</h3>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered kpi-dash-table">
                        <thead>
                        <tr>
                            <th>Ban</th>
                            <th>Hồ sơ</th>
                            <th>Tỷ trọng</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($thongKe['bans'] as $key => $ten)
                            @php
                                $a = (int) ($namTQ['theo_ban'][$key] ?? 0);
                                $share = $namTQ['tong'] > 0 ? round($a * 100 / $namTQ['tong'], 1) : 0.0;
                            @endphp
                            <tr>
                                <td>{{ $ten }}</td>
                                <td>{{ $fmt($a) }}</td>
                                <td>{{ $fmt($share) }}%</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr>
                            <th>Tổng</th>
                            <th>{{ $fmt($namTQ['tong']) }}</th>
                            <th>100%</th>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        @if ($f['che_do'] !== 'nam')
            <p class="kpi-dash-note">
                Biểu đồ dưới đây là <strong>chi tiết kỳ đang chọn</strong>: {{ $thongKe['nhan_ky'] }}
                ({{ $fmt($chinh['tong']) }} hồ sơ).
            </p>
            <div class="kpi-dash-card">
                <h3>Xu hướng kỳ — {{ $thongKe['nhan_ky'] }}</h3>
                <div class="chart-box"><canvas id="chartKyXuHuong"></canvas></div>
            </div>
        @endif
    </section>

    {{-- ========== SO SÁNH (FORM RIÊNG PHÍA DƯỚI) ========== --}}
    <section class="kpi-dash-section compare" id="muc-so-sanh">
        <div class="kpi-dash-section-title">
            <h2>So sánh năm {{ $f['nam_a'] }} với năm {{ $f['nam_b'] }}</h2>
            <span class="tag">Mục so sánh</span>
        </div>

        <form method="GET" action="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.thong-ke') }}#muc-so-sanh" class="kpi-dash-filters mb-3" id="form-kpi-so-sanh">
            {{-- Giữ bộ lọc tổng quan khi đổi so sánh --}}
            <input type="hidden" name="nam" value="{{ $f['nam'] }}">
            <input type="hidden" name="che_do" value="{{ $f['che_do'] }}">
            <input type="hidden" name="quy" value="{{ $f['quy'] }}">
            <input type="hidden" name="thang" value="{{ $f['thang'] }}">
            <input type="hidden" name="tu_ngay" value="{{ $f['tu_ngay'] }}">
            <input type="hidden" name="den_ngay" value="{{ $f['den_ngay'] }}">

            <div class="form-row">
                <div class="form-group col-md-2">
                    <label for="nam_a">Năm A</label>
                    <select name="nam_a" id="nam_a" class="form-control form-control-sm">
                        @foreach ($namOptions as $y)
                            <option value="{{ $y }}" @selected((int)$f['nam_a'] === (int)$y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <label for="nam_b">Năm B</label>
                    <select name="nam_b" id="nam_b" class="form-control form-control-sm">
                        @foreach ($namOptions as $y)
                            <option value="{{ $y }}" @selected((int)$f['nam_b'] === (int)$y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <label for="ss_che_do">Kỳ so sánh</label>
                    <select name="ss_che_do" id="ss_che_do" class="form-control form-control-sm">
                        <option value="nam" @selected($f['ss_che_do'] === 'nam')>Cả năm</option>
                        <option value="quy" @selected($f['ss_che_do'] === 'quy')>Theo quý</option>
                        <option value="thang" @selected($f['ss_che_do'] === 'thang')>Theo tháng</option>
                        <option value="khoang" @selected($f['ss_che_do'] === 'khoang')>Khoảng ngày</option>
                    </select>
                </div>
                <div class="form-group col-md-2 ss-loc-quy" @if($f['ss_che_do'] !== 'quy') style="display:none" @endif>
                    <label for="ss_quy">Quý</label>
                    <select name="ss_quy" id="ss_quy" class="form-control form-control-sm">
                        @foreach ([1=>'I',2=>'II',3=>'III',4=>'IV'] as $q=>$lb)
                            <option value="{{ $q }}" @selected((int)$f['ss_quy'] === $q)>Quý {{ $lb }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 ss-loc-thang" @if($f['ss_che_do'] !== 'thang') style="display:none" @endif>
                    <label for="ss_thang">Tháng</label>
                    <select name="ss_thang" id="ss_thang" class="form-control form-control-sm">
                        @for ($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected((int)$f['ss_thang'] === $m)>Tháng {{ $m }}</option>
                        @endfor
                    </select>
                </div>
                <div class="form-group col-md-2 ss-loc-khoang" @if($f['ss_che_do'] !== 'khoang') style="display:none" @endif>
                    <label for="ss_tu_ngay">Từ ngày (năm A)</label>
                    <input type="date" name="ss_tu_ngay" id="ss_tu_ngay" class="form-control form-control-sm" value="{{ $f['ss_tu_ngay'] }}">
                </div>
                <div class="form-group col-md-2 ss-loc-khoang" @if($f['ss_che_do'] !== 'khoang') style="display:none" @endif>
                    <label for="ss_den_ngay">Đến ngày (năm A)</label>
                    <input type="date" name="ss_den_ngay" id="ss_den_ngay" class="form-control form-control-sm" value="{{ $f['ss_den_ngay'] }}">
                </div>
                <div class="form-group col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-sm btn-warning btn-block mb-3">So sánh</button>
                </div>
            </div>
            <p class="kpi-dash-note mb-0">
                Kỳ: <strong>{{ $thongKe['nhan_ky_a'] }}</strong> vs <strong>{{ $thongKe['nhan_ky_b'] }}</strong>
                @if ($f['ss_che_do'] === 'khoang')
                    · Khoảng năm B tự map cùng ngày/tháng.
                @endif
            </p>
        </form>

        <div class="kpi-dash-compare">
            <div class="kpi-dash-year-box">
                <div class="yr">{{ $thongKe['nhan_ky_a'] }}</div>
                <div class="big">{{ $fmt($ssA['tong']) }} hồ sơ</div>
                <div class="small text-muted mt-1">TB {{ $fmt($ssA['tb_ngay']) }} / ngày có dữ liệu</div>
            </div>
            <div class="kpi-dash-vs">VS</div>
            <div class="kpi-dash-year-box">
                <div class="yr">{{ $thongKe['nhan_ky_b'] }}</div>
                <div class="big">{{ $fmt($ssB['tong']) }} hồ sơ</div>
                <div class="small text-muted mt-1">TB {{ $fmt($ssB['tb_ngay']) }} / ngày có dữ liệu</div>
            </div>
        </div>

        <div class="kpi-dash-kpis">
            <div class="kpi-dash-kpi">
                <div class="label">Chênh lệch (A − B)</div>
                <div class="value">{{ $deltaKy > 0 ? '+' : '' }}{{ $fmt($deltaKy) }}</div>
                <div class="hint">
                    @if ($deltaKy > 0)
                        <span class="delta up">▲ +{{ $fmt($deltaKyPct) }}%</span>
                    @elseif ($deltaKy < 0)
                        <span class="delta down">▼ {{ $fmt($deltaKyPct) }}%</span>
                    @else
                        <span class="delta flat">═ không đổi</span>
                    @endif
                </div>
            </div>
            <div class="kpi-dash-kpi">
                <div class="label">Năm A · ngày có DL</div>
                <div class="value">{{ $ssA['so_ngay_co_dl'] }}</div>
                <div class="hint">/ {{ $ssA['so_ngay'] }} ngày trong kỳ</div>
            </div>
            <div class="kpi-dash-kpi">
                <div class="label">Năm B · ngày có DL</div>
                <div class="value">{{ $ssB['so_ngay_co_dl'] }}</div>
                <div class="hint">/ {{ $ssB['so_ngay'] }} ngày trong kỳ</div>
            </div>
        </div>

        <div class="kpi-dash-grid-2">
            @if ($f['ss_che_do'] === 'nam')
                <div class="kpi-dash-card">
                    <h3>So sánh theo tháng</h3>
                    <div class="chart-box"><canvas id="chartSsTheoThang"></canvas></div>
                </div>
            @else
                <div class="kpi-dash-card">
                    <h3>So sánh xu hướng kỳ</h3>
                    <div class="chart-box"><canvas id="chartSsXuHuong"></canvas></div>
                </div>
            @endif
            <div class="kpi-dash-card">
                <h3>So sánh theo ban</h3>
                <div class="chart-box"><canvas id="chartSsTheoBan"></canvas></div>
            </div>
        </div>

        <div class="kpi-dash-card">
            <h3>Bảng so sánh theo ban — {{ $thongKe['nhan_ky_a'] }} vs {{ $thongKe['nhan_ky_b'] }}</h3>
            <div class="table-responsive">
                <table class="table table-sm table-bordered kpi-dash-table">
                    <thead>
                    <tr>
                        <th>Ban</th>
                        <th>{{ $f['nam_a'] }}</th>
                        <th>{{ $f['nam_b'] }}</th>
                        <th>± Hồ sơ</th>
                        <th>± %</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($thongKe['bans'] as $key => $ten)
                        @php
                            $a = (int) ($ssA['theo_ban'][$key] ?? 0);
                            $b = (int) ($ssB['theo_ban'][$key] ?? 0);
                            $d = $a - $b;
                            $p = $b > 0 ? round($d * 100 / $b, 1) : ($a > 0 ? 100.0 : 0.0);
                        @endphp
                        <tr>
                            <td>{{ $ten }}</td>
                            <td>{{ $fmt($a) }}</td>
                            <td>{{ $fmt($b) }}</td>
                            <td class="{{ $d > 0 ? 'text-success font-weight-bold' : ($d < 0 ? 'text-danger font-weight-bold' : '') }}">
                                {{ $d > 0 ? '+' : '' }}{{ $fmt($d) }}
                            </td>
                            <td class="{{ $d > 0 ? 'text-success' : ($d < 0 ? 'text-danger' : '') }}">
                                {{ $d > 0 ? '+' : '' }}{{ $fmt($p) }}%
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <th>Tổng</th>
                        <th>{{ $fmt($ssA['tong']) }}</th>
                        <th>{{ $fmt($ssB['tong']) }}</th>
                        <th>{{ $deltaKy > 0 ? '+' : '' }}{{ $fmt($deltaKy) }}</th>
                        <th>{{ $deltaKy > 0 ? '+' : '' }}{{ $fmt($deltaKyPct) }}%</th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
(function () {
    function bindCheDo(selectId, prefix) {
        var el = document.getElementById(selectId);
        if (!el) return;
        function sync() {
            var v = el.value;
            document.querySelectorAll('.' + prefix + 'quy').forEach(function (n) { n.style.display = v === 'quy' ? '' : 'none'; });
            document.querySelectorAll('.' + prefix + 'thang').forEach(function (n) { n.style.display = v === 'thang' ? '' : 'none'; });
            document.querySelectorAll('.' + prefix + 'khoang').forEach(function (n) { n.style.display = v === 'khoang' ? '' : 'none'; });
        }
        el.addEventListener('change', sync);
        sync();
    }
    bindCheDo('che_do', 'loc-');
    bindCheDo('ss_che_do', 'ss-loc-');

    var charts = @json($thongKe['charts']);
    var colors = {
        a: '#13406e',
        b: '#e8b923',
        bans: ['#13406e', '#1f8a4c', '#e8b923', '#c62828']
    };

    function draw(id, payload, type) {
        var ctx = document.getElementById(id);
        if (!ctx || !window.Chart || !payload) return;
        var ds = (payload.datasets || [])
            .filter(function (d) { return (d.label || '').indexOf('Mục tiêu') < 0; })
            .map(function (d, i) {
            var color = i === 0 ? colors.a : colors.b;
            return {
                label: d.label,
                data: d.data,
                borderColor: color,
                backgroundColor: type === 'bar' ? color : (color + '33'),
                borderWidth: 2,
                borderDash: d.borderDash || [],
                tension: 0.25,
                pointRadius: type === 'line' ? ((payload.labels || []).length > 60 ? 0 : 2) : undefined,
                fill: false
            };
        });
        new Chart(ctx, {
            type: type,
            data: { labels: payload.labels, datasets: ds },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: { callbacks: {
                        label: function (c) {
                            var v = c.parsed.y != null ? c.parsed.y : c.parsed;
                            return ' ' + c.dataset.label + ': ' + Number(v).toLocaleString('vi-VN');
                        }
                    }}
                },
                scales: {
                    x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 16, font: { size: 10 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { font: { size: 10 } }, grid: { color: '#eef2f6' } }
                }
            }
        });
    }

    draw('chartNamTheoThang', charts.tong_quan.theo_thang, 'bar');
    draw('chartNamTheoBan', charts.tong_quan.theo_ban, 'bar');
    draw('chartKyXuHuong', charts.tong_quan.xu_huong_ky, @json($f['che_do'] === 'nam' ? 'bar' : 'line'));
    draw('chartSsTheoThang', charts.so_sanh.theo_thang, 'bar');
    draw('chartSsXuHuong', charts.so_sanh.xu_huong, @json($f['ss_che_do'] === 'nam' ? 'bar' : 'line'));
    draw('chartSsTheoBan', charts.so_sanh.theo_ban, 'bar');

    (function () {
        var ctx = document.getElementById('chartNamTyTrong');
        if (!ctx || !window.Chart) return;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: charts.tong_quan.ty_trong.labels,
                datasets: [{
                    data: charts.tong_quan.ty_trong.data,
                    backgroundColor: colors.bans,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: { callbacks: {
                        label: function (c) {
                            var sum = c.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                            var pct = sum ? (c.parsed * 100 / sum).toFixed(1) : 0;
                            return ' ' + c.label + ': ' + Number(c.parsed).toLocaleString('vi-VN') + ' (' + pct + '%)';
                        }
                    }}
                }
            }
        });
    })();
})();
</script>
@endpush
