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
            <div class="alert alert-info small py-2 mb-3">
                Xuất <strong>ZIP 3 file</strong>:
                Báo cáo tổng hợp SXD · Danh sách học viên · Biên bản KT DAT
                (ảnh ĐN/ĐX lấy ngẫu nhiên tối đa 5 HV đã tick).
                <ul class="mb-0 mt-1 pl-3">
                    <li><em>Số HV (BC 1)</em> = tổng HV khóa (TongSoHV / sau lọc) · <em>Hoàn thành</em> = số HV đang tick.</li>
                    <li><strong>Tổng giờ / Tổng km</strong> trên danh sách: chỉ cộng phiên <strong>đạt</strong>.</li>
                </ul>
            </div>

            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('qldtoto.4-dat-cabin-bao-cao-tong-hop.index') }}" class="mb-3" id="form-loc-bcth">
                <input type="hidden" name="loc" value="1">
                <div class="form-row">
                    <div class="form-group col-md-5">
                        <label for="ma_khoa_hoc">Mã khóa học (DAT) <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" id="ma_khoa_hoc" name="ma_khoa_hoc[]" multiple
                                data-placeholder="Chọn một hoặc nhiều khóa…">
                            @foreach ($khoaHocOptions as $kh)
                                <option value="{{ $kh->MaKhoaHoc }}" @selected(in_array($kh->MaKhoaHoc, $ma_khoa_hoc, true))>
                                    {{ $kh->TenKhoaHoc ?: $kh->MaKhoaHoc }} ({{ $kh->MaKhoaHoc }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="tu_ngay">Từ ngày phiên</label>
                        <input type="date" class="form-control form-control-sm" id="tu_ngay" name="tu_ngay" value="{{ $tu_ngay }}">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="den_ngay">Đến ngày phiên</label>
                        <input type="date" class="form-control form-control-sm" id="den_ngay" name="den_ngay" value="{{ $den_ngay }}">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="ngay_bao_cao">Ngày xuất <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="ngay_bao_cao" name="ngay_bao_cao"
                               value="{{ $ngay_bao_cao ?: now()->format('Y-m-d') }}" required>
                        <small class="text-muted">In «Quảng Trị, ngày …» trên BC/biên bản.</small>
                    </div>
                    <div class="form-group col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-outline-primary btn-sm">Lọc</button>
                    </div>
                </div>
            </form>

            @if (! empty($preview) && is_array($preview))
                @php
                    $theoKhoa = collect($preview)->groupBy('ma_khoa_hoc');
                    $tenKhoaMap = collect($khoaHocOptions)->keyBy('MaKhoaHoc');
                    $thuTuKhoa = $ma_khoa_hoc !== []
                        ? $ma_khoa_hoc
                        : $theoKhoa->keys()->all();
                @endphp
                <form method="POST" action="{{ route('qldtoto.4-dat-cabin-bao-cao-tong-hop.export') }}" id="form-xuat-bcth">
                    @csrf
                    @foreach ($ma_khoa_hoc as $mk)
                        <input type="hidden" name="ma_khoa_hoc[]" value="{{ $mk }}">
                    @endforeach
                    <input type="hidden" name="tu_ngay" value="{{ $tu_ngay }}">
                    <input type="hidden" name="den_ngay" value="{{ $den_ngay }}">
                    <input type="hidden" name="ngay_bao_cao" value="{{ $ngay_bao_cao }}">

                    <div class="border rounded p-3 bg-light small mb-3">
                        <strong class="d-block mb-2">Ghi chú theo khóa (tuỳ chọn — cột Ghi chú trên BC SXD / biên bản)</strong>
                        @foreach ($thuTuKhoa as $mk)
                            <div class="form-row align-items-center mb-1">
                                <div class="col-md-3"><code>{{ $mk }}</code> ({{ $theoKhoa->get($mk)?->count() ?? 0 }} HV)</div>
                                <div class="col-md-5">
                                    <input type="text" class="form-control form-control-sm" name="ghi_chu_khoa[{{ $mk }}]"
                                           value="{{ old('ghi_chu_khoa.'.$mk, '') }}" placeholder="VD: Khóa cũ">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="small text-muted">
                            {{ count($preview) }} học viên · {{ count($thuTuKhoa) }} khóa — bỏ tick để không đưa vào hoàn thành / danh sách
                        </div>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="bcth-tick-all">Chọn tất cả</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="bcth-untick-all">Bỏ chọn</button>
                            <button type="submit" class="btn btn-navy btn-sm">Xuất ZIP — 3 file</button>
                        </div>
                    </div>

                    @foreach ($thuTuKhoa as $mk)
                        @php
                            $rowsKhoa = $theoKhoa->get($mk, collect());
                            $opt = $tenKhoaMap->get($mk);
                            $tenKhoa = $opt?->TenKhoaHoc ?: $mk;
                            $hangKhoa = $rowsKhoa->first()['hang'] ?? '';
                        @endphp
                        <div class="border rounded mb-3 bcth-khoa-block" data-ma-khoa="{{ $mk }}">
                            <div class="d-flex flex-wrap justify-content-between align-items-center px-3 py-2 bg-light border-bottom">
                                <div class="small">
                                    <strong>{{ $tenKhoa }}</strong>
                                    <code class="ml-1">{{ $mk }}</code>
                                    @if ($hangKhoa !== '')
                                        <span class="text-muted ml-1">· Hạng {{ $hangKhoa }}</span>
                                    @endif
                                    <span class="text-muted ml-1">({{ $rowsKhoa->count() }} HV)</span>
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary bcth-tick-khoa">Chọn khóa</button>
                                    <button type="button" class="btn btn-outline-secondary bcth-untick-khoa">Bỏ khóa</button>
                                </div>
                            </div>
                            <div class="table-responsive" style="max-height: 18rem; overflow:auto">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="thead-light">
                                    <tr>
                                        <th style="width:2.5rem"></th>
                                        <th style="width:3rem">STT</th>
                                        <th>Mã HV</th>
                                        <th>Họ tên</th>
                                        <th>Hạng</th>
                                        <th>Giờ</th>
                                        <th>Km</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse ($rowsKhoa as $i => $row)
                                        <tr>
                                            <td class="text-center">
                                                <input type="checkbox" class="bcth-hv-check" name="ma_hoc_vien_chon[]"
                                                       value="{{ $row['ma_khoa_hoc'] }}|{{ $row['ma_hoc_vien'] }}"
                                                       @checked((int) ($row['ket_luan_csdT'] ?? 0) === 1)>
                                            </td>
                                            <td>{{ $i + 1 }}</td>
                                            <td class="small"><code>{{ $row['ma_hoc_vien'] }}</code></td>
                                            <td>{{ $row['ho_ten'] }}</td>
                                            <td>{{ $row['hang'] }}</td>
                                            <td>{{ \App\Support\DaoTao\DatHocVienTongHop::formatNumber($row['tong_gio'] ?? 0) }}</td>
                                            <td>{{ \App\Support\DaoTao\DatHocVienTongHop::formatNumber($row['tong_km'] ?? 0) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-3">Không có học viên khóa này.</td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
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
        $('#bcth-tick-all').on('click', function () { $('.bcth-hv-check').prop('checked', true); });
        $('#bcth-untick-all').on('click', function () { $('.bcth-hv-check').prop('checked', false); });
        $(document).on('click', '.bcth-tick-khoa', function () {
            $(this).closest('.bcth-khoa-block').find('.bcth-hv-check').prop('checked', true);
        });
        $(document).on('click', '.bcth-untick-khoa', function () {
            $(this).closest('.bcth-khoa-block').find('.bcth-hv-check').prop('checked', false);
        });
    });
})(jQuery);
</script>
@endpush
