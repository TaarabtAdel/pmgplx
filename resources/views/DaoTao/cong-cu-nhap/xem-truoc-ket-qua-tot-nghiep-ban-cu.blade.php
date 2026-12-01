@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Xem trước — Nhập kết quả tốt nghiệp PM cũ')

@section('content')
    @php
        $meta = $preview['meta'] ?? [];
        $rows = $preview['rows'] ?? [];
    @endphp

    <style>
        .kq-tn-ban-cu-table { font-size: 0.8125rem; }
        .kq-tn-ban-cu-table td, .kq-tn-ban-cu-table th { vertical-align: middle; }
        .row-will-update { background: #fff8e6; }
        .row-skip { background: #f8f9fa; }
        .row-error { background: #fde8e8; }
    </style>

    <div class="card card-panel mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <span>Xem trước — Nhập kết quả tốt nghiệp vào phần mềm cũ</span>
            <a href="{{ route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.cancel') }}" class="btn btn-sm btn-outline-secondary">← Chọn file khác</a>
        </div>
        <div class="card-body">
            <div><strong>File:</strong> {{ $preview['file_name'] ?? '' }}</div>
            <div><strong>Sheet:</strong> {{ $preview['sheet_name'] ?? '' }}</div>
            @if (! empty($meta['tieu_de']))
                <div class="small text-muted">{{ $meta['tieu_de'] }}</div>
            @endif
            <div>
                <strong>Số QĐ:</strong> {{ ! empty($meta['so_qd']) ? $meta['so_qd'] : '—' }}
                · <strong>Số sổ CNTN:</strong> {{ $meta['so_so_tn'] ?? \App\Support\DaoTao\KetQuaTotNghiepBanCuUpdater::SO_SO_TN_MAC_DINH }}
                · <strong>Ngày QĐ:</strong> {{ ! empty($meta['ngay_qd']) ? \Carbon\Carbon::parse($meta['ngay_qd'])->format('d/m/Y') : '—' }}
                · <strong>Dòng file:</strong> {{ number_format((int) ($meta['record_count'] ?? count($rows))) }}
                · <strong>Khớp PM cũ:</strong> {{ number_format((int) ($meta['matched'] ?? 0)) }}
                · <strong>Không tìm thấy:</strong> {{ number_format((int) ($meta['not_found'] ?? 0)) }}
                @if ((int) ($meta['ambiguous'] ?? 0) > 0)
                    · <strong>Trùng hồ sơ:</strong> {{ number_format((int) $meta['ambiguous']) }}
                @endif
                @if ((int) ($meta['missing_so_ccn'] ?? 0) > 0)
                    · <strong>Thiếu số GCN:</strong> {{ number_format((int) $meta['missing_so_ccn']) }}
                @endif
                · <strong>Sẽ cập nhật:</strong> {{ number_format((int) ($meta['will_update'] ?? 0)) }}
                · <strong>Không đổi:</strong> {{ number_format((int) ($meta['unchanged'] ?? 0)) }}
            </div>

            @if (session('success'))
                <div class="alert alert-success small py-2 mt-2 mb-0">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger small py-2 mt-2 mb-0">{{ session('error') }}</div>
            @endif
        </div>
    </div>

    <div class="card card-panel mb-3">
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 70vh;">
                <table class="table table-sm table-bordered mb-0 kq-tn-ban-cu-table">
                    <thead class="thead-light sticky-top">
                        <tr>
                            <th>#</th>
                            <th>Họ tên (file)</th>
                            <th>CCCD</th>
                            <th>Khoá file</th>
                            <th>Số GCN HT (F)</th>
                            <th>Số GCN PM cũ (G)</th>
                            <th>Mã ĐK cũ</th>
                            <th>SoCCN / SoGiayCNTN hiện tại</th>
                            <th>Thay đổi</th>
                            <th>Trạng thái</th>
                            <th style="width: 5.5rem;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $trClass = match ($row['status'] ?? '') {
                                    'matched' => ($row['will_apply'] ?? false) ? 'row-will-update' : 'row-skip',
                                    default => 'row-error',
                                };
                                $highlight = ($testCccd ?? '') !== ''
                                    && \App\Support\DaoTao\KetQuaSatHachExcelParser::cccdMatches($testCccd, (string) ($row['so_cccd'] ?? ''));
                            @endphp
                            <tr class="{{ $trClass }}{{ $highlight ? ' table-info' : '' }}" @if ($highlight) id="dong-thu" @endif>
                                <td>{{ $row['stt'] ?: $row['excel_row'] }}</td>
                                <td>
                                    {{ $row['ho_ten'] }}
                                    @if (! empty($row['ho_ten_cu']) && $row['ho_ten_cu'] !== $row['ho_ten'])
                                        <br><small class="text-muted">PM: {{ $row['ho_ten_cu'] }}</small>
                                    @endif
                                </td>
                                <td><code>{{ $row['so_cccd'] }}</code></td>
                                <td>
                                    {{ $row['ten_khoa_file'] ?: '—' }}
                                    @if (! empty($row['ten_khoa_cu']))
                                        <br><small class="text-muted">{{ $row['ten_khoa_cu'] }}</small>
                                    @endif
                                </td>
                                <td class="small">{{ $row['so_giay_ht'] ?: '—' }}</td>
                                <td><code>{{ $row['so_ccn_file'] ?: '—' }}</code></td>
                                <td class="small">{{ $row['ma_dk_cu'] ?: '—' }}</td>
                                <td class="small">
                                    <div>SoCCN: <code>{{ $row['so_ccn_hien_tai'] !== null && $row['so_ccn_hien_tai'] !== '' ? $row['so_ccn_hien_tai'] : '—' }}</code></div>
                                    <div>SoGiay: <code>{{ $row['so_giay_cntn_hien_tai'] !== null && $row['so_giay_cntn_hien_tai'] !== '' ? $row['so_giay_cntn_hien_tai'] : '—' }}</code></div>
                                    <div>Sổ/QĐ: <code>{{ ($row['so_so_tn_hien_tai'] ?? '') !== '' ? $row['so_so_tn_hien_tai'] : '—' }}</code>
                                        / <code>{{ ($row['so_quyet_dinh_tn_hien_tai'] ?? '') !== '' ? $row['so_quyet_dinh_tn_hien_tai'] : '—' }}</code></div>
                                </td>
                                <td class="small">
                                    @forelse ($row['changes'] ?? [] as $chg)
                                        <div>{{ $chg }}</div>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td class="small">{{ $row['ghi_chu'] ?? $row['status'] }}</td>
                                <td class="text-center">
                                    @if ($row['will_apply'] ?? false)
                                        <form method="POST" action="{{ route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.confirm-one') }}"
                                              onsubmit="return confirm('Lưu thử «{{ $row['ho_ten'] }}» lên PM bản cũ?');">
                                            @csrf
                                            <input type="hidden" name="so_cccd" value="{{ $row['so_cccd'] }}">
                                            <button type="submit" class="btn btn-link btn-sm p-0 text-nowrap">Nhập thử</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center">
        <form method="POST" action="{{ route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.confirm') }}" class="mr-2 mb-2"
              onsubmit="return confirm('Ghi {{ (int) ($meta['will_update'] ?? 0) }} học viên lên PM bản cũ?');">
            @csrf
            <button type="submit" class="btn btn-navy btn-lg" @disabled((int) ($meta['will_update'] ?? 0) === 0)>
                Xác nhận nhập ({{ (int) ($meta['will_update'] ?? 0) }})
            </button>
        </form>

        <form method="POST" action="{{ route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.confirm-one') }}"
              class="form-inline align-items-center border rounded px-3 py-2 bg-light mb-2 mr-2"
              onsubmit="return confirm('Lưu thử 1 học viên này lên PM bản cũ?');">
            @csrf
            <label class="small font-weight-bold mr-2 mb-0 text-nowrap" for="so_cccd">Thử trước 1 học viên</label>
            <input type="text" name="so_cccd" id="so_cccd" class="form-control form-control-sm mr-2"
                   style="min-width: 11rem;" placeholder="Số CCCD (cột E)" value="{{ $testCccd ?? '' }}"
                   required autocomplete="off" inputmode="numeric">
            <button type="submit" class="btn btn-outline-success btn-sm text-nowrap">Lưu thử vào DB</button>
        </form>

        <a href="{{ route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-tot-nghiep-vao-phan-mem-cu.cancel') }}" class="btn btn-outline-secondary btn-lg mb-2">Hủy</a>
    </div>

    @if (($testCccd ?? '') !== '')
        <script>
            document.getElementById('dong-thu')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        </script>
    @endif
@endsection
