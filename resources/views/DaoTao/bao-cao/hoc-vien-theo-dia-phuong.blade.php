@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Học viên theo địa phương')

@push('styles')
<style>
    .hv-dp-filters {
        background: #fff;
        border: 1px solid #c5d0c9;
        border-radius: 0.35rem;
        padding: 0.85rem 1rem 0.35rem;
        margin-bottom: 0.85rem;
    }
    .hv-dp-filters .filter-mode label {
        font-weight: 600;
        margin-right: 1rem;
        cursor: pointer;
    }
    .hv-dp-wrap {
        --hv-dp-ink: #1a3d2e;
        --hv-dp-muted: #5a6b62;
        --hv-dp-card-border: #d5ddd8;
        background: linear-gradient(165deg, #e8f0eb 0%, #f4f7f5 40%, #eef3f0 100%);
        border: 1px solid #c5d0c9;
        border-radius: 0.35rem;
        overflow: hidden;
    }
    .hv-dp-hero {
        background: linear-gradient(120deg, #1f5c48 0%, #2a7a5c 55%, #1e5543 100%);
        color: #f4faf7;
        padding: 1.35rem 1.5rem 1.15rem;
        text-align: center;
    }
    .hv-dp-hero h1 {
        font-size: 1.65rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        margin: 0 0 0.35rem;
        text-transform: uppercase;
    }
    .hv-dp-hero .sub {
        font-size: 0.95rem;
        font-weight: 600;
        opacity: 0.95;
        margin-bottom: 0.55rem;
    }
    .hv-dp-hero .meta {
        font-size: 0.8rem;
        opacity: 0.88;
        max-width: 52rem;
        margin: 0 auto;
        line-height: 1.45;
    }
    .hv-dp-body { padding: 1rem 1.1rem 1.25rem; }
    .hv-dp-nhom { margin-bottom: 1.15rem; }
    .hv-dp-nhom:last-child { margin-bottom: 0.35rem; }
    .hv-dp-nhom-bar {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.45rem 0.75rem;
        border-radius: 0.25rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        color: #1a2a20;
        margin-bottom: 0.75rem;
        box-shadow: inset 0 0 0 1px rgba(0,0,0,0.06);
    }
    .hv-dp-nhom-bar .count {
        font-weight: 600;
        letter-spacing: 0;
        font-size: 0.8rem;
        opacity: 0.8;
    }
    .hv-dp-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(11.5rem, 1fr));
        gap: 0.65rem;
    }
    .hv-dp-card {
        background: #fff;
        border: 1px solid var(--hv-dp-card-border);
        border-radius: 0.35rem;
        padding: 0.7rem 0.75rem 0.55rem;
        min-height: 7.25rem;
        display: flex;
        flex-direction: column;
        box-shadow: 0 1px 0 rgba(26, 61, 46, 0.04);
    }
    .hv-dp-card .ten {
        font-weight: 800;
        font-size: 0.92rem;
        color: var(--hv-dp-ink);
        text-transform: uppercase;
        line-height: 1.25;
        margin-bottom: 0.35rem;
    }
    .hv-dp-card .so {
        font-size: 1.35rem;
        font-weight: 800;
        color: #143528;
        line-height: 1.1;
    }
    .hv-dp-card .so span {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--hv-dp-muted);
    }
    .hv-dp-card .ty-le {
        font-size: 0.78rem;
        color: var(--hv-dp-muted);
        margin: 0.15rem 0 0.45rem;
    }
    .hv-dp-card .nv-ctv {
        margin-top: auto;
        font-size: 0.72rem;
        color: #6a7a72;
        border-top: 1px dashed #e0e7e3;
        padding-top: 0.35rem;
        line-height: 1.35;
    }
    .hv-dp-card .nv-ctv strong {
        color: #4a5c53;
        font-weight: 700;
        min-width: 2rem;
        display: inline-block;
    }
    .hv-dp-foot {
        text-align: center;
        font-size: 0.78rem;
        color: #667870;
        padding: 0.35rem 1rem 0.85rem;
    }
    .hv-dp-empty {
        text-align: center;
        color: #667870;
        padding: 2rem 1rem;
    }
    @media (min-width: 1200px) {
        .hv-dp-grid { grid-template-columns: repeat(4, 1fr); }
        .hv-dp-nhom[data-key="trong_diem"] .hv-dp-grid,
        .hv-dp-nhom[data-key="phat_trien"] .hv-dp-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
</style>
@endpush

@section('content')
    @php
        $f = $baoCao['filters'] ?? [];
        $cheDo = $f['che_do'] ?? 'nam_thang';
        $nam = (int) ($baoCao['nam'] ?? now()->year);
        $tong = (int) ($baoCao['tong_ho_so'] ?? 0);
        $soDp = (int) ($baoCao['so_dia_phuong'] ?? 0);
        $ky = (string) ($baoCao['ky_hien_thi'] ?? '');
        $namOptions = $baoCao['nam_options'] ?? [(int) now()->year];
    @endphp

    <div class="hv-dp-filters">
        <form method="GET" action="{{ route('daotao.pdt.bc.hoc-vien-theo-dia-phuong') }}" id="hv-dp-filter-form">
            <div class="filter-mode mb-2">
                <label class="mb-0">
                    <input type="radio" name="che_do" value="nam_thang" @checked($cheDo === 'nam_thang' || $cheDo === 'tat_ca')>
                    Năm / tháng
                </label>
                <label class="mb-0">
                    <input type="radio" name="che_do" value="khoang" @checked($cheDo === 'khoang')>
                    Khoảng thời gian
                </label>
            </div>

            <div class="form-row align-items-end" data-panel="nam_thang">
                <div class="form-group col-md-2">
                    <label for="nam">Năm</label>
                    <select name="nam" id="nam" class="form-control form-control-sm">
                        <option value="">Tất cả năm</option>
                        @foreach ($namOptions as $y)
                            <option value="{{ $y }}" @selected((int) ($f['nam'] ?? 0) === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <label for="thang">Tháng</label>
                    <select name="thang" id="thang" class="form-control form-control-sm">
                        <option value="">Cả năm</option>
                        @for ($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected((int) ($f['thang'] ?? 0) === $m)>
                                Tháng {{ sprintf('%02d', $m) }}
                            </option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="form-row align-items-end d-none" data-panel="khoang">
                <div class="form-group col-md-3">
                    <label for="tu_ngay">Từ ngày</label>
                    <input type="date" name="tu_ngay" id="tu_ngay" class="form-control form-control-sm"
                           value="{{ $f['tu_ngay'] ?? '' }}">
                </div>
                <div class="form-group col-md-3">
                    <label for="den_ngay">Đến ngày</label>
                    <input type="date" name="den_ngay" id="den_ngay" class="form-control form-control-sm"
                           value="{{ $f['den_ngay'] ?? '' }}">
                </div>
            </div>

            <div class="form-row align-items-end">
                <div class="form-group col-md-3">
                    <button type="submit" class="btn btn-sm btn-navy">Lọc</button>
                    <a href="{{ route('daotao.pdt.bc.hoc-vien-theo-dia-phuong', ['che_do' => 'nam_thang', 'nam' => now()->year]) }}"
                       class="btn btn-sm btn-outline-secondary ml-1">Năm nay</a>
                    <a href="{{ route('daotao.pdt.bc.hoc-vien-theo-dia-phuong', ['che_do' => 'tat_ca', 'tat_ca' => 1]) }}"
                       class="btn btn-sm btn-outline-secondary ml-1">Tất cả</a>
                </div>
                <div class="form-group col-md-9">
                    <div class="small text-muted pt-2">
                        Lọc theo <code>NgayNhanHSo</code> · Kỳ: <strong>{{ $ky }}</strong>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="hv-dp-wrap">
        <div class="hv-dp-hero">
            <h1>Học viên theo địa phương {{ $nam }}</h1>
            <div class="sub">TRUNG TÂM ĐÀO TẠO — SÁT HẠCH LÁI XE MẠNH LINH</div>
            <div class="meta">
                {{ number_format($soDp) }} địa phương (xã/phường theo nơi thường trú) ·
                {{ $ky }} ·
                {{ number_format($tong) }} hồ sơ
            </div>
        </div>

        <div class="hv-dp-body">
            @php $coNhom = false; @endphp
            @foreach ($baoCao['nhom'] ?? [] as $nhom)
                @if (($nhom['items'] ?? []) === [])
                    @continue
                @endif
                @php $coNhom = true; @endphp
                <section class="hv-dp-nhom" data-key="{{ $nhom['key'] }}">
                    <div class="hv-dp-nhom-bar" style="background: {{ $nhom['color'] }};">
                        <span>{{ $nhom['title'] }}</span>
                        <span class="count">({{ count($nhom['items']) }})</span>
                    </div>
                    <div class="hv-dp-grid">
                        @foreach ($nhom['items'] as $item)
                            <article class="hv-dp-card" title="{{ $item['ten_day_du'] ?? $item['ten'] }}">
                                <div class="ten">{{ $item['ten'] }}</div>
                                <div class="so">{{ number_format((int) $item['so_luong']) }} <span>hồ sơ</span></div>
                                <div class="ty-le">Tỷ lệ: {{ number_format((float) $item['ty_le'], 2) }}%</div>
                                <div class="nv-ctv">
                                    <div><strong>NV:</strong> {{ ($item['nv'] ?? '') !== '' ? $item['nv'] : '—' }}</div>
                                    <div><strong>CTV:</strong> {{ ($item['ctv'] ?? '') !== '' ? $item['ctv'] : '—' }}</div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach

            @unless ($coNhom)
                <div class="hv-dp-empty">Không có học viên trong kỳ lọc đã chọn.</div>
            @endunless
        </div>

        <div class="hv-dp-foot">
            Phân theo xã/phường nơi thường trú (DM_DVHC). Ngoài tỉnh Quảng Trị gộp «NGOẠI TỈNH».
            Tổng số hồ sơ: {{ number_format($tong) }}.
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('hv-dp-filter-form');
    if (!form) return;

    function syncPanels() {
        var mode = (form.querySelector('input[name="che_do"]:checked') || {}).value || 'nam_thang';
        form.querySelectorAll('[data-panel]').forEach(function (el) {
            var show = el.getAttribute('data-panel') === mode;
            el.classList.toggle('d-none', !show);
        });
    }

    form.querySelectorAll('input[name="che_do"]').forEach(function (r) {
        r.addEventListener('change', syncPanels);
    });
    syncPanels();
})();
</script>
@endpush
