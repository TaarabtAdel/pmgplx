@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Quản lý nhân viên')

@php
    $oldCreate = old('_form') === 'create';
    $oldEdit = old('_form') === 'edit';
@endphp

@section('content')
    <div class="card card-panel">
        <div class="card-header d-flex align-items-center">
            <span class="mr-auto">Danh sách nhân viên</span>
            <button type="button" class="btn btn-sm btn-navy mr-2" data-toggle="modal" data-target="#modalThemNhanSu">
                ＋ Thêm nhân viên
            </button>
            <a href="{{ route('nhansu.quan-ly-nhan-vien.trash') }}" class="btn btn-sm btn-outline-secondary">
                Thùng rác @if ($trashCount > 0)<span class="badge badge-secondary">{{ $trashCount }}</span>@endif
            </a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('nhansu.quan-ly-nhan-vien.index') }}" class="form-row align-items-end mb-3">
                <div class="form-group col-md-3 mb-0">
                    <label>Họ tên|CCCD|Địa chỉ</label>
                    <input type="text" class="form-control form-control-sm" name="tu_khoa" value="{{ $filters['tu_khoa'] }}" placeholder="Từ khoá">
                </div>
                <div class="form-group col-md-2 mb-0">
                    <label>Loại NV</label>
                    <select class="form-control form-control-sm" name="loai">
                        <option value="">—Tất cả—</option>
                        @foreach ($loaiOptions as $ma => $ten)
                            <option value="{{ $ma }}" @selected($filters['loai'] === $ma)>{{ $ten }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 mb-0">
                    <label>Thời hạn</label>
                    <select class="form-control form-control-sm" name="thoi_han">
                        <option value="">—Tất cả—</option>
                        <option value="1" @selected($filters['thoi_han'] === '1')>Có</option>
                        <option value="0" @selected($filters['thoi_han'] === '0')>Không</option>
                    </select>
                </div>
                <div class="form-group col-md-2 mb-0">
                    <button type="submit" class="btn btn-sm btn-primary btn-block">Tìm kiếm</button>
                </div>
                <div class="col ml-auto text-right">
                    Tổng: <strong>{{ number_format($items->total()) }}</strong>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped table-hover table-data mb-0">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Họ tên</th>
                            <th>Ngày sinh</th>
                            <th>CCCD</th>
                            <th>Địa chỉ</th>
                            <th>Ngày HĐ TV</th>
                            <th>Số HĐ TV</th>
                            <th>Ngày HĐ CT</th>
                            <th>Số HĐ CT</th>
                            <th>Thời hạn</th>
                            <th>Nhân viên</th>
                            <th width="130">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $i => $row)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $row->HoTen }}</td>
                                <td class="text-nowrap">{{ $row->NgaySinh?->format('d/m/Y') ?? '—' }}</td>
                                <td><code>{{ $row->CCCD ?: '—' }}</code></td>
                                <td>{{ $row->DiaChi ?: '—' }}</td>
                                <td class="text-nowrap">{{ $row->NgayHdThuViec?->format('d/m/Y') ?? '—' }}</td>
                                <td>{{ $row->SoHdThuViec ?: '—' }}</td>
                                <td class="text-nowrap">{{ $row->NgayHdChinhThuc?->format('d/m/Y') ?? '—' }}</td>
                                <td>{{ $row->SoHdChinhThuc ?: '—' }}</td>
                                <td>{{ $row->CoThoiHan ? 'Có' : 'Không' }}</td>
                                <td>
                                    <span class="badge {{ $row->LoaiNhanVien === 'luu_luong' ? 'badge-warning' : 'badge-info' }}">
                                        {{ $row->nhanLoaiNhanVien() }}
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 btn-sua"
                                            data-id="{{ $row->Id }}"
                                            data-ho-ten="{{ $row->HoTen }}"
                                            data-ngay-sinh="{{ $row->NgaySinh?->format('Y-m-d') }}"
                                            data-cccd="{{ $row->CCCD }}"
                                            data-dia-chi="{{ $row->DiaChi }}"
                                            data-hd-thu="{{ $row->NgayHdThuViec?->format('Y-m-d') }}"
                                            data-so-hd-thu="{{ $row->SoHdThuViec }}"
                                            data-hd-chinh="{{ $row->NgayHdChinhThuc?->format('Y-m-d') }}"
                                            data-so-hd-chinh="{{ $row->SoHdChinhThuc }}"
                                            data-thoi-han="{{ (int) $row->CoThoiHan }}"
                                            data-loai="{{ $row->LoaiNhanVien }}"
                                            title="Sửa">✎</button>
                                    <form method="POST" action="{{ route('nhansu.quan-ly-nhan-vien.destroy', $row->Id) }}" class="d-inline"
                                          onsubmit="return confirm('Chuyển «{{ $row->HoTen }}» vào thùng rác?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0" title="Xoá">✕</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">Chưa có nhân viên.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-2">{{ $items->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
        </div>
    </div>

    {{-- Modal thêm --}}
    <div class="modal fade" id="modalThemNhanSu" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form method="POST" action="{{ route('nhansu.quan-ly-nhan-vien.store') }}" class="modal-content" autocomplete="off">
                @csrf
                <input type="hidden" name="_form" value="create">
                <div class="modal-header py-2">
                    <h5 class="modal-title">Thêm nhân viên</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Họ tên <span class="text-danger">*</span></label>
                            <input type="text" name="ho_ten" class="form-control form-control-sm" maxlength="200" required
                                   value="{{ $oldCreate ? old('ho_ten') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Ngày sinh</label>
                            <input type="date" name="ngay_sinh" class="form-control form-control-sm"
                                   value="{{ $oldCreate ? old('ngay_sinh') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>CCCD</label>
                            <input type="text" name="cccd" class="form-control form-control-sm" maxlength="20"
                                   value="{{ $oldCreate ? old('cccd') : '' }}">
                        </div>
                        <div class="form-group col-md-12">
                            <label>Địa chỉ</label>
                            <input type="text" name="dia_chi" class="form-control form-control-sm" maxlength="500"
                                   value="{{ $oldCreate ? old('dia_chi') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Ngày HĐ thử việc</label>
                            <input type="date" name="ngay_hd_thu_viec" class="form-control form-control-sm"
                                   value="{{ $oldCreate ? old('ngay_hd_thu_viec') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Số HĐ thử việc</label>
                            <input type="text" name="so_hd_thu_viec" class="form-control form-control-sm" maxlength="100"
                                   value="{{ $oldCreate ? old('so_hd_thu_viec') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Ngày HĐ chính thức</label>
                            <input type="date" name="ngay_hd_chinh_thuc" class="form-control form-control-sm"
                                   value="{{ $oldCreate ? old('ngay_hd_chinh_thuc') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Số HĐ chính thức</label>
                            <input type="text" name="so_hd_chinh_thuc" class="form-control form-control-sm" maxlength="100"
                                   value="{{ $oldCreate ? old('so_hd_chinh_thuc') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Thời hạn</label>
                            <select name="co_thoi_han" class="form-control form-control-sm">
                                <option value="0" @selected($oldCreate ? old('co_thoi_han', '0') === '0' : true)>Không</option>
                                <option value="1" @selected($oldCreate && old('co_thoi_han') === '1')>Có</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Nhân viên <span class="text-danger">*</span></label>
                            <select name="loai_nhan_vien" class="form-control form-control-sm" required>
                                @foreach ($loaiOptions as $ma => $ten)
                                    <option value="{{ $ma }}" @selected(($oldCreate ? old('loai_nhan_vien', 'chinh') : 'chinh') === $ma)>{{ $ten }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-navy">Thêm</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal sửa --}}
    <div class="modal fade" id="modalSuaNhanSu" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form method="POST" class="modal-content" id="form-sua-nhan-su">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="edit">
                <input type="hidden" name="tu_khoa_loc" value="{{ $filters['tu_khoa'] }}">
                <input type="hidden" name="loai_loc" value="{{ $filters['loai'] }}">
                <input type="hidden" name="thoi_han_loc" value="{{ $filters['thoi_han'] }}">
                <div class="modal-header py-2">
                    <h5 class="modal-title">Sửa nhân viên</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Họ tên <span class="text-danger">*</span></label>
                            <input type="text" name="ho_ten" id="sua-ho-ten" class="form-control form-control-sm" maxlength="200" required
                                   value="{{ $oldEdit ? old('ho_ten') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Ngày sinh</label>
                            <input type="date" name="ngay_sinh" id="sua-ngay-sinh" class="form-control form-control-sm"
                                   value="{{ $oldEdit ? old('ngay_sinh') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>CCCD</label>
                            <input type="text" name="cccd" id="sua-cccd" class="form-control form-control-sm" maxlength="20"
                                   value="{{ $oldEdit ? old('cccd') : '' }}">
                        </div>
                        <div class="form-group col-md-12">
                            <label>Địa chỉ</label>
                            <input type="text" name="dia_chi" id="sua-dia-chi" class="form-control form-control-sm" maxlength="500"
                                   value="{{ $oldEdit ? old('dia_chi') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Ngày HĐ thử việc</label>
                            <input type="date" name="ngay_hd_thu_viec" id="sua-hd-thu" class="form-control form-control-sm"
                                   value="{{ $oldEdit ? old('ngay_hd_thu_viec') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Số HĐ thử việc</label>
                            <input type="text" name="so_hd_thu_viec" id="sua-so-hd-thu" class="form-control form-control-sm" maxlength="100"
                                   value="{{ $oldEdit ? old('so_hd_thu_viec') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Ngày HĐ chính thức</label>
                            <input type="date" name="ngay_hd_chinh_thuc" id="sua-hd-chinh" class="form-control form-control-sm"
                                   value="{{ $oldEdit ? old('ngay_hd_chinh_thuc') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Số HĐ chính thức</label>
                            <input type="text" name="so_hd_chinh_thuc" id="sua-so-hd-chinh" class="form-control form-control-sm" maxlength="100"
                                   value="{{ $oldEdit ? old('so_hd_chinh_thuc') : '' }}">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Thời hạn</label>
                            <select name="co_thoi_han" id="sua-thoi-han" class="form-control form-control-sm">
                                <option value="0" @selected($oldEdit ? old('co_thoi_han', '0') === '0' : true)>Không</option>
                                <option value="1" @selected($oldEdit && old('co_thoi_han') === '1')>Có</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Nhân viên <span class="text-danger">*</span></label>
                            <select name="loai_nhan_vien" id="sua-loai" class="form-control form-control-sm" required>
                                @foreach ($loaiOptions as $ma => $ten)
                                    <option value="{{ $ma }}" @selected(($oldEdit ? old('loai_nhan_vien', 'chinh') : 'chinh') === $ma)>{{ $ten }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-navy">Lưu</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.btn-sua').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var d = btn.dataset;
            var form = document.getElementById('form-sua-nhan-su');
            form.action = @json(url('/nhan-su/quan-ly-nhan-vien')) + '/' + d.id;
            document.getElementById('sua-ho-ten').value = d.hoTen || '';
            document.getElementById('sua-ngay-sinh').value = d.ngaySinh || '';
            document.getElementById('sua-cccd').value = d.cccd || '';
            document.getElementById('sua-dia-chi').value = d.diaChi || '';
            document.getElementById('sua-hd-thu').value = d.hdThu || '';
            document.getElementById('sua-so-hd-thu').value = d.soHdThu || '';
            document.getElementById('sua-hd-chinh').value = d.hdChinh || '';
            document.getElementById('sua-so-hd-chinh').value = d.soHdChinh || '';
            document.getElementById('sua-thoi-han').value = d.thoiHan === '1' ? '1' : '0';
            document.getElementById('sua-loai').value = d.loai || 'chinh';
            $('#modalSuaNhanSu').modal('show');
        });
    });
    @if ($oldCreate && $errors->any())
        $('#modalThemNhanSu').modal('show');
    @endif
    @if ($oldEdit && $errors->any())
        $('#modalSuaNhanSu').modal('show');
    @endif
})();
</script>
@endpush
