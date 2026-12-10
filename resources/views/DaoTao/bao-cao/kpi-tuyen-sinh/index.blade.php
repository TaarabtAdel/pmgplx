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
    .kpi-ts-export-status { min-height: 1.5rem; }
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

    <div class="d-flex justify-content-end align-items-center mb-2">
        <span class="kpi-ts-export-status small mr-2" id="kpi-ts-export-status" role="status" aria-live="polite"></span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-export-kpi-ts-png">
            Chụp ảnh PNG
        </button>
    </div>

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
                        @php
                            $homNay = now()->toDateString();
                            $hangCoDuLieu = array_filter($baoCao['hang'], fn ($row) => $row['co_du_lieu']);
                        @endphp
                        @forelse ($hangCoDuLieu as $row)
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
                        @empty
                            <tr>
                                <td colspan="{{ count($baoCao['bans']) + 3 }}" class="text-center text-muted py-3">
                                    Chưa có ngày nào được cập nhật.
                                </td>
                            </tr>
                        @endforelse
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
    var exportButton = document.getElementById('btn-export-kpi-ts-png');
    var exportStatus = document.getElementById('kpi-ts-export-status');
    var exportTarget = document.querySelector('.kpi-ts-wrap');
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

    if (!exportButton || !exportStatus || !exportTarget) return;

    function wrapText(context, text, maxWidth, font) {
        context.font = font;
        var lines = [];
        String(text || '').split('\n').forEach(function (paragraph) {
            var line = '';
            paragraph.split(/\s+/).forEach(function (word) {
                if (!word) return;
                var candidate = line ? line + ' ' + word : word;
                if (line && context.measureText(candidate).width > maxWidth) {
                    lines.push(line);
                    line = word;
                } else {
                    line = candidate;
                }
            });
            lines.push(line);
        });
        return lines.length ? lines : [''];
    }

    function drawLines(context, lines, x, y, lineHeight, maxWidth) {
        lines.forEach(function (line, index) {
            context.fillText(line, x, y + index * lineHeight, maxWidth);
        });
    }

    function roundedRect(context, x, y, width, height, radius, fill, stroke) {
        context.beginPath();
        context.roundRect(x, y, width, height, radius);
        context.fillStyle = fill;
        context.fill();
        if (stroke) {
            context.strokeStyle = stroke;
            context.lineWidth = 1;
            context.stroke();
        }
    }

    async function exportPng() {
        await document.fonts.ready;

        var sourceWidth = Math.ceil(exportTarget.getBoundingClientRect().width);
        var width = Math.max(900, sourceWidth);
        var padding = 24;
        var contentWidth = width - padding * 2;
        var measureCanvas = document.createElement('canvas');
        var measure = measureCanvas.getContext('2d');
        if (!measure) throw new Error('Trình duyệt không tạo được ảnh PNG.');

        var cards = Array.from(exportTarget.querySelectorAll('.kpi-ts-card')).map(function (card) {
            return {
                label: card.querySelector('.label')?.innerText.trim() || '',
                value: card.querySelector('.value')?.innerText.trim() || '',
                sub: card.querySelector('.sub')?.innerText.trim() || '',
            };
        });
        var cardGap = 12;
        var cardColumns = Math.min(3, cards.length);
        var cardWidth = (contentWidth - cardGap * (cardColumns - 1)) / cardColumns;
        var cardFont = '13px Arial, sans-serif';
        var cardValueFont = '700 20px Arial, sans-serif';
        var cardItems = cards.map(function (card) {
            return {
                label: wrapText(measure, card.label, cardWidth - 24, '700 11px Arial, sans-serif'),
                value: wrapText(measure, card.value, cardWidth - 24, cardValueFont),
                sub: wrapText(measure, card.sub, cardWidth - 24, cardFont),
            };
        });
        var cardRowHeights = [];
        for (var cardIndex = 0; cardIndex < cardItems.length; cardIndex += cardColumns) {
            var cardRow = cardItems.slice(cardIndex, cardIndex + cardColumns);
            cardRowHeights.push(Math.max(88, ...cardRow.map(function (item) {
                return 24 + item.label.length * 14 + item.value.length * 24 + item.sub.length * 15;
            })));
        }

        var headerCells = Array.from(table.querySelectorAll('thead th')).map(function (cell) {
            return cell.innerText.trim();
        });
        var tableRows = Array.from(table.querySelectorAll('tbody tr, tfoot tr')).map(function (row) {
            return {
                cells: Array.from(row.querySelectorAll('td')).map(function (cell) {
                    return cell.innerText.trim();
                }),
                className: row.className,
                footer: row.parentElement.tagName === 'TFOOT',
            };
        });
        var ratios = [.105, .13, .13, .13, .13, .16, .215];
        var columnWidths = ratios.map(function (ratio) { return contentWidth * ratio; });
        var fontSize = width < 1050 ? 12 : 13;
        var cellPadding = 7;
        var lineHeight = 17;
        var styledRows = tableRows.map(function (row) {
            var cells = row.cells.map(function (text, index) {
                return wrapText(measure, text, columnWidths[index] - cellPadding * 2, (row.footer || index === 0 ? '700 ' : '') + fontSize + 'px Arial, sans-serif');
            });
            return {
                cells: cells,
                className: row.className,
                footer: row.footer,
                height: Math.max(39, ...cells.map(function (lines) { return lines.length * lineHeight + cellPadding * 2; })),
            };
        });
        var headerLines = headerCells.map(function (text, index) {
            return wrapText(measure, text, columnWidths[index] - cellPadding * 2, '700 ' + fontSize + 'px Arial, sans-serif');
        });
        var tableHeaderHeight = Math.max(42, ...headerLines.map(function (lines) { return lines.length * lineHeight + 12; }));

        var summaryPanel = exportTarget.querySelector('.kpi-ts-side .kpi-ts-panel');
        var rankingPanel = exportTarget.querySelectorAll('.kpi-ts-side .kpi-ts-panel')[1];
        var summaryTotal = summaryPanel?.querySelector('.text-center.mb-2')?.innerText.trim() || '';
        var completion = summaryPanel?.querySelector('.pct')?.innerText.trim() || '';
        var completionLabel = summaryPanel?.querySelector('.pct-sub')?.innerText.trim() || '';
        var rankingItems = Array.from(rankingPanel?.querySelectorAll('.kpi-ts-rank li') || []).map(function (item) {
            return item.innerText.trim().replace(/\s+/g, ' ');
        });
        var panelGap = 14;
        var panelWidth = (contentWidth - panelGap) / 2;
        var summaryLines = wrapText(measure, summaryTotal, panelWidth - 32, '14px Arial, sans-serif');
        var rankingLines = rankingItems.map(function (item) {
            return wrapText(measure, item, panelWidth - 32, '13px Arial, sans-serif');
        });
        var panelHeight = Math.max(142 + summaryLines.length * 18, 54 + rankingLines.reduce(function (sum, lines) {
            return sum + Math.max(44, lines.length * 17 + 12);
        }, 0));
        var noteText = exportTarget.querySelector('.kpi-ts-note')?.innerText.trim() || '';
        var noteLines = wrapText(measure, noteText, contentWidth - 32, '13px Arial, sans-serif');
        var noteHeight = Math.max(72, 26 + noteLines.length * 19);

        var heroHeight = 142;
        var tableHeight = tableHeaderHeight + styledRows.reduce(function (sum, row) { return sum + row.height; }, 0);
        var cardsHeight = cardRowHeights.reduce(function (sum, height) { return sum + height; }, 0) + cardGap * Math.max(0, cardRowHeights.length - 1);
        var height = heroHeight + padding + cardsHeight + 24 + tableHeight + 22 + panelHeight + 18 + noteHeight + padding;
        var scale = 2;
        var canvas = document.createElement('canvas');
        canvas.width = width * scale;
        canvas.height = height * scale;
        var context = canvas.getContext('2d');
        if (!context) throw new Error('Trình duyệt không tạo được ảnh PNG.');
        context.scale(scale, scale);

        context.fillStyle = '#f3f6fa';
        context.fillRect(0, 0, width, height);
        var heroGradient = context.createLinearGradient(0, 0, width, 0);
        heroGradient.addColorStop(0, '#0b2a4a');
        heroGradient.addColorStop(.6, '#13406e');
        heroGradient.addColorStop(1, '#0a3d66');
        context.fillStyle = heroGradient;
        context.fillRect(0, 0, width, heroHeight);
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillStyle = '#ffffff';
        context.font = '700 14px Arial, sans-serif';
        context.fillText(exportTarget.querySelector('.kpi-ts-hero .brand')?.innerText.trim() || '', width / 2, 34, contentWidth);
        context.fillStyle = '#e8b923';
        context.font = '800 25px Arial, sans-serif';
        context.fillText(exportTarget.querySelector('.kpi-ts-hero h1')?.innerText.trim() || '', width / 2, 72, contentWidth);
        context.fillStyle = '#ffffff';
        context.font = 'italic 15px Arial, sans-serif';
        context.fillText(exportTarget.querySelector('.kpi-ts-hero .slogan')?.innerText.trim() || '', width / 2, 112, contentWidth);

        var y = heroHeight + padding;
        cardItems.forEach(function (item, index) {
            var rowIndex = Math.floor(index / cardColumns);
            var colIndex = index % cardColumns;
            var x = padding + colIndex * (cardWidth + cardGap);
            var rowY = y + cardRowHeights.slice(0, rowIndex).reduce(function (sum, h) { return sum + h + cardGap; }, 0);
            var rowHeight = cardRowHeights[rowIndex];
            roundedRect(context, x, rowY, cardWidth, rowHeight, 5, '#ffffff', '#d5dee8');
            context.textAlign = 'center';
            context.textBaseline = 'top';
            context.fillStyle = '#5a6b7a';
            context.font = '700 11px Arial, sans-serif';
            drawLines(context, item.label, x + cardWidth / 2, rowY + 10, 14, cardWidth - 24);
            context.fillStyle = '#0b2a4a';
            context.font = cardValueFont;
            drawLines(context, item.value, x + cardWidth / 2, rowY + 10 + item.label.length * 14, 24, cardWidth - 24);
            context.fillStyle = '#6c757d';
            context.font = cardFont;
            drawLines(context, item.sub, x + cardWidth / 2, rowY + 12 + item.label.length * 14 + item.value.length * 24, 15, cardWidth - 24);
        });
        y += cardsHeight + 24;

        var tableX = padding;
        var tableY = y;
        context.fillStyle = '#0b2a4a';
        context.fillRect(tableX, tableY, contentWidth, tableHeaderHeight);
        context.textBaseline = 'middle';
        context.fillStyle = '#ffffff';
        context.font = '700 ' + fontSize + 'px Arial, sans-serif';
        var x = tableX;
        headerLines.forEach(function (lines, index) {
            context.textAlign = 'center';
            var textHeight = lines.length * lineHeight;
            drawLines(context, lines, x + columnWidths[index] / 2, tableY + (tableHeaderHeight - textHeight) / 2 + lineHeight / 2, lineHeight, columnWidths[index] - cellPadding * 2);
            x += columnWidths[index];
        });
        var currentY = tableY + tableHeaderHeight;
        styledRows.forEach(function (row) {
            context.fillStyle = row.footer ? '#e8eef5'
                : row.className.indexOf('hom-nay') !== -1 ? '#fff3cd' : '#ffffff';
            context.fillRect(tableX, currentY, contentWidth, row.height);
            if (row.cells.length === 1) {
                context.fillStyle = '#6c757d';
                context.font = fontSize + 'px Arial, sans-serif';
                context.textAlign = 'center';
                context.textBaseline = 'middle';
                context.fillText(row.cells[0][0], tableX + contentWidth / 2, currentY + row.height / 2, contentWidth - 20);
            } else {
                var cellX = tableX;
                row.cells.forEach(function (lines, index) {
                    context.fillStyle = '#212529';
                    context.font = (row.footer || index === 0 ? '700 ' : '') + fontSize + 'px Arial, sans-serif';
                    context.textAlign = index === 0 ? 'left' : 'center';
                    context.textBaseline = 'middle';
                    var textHeight = lines.length * lineHeight;
                    var textX = index === 0 ? cellX + cellPadding : cellX + columnWidths[index] / 2;
                    drawLines(context, lines, textX, currentY + (row.height - textHeight) / 2 + lineHeight / 2, lineHeight, columnWidths[index] - cellPadding * 2);
                    cellX += columnWidths[index];
                });
            }
            context.strokeStyle = '#dee2e6';
            context.lineWidth = 1;
            context.strokeRect(tableX + .5, currentY + .5, contentWidth - 1, row.height);
            currentY += row.height;
        });
        context.strokeStyle = '#c5d0dc';
        context.strokeRect(tableX + .5, tableY + .5, contentWidth - 1, tableHeight - 1);
        var borderX = tableX;
        columnWidths.slice(0, -1).forEach(function (columnWidth) {
            borderX += columnWidth;
            context.beginPath();
            context.moveTo(borderX, tableY);
            context.lineTo(borderX, tableY + tableHeight);
            context.stroke();
        });
        y += tableHeight + 22;

        [summaryPanel, rankingPanel].forEach(function (panel, panelIndex) {
            var panelX = padding + panelIndex * (panelWidth + panelGap);
            roundedRect(context, panelX, y, panelWidth, panelHeight, 5, '#ffffff', '#d5dee8');
            context.textAlign = 'left';
            context.textBaseline = 'top';
            context.fillStyle = '#0b2a4a';
            context.font = '800 13px Arial, sans-serif';
            context.fillText(panel?.querySelector('h3')?.innerText.trim() || '', panelX + 14, y + 14, panelWidth - 28);
            context.strokeStyle = '#e8b923';
            context.lineWidth = 2;
            context.beginPath();
            context.moveTo(panelX + 14, y + 36);
            context.lineTo(panelX + panelWidth - 14, y + 36);
            context.stroke();
            if (panelIndex === 0) {
                context.fillStyle = '#343a40';
                context.font = '13px Arial, sans-serif';
                drawLines(context, summaryLines, panelX + 16, y + 48, 18, panelWidth - 32);
                var gaugeX = panelX + panelWidth / 2;
                var gaugeY = y + 112;
                var percent = parseFloat((completion || '0').replace(',', '.')) || 0;
                context.beginPath();
                context.arc(gaugeX, gaugeY, 35, 0, Math.PI * 2);
                context.strokeStyle = '#dde5ee';
                context.lineWidth = 9;
                context.stroke();
                context.beginPath();
                context.arc(gaugeX, gaugeY, 35, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * Math.min(100, Math.max(0, percent)) / 100);
                context.strokeStyle = '#1f8a4c';
                context.lineWidth = 9;
                context.stroke();
                context.textAlign = 'center';
                context.textBaseline = 'middle';
                context.fillStyle = '#0b2a4a';
                context.font = '800 16px Arial, sans-serif';
                context.fillText(completion, gaugeX, gaugeY - 2);
                context.fillStyle = '#6c757d';
                context.font = '11px Arial, sans-serif';
                context.fillText(completionLabel, gaugeX, gaugeY + 15);
            } else {
                var rankY = y + 49;
                rankingLines.forEach(function (lines, index) {
                    drawLines(context, lines, panelX + 16, rankY, 17, panelWidth - 32);
                    var sourceBar = rankingPanel?.querySelectorAll('.kpi-ts-rank .bar > span')[index];
                    var barWidth = panelWidth - 32;
                    context.fillStyle = '#e6ecf2';
                    roundedRect(context, panelX + 16, rankY + lines.length * 17 + 3, barWidth, 7, 4, '#e6ecf2');
                    var fillWidth = sourceBar ? (parseFloat(sourceBar.style.width) || 0) * barWidth / 100 : 0;
                    if (fillWidth > 0) {
                        var barGradient = context.createLinearGradient(panelX + 16, 0, panelX + 16 + fillWidth, 0);
                        barGradient.addColorStop(0, '#1f6fb2');
                        barGradient.addColorStop(1, '#e8b923');
                        roundedRect(context, panelX + 16, rankY + lines.length * 17 + 3, fillWidth, 7, 4, barGradient);
                    }
                    rankY += Math.max(44, lines.length * 17 + 12);
                });
            }
        });
        y += panelHeight + 18;

        roundedRect(context, padding, y, contentWidth, noteHeight, 5, '#ffffff', '#c5d0dc');
        context.setLineDash([4, 3]);
        context.strokeRect(padding + .5, y + .5, contentWidth - 1, noteHeight - 1);
        context.setLineDash([]);
        context.textAlign = 'left';
        context.textBaseline = 'top';
        context.fillStyle = '#5a6b7a';
        context.font = '700 13px Arial, sans-serif';
        drawLines(context, noteLines, padding + 16, y + 14, 19, contentWidth - 32);

        var blob = await new Promise(function (resolve) { canvas.toBlob(resolve, 'image/png'); });
        if (!blob) throw new Error('Không chuyển được bảng KPI sang PNG.');
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = 'bang-kpi-tuyen-sinh-quy-{{ $baoCao['quy'] }}-{{ $baoCao['nam'] }}.png';
        link.click();
        window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    exportButton.addEventListener('click', async function () {
        exportButton.disabled = true;
        exportStatus.classList.remove('text-success', 'text-danger');
        exportStatus.textContent = 'Đang tạo ảnh…';
        try {
            await exportPng();
            exportStatus.classList.add('text-success');
            exportStatus.textContent = 'Đã tải ảnh PNG.';
        } catch (error) {
            exportStatus.classList.add('text-danger');
            exportStatus.textContent = error instanceof Error ? error.message : 'Không thể tạo ảnh PNG.';
        } finally {
            exportButton.disabled = false;
        }
    });
})();
</script>
@endpush
