@extends('PMGPLX.layouts.quan-ly')
@section('title', 'Nhập file thu tiền')
@section('content')
<div class="card card-panel">
    <div class="card-header">Nhập file thu tiền
        <a class="float-right" href="{{ route('daotao.pdt.bc.thu-tien-hoc-vien') }}">Thu tiền học viên</a>
    </div>
    <div class="card-body">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @error('file')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror
        <p>Chọn file Excel có các cột <strong>CCCD, Khoản nộp, Số tiền</strong>. Hệ thống đọc sheet Thu tien hoặc sheet đầu tiên nếu không có Thu tien.</p>
        <p>Mỗi dòng khớp duy nhất một hồ sơ sẽ cộng tiền vào khoản tương ứng với nội dung “Cập nhật từ file thu tiền”. Các dòng cùng CCCD, khoản, số tiền và thời gian thu (nếu có) chỉ được nhập một lần.</p>
        <form method="post" enctype="multipart/form-data" action="{{ route('daotao.pdt.cong-cu-nhap.nhap-thu-tien') }}">
            @csrf
            <input type="file" name="file" accept=".xlsx,.xls" required aria-label="File thu tiền">
            <button class="btn btn-primary">Xem trước</button>
        </form>
        @if ($rows)
            <hr>
            <form id="nop-tien" method="post" action="{{ route('daotao.pdt.cong-cu-nhap.nhap-thu-tien.confirm') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <strong>{{ $valid->count() }} khoản chờ nộp · {{ number_format($valid->sum('amount'), 0, ',', '.') }} đ</strong>
                · Không nộp thêm {{ count($rows) - $valid->count() }} dòng
                <button name="target" value="all" class="btn btn-success ml-3" @disabled($valid->isEmpty())>Nộp tất cả</button>
                <a class="btn btn-link" href="{{ route('daotao.pdt.cong-cu-nhap.nhap-thu-tien') }}">Đóng</a>
            </form>
            <div class="table-responsive mt-3">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>Dòng</th><th>CCCD</th><th>Học viên</th><th>Khoản nộp</th><th>Khoản</th><th>Số tiền (đ)</th><th>Trạng thái</th><th>Nộp theo học viên</th></tr></thead>
                    <tbody>
                    @php($groups = $valid->groupBy('id'))
                    @foreach ($rows as $row)
                        <tr @class(['table-warning' => $row['error'] !== ''])>
                            <td>{{ $row['line'] }}</td><td>{{ $row['cccd'] }}</td><td>{{ $row['name'] ?? '—' }}</td>
                            <td>{{ $row['label'] }}</td><td>{{ \App\Models\DaoTao\ThuTienHocVien::NHAN_MON[$row['key']] ?? '—' }}</td>
                            <td class="text-right">{{ ctype_digit($row['amount']) ? number_format((int) $row['amount'], 0, ',', '.') : $row['amount'] }}</td>
                            <td>{{ $row['error'] ?: 'Sẵn sàng' }}</td>
                            <td>
                                @if (!$row['error'])
                                    @php($group = $groups->get($row['id']))
                                    <button form="nop-tien" name="target" value="{{ $row['id'] }}" class="btn btn-sm btn-outline-primary">
                                        Nộp {{ $group->count() }} khoản · {{ number_format($group->sum('amount'), 0, ',', '.') }} đ
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
