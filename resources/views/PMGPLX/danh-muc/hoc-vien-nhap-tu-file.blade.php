@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Nhập học viên mới từ file')

@section('content')
    <div class="card card-panel mb-3">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <span>Hướng dẫn sử dụng</span>
            <a href="{{ route('pmgplx.dm.hoc-vien.index') }}" class="btn btn-sm btn-outline-secondary">← Danh sách học viên</a>
        </div>
        <div class="card-body pb-2">
            <p class="mb-2">
                Chức năng nhập học viên mới từ file Excel — xem trước dữ liệu trước khi ghi vào phần mềm.
            </p>
            <ol class="mb-3 pl-3">
                <li class="mb-2">Chọn khóa học nhận học viên.</li>
                <li class="mb-2">Tải file Excel có các cột thông tin học viên, sau đó xem trước dữ liệu đã chuẩn hóa.</li>
                <li class="mb-2">Kiểm tra lỗi và xác nhận lưu một học viên để thử hoặc lưu toàn bộ.</li>
            </ol>
        </div>
    </div>

    <div class="card card-panel">
        <div class="card-header">Nhập học viên mới từ file</div>
        <div class="card-body">
            <form method="POST" action="{{ route('pmgplx.dm.hoc-vien.nhap-file.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="form-group col-md-6 px-0">
                    <label for="ma_khoa_hoc">1. Chọn khóa học <span class="text-danger">*</span></label>
                    <select name="ma_khoa_hoc" id="ma_khoa_hoc" class="form-control">
                        <option value="">-- Chọn khóa học --</option>
                        @foreach ($khoaHocs as $khoaHoc)
                            <option value="{{ $khoaHoc->MaKH }}" @selected(old('ma_khoa_hoc') == $khoaHoc->MaKH)>
                                {{ $khoaHoc->MaKH }} — {{ $khoaHoc->TenKH }}
                            </option>
                        @endforeach
                    </select>
                    @error('ma_khoa_hoc') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-group col-md-6 px-0">
                    <label for="file">2. Chọn file Excel <span class="text-danger">*</span></label>
                    <input type="file" name="file" id="file" class="form-control-file" accept=".xls,.xlsx,.csv" required>
                    <small class="form-text text-muted">Hỗ trợ .xls, .xlsx, .csv — tối đa 10 MB.</small>
                </div>

                @if (session('error'))
                    <div class="alert alert-danger mt-3">{{ session('error') }}</div>
                @endif

                <button type="submit" class="btn btn-navy btn-lg" id="preview-student-import">Xem trước kết quả</button>
            </form>
        </div>
    </div>

    <div class="card card-panel mt-3">
        <div class="card-header">Chuyển đổi ảnh học viên</div>
        <div class="card-body">
            <div class="form-group col-md-6 px-0">
                <label for="image_ma_khoa_hoc">1. Chọn khóa học ảnh <span class="text-danger">*</span></label>
                <small class="form-text text-muted mb-2">Phải chọn khóa trước khi kéo ảnh hoặc bấm chọn ảnh.</small>
                <select id="image_ma_khoa_hoc" class="form-control">
                    <option value="">-- Chọn khóa học --</option>
                    @foreach ($khoaHocs as $khoaHoc)
                        <option value="{{ $khoaHoc->MaKH }}">
                            {{ $khoaHoc->MaKH }} — {{ $khoaHoc->TenKH }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-2"><strong>2. Chọn ảnh học viên</strong></div>
            <input type="file" id="photo-files" accept=".jpg,.jpeg,.png" multiple hidden>
            <button type="button" id="photo-drop-zone" class="btn btn-light border border-secondary w-100 py-4 text-center">
                <strong>Kéo nhiều ảnh vào đây hoặc bấm để chọn</strong>
                <span class="d-block text-muted small mt-1">Tên file: CCCD-Họ và tên.jpg · Ảnh sẽ ghép với học viên trong khóa đã chọn</span>
            </button>
            <div class="d-flex align-items-center mt-3">
                <button type="button" id="photo-process" class="btn btn-navy" disabled>Chuyển đổi lần lượt</button>
                <span id="photo-queue-status" class="ml-3 text-muted" aria-live="polite"></span>
            </div>

            <form method="POST" action="{{ route('pmgplx.dm.hoc-vien.nhap-file.download-course-photos') }}" class="mt-3">
                @csrf
                <input type="hidden" name="ma_khoa_hoc" id="download_ma_khoa_hoc">
                <div class="form-check mb-2">
                    <input type="checkbox" class="form-check-input" id="delete_after_download" name="delete_after_download" value="1" checked>
                    <label class="form-check-label" for="delete_after_download">Xóa ảnh khóa trong thư mục máy chủ sau khi tải ZIP</label>
                </div>
                <button type="submit" id="download-course-photos" class="btn btn-outline-primary" disabled>Tải thư mục khóa (.zip)</button>
            </form>

            <div class="table-responsive mt-3">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light">
                        <tr><th>Tên file</th><th>CCCD</th><th>MaDK / file JP2</th><th>Kết quả</th></tr>
                    </thead>
                    <tbody id="photo-results">
                        <tr id="photo-results-empty"><td colspan="4" class="text-muted">Chưa có ảnh trong hàng đợi.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            $('#ma_khoa_hoc').select2({
                theme: 'bootstrap4',
                placeholder: 'Tìm và chọn khóa học...',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#ma_khoa_hoc').closest('.form-group'),
                language: {
                    noResults: function () { return 'Không tìm thấy khóa học'; }
                }
            });

            const importCourseSelect = document.getElementById('ma_khoa_hoc');
            const previewImportForm = importCourseSelect.closest('form');
            previewImportForm.addEventListener('submit', function (event) {
                if (!importCourseSelect.value) {
                    event.preventDefault();
                    alert('Vui lòng chọn khóa học trước khi xem trước kết quả.');
                    importCourseSelect.focus();
                }
            });

            $('#image_ma_khoa_hoc').select2({
                theme: 'bootstrap4',
                placeholder: 'Tìm và chọn khóa học...',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#image_ma_khoa_hoc').closest('.form-group'),
                language: {
                    noResults: function () { return 'Không tìm thấy khóa học'; }
                }
            });

            const input = document.getElementById('photo-files');
            const dropZone = document.getElementById('photo-drop-zone');
            const processButton = document.getElementById('photo-process');
            const imageCourseSelect = document.getElementById('image_ma_khoa_hoc');
            const queueStatus = document.getElementById('photo-queue-status');
            const results = document.getElementById('photo-results');
            let queuedFiles = [];

            function syncPhotoButtons() {
                processButton.disabled = queuedFiles.length === 0 || !imageCourseSelect.value;
                downloadMaKhoaHoc.value = imageCourseSelect.value;
                downloadCoursePhotos.disabled = !imageCourseSelect.value;
            }

            function setFiles(files) {
                queuedFiles = Array.from(files || []);

                if (queuedFiles.length === 0) {
                    queueStatus.textContent = '';
                } else if (!imageCourseSelect.value) {
                    queueStatus.textContent = queuedFiles.length + ' ảnh đã chọn — vui lòng chọn khóa học ảnh.';
                } else {
                    queueStatus.textContent = queuedFiles.length + ' ảnh đã chọn';
                }

                syncPhotoButtons();
            }

            dropZone.addEventListener('click', function () { input.click(); });
            input.addEventListener('change', function () { setFiles(input.files); });
            const downloadMaKhoaHoc = document.getElementById('download_ma_khoa_hoc');
            const downloadCoursePhotos = document.getElementById('download-course-photos');

            syncPhotoButtons();

            $('#image_ma_khoa_hoc').on('change select2:select select2:clear', function () {
                syncPhotoButtons();
                if (queuedFiles.length > 0 && imageCourseSelect.value) {
                    queueStatus.textContent = queuedFiles.length + ' ảnh đã chọn';
                }
            });

            imageCourseSelect.addEventListener('change', syncPhotoButtons);
            ['dragenter', 'dragover'].forEach(function (eventName) {
                dropZone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    dropZone.classList.add('border-primary');
                });
            });
            ['dragleave', 'drop'].forEach(function (eventName) {
                dropZone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    dropZone.classList.remove('border-primary');
                });
            });
            dropZone.addEventListener('drop', function (event) { setFiles(event.dataTransfer.files); });

            processButton.addEventListener('click', async function () {
                if (!imageCourseSelect.value || queuedFiles.length === 0) return;
                const files = queuedFiles;
                const courseCode = imageCourseSelect.value;
                queuedFiles = [];
                processButton.disabled = true;
                const emptyRow = document.getElementById('photo-results-empty');
                if (emptyRow) emptyRow.remove();

                for (let index = 0; index < files.length; index++) {
                    const file = files[index];
                    const row = document.createElement('tr');
                    const nameCell = document.createElement('td');
                    const cccdCell = document.createElement('td');
                    const outputCell = document.createElement('td');
                    const statusCell = document.createElement('td');
                    nameCell.textContent = file.name;
                    statusCell.textContent = 'Đang xử lý';
                    const match = file.name.match(/^(\d{9,12})\s*[-–—]/);
                    cccdCell.textContent = match ? match[1] : 'Không nhận diện';
                    row.append(nameCell, cccdCell, outputCell, statusCell);
                    results.appendChild(row);
                    queueStatus.textContent = 'Đang xử lý ảnh ' + (index + 1) + '/' + files.length;

                    const formData = new FormData();
                    formData.append('ma_khoa_hoc', courseCode);
                    formData.append('image', file);
                    try {
                        const response = await fetch(@json(route('pmgplx.dm.hoc-vien.nhap-file.convert-image')), {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: formData
                        });
                        const data = await response.json();
                        if (!response.ok) throw new Error(data.message || 'Không chuyển đổi được ảnh.');
                        outputCell.textContent = data.ma_dk + ' / ' + data.output_name;
                        statusCell.textContent = (data.width + '×' + data.height + ' · ' + Math.ceil(data.bytes / 1024) + ' KB · JP2');
                        statusCell.classList.add('text-success');
                    } catch (error) {
                        statusCell.textContent = error.message;
                        statusCell.classList.add('text-danger');
                    }
                }

                input.value = '';
                queueStatus.textContent = 'Đã xử lý xong ' + files.length + ' ảnh.';
            });
        });
    </script>
@endpush
