@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Cập nhật danh sách chăm sóc')

@push('styles')
<style>
    .cshv-sheet-list { max-height: 14rem; overflow: auto; border: 1px solid #dee2e6; background: #fff; padding: .5rem .75rem; }
</style>
@endpush

@section('content')
    <div class="card card-panel" id="nhap-file">
        <div class="card-header">Chăm sóc học viên — cập nhật danh sách từ Excel</div>
        <div class="card-body">

            <p class="small text-muted mb-3">
                File Excel: <code>STT, NGÀY, HẠNG, KHÓA, HỌ TÊN, CCCD, SĐT, TUYỂN SINH</code>
                (+ <code>NGÀY SINH</code> / <code>ĐỊA CHỈ</code> nếu có). Nhiều sheet → chọn sheet trước khi nhập.
                Nhập lại theo <strong>CCCD + Khóa</strong>: cập nhật thông tin danh sách, giữ trạng thái hồ sơ / ghi chú.
                Nếu CCCD đã có đúng một bản ghi ở khóa khác, bản ghi đó sẽ được chuyển sang khóa mới và trạng thái mời được đặt lại.
            </p>

            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger py-2">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('tuyensinh.cshv.cap-nhat-danh-sach.upload') }}" enctype="multipart/form-data" class="form-row align-items-end mb-3">
                @csrf
                <div class="form-group col-md-6 mb-0">
                    <label for="file">File Excel (.xlsx)</label>
                    <input type="file" name="file" id="file" class="form-control-file" accept=".xlsx,.xls" required>
                </div>
                <div class="form-group col-md-3 mb-0">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Tải lên &amp; xem sheet</button>
                </div>
            </form>

            @if ($hasPendingFile && is_array($sheets))
                <form method="POST" action="{{ route('tuyensinh.cshv.cap-nhat-danh-sach.import') }}" class="border rounded p-3 bg-light" id="cshv-import-form">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Chọn sheet cần cập nhật</strong>
                        <div>
                            <button type="button" class="btn btn-link btn-sm p-0 mr-2" id="cshv-sheet-all">Chọn tất cả</button>
                            <button type="button" class="btn btn-link btn-sm p-0" id="cshv-sheet-none">Bỏ chọn</button>
                        </div>
                    </div>
                    <div class="cshv-sheet-list mb-2">
                        @foreach ($sheets as $sh)
                            <label class="d-block mb-1">
                                <input type="checkbox" name="sheets[]" value="{{ $sh['index'] }}" class="cshv-sheet-chk"
                                       @checked(! in_array((int) $sh['index'], $importedSheets, true))
                                        data-imported="{{ in_array((int) $sh['index'], $importedSheets, true) ? '1' : '0' }}"
                                       @disabled(in_array((int) $sh['index'], $importedSheets, true))>
                                <code>{{ $sh['name'] }}</code>
                                <span class="text-muted small">(~{{ $sh['rows'] }} dòng dữ liệu)</span>
                                <span class="cshv-sheet-state text-muted small">
                                    {{ in_array((int) $sh['index'], $importedSheets, true) ? 'Đã nhập' : '' }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div class="small mb-2" id="cshv-import-status" role="status" aria-live="polite"></div>
                    <button type="submit" class="btn btn-navy btn-sm" id="cshv-import-submit">
                        Cập nhật các sheet đã chọn
                    </button>
                    <a href="{{ route('tuyensinh.cshv.cap-nhat-danh-sach.cancel-upload') }}" class="btn btn-outline-secondary btn-sm">Hủy file</a>
                </form>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var all = document.getElementById('cshv-sheet-all');
    var none = document.getElementById('cshv-sheet-none');
    var form = document.getElementById('cshv-import-form');
    var submit = document.getElementById('cshv-import-submit');
    var status = document.getElementById('cshv-import-status');
    if (all) all.addEventListener('click', function () {
        document.querySelectorAll('.cshv-sheet-chk:not(:disabled)').forEach(function (c) { c.checked = true; });
    });
    if (none) none.addEventListener('click', function () {
        document.querySelectorAll('.cshv-sheet-chk:not(:disabled)').forEach(function (c) { c.checked = false; });
    });
    if (!form) return;

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        var selected = Array.from(form.querySelectorAll('.cshv-sheet-chk:checked:not(:disabled)'));
        if (selected.length === 0) {
            status.textContent = 'Chọn ít nhất một sheet chưa nhập.';
            return;
        }
        if (!confirm('Cập nhật ' + selected.length + ' sheet đã chọn?')) return;

        submit.disabled = true;
        form.querySelectorAll('.cshv-sheet-chk, #cshv-sheet-all, #cshv-sheet-none').forEach(function (control) {
            control.disabled = true;
        });
        var token = form.querySelector('input[name="_token"]').value;

        for (var index = 0; index < selected.length; index++) {
            var checkbox = selected[index];
            var label = checkbox.closest('label');
            var state = label.querySelector('.cshv-sheet-state');
            var sheetName = label.querySelector('code').textContent;
            state.textContent = 'Đang nhập…';
            status.textContent = 'Đang nhập sheet ' + (index + 1) + ' / ' + selected.length + ': ' + sheetName;

            var body = new FormData();
            body.append('_token', token);
            body.append('sheet', checkbox.value);

            try {
                var response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: body
                });
                var result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Không thể nhập sheet.');
                checkbox.checked = false;
                checkbox.disabled = true;
                checkbox.dataset.imported = '1';
                state.textContent = 'Đã nhập';
                status.textContent = sheetName + ': ' + result.message;
            } catch (error) {
                state.textContent = 'Lỗi';
                status.textContent = 'Dừng tại sheet ' + sheetName + ': ' + error.message;
                break;
            }
        }

        submit.disabled = false;
        form.querySelectorAll('.cshv-sheet-chk').forEach(function (control) {
            control.disabled = control.dataset.imported === '1';
        });
        form.querySelectorAll('#cshv-sheet-all, #cshv-sheet-none').forEach(function (control) {
            control.disabled = false;
        });
    });
})();
</script>
@endpush