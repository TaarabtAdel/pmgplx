@extends('PMGPLX.layouts.quan-ly')

@section('title', $item['title'])

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-white border py-2 small mb-3">
            <li class="breadcrumb-item"><a href="{{ route('qldtoto.index') }}">QLĐT Ô TÔ</a></li>
            @foreach (array_slice($duongDan, 1) as $buoc)
                <li class="breadcrumb-item">{{ $buoc }}</li>
            @endforeach
            <li class="breadcrumb-item active" aria-current="page">{{ $item['title'] }}</li>
        </ol>
    </nav>

    <div class="card card-panel">
        <div class="card-header">{{ $item['title'] }}</div>
        <div class="card-body">
            <div class="alert alert-info small py-2">
                Xuất mẫu <code>phu-luc-6-dat-cabin.goc.xlsx</code>.
                Chọn một hoặc nhiều khóa DAT → <strong>Lọc</strong> → tick HV cần xuất.
                <ul class="mb-0 mt-1 pl-3">
                    <li><strong>Tổng giờ</strong>, <strong>Tổng km</strong>: chỉ cộng các phiên <strong>đạt</strong>
                        (cùng cách tính <a href="{{ route('daotao.pdt.dat.tong-hop-hoc-vien') }}" target="_blank" rel="noopener">Tổng hợp học viên DAT</a>).</li>
                    <li>Phiên không đạt / lỗi không được cộng vào hai cột này.</li>
                    <li>Từ ngày / đến ngày (nếu có): lọc theo ngày phiên trước khi cộng giờ, km.</li>
                </ul>
            </div>

            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('qldtoto.4-dat-cabin-phu-luc-6.index') }}" id="form-loc-pl6" class="mb-3">
                <input type="hidden" name="loc" value="1">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="ma_khoa_hoc">Mã khóa học (DAT) <span class="text-danger">*</span></label>
                        <select class="select2-multi" id="ma_khoa_hoc" name="ma_khoa_hoc[]" multiple
                                data-placeholder="Chọn một hoặc nhiều khóa…">
                            @foreach ($khoaHocOptions as $kh)
                                <option value="{{ $kh->MaKhoaHoc }}" @selected(in_array($kh->MaKhoaHoc, $ma_khoa_hoc, true))>
                                    {{ $kh->TenKhoaHoc ?: $kh->MaKhoaHoc }} ({{ $kh->MaKhoaHoc }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="tu_ngay">Từ ngày</label>
                        <input type="date" class="form-control form-control-sm" id="tu_ngay" name="tu_ngay"
                               value="{{ $tu_ngay }}">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="den_ngay">Đến ngày</label>
                        <input type="date" class="form-control form-control-sm" id="den_ngay" name="den_ngay"
                               value="{{ $den_ngay }}">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="ngay_bao_cao">Ngày xuất <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="ngay_bao_cao" name="ngay_bao_cao"
                               value="{{ $ngay_bao_cao ?? now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="form-group col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-outline-primary btn-sm mr-1">Lọc</button>
                        <a href="{{ route('qldtoto.4-dat-cabin-phu-luc-6.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </div>
            </form>

            @if (! empty($preview) && is_array($preview))
                <form method="POST" action="{{ route('qldtoto.4-dat-cabin-phu-luc-6.export') }}" id="form-xuat-pl6">
                    @csrf
                    @foreach ($ma_khoa_hoc as $mk)
                        <input type="hidden" name="ma_khoa_hoc[]" value="{{ $mk }}">
                    @endforeach
                    <input type="hidden" name="tu_ngay" value="{{ $tu_ngay }}">
                    <input type="hidden" name="den_ngay" value="{{ $den_ngay }}">
                    <input type="hidden" name="ngay_bao_cao" value="{{ $ngay_bao_cao ?? now()->format('Y-m-d') }}">

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="small text-muted">
                            {{ count($preview) }} học viên — bỏ tick để không xuất.
                            <span class="d-block">Cột Tổng giờ / Tổng km = chỉ phiên <strong>đạt</strong>.</span>
                        </div>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="pl6-tick-all">Chọn tất cả</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="pl6-untick-all">Bỏ chọn</button>
                            <button type="submit" class="btn btn-navy btn-sm">Xuất Excel — Phụ lục 6</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                            <tr>
                                <th style="width:2.5rem"></th>
                                <th>STT</th>
                                <th>Mã HV</th>
                                <th>Họ tên</th>
                                <th>CCCD</th>
                                <th>Hạng</th>
                                <th>Khóa</th>
                                <th>Tổng giờ</th>
                                <th>Tổng km</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($preview as $row)
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" class="pl6-hv-check" name="ma_hoc_vien_chon[]"
                                               value="{{ $row['ma_hoc_vien'] }}"
                                               @checked((int) ($row['ket_luan_csdT'] ?? 0) === 1)>
                                    </td>
                                    <td>{{ $row['stt'] }}</td>
                                    <td class="small"><code>{{ $row['ma_hoc_vien'] }}</code></td>
                                    <td>{{ $row['ho_ten'] ?: '—' }}</td>
                                    <td><code>{{ $row['cccd'] ?: '—' }}</code></td>
                                    <td>{{ $row['hang'] ?: '—' }}</td>
                                    <td class="small">{{ $row['ma_khoa_hoc'] }}</td>
                                    <td>{{ $row['tong_gio'] !== null ? \App\Support\DaoTao\DatHocVienTongHop::formatNumber($row['tong_gio']) : '—' }}</td>
                                    <td>{{ $row['tong_km'] !== null ? \App\Support\DaoTao\DatHocVienTongHop::formatNumber($row['tong_km']) : '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function ($) {
    $(function () {
        var $khoa = $('#ma_khoa_hoc');
        $khoa.select2({
            theme: 'default',
            width: '100%',
            placeholder: $khoa.data('placeholder') || 'Chọn khóa…',
            allowClear: true,
            dropdownParent: $khoa.closest('.form-group'),
            closeOnSelect: false,
            language: {
                noResults: function () { return 'Không tìm thấy'; },
                removeAllItems: function () { return 'Xóa tất cả'; },
            },
        });
        $('#pl6-tick-all').on('click', function () { $('.pl6-hv-check').prop('checked', true); });
        $('#pl6-untick-all').on('click', function () { $('.pl6-hv-check').prop('checked', false); });
    });
})(jQuery);
</script>
@endpush
