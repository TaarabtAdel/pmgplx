@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Chuyển đổi ảnh')

@section('content')
    <div class="card card-panel">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Chuyển đổi ảnh</span>
            <a href="{{ route('home') }}" class="btn btn-sm btn-outline-secondary">← Trang chủ</a>
        </div>
        <div class="card-body">
            @csrf

            <div class="row">
                <div class="col-lg-4 mb-3">
                    <div class="form-group">
                        <label for="image-name">Tên ảnh <span class="text-danger">*</span></label>
                        <input type="text" id="image-name" class="form-control" maxlength="150" placeholder="Ví dụ: anh-hoc-vien">
                    </div>

                    <div class="form-group mb-2">
                        <label>Ảnh gốc <span class="text-danger">*</span></label>
                        <input type="file" id="source-image" accept="image/jpeg,image/png" hidden>
                        <button type="button" id="upload-zone" class="btn btn-light border border-secondary py-3 text-center w-100">
                            <strong>Kéo thả ảnh vào đây hoặc bấm để chọn</strong>
                            <span class="d-block text-muted small mt-1">PNG, JPEG · tối đa 10 MB</span>
                        </button>
                    </div>

                </div>

                <div class="col-lg-8 mb-3">
                    <div id="crop-area" class="d-none">
                        <div class="mb-2"><strong>Khung chuẩn 354 × 471</strong></div>
                        <div class="d-flex flex-wrap align-items-start" style="gap: 24px">
                            <div id="crop-frame" class="border border-dark" style="width: 354px; height: 471px; max-width: 100%; touch-action: none; cursor: grab; background: #e9ecef">
                                <canvas id="crop-canvas" width="354" height="471" style="width: 354px; height: 471px; max-width: 100%; display: block"></canvas>
                            </div>
                            <div id="crop-actions" class="flex-grow-1" style="min-width: 220px">
                                <div class="form-group">
                            <label for="zoom-range">Phóng to / thu nhỏ</label>
                            <input type="range" id="zoom-range" class="custom-range" min="100" max="300" value="100">
                            <div class="d-flex align-items-center mt-2">
                                <button type="button" id="reset-crop" class="btn btn-outline-secondary btn-sm">Đặt lại</button>
                                <span id="zoom-value" class="small text-muted ml-3">100%</span>
                            </div>
                        </div>

                        <div class="mt-4">
                            <strong>Đầu ra</strong>
                            <div class="d-flex flex-wrap mt-2" style="gap: 8px">
                                <button type="button" id="download-original" class="btn btn-navy">Tải chất lượng gốc</button>
                                <button type="button" id="download-png" class="btn btn-outline-primary">Tải PNG 354 × 471</button>
                                <button type="button" id="download-jpeg" class="btn btn-outline-primary">Tải JPEG 354 × 471</button>
                                <button type="button" id="download-jp2" class="btn btn-outline-success">Tải JP2</button>
                            </div>
                            <div id="convert-status" class="small text-muted mt-2" aria-live="polite"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(function () {
    const input = document.getElementById('source-image');
    const uploadZone = document.getElementById('upload-zone');
    const cropArea = document.getElementById('crop-area');
    const cropActions = document.getElementById('crop-actions');
    const frame = document.getElementById('crop-frame');
    const canvas = document.getElementById('crop-canvas');
    const ctx = canvas.getContext('2d');
    const zoomRange = document.getElementById('zoom-range');
    const zoomValue = document.getElementById('zoom-value');
    const nameInput = document.getElementById('image-name');

    const width = 354;
    const height = 471;
    let image = null;
    let scale = 1;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let dragStart = null;

    function safeName() {
        const name = nameInput.value.trim();
        if (!name) {
            alert('Vui lòng nhập tên ảnh.');
            nameInput.focus();
            return null;
        }
        return name.replace(/[^A-Za-z0-9._-]+/g, '-').replace(/^[-.]+|[-.]+$/g, '') || 'anh';
    }

    function clampOffsets() {
        if (!image) return;
        const drawnWidth = image.naturalWidth * scale * zoom;
        const drawnHeight = image.naturalHeight * scale * zoom;
        offsetX = Math.min(0, Math.max(width - drawnWidth, offsetX));
        offsetY = Math.min(0, Math.max(height - drawnHeight, offsetY));
    }

    function draw() {
        if (!image) return;
        ctx.clearRect(0, 0, width, height);
        ctx.fillStyle = '#e9ecef';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(image, offsetX, offsetY, image.naturalWidth * scale * zoom, image.naturalHeight * scale * zoom);
    }

    function resetCrop() {
        if (!image) return;
        zoom = 1;
        scale = Math.max(width / image.naturalWidth, height / image.naturalHeight);
        offsetX = (width - image.naturalWidth * scale) / 2;
        offsetY = (height - image.naturalHeight * scale) / 2;
        zoomRange.value = '100';
        zoomValue.textContent = '100%';
        clampOffsets();
        draw();
    }

    function loadFile(file) {
        if (!file) return;
        if (!['image/jpeg', 'image/png'].includes(file.type)) {
            alert('Chỉ hỗ trợ ảnh JPEG hoặc PNG.');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            alert('Ảnh vượt quá 10 MB.');
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        const nextImage = new Image();
        nextImage.onload = function () {
            if (nextImage.naturalWidth > 8000 || nextImage.naturalHeight > 8000) {
                URL.revokeObjectURL(objectUrl);
                alert('Kích thước ảnh không vượt quá 8000 × 8000 pixel.');
                return;
            }
            image = nextImage;
            if (!nameInput.value.trim()) {
                const fileName = file.name.replace(/\.[^/.]+$/, '').trim();
                nameInput.value = fileName || 'anh';
            }
            cropArea.classList.remove('d-none');
            cropActions.classList.remove('d-none');
            resetCrop();
            URL.revokeObjectURL(objectUrl);
        };
        nextImage.src = objectUrl;
    }

    uploadZone.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () { loadFile(input.files[0]); });
    ['dragenter', 'dragover'].forEach(function (eventName) {
        uploadZone.addEventListener(eventName, function (event) {
            event.preventDefault();
            uploadZone.classList.add('border-primary');
        });
    });
    ['dragleave', 'drop'].forEach(function (eventName) {
        uploadZone.addEventListener(eventName, function (event) {
            event.preventDefault();
            uploadZone.classList.remove('border-primary');
        });
    });
    uploadZone.addEventListener('drop', function (event) { loadFile(event.dataTransfer.files[0]); });

    zoomRange.addEventListener('input', function () {
        if (!image) return;
        zoom = Number(zoomRange.value) / 100;
        zoomValue.textContent = zoomRange.value + '%';
        clampOffsets();
        draw();
    });

    document.getElementById('reset-crop').addEventListener('click', resetCrop);

    frame.addEventListener('pointerdown', function (event) {
        if (!image) return;
        dragStart = { x: event.clientX, y: event.clientY, offsetX, offsetY };
        frame.setPointerCapture(event.pointerId);
        frame.style.cursor = 'grabbing';
    });
    frame.addEventListener('pointermove', function (event) {
        if (!dragStart) return;
        const cssScale = frame.clientWidth / width;
        offsetX = dragStart.offsetX + (event.clientX - dragStart.x) / cssScale;
        offsetY = dragStart.offsetY + (event.clientY - dragStart.y) / cssScale;
        clampOffsets();
        draw();
    });
    frame.addEventListener('pointerup', function () {
        dragStart = null;
        frame.style.cursor = 'grab';
    });
    frame.addEventListener('pointercancel', function () {
        dragStart = null;
        frame.style.cursor = 'grab';
    });

    function downloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    document.getElementById('download-original').addEventListener('click', function () {
        const name = safeName();
        if (!name || !image) return;

        const displayedScale = scale * zoom;
        const sourceX = Math.max(0, -offsetX / displayedScale);
        const sourceY = Math.max(0, -offsetY / displayedScale);
        const sourceWidth = Math.min(image.naturalWidth - sourceX, width / displayedScale);
        const sourceHeight = Math.min(image.naturalHeight - sourceY, height / displayedScale);

        const sx = Math.round(sourceX);
        const sy = Math.round(sourceY);
        const sw = Math.max(1, Math.round(sourceWidth));
        const sh = Math.max(1, Math.round(sourceHeight));
        const outputCanvas = document.createElement('canvas');
        outputCanvas.width = sw;
        outputCanvas.height = sh;
        const outputContext = outputCanvas.getContext('2d');
        outputContext.drawImage(image, sx, sy, sw, sh, 0, 0, sw, sh);

        outputCanvas.toBlob(function (blob) {
            if (blob) downloadBlob(blob, name + '-goc.png');
        }, 'image/png');
    });

    document.getElementById('download-png').addEventListener('click', function () {
        const name = safeName();
        if (!name || !image) return;
        canvas.toBlob(function (blob) {
            if (blob) downloadBlob(blob, name + '.png');
        }, 'image/png');
    });

    document.getElementById('download-jpeg').addEventListener('click', function () {
        const name = safeName();
        if (!name || !image) return;
        canvas.toBlob(function (blob) {
            if (blob) downloadBlob(blob, name + '.jpg');
        }, 'image/jpeg', 0.95);
    });

    document.getElementById('download-jp2').addEventListener('click', function () {
        const name = safeName();
        if (!name || !image) return;

        const status = document.getElementById('convert-status');
        status.textContent = 'Đang chuyển đổi sang JP2...';
        canvas.toBlob(function (blob) {
            if (!blob) {
                status.textContent = 'Không tạo được ảnh cắt.';
                return;
            }

            const reader = new FileReader();
            reader.onload = function () {
                fetch('{{ route("daotao.pdt.cong-cu-nhap.chuyen-doi-anh.convert") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ name: name, cropped_image: reader.result })
                }).then(async function (response) {
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Không chuyển đổi được ảnh.');
                    const binary = atob(data.jp2_base64);
                    const bytes = new Uint8Array(binary.length);
                    for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
                    downloadBlob(new Blob([bytes], { type: 'image/jp2' }), data.jp2_name);
                    status.textContent = 'Đã tạo JP2 ' + data.width + ' × ' + data.height + ' (' + data.bytes + ' byte).';
                }).catch(function (error) {
                    status.textContent = error.message;
                });
            };
            reader.readAsDataURL(blob);
        }, 'image/png');
    });
});
</script>
@endpush
