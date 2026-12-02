@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Nhập lịch từ file')

@section('content')
    @include('PMGPLX.lich.partials.nhap-lich-import-routes')
    <div class="card card-panel mb-3">
        <div class="card-header bg-light">Hướng dẫn sử dụng</div>
        <div class="card-body pb-2">
            <p class="mb-2">
                Chức năng nhập lịch thực hành từ file Excel theo mẫu PMGPLX, qua các bước xem trước trước khi ghi vào database.
            </p>
            <ol class="mb-3 pl-3">
                <li class="mb-2">
                    Chuẩn bị file Excel đúng mẫu: mỗi giáo viên chiếm <strong>7 cột</strong>
                    (Thứ, Thời Gian, Số Giờ, Nội dung, Chi tiết, Bắt đầu, Kết thúc).
                    Dòng header cột <strong>Nội dung</strong> có tên GV + biển số xe; cột <strong>Chi tiết</strong> có mã GV + mã khóa học.
                </li>
                <li class="mb-2">
                    Cột <strong>Thời Gian</strong> (ngày) ghi theo <strong>dd/mm/yyyy</strong> (ví dụ <code>18/08/2026</code>).
                    Nếu tháng &gt; 12 hoặc sai định dạng, hệ thống báo lỗi ngay khi đọc file.
                </li>
                <li class="mb-2">
                    Chọn file (<code>.xls</code>, <code>.xlsx</code>, <code>.csv</code>) và bấm <strong>Xem trước kết quả</strong>.
                </li>
                <li class="mb-2">
                    Kiểm tra dữ liệu đọc từ Excel — dòng nền vàng là <strong>ngày nghỉ</strong> (Nội dung và Chi tiết trống), sẽ không lưu.
                    Bấm <strong>Xem trước lưu vào phần mềm</strong> để sang bước tiếp theo.
                </li>
                <li class="mb-2">
                    Màn <strong>Lịch giáo viên</strong>: sửa giờ nếu cần (định dạng <strong>24 giờ</strong>, vd. <code>05:59</code>).
                    Hệ thống chặn theo 2 quy tắc:
                    <ul class="mb-0 mt-1">
                        <li><strong>1 GV không chồng giờ với khóa khác</strong> (đã có trên PM hoặc trong cùng file).</li>
                        <li><strong>GV sáng và GV chiều dùng chung một xe</strong> không được chồng khung giờ
                            (một xe chỉ chạy một ca tại một thời điểm) — kể cả cùng khóa.</li>
                    </ul>
                </li>
                <li class="mb-2">
                    Màn <strong>Lịch xe tập lái</strong>: kiểm tra biển số và địa điểm (cùng quy tắc xe chung ở trên).
                    Dòng có <strong>Tự động</strong> (nền tím) cần <strong>dò lại xe tập</strong> trước khi tiếp tục.
                </li>
                <li class="mb-2">
                    Màn <strong>Xem trước DB</strong>: kiểm tra lần cuối, bấm <strong>Xác nhận lưu DB</strong> để ghi vào phần mềm.
                </li>
            </ol>
            <div class="alert alert-danger mb-3">
                <strong>Thay thế lịch theo khóa:</strong>
                Khi xác nhận lưu, hệ thống sẽ <strong>xóa toàn bộ lịch thực hành cũ</strong>
                (lịch giáo viên TH và lịch xe tập lái có ngày)
                của <strong>mỗi mã khóa học</strong> có trong file đang nhập,
                rồi ghi <strong>lịch mới</strong> từ file với
                <code>IsKhoaHocGiaoVien=0</code> / <code>IsKhoaHocXeTap=0</code>
                (buổi lịch có ngày), đồng thời bổ sung dòng <strong>gán khóa</strong>
                <code>Is=1</code> (không ngày): mỗi GV một dòng, mỗi biển số xe một dòng.
                Các khóa không có trong file không bị đụng tới.
            </div>
            <div class="alert alert-warning mb-0">
                <strong>Lưu ý:</strong>
                Mã giáo viên, mã khóa học và xe tập trong file phải <strong>đã có sẵn</strong> trong phần mềm.
                Dòng <strong>Bổ Sung</strong> / <strong>CABIN</strong> sẽ không lưu lịch tương ứng.
                Ngày nghỉ (dòng trống Nội dung / Chi tiết) không được ghi — buổi cũ của ngày đó cũng mất sau khi thay lịch khóa.
                Có thể <strong>Hủy</strong> hoặc quay lại chọn file bất cứ lúc nào trong quá trình xem trước.
            </div>
        </div>
    </div>

    <div class="card card-panel">
        <div class="card-header">Nhập lịch từ file</div>
        <div class="card-body">
            <div class="alert alert-danger py-2 mb-3">
                Nhập lịch sẽ <strong>xóa toàn bộ lịch cũ của khóa đang nhập</strong> và thay thế bằng lịch mới nhập vào.
                Nếu chỉ cần <strong>thay giáo viên và xe</strong> vào buổi trùng khung thời gian (không xóa cả khóa),
                dùng <a href="{{ route('pmgplx.lich.nhap-thay-the.create') }}" class="alert-link font-weight-bold">Nhập lịch thay thế</a>.
            </div>
            <form method="POST" action="{{ $nhapLichRoutes['store'] }}" enctype="multipart/form-data">
                @csrf

                <div class="form-group col-md-6 px-0">
                    <label for="file">Chọn file Excel</label>
                    <input type="file" name="file" id="file" class="form-control-file" accept=".xls,.xlsx,.csv" required>
                </div>

                <button type="submit" class="btn btn-navy btn-lg">Xem trước kết quả</button>
            </form>
        </div>
    </div>
@endsection
