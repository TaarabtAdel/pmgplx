@extends('PMGPLX.layouts.quan-ly')
@section('title', 'Xem trước kết quả đạt trượt')
@section('content')
<div class="card card-panel">
    <div class="card-header">Báo cáo tỉ lệ đạt trượt các khoá</div>
    <div class="card-body">
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @php($count = $preview['meta']['will_update'])
        <p>{{ $preview['file_name'] }} · {{ $preview['sheet_name'] }} ·
            <strong>{{ $count }} học viên sẽ cập nhật</strong> · {{ count($preview['rows']) - $count }} dòng bỏ qua</p>
        <div class="alert alert-warning">
            Mỗi CCCD chỉ nhập một lần. Hệ thống lấy dòng hợp lệ đầu tiên, kể cả khi chỉ có một môn.
            Dấu — nghĩa là môn đó sẽ không được ghi. Kiểm tra kỹ trước khi xác nhận.
        </div>
        <div class="table-responsive mb-3" style="max-height:60vh">
            <table class="table table-sm table-bordered table-hover mb-0">
                <thead class="thead-light sticky-top">
                    <tr><th>Dòng</th><th>CCCD</th><th>Họ tên trong file</th><th>Học viên PMGPLX</th><th>Khoá</th><th>LT</th><th>TH LXTH</th><th>Trạng thái</th></tr>
                </thead>
                <tbody>
                    @foreach ($preview['rows'] as $row)
                        <tr @class(['table-success' => !$row['reason']])>
                            <td>{{ $row['row'] }}</td>
                            <td>{{ $row['cccd'] }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['student'] }}</td>
                            <td>{{ $row['courseName'] ?: $row['course'] }}</td>
                            @foreach (['lt', 'sh'] as $subject)
                                <td>{{ $labels[$row['marks'][$subject] ?? ''] ?? '—' }}</td>
                            @endforeach
                            <td>{{ $row['reason'] ?? 'Sẽ cập nhật' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <form method="POST" action="{{ route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-sat-hach.confirm') }}">
            @csrf
            <button class="btn btn-success" @disabled(!$count)>Xác nhận cập nhật {{ $count }} học viên</button>
            <a class="btn btn-outline-secondary" href="{{ route('daotao.pdt.cong-cu-nhap.nhap-ket-qua-sat-hach.cancel') }}">Huỷ</a>
        </form>
    </div>
</div>
@endsection
