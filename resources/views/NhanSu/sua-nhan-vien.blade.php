@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Sửa nhân viên')

@section('content')
    <div class="card card-panel">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0">Sửa nhân viên · {{ $item->HoTen }}</h5>
            <a href="{{ route('nhansu.quan-ly-nhan-vien.index', $filters) }}">Quay lại danh sách</a>
        </div>
        <div class="card-body">
            <nav class="nav nav-tabs mb-3" aria-label="Chi tiết nhân viên">
                <a class="nav-link {{ $hoSo ? '' : 'active' }}"
                   href="{{ route('nhansu.quan-ly-nhan-vien.edit', ['id' => $item->Id, 'tab' => 'thong-tin', ...$filters]) }}">Thông tin</a>
                <a class="nav-link {{ $hoSo ? 'active' : '' }}"
                   href="{{ route('nhansu.quan-ly-nhan-vien.edit', ['id' => $item->Id, 'tab' => 'ho-so', ...$filters]) }}">Hồ sơ</a>
            </nav>
            @if ($hoSo)
                @include('NhanSu.ho-so')
            @else
                @include('NhanSu.thong-tin')
            @endif
        </div>
    </div>
@endsection
