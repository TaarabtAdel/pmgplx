@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Danh sách đã rút')

@section('content')
    <div class="card card-panel">
        <div class="card-header">Chăm sóc học viên — danh sách đã rút</div>
        <div class="card-body">

            <form method="GET" action="{{ route('tuyensinh.cshv.da-rut') }}" class="form-row align-items-end mb-3">
                <div class="form-group col-md-4 mb-2">
                    <label for="q">Tìm (tên / CCCD / SĐT)</label>
                    <input type="search" name="q" id="q" class="form-control form-control-sm" value="{{ $filters['q'] }}">
                </div>
                <div class="form-group col-md-2 mb-2">
                    <label for="khoa">Khóa</label>
                    <select name="khoa" id="khoa" class="form-control form-control-sm">
                        <option value="">— Tất cả —</option>
                        @foreach ($khoaOptions as $k)
                            <option value="{{ $k }}" @selected($filters['khoa'] === $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 mb-2">
                    <label for="hang">Hạng</label>
                    <select name="hang" id="hang" class="form-control form-control-sm">
                        <option value="">— Tất cả —</option>
                        @foreach ($hangOptions as $h)
                            <option value="{{ $h }}" @selected($filters['hang'] === $h)>{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 mb-2">
                    <button type="submit" class="btn btn-sm btn-outline-primary btn-block">Lọc</button>
                </div>
                <div class="form-group col-md-2 mb-2 text-md-right">
                    <a href="{{ route('tuyensinh.cshv.da-rut.export', request()->except('page')) }}" class="btn btn-sm btn-outline-secondary btn-block">Xuất Excel</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-2">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Ngày</th>
                            <th>Hạng / Khóa</th>
                            <th>Họ tên / CCCD</th>
                            <th>SĐT</th>
                            <th>Tuyển sinh</th>
                            <th>TT mời HV</th>
                            <th>Ghi chú</th>
                            <th>Ngày cập nhật</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $row)
                            <tr>
                                <td class="text-muted">{{ $items->firstItem() + $loop->index }}</td>
                                <td>{{ $row->Ngay?->format('d/m/Y') ?? '—' }}</td>
                                <td>
                                    @php
                                        $hangKhoa = collect([$row->Hang, $row->Khoa])->filter(fn ($v) => filled($v))->implode(' / ');
                                    @endphp
                                    {{ $hangKhoa !== '' ? $hangKhoa : '—' }}
                                </td>
                                <td>
                                    <strong>{{ $row->HoTen ?: '—' }}</strong>
                                    <div class="small text-monospace text-muted">{{ $row->CCCD }}</div>
                                </td>
                                <td class="text-monospace">{{ $row->SDT ?: '—' }}</td>
                                <td>{{ $row->TuyenSinh ?: '—' }}</td>
                                <td>{{ $row->TrangThaiMoiHV ?: '—' }}</td>
                                <td class="small">{{ $row->GhiChu ?: '—' }}</td>
                                <td class="small text-nowrap">{{ $row->NgayCapNhat?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-muted text-center py-4">Không có học viên «Đã rút» theo bộ lọc.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        </div>
    </div>
@endsection