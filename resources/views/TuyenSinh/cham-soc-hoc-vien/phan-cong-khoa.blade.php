@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Phân công khóa chăm sóc')

@section('content')
    <div class="card card-panel">
        <div class="card-header">Chăm sóc học viên — phân công khóa</div>
        <div class="card-body">

            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif

            <p class="small text-muted mb-3">
                Gán khóa cho nhân viên. Trên «Danh sách chăm sóc», nhân viên chỉ thấy và sửa học viên thuộc khóa được gán
                (admin xem tất cả).
            </p>

            <form method="POST" action="{{ route('tuyensinh.cshv.phan-cong-khoa.luu') }}">
                @csrf
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="min-width:12rem">Nhân viên</th>
                                <th>Khóa được phân công</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                @php
                                    $uid = (int) $user->getKey();
                                    $daGan = $phanCong[$uid] ?? [];
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $user->Ten ?? ('#'.$uid) }}</strong>
                                        <div class="small text-muted">
                                            {{ number_format($soHvTheoNhanVien[$uid] ?? 0) }} học viên đã phân công
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap">
                                            @foreach ($khoaOptions as $k)
                                                @php $soKhoa = (int) ($soHvTheoKhoa[$k] ?? 0); @endphp
                                                <label class="mr-3 mb-1 small">
                                                    <input type="checkbox"
                                                           name="assignments[{{ $uid }}][]"
                                                           value="{{ $k }}"
                                                           @checked(in_array($k, $daGan, true))>
                                                    {{ $k }} ({{ number_format($soKhoa) }})
                                                </label>
                                            @endforeach
                                            @if ($khoaOptions->isEmpty())
                                                <span class="text-muted">—</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-navy btn-sm">Lưu phân công</button>
            </form>
        </div>
    </div>
@endsection