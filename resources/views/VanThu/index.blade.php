@extends('PMGPLX.layouts.quan-ly')
@section('title', $title)
@push('styles')
<style>
    .vt-register { table-layout: fixed; font-size: .9rem; }
    .vt-register :is(th, td) { padding: .7rem .5rem; vertical-align: middle; overflow-wrap: anywhere; }
    .vt-register small { display: block; color: #586575; font-size: .84rem; margin-top: .2rem; }
    .vt-preview { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
    .vt-register .badge { white-space: normal; font-size: .8rem; }
    .vt-register .vt-details { background: #f6f8fb; }
    .vt-toolbar { display: flex; align-items: center; gap: .25rem; }
    .vt-toolbar .btn { padding: .25rem .4rem; font-size: .84rem; white-space: nowrap; }
    .vt-toolbar .badge { font-size: .7rem; }
    .vt-details dd { white-space: pre-line; }
    .vt-outgoing-details { display: grid; grid-template-columns: minmax(0, 1fr) auto; column-gap: 1rem; overflow-wrap: anywhere; }
    .vt-outgoing-details > .vt-content { grid-column: 1 / -1; }
    @media (max-width: 991.98px) {
        .vt-register, .vt-register tbody, .vt-register tr, .vt-register td { display: block; }
        .vt-register thead { display: none; }
        .vt-register tbody { display: grid; grid-template-columns: minmax(0,1fr); }
        .vt-register tr.vt-entry { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); margin-top: .75rem; border-top: 2px solid #cdd8e4; }
        .vt-entry td { border: 0; padding: .4rem; }
        .vt-entry td:first-child { display: none; }
        .vt-entry .vt-main, .vt-entry .vt-actions { grid-column: 1 / -1; }
        .vt-entry [data-label]::before { content: attr(data-label); display: block; color: #586575; font-size: .78rem; }
    }
</style>
@endpush
@section('content')
@php
    $incoming = $loai === 'den';
    $detailKeys = $incoming ? ['CoQuan', 'NoiDung', 'GhiChu'] : ['NoiDung', 'NoiNhan', 'SoBan'];
    $formatDate = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : '—';
@endphp
<div class="card card-panel">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span>{{ $trash ? 'Thùng rác · '.$title : ($loai === 'luu' ? $title : 'Sổ '.mb_strtolower($title)) }} ({{ $rows->total() }})</span>
        <div>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route($prefix.($trash ? 'index' : 'trash')) }}">{{ $trash ? 'Quay lại sổ' : 'Thùng rác' }}</a>
        @unless ($trash)
        <a class="btn btn-primary btn-sm" href="{{ route($prefix.'create') }}">+ Thêm công văn</a>
        @endunless
        </div>
    </div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        @if (session('vanthu'))
            <div class="alert alert-success">{{ session('vanthu') }}</div>
        @endif
        <form class="form-row align-items-end mb-3">
            <div class="col-md mb-2">
                <label for="q">Tìm kiếm</label>
                <input class="form-control" name="q" id="q" maxlength="150" placeholder="Số, nội dung, người liên quan…" value="{{ request('q') }}">
            </div>
            <div class="col-md-auto mb-2">
                <label for="status">Trạng thái</label>
                <select class="form-control" name="status" id="status">
                    <option value="">Tất cả</option>
                    @foreach ($statuses as $status)
                        <option @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            @foreach (['from' => $fields[$date][0].' từ', 'to' => 'Đến ngày'] as $key => $label)
                <div class="col-md-auto mb-2">
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input type="date" class="form-control" name="{{ $key }}" id="{{ $key }}" value="{{ request($key) }}">
                </div>
            @endforeach
            <div class="col-md-auto mb-2">
                <button class="btn btn-primary">Lọc</button>
                <a class="btn btn-light" href="{{ url()->current() }}">Bỏ lọc</a>
            </div>
        </form>
        <table class="table vt-register mb-3">
            <thead class="thead-light">
                <tr>
                    <th style="width: 3rem">STT</th>
                    <th style="width: 15%">Số, ký hiệu<small>Ngày ban hành</small></th>
                    <th>{{ $incoming ? 'Cơ quan ban hành' : 'Nơi nhận' }}<small>{{ $incoming ? 'Nội dung' : 'Trích yếu' }}</small></th>
                    <th style="width: 17%">{{ $incoming ? 'Người xử lý' : 'Người ký' }}<small>{{ $incoming ? 'Người nhận' : 'Người lập' }}</small></th>
                    <th style="width: 16%">
                        Trạng thái
                        @if ($incoming)
                            <small>Ngày nhận</small>
                        @endif
                    </th>
                    <th style="width: 16.5rem">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $item)
                    @php
                        $attachments = $files->get($item->Id, []);
                        $late = $incoming && $item->HanXuLy && $item->HanXuLy < today()->toDateString() && $item->TrangThai !== 'Đã hoàn thành';
                        $color = $item->TrangThai === $statuses[2] ? 'success' : ($item->TrangThai === $statuses[1] ? 'info' : 'secondary');
                    @endphp
                    <tr class="vt-entry">
                        <td class="text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                        <td>
                            @if ($trash)
                                <strong>{{ $item->SoKyHieu }}</strong>
                                <small>Đã xóa {{ \Carbon\Carbon::parse($item->NgayXoa)->format('d/m/Y H:i') }}</small>
                            @else
                            <a class="font-weight-bold" href="{{ route($prefix.'edit', $item->Id) }}">{{ $item->SoKyHieu }}</a>
                            @endif
                            <small>{{ $formatDate($item->NgayBanHanh) }}</small>
                        </td>
                        <td class="vt-main">
                            <strong class="d-block text-truncate">{{ $incoming ? $item->CoQuan : $item->NoiNhan }}</strong>
                            <span class="vt-preview">{{ $item->NoiDung }}</span>
                            @if ($loai === 'luu')
                                <small>{{ $item->SoBan ?? '—' }} bản · Bản lưu: {{ $item->DonViLuu ?: '—' }}</small>
                            @endif
                        </td>
                        <td data-label="{{ $incoming ? 'Người xử lý' : 'Người ký' }}">
                            {{ ($incoming ? $item->NguoiXuLy : $item->NguoiKy) ?: '—' }}
                            <small>{{ $incoming ? 'Nhận · '.($item->NguoiNhan ?: '—') : 'Lập · '.($item->NguoiLap ?: '—') }}</small>
                        </td>
                        <td>
                            <span class="badge badge-{{ $color }}">{{ $item->TrangThai }}</span>
                            @if ($incoming)
                                <small>Nhận · {{ $formatDate($item->NgayNhan) }}</small>
                            @endif
                            @if ($incoming && $item->HanXuLy)
                                <small @class(['text-danger font-weight-bold' => $late])>{{ $late ? 'Quá hạn' : 'Hạn' }} · {{ $formatDate($item->HanXuLy) }}</small>
                            @endif
                        </td>
                        <td class="vt-actions">
                            <div class="vt-toolbar" role="group" aria-label="Thao tác với {{ $item->SoKyHieu }}">
                                <button type="button" class="btn btn-light text-primary" data-toggle="collapse"
                                        aria-label="Chi tiết, {{ count($attachments) }} tệp"
                                        data-target="#vt-{{ $item->Id }}" aria-expanded="false" aria-controls="vt-{{ $item->Id }}">
                                    Chi tiết
                                    @if (count($attachments))
                                        <span class="badge badge-primary">{{ count($attachments) }}</span>
                                    @endif
                                </button>
                                <a class="btn btn-light text-secondary" href="{{ route($prefix.'history', $item->Id) }}">
                                    Lịch sử
                                </a>
                                @if ($trash)
                                    <form method="post" action="{{ route($prefix.'restore', $item->Id) }}">
                                        @csrf
                                        <button class="btn btn-outline-success">
                                            Khôi phục
                                        </button>
                                    </form>
                                @else
                                    <a class="btn btn-light text-primary" href="{{ route($prefix.'edit', $item->Id) }}">
                                        Sửa
                                    </a>
                                    @if ($canDelete)
                                        <form method="post" action="{{ route($prefix.'destroy', $item->Id) }}"
                                              onsubmit="return confirm('Chuyển công văn này vào thùng rác?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-light text-danger">
                                                Xóa
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="6" class="p-0 border-0 vt-details">
                            <div class="collapse" id="vt-{{ $item->Id }}">
                                <div class="row mx-0 py-3">
                                    <dl class="col-md-8 mb-0 {{ $incoming ? '' : 'vt-outgoing-details' }}">
                                        @foreach ($detailKeys as $key)
                                            <div class="{{ $key === 'NoiDung' ? 'vt-content' : '' }}">
                                                <dt>{{ $fields[$key][0] }}</dt>
                                                <dd>{{ $item->$key ?? '—' }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                    <div class="col-md-4">
                                        <strong>Tệp đính kèm</strong>
                                        @forelse ($attachments as $file)
                                            @if ($trash)
                                                <span class="d-block">{{ $file->TenTep }}</span>
                                            @else
                                            <a class="d-block mt-1" href="{{ route($prefix.'download', [$item->Id, $file->Id]) }}">
                                                <span class="badge badge-light">{{ $file->Nhom === 'scan' ? 'Scan' : 'Tài liệu' }}</span>
                                                {{ $file->TenTep }}
                                            </a>
                                            @endif
                                        @empty
                                            <small>Chưa có tệp</small>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4">Không có công văn phù hợp.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $rows->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
