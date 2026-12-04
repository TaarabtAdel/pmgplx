@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Thùng rác nhân viên')

@section('content')
    <div class="card card-panel">
        <div class="card-header d-flex align-items-center">
            <span class="mr-auto">Thùng rác — nhân viên đã xoá</span>
            <a href="{{ route('nhansu.quan-ly-nhan-vien.index') }}" class="btn btn-sm btn-outline-secondary">← Danh sách</a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('nhansu.quan-ly-nhan-vien.trash') }}" class="form-row align-items-end mb-3">
                <div class="form-group col-md-4 mb-0">
                    <label>Họ tên|CCCD|Địa chỉ</label>
                    <input type="text" class="form-control form-control-sm" name="tu_khoa" value="{{ $filters['tu_khoa'] }}">
                </div>
                <div class="form-group col-md-2 mb-0">
                    <button type="submit" class="btn btn-sm btn-primary btn-block">Tìm</button>
                </div>
                <div class="col text-right">
                    Tổng: <strong>{{ number_format($items->total()) }}</strong>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Họ tên</th>
                            <th>CCCD</th>
                            <th>Nhân viên</th>
                            <th>Ngày xoá</th>
                            <th width="180">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $i => $row)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $row->HoTen }}</td>
                                <td><code>{{ $row->CCCD ?: '—' }}</code></td>
                                <td>{{ $row->nhanLoaiNhanVien() }}</td>
                                <td class="text-nowrap">{{ $row->NgayXoa?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="text-nowrap">
                                    <form method="POST" action="{{ route('nhansu.quan-ly-nhan-vien.restore', $row->Id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success py-0">Khôi phục</button>
                                    </form>
                                    <form method="POST" action="{{ route('nhansu.quan-ly-nhan-vien.force-destroy', $row->Id) }}" class="d-inline"
                                          onsubmit="return confirm('Xoá vĩnh viễn «{{ $row->HoTen }}»? Không hoàn tác được.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0">Xoá hẳn</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Thùng rác trống.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-2">{{ $items->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
        </div>
    </div>
@endsection
