@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Bảng xếp hạng '.$cacKy[$ky])

@push('styles')
<style>
    .kpi-ranking {
        --rank-navy: #0b2a4a;
        --rank-gold: #e8b923;
        background: #f3f6fa;
        border: 1px solid #c5d0dc;
        border-radius: .35rem;
        overflow: hidden;
    }
    .kpi-ranking-hero {
        padding: 1.1rem 1rem;
        color: #fff;
        text-align: center;
        background: linear-gradient(120deg, #0b2a4a, #13406e 60%, #0a3d66);
    }
    .kpi-ranking-tabs {
        display: flow-root;
        padding: .75rem .5rem .25rem;
        background: linear-gradient(120deg, #0b2a4a, #13406e 60%, #0a3d66);
    }
    .kpi-ranking-periods {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: .4rem;
        margin: 0;
    }
    .kpi-ranking-periods .nav-link {
        min-width: 5.5rem;
        padding: .4rem .9rem;
        color: #fff;
        border: 1px solid rgba(255, 255, 255, .55);
        border-radius: 999px;
        font-weight: 700;
        transition: background-color .15s ease, color .15s ease, transform .15s ease;
    }
    .kpi-ranking-periods .nav-link:hover {
        color: var(--rank-navy);
        background: rgba(255, 255, 255, .9);
        transform: translateY(-1px);
    }
    .kpi-ranking-periods .nav-link.active {
        color: var(--rank-navy);
        background: var(--rank-gold);
        border-color: var(--rank-gold);
        box-shadow: 0 .15rem .45rem rgba(0, 0, 0, .2);
    }
    .kpi-ranking-hero h1 {
        margin: .2rem 0;
        color: var(--rank-gold);
        font-size: 1.35rem;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .kpi-ranking-body { padding: 1rem; }
    .kpi-ranking-table { background: #fff; }
    .kpi-ranking-table thead th {
        color: #fff;
        text-align: center;
        white-space: nowrap;
        background: var(--rank-navy);
    }
    .kpi-ranking-table td { vertical-align: middle; }
    .kpi-ranking-table .rank-number {
        width: 4rem;
        text-align: center;
        font-weight: 800;
    }
    .kpi-ranking-table .count {
        text-align: right;
        font-variant-numeric: tabular-nums;
        font-weight: 800;
    }
    .rank-top-1 { background: linear-gradient(90deg, #fff4c2, #fffdf5) !important; }
    .rank-top-2 { background: linear-gradient(90deg, #e8edf2, #fff) !important; }
    .rank-top-3 { background: linear-gradient(90deg, #f8e1d2, #fff) !important; }
    .rank-medal { font-size: 1.2rem; }
    .rank-config { background: #fff; border: 1px solid #d5dee8; border-radius: .3rem; }
    .rank-config-header {
        padding: .75rem 1rem;
        color: var(--rank-navy);
        font-weight: 800;
        border-bottom: 2px solid var(--rank-gold);
    }
    .rank-empty { padding: 2rem 1rem !important; color: #6c757d; text-align: center; }
    .rank-export-status { min-height: 1.5rem; }
</style>
@endpush

@section('content')
    @include('DaoTao.bao-cao.kpi-tuyen-sinh.partials.nav', ['tab' => 'xep-hang'])

    @if (session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="d-flex justify-content-end align-items-center mb-2">
        <span class="rank-export-status small text-danger mr-2" id="rank-export-status" role="status" aria-live="polite"></span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-export-ranking-png">
            Xuất ảnh PNG
        </button>
    </div>

    <div class="kpi-ranking mb-4">
        <div class="kpi-ranking-tabs">
            <ul class="nav kpi-ranking-periods" aria-label="Chọn kỳ xếp hạng">
                @foreach ($cacKy as $key => $label)
                    <li class="nav-item">
                        <a class="nav-link {{ $ky === $key ? 'active' : '' }}"
                           href="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.xep-hang', ['ky' => $key]) }}"
                           @if ($ky === $key) aria-current="page" @endif>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        <div id="ranking-export">
            <div class="kpi-ranking-hero">
                <div>TRUNG TÂM ĐÀO TẠO · SÁT HẠCH LÁI XE MẠNH LINH</div>
                <h1>Bảng xếp hạng {{ $cacKy[$ky] }}</h1>
                <div>Vinh danh nỗ lực và thành tích</div>
                @if (trim((string) $tieuDePhu) !== '')
                    <div class="mt-1"><em>{{ $tieuDePhu }}</em></div>
                @endif
            </div>
            <div class="kpi-ranking-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover kpi-ranking-table mb-0">
                        <thead>
                        <tr>
                            <th>HẠNG</th>
                            <th>TÊN</th>
                            <th>PHÒNG BAN</th>
                            <th>SỐ LƯỢNG</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($xepHang as $index => $row)
                            @php($rank = $index + 1)
                            <tr class="{{ $rank <= 3 ? 'rank-top-'.$rank : '' }}">
                                <td class="rank-number">
                                    @if ($rank === 1)
                                        <span class="rank-medal" title="Hạng nhất">🥇</span>
                                    @elseif ($rank === 2)
                                        <span class="rank-medal" title="Hạng nhì">🥈</span>
                                    @elseif ($rank === 3)
                                        <span class="rank-medal" title="Hạng ba">🥉</span>
                                    @else
                                        {{ $rank }}
                                    @endif
                                </td>
                                <td class="font-weight-bold">{{ $row['ten'] }}</td>
                                <td>{{ $row['phong_ban'] !== '' ? $row['phong_ban'] : '—' }}</td>
                                <td class="count">{{ number_format($row['so_luong'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="rank-empty">Chưa có dữ liệu. Hãy nhập cấu hình bên dưới.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="rank-config">
        <div class="rank-config-header">CẤU HÌNH THỦ CÔNG — {{ mb_strtoupper($cacKy[$ky]) }}</div>
        <div class="p-3">
            <p class="small text-muted">
                Nhập tối đa 10 vị trí cho kỳ {{ mb_strtolower($cacKy[$ky]) }}. Bảng xếp hạng phía trên tự sắp theo số lượng giảm dần;
                để trống tên thì vị trí đó không hiển thị.
            </p>
            <form method="POST" action="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.xep-hang.store') }}">
                @csrf
                <input type="hidden" name="ky" value="{{ $ky }}">
                <div class="form-group">
                    <label for="tieu-de-phu">Tiêu đề phụ <span class="text-muted font-italic">(hiển thị in nghiêng dưới câu vinh danh)</span></label>
                    <input type="text" class="form-control form-control-sm" id="tieu-de-phu" name="tieu_de_phu"
                           maxlength="300" value="{{ old('tieu_de_phu', $tieuDePhu) }}">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-3">
                        <thead class="thead-light">
                        <tr>
                            <th class="text-center" style="width: 4.5rem;">STT</th>
                            <th>Tên</th>
                            <th>Phòng Ban</th>
                            <th style="width: 12rem;">Số lượng</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($cauHinh as $row)
                            @php($index = $row['stt'] - 1)
                            <tr>
                                <td class="text-center font-weight-bold">{{ $row['stt'] }}</td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="rows[{{ $index }}][ten]" maxlength="150"
                                           value="{{ old('rows.'.$index.'.ten', $row['ten']) }}">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="rows[{{ $index }}][phong_ban]" maxlength="150"
                                           value="{{ old('rows.'.$index.'.phong_ban', $row['phong_ban']) }}">
                                </td>
                                <td>
                                    <input type="number" class="form-control form-control-sm text-right"
                                           name="rows[{{ $index }}][so_luong]" min="0" step="1" required
                                           value="{{ old('rows.'.$index.'.so_luong', $row['so_luong']) }}">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Lưu cấu hình {{ mb_strtolower($cacKy[$ky]) }}</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const button = document.getElementById('btn-export-ranking-png');
        const status = document.getElementById('rank-export-status');
        const target = document.getElementById('ranking-export');
        if (!button || !target) {
            return;
        }

        const taoPng = async () => {
            const width = Math.ceil(target.getBoundingClientRect().width);
            const table = target.querySelector('.kpi-ranking-table');
            if (!width || !table) {
                throw new Error('Không xác định được kích thước bảng xếp hạng.');
            }
            await document.fonts.ready;

            const measureCanvas = document.createElement('canvas');
            const measureContext = measureCanvas.getContext('2d');
            if (!measureContext) {
                throw new Error('Trình duyệt không tạo được ảnh PNG.');
            }

            const padding = Math.max(14, Math.round(width * .035));
            const innerWidth = width - padding * 2;
            const lineHeight = 20;
            const headingLine = target.querySelector('.kpi-ranking-hero > div');
            const title = target.querySelector('.kpi-ranking-hero h1');
            const tagline = target.querySelector('.kpi-ranking-hero > div:nth-of-type(2)');
            const subtitle = target.querySelector('.kpi-ranking-hero em');
            const headerCells = [...table.querySelectorAll('thead th')].map((cell) => cell.innerText.trim());
            const bodyRows = [...table.querySelectorAll('tbody tr')].map((row) => ({
                cells: [...row.querySelectorAll('td')].map((cell) => cell.innerText.trim()),
                className: row.className,
            }));
            const columnRatios = [.13, .36, .29, .22];
            const columnWidths = columnRatios.map((ratio) => innerWidth * ratio);
            const tableFontSize = width < 500 ? 12 : 14;
            const cellPadding = 9;
            const wrapText = (text, maxWidth, font) => {
                measureContext.font = font;
                const lines = [];
                for (const paragraph of String(text || '').split('\n')) {
                    let line = '';
                    for (const word of paragraph.split(/\s+/)) {
                        if (!word) {
                            continue;
                        }
                        const candidate = line ? line + ' ' + word : word;
                        if (line && measureContext.measureText(candidate).width > maxWidth) {
                            lines.push(line);
                            line = word;
                        } else {
                            line = candidate;
                        }
                    }
                    lines.push(line);
                }
                return lines.length ? lines : [''];
            };
            const styledRows = bodyRows.map((row) => {
                const cells = row.cells.map((text, index) => {
                    const font = (index === 0 || index === 1 ? '700 ' : '') + tableFontSize + 'px Arial, sans-serif';
                    return wrapText(text, columnWidths[index] - cellPadding * 2, font);
                });
                return { ...row, cells, height: Math.max(40, ...cells.map((lines) => lines.length * lineHeight + cellPadding * 2)) };
            });

            const headerHeight = 154;
            const tableHeaderHeight = 42;
            const tableHeight = tableHeaderHeight + styledRows.reduce((total, row) => total + row.height, 0);
            const height = headerHeight + tableHeight;
            const scale = 2;
            const canvas = document.createElement('canvas');
            canvas.width = width * scale;
            canvas.height = height * scale;
            const context = canvas.getContext('2d');
            if (!context) {
                throw new Error('Trình duyệt không tạo được ảnh PNG.');
            }
            context.scale(scale, scale);

            const background = context.createLinearGradient(0, 0, width, 0);
            background.addColorStop(0, '#0b2a4a');
            background.addColorStop(.6, '#13406e');
            background.addColorStop(1, '#0a3d66');
            context.fillStyle = background;
            context.fillRect(0, 0, width, headerHeight);
            context.fillStyle = '#ffffff';
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.font = '14px Arial, sans-serif';
            context.fillText(headingLine?.innerText.trim() || '', width / 2, 34);
            context.fillStyle = '#e8b923';
            context.font = '800 28px Arial, sans-serif';
            context.fillText(title?.innerText.trim() || '', width / 2, 70, innerWidth);
            context.fillStyle = '#ffffff';
            context.font = 'italic 15px Arial, sans-serif';
            context.fillText(tagline?.innerText.trim() || '', width / 2, 105);
            if (subtitle) {
                context.font = 'italic 14px Arial, sans-serif';
                context.fillText(subtitle.innerText.trim(), width / 2, 130, innerWidth);
            }

            let y = headerHeight;
            context.fillStyle = '#0b2a4a';
            context.fillRect(0, y, width, tableHeaderHeight);
            context.font = '700 ' + tableFontSize + 'px Arial, sans-serif';
            context.fillStyle = '#ffffff';
            headerCells.forEach((text, index) => {
                context.textAlign = index === 0 || index === 3 ? 'center' : 'left';
                const x = columnWidths.slice(0, index).reduce((sum, item) => sum + item, 0);
                context.fillText(text, x + (context.textAlign === 'left' ? cellPadding : columnWidths[index] / 2), y + tableHeaderHeight / 2, columnWidths[index] - cellPadding * 2);
            });
            y += tableHeaderHeight;

            styledRows.forEach((row) => {
                context.fillStyle = row.className.includes('rank-top-1') ? '#fff4c2'
                    : row.className.includes('rank-top-2') ? '#e8edf2'
                        : row.className.includes('rank-top-3') ? '#f8e1d2' : '#ffffff';
                context.fillRect(0, y, width, row.height);

                if (row.cells.length === 1) {
                    context.fillStyle = '#6c757d';
                    context.font = tableFontSize + 'px Arial, sans-serif';
                    context.textAlign = 'center';
                    context.fillText(row.cells[0][0], width / 2, y + row.height / 2, innerWidth);
                }

                let x = 0;
                row.cells.forEach((lines, index) => {
                    if (row.cells.length === 1) {
                        return;
                    }
                    context.fillStyle = '#212529';
                    context.font = (index === 0 || index === 1 ? '700 ' : '') + tableFontSize + 'px Arial, sans-serif';
                    context.textAlign = index === 0 || index === 3 ? 'center' : 'left';
                    const textX = x + (context.textAlign === 'left' ? cellPadding : columnWidths[index] / 2);
                    const textHeight = lines.length * lineHeight;
                    let textY = y + (row.height - textHeight) / 2 + lineHeight / 2;
                    lines.forEach((line) => {
                        context.fillText(line, textX, textY, columnWidths[index] - cellPadding * 2);
                        textY += lineHeight;
                    });
                    x += columnWidths[index];
                });

                context.strokeStyle = '#dee2e6';
                context.lineWidth = 1;
                context.beginPath();
                context.moveTo(0, y + row.height);
                context.lineTo(width, y + row.height);
                context.stroke();
                y += row.height;
            });

            let borderX = 0;
            context.strokeStyle = '#dee2e6';
            context.lineWidth = 1;
            context.strokeRect(.5, headerHeight + .5, width - 1, tableHeight - 1);
            columnWidths.slice(0, -1).forEach((columnWidth) => {
                borderX += columnWidth;
                context.beginPath();
                context.moveTo(borderX, headerHeight);
                context.lineTo(borderX, height);
                context.stroke();
            });

            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
            if (!blob) {
                throw new Error('Không chuyển được bảng xếp hạng sang PNG.');
            }

            const downloadUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = downloadUrl;
            link.download = 'bang-xep-hang-{{ $ky }}.png';
            link.click();
            window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
        };

        button.addEventListener('click', async () => {
            button.disabled = true;
            status.textContent = 'Đang tạo ảnh…';
            try {
                await taoPng();
                status.classList.remove('text-danger');
                status.classList.add('text-success');
                status.textContent = 'Đã tải ảnh PNG.';
            } catch (error) {
                status.classList.remove('text-success');
                status.classList.add('text-danger');
                status.textContent = error instanceof Error ? error.message : 'Không thể tạo ảnh PNG.';
            } finally {
                button.disabled = false;
            }
        });
    })();
</script>
@endpush
