@extends('PMGPLX.layouts.quan-ly')

@section('title', $item['title'])

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-white border py-2 small mb-3">
            <li class="breadcrumb-item"><a href="{{ route('qldtoto.index') }}">QLĐT Ô TÔ</a></li>
            @foreach (array_slice($duongDan, 1) as $buoc)
                <li class="breadcrumb-item">{{ $buoc }}</li>
            @endforeach
            <li class="breadcrumb-item active" aria-current="page">{{ $item['title'] }}</li>
        </ol>
    </nav>

    <div class="card card-panel mb-3">
        <div class="card-header">{{ $item['title'] }}</div>
        <div class="card-body">
            <p class="text-muted small mb-3">
                Mẫu <code>giay-xac-nhan-hoan-thanh.docx</code> — mỗi học viên một trang.
                Chọn khoá, chỉnh thời gian học / ngày ký, chọn học viên rồi
                <strong>Xuất PDF tổng</strong> (LibreOffice gộp một file, giống Phụ lục 1 DAT).
            </p>

            <form method="GET" action="{{ route('qldtoto.3-giay-xac-nhan-hoan-thanh-cua-hv.index') }}" class="form-row align-items-end mb-0">
                <div class="form-group col-md-6 mb-0">
                    <label for="ma_kh_loc">Khoá (PMGPLX)</label>
                    <select class="form-control form-control-sm" id="ma_kh_loc" name="ma_kh" data-placeholder="— Chọn khoá —">
                        <option value=""></option>
                        @foreach ($khoaOptions as $kh)
                            <option value="{{ $kh->MaKH }}" @selected($maKh === $kh->MaKH)>{{ $kh->TenKH }} ({{ $kh->MaKH }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 mb-0">
                    <button type="submit" class="btn btn-sm btn-primary btn-block">Chọn khoá</button>
                </div>
            </form>
        </div>
    </div>

    @if ($form === null)
        <div class="card card-panel">
            <div class="card-body text-muted">Chọn khoá để tải danh sách học viên.</div>
        </div>
    @else
        @if (session('error'))
            <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $msg)
                        <li>{{ $msg }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $chuaCoKetLuan = ! collect($hocVien)->contains(fn ($hv) => $hv['dat']);
            $chonCu = old('ma_dk_chon');
        @endphp

        <div class="card card-panel">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <span>{{ $form['ten_kh'] }} <small class="text-muted">({{ $form['ma_kh'] }})</small></span>
                <span class="small text-muted">{{ count($hocVien) }} học viên</span>
            </div>
            <div class="card-body">
                <form method="POST" action="#" id="form-xuat-gxnht">
                    @csrf
                    <input type="hidden" name="ma_kh" value="{{ $form['ma_kh'] }}">

                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label for="hang_nhan">Hạng (trên giấy)</label>
                            <input type="text" class="form-control form-control-sm" id="hang_nhan" name="hang_nhan"
                                   value="{{ $form['hang_nhan'] }}" maxlength="80" required>
                            <small class="text-muted">vd. B (Học chuyển số tự động)</small>
                        </div>
                        <div class="form-group col-md-2">
                            <label for="tu_ngay">Từ ngày</label>
                            <input type="date" class="form-control form-control-sm" id="tu_ngay" name="tu_ngay"
                                   value="{{ $form['tu_ngay'] }}" required>
                        </div>
                        <div class="form-group col-md-2">
                            <label for="den_ngay">Đến ngày</label>
                            <input type="date" class="form-control form-control-sm" id="den_ngay" name="den_ngay"
                                   value="{{ $form['den_ngay'] }}" required>
                        </div>
                        <div class="form-group col-md-1">
                            <label for="so_ngay">Số ngày</label>
                            <input type="number" class="form-control form-control-sm" id="so_ngay" name="so_ngay"
                                   value="{{ $form['so_ngay'] }}" min="0" max="9999" required>
                        </div>
                        <div class="form-group col-md-2">
                            <label for="ngay_quyet_dinh">Ngày quyết định</label>
                            <input type="date" class="form-control form-control-sm" id="ngay_quyet_dinh" name="ngay_quyet_dinh"
                                   value="{{ $form['ngay_quyet_dinh'] }}" required>
                            <small class="text-muted">Dòng «Quảng Trị, ngày …» cuối giấy</small>
                        </div>
                        <div class="form-group col-md-2">
                            <label for="giam_doc">Giám đốc</label>
                            <input type="text" class="form-control form-control-sm" id="giam_doc" name="giam_doc"
                                   value="{{ $form['giam_doc'] }}" maxlength="120" required>
                        </div>
                    </div>

                    <div class="mb-2 d-flex flex-wrap align-items-center">
                        <button type="button" class="btn btn-sm btn-outline-secondary mr-1" id="gxnht-tick-all">Chọn tất cả</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary mr-2" id="gxnht-untick-all">Bỏ chọn</button>
                        <button type="button" class="btn btn-navy btn-sm" id="btn-xuat-pdf-gxnht" @disabled(count($hocVien) === 0)>
                            Xuất PDF tổng
                        </button>
                        <span class="small text-muted ml-2" id="gxnht-chon-count">Đã chọn: 0</span>
                    </div>

                    @if ($chuaCoKetLuan)
                        <div class="alert alert-warning py-2 small">
                            Khoá chưa có kết luận CSĐT trên PMGPLX — đang tích tất cả; bỏ tích người chưa đủ điều kiện.
                        </div>
                    @endif

                    <div class="table-responsive" style="max-height: 32rem;">
                        <table class="table table-sm table-bordered table-hover mb-0">
                            <thead class="thead-light" style="position: sticky; top: 0;">
                            <tr>
                                <th class="text-center" style="width: 2.5rem;">
                                    <input type="checkbox" id="chk-all-gxnht" aria-label="Chọn tất cả">
                                </th>
                                <th class="text-center" style="width: 3rem;">STT</th>
                                <th>Họ tên</th>
                                <th>Ngày sinh</th>
                                <th>CCCD</th>
                                <th>Số giấy XN HT</th>
                                <th class="text-center">CSĐT</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($hocVien as $i => $hv)
                                @php
                                    $checked = is_array($chonCu)
                                        ? in_array($hv['ma_dk'], $chonCu, true)
                                        : ($hv['dat'] || $chuaCoKetLuan);
                                @endphp
                                <tr class="{{ $hv['dat'] || $chuaCoKetLuan ? '' : 'table-warning' }}">
                                    <td class="text-center align-middle">
                                        <input type="checkbox" class="chk-hv-gxnht" name="ma_dk_chon[]"
                                               value="{{ $hv['ma_dk'] }}" @checked($checked)>
                                    </td>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td>{{ $hv['ho_ten'] }}</td>
                                    <td>{{ $hv['ngay_sinh_fm'] }}</td>
                                    <td>{{ $hv['so_cmnd'] }}</td>
                                    <td><code class="small">{{ $hv['so_giay_ht'] }}</code></td>
                                    <td class="text-center">{{ $hv['dat'] ? 'Đạt' : '—' }}</td>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-success btn-xuat-mot-gxnht"
                                                data-ma="{{ $hv['ma_dk'] }}">Xuất Word</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Không có học viên trong khoá.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </div>

        <form method="GET" action="{{ route('qldtoto.3-giay-xac-nhan-hoan-thanh-cua-hv.export-mot') }}" id="form-xuat-mot-gxnht" class="d-none">
            <input type="hidden" name="ma_kh" value="{{ $form['ma_kh'] }}">
            <input type="hidden" name="ma_dk" id="xuat_mot_ma_dk" value="">
            <input type="hidden" name="hang_nhan" id="xuat_mot_hang_nhan" value="">
            <input type="hidden" name="tu_ngay" id="xuat_mot_tu_ngay" value="">
            <input type="hidden" name="den_ngay" id="xuat_mot_den_ngay" value="">
            <input type="hidden" name="so_ngay" id="xuat_mot_so_ngay" value="">
            <input type="hidden" name="ngay_quyet_dinh" id="xuat_mot_ngay_quyet_dinh" value="">
            <input type="hidden" name="giam_doc" id="xuat_mot_giam_doc" value="">
        </form>
    @endif

    <div class="modal fade" id="modalXuatPdfGxnht" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h5 class="modal-title">Xuất PDF giấy xác nhận hoàn thành</h5>
                </div>
                <div class="modal-body">
                    <p class="mb-1 small text-muted" id="xuat-pdf-gxnht-scope"></p>
                    <p class="mb-2" id="xuat-pdf-gxnht-status">Đang chuẩn bị…</p>
                    <div class="progress" style="height: 18px;">
                        <div class="progress-bar bg-success" id="xuat-pdf-gxnht-bar" role="progressbar" style="width: 0%">0%</div>
                    </div>
                    <p class="small text-danger mt-2 mb-0" id="xuat-pdf-gxnht-error" style="display:none;"></p>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="xuat-pdf-gxnht-close" data-dismiss="modal" disabled>Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function ($) {
    $(function () {
        var $khoa = $('#ma_kh_loc');
        $khoa.select2({
            theme: 'bootstrap4',
            width: '100%',
            allowClear: true,
            placeholder: '— Chọn khoá —',
            dropdownParent: $khoa.closest('.form-group'),
            language: { noResults: function () { return 'Không tìm thấy khoá học'; } },
        });
        $khoa.on('select2:select', function () { this.form.submit(); });
    });

@if ($form !== null)
    var $tu = $('#tu_ngay');
    var $den = $('#den_ngay');
    var $so = $('#so_ngay');
    var $all = $('#chk-all-gxnht');
    var $boxes = $('.chk-hv-gxnht');
    var $count = $('#gxnht-chon-count');
    var $btnPdf = $('#btn-xuat-pdf-gxnht');
    var rowCount = @json(count($hocVien));
    var running = false;

    function tinhSoNgay() {
        var a = $tu.val();
        var b = $den.val();
        if (!a || !b) return;
        var d0 = new Date(a + 'T00:00:00');
        var d1 = new Date(b + 'T00:00:00');
        if (isNaN(d0) || isNaN(d1)) return;
        var days = Math.round((d1 - d0) / 86400000);
        if (days < 0) days = 0;
        $so.val(days);
    }
    $tu.on('change', tinhSoNgay);
    $den.on('change', tinhSoNgay);

    function capNhatDem() {
        var n = $('.chk-hv-gxnht:checked').length;
        $count.text('Đã chọn: ' + n + (n === 0 ? ' (bỏ chọn = xuất cả bảng)' : ''));
        $btnPdf.prop('disabled', running || rowCount < 1);
        $all.prop('checked', $boxes.length > 0 && $boxes.filter(':checked').length === $boxes.length);
    }
    function setAllChecked(on) {
        $boxes.prop('checked', !!on);
        capNhatDem();
    }
    $all.on('change', function () { setAllChecked($all.prop('checked')); });
    $boxes.on('change', capNhatDem);
    $('#gxnht-tick-all').on('click', function () { setAllChecked(true); });
    $('#gxnht-untick-all').on('click', function () { setAllChecked(false); });
    capNhatDem();

    function syncXuatMotHidden() {
        $('#xuat_mot_hang_nhan').val($('#hang_nhan').val());
        $('#xuat_mot_tu_ngay').val($('#tu_ngay').val());
        $('#xuat_mot_den_ngay').val($('#den_ngay').val());
        $('#xuat_mot_so_ngay').val($('#so_ngay').val());
        $('#xuat_mot_ngay_quyet_dinh').val($('#ngay_quyet_dinh').val());
        $('#xuat_mot_giam_doc').val($('#giam_doc').val());
    }

    $('.btn-xuat-mot-gxnht').on('click', function () {
        syncXuatMotHidden();
        $('#xuat_mot_ma_dk').val($(this).data('ma'));
        $('#form-xuat-mot-gxnht').trigger('submit');
    });

    function setProgress(done, total, text) {
        var pct = total > 0 ? Math.round(done * 100 / total) : 0;
        $('#xuat-pdf-gxnht-status').text(text);
        $('#xuat-pdf-gxnht-bar').css('width', pct + '%').text(pct + '%');
    }

    function fail(message) {
        running = false;
        capNhatDem();
        $('#xuat-pdf-gxnht-error').text(message || 'Xuất PDF thất bại.').show();
        $('#xuat-pdf-gxnht-close').prop('disabled', false);
    }

    function formPayload(chon) {
        var data = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            ma_kh: $('input[name="ma_kh"]', '#form-xuat-gxnht').val(),
            hang_nhan: $('#hang_nhan').val(),
            tu_ngay: $('#tu_ngay').val(),
            den_ngay: $('#den_ngay').val(),
            so_ngay: $('#so_ngay').val(),
            ngay_quyet_dinh: $('#ngay_quyet_dinh').val(),
            giam_doc: $('#giam_doc').val()
        };
        var q = $.param(data);
        chon.forEach(function (ma) {
            q += '&ma_dk_chon[]=' + encodeURIComponent(ma);
        });
        return q;
    }

    function xuatPdf() {
        if (running || rowCount < 1) return;
        var chon = [];
        $('.chk-hv-gxnht:checked').each(function () { chon.push($(this).val()); });

        running = true;
        capNhatDem();
        $('#xuat-pdf-gxnht-error').hide().text('');
        $('#xuat-pdf-gxnht-close').prop('disabled', true);
        var scope = chon.length > 0
            ? (chon.length + ' học viên đã chọn')
            : (rowCount + ' học viên trong khoá');
        $('#xuat-pdf-gxnht-scope').text(scope);
        setProgress(0, 1, 'Đang chuẩn bị xuất…');
        $('#modalXuatPdfGxnht').modal({ backdrop: 'static', keyboard: false });

        $.ajax({
            url: @json(route('qldtoto.3-giay-xac-nhan-hoan-thanh-cua-hv.export-tong.start')),
            method: 'POST',
            contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
            data: formPayload(chon)
        }).done(function (start) {
            var items = start.items || [];
            var total = start.total || items.length;
            var jobId = start.job_id;
            if (!jobId || !total) {
                fail('Không có học viên để xuất.');
                return;
            }
            setProgress(0, total, 'Đang xuất Word 0/' + total + '…');
            addNext(jobId, items, 0, total);
        }).fail(function (xhr) {
            fail((xhr.responseJSON && xhr.responseJSON.message) || 'Không bắt đầu được phiên xuất.');
        });
    }

    function addNext(jobId, items, index, total) {
        if (index >= total) {
            fail('Không tạo được file Word.');
            return;
        }
        var item = items[index] || {};
        var label = item.ten || item.ma || '';
        setProgress(index, total, 'Đang xuất Word ' + (index + 1) + '/' + total + ': ' + label);
        $.ajax({
            url: @json(route('qldtoto.3-giay-xac-nhan-hoan-thanh-cua-hv.export-tong.add')),
            method: 'POST',
            timeout: 0,
            data: {
                job_id: jobId,
                ma: item.ma,
                _token: $('meta[name="csrf-token"]').attr('content')
            }
        }).done(function (res) {
            var done = res.done || (index + 1);
            if (res.phase === 'pdf') {
                setProgress(res.pdf_done || 0, res.pdf_total || total, res.status || 'Đang chuyển PDF…');
                pdfStepNext(jobId, res.pdf_total || total);
                return;
            }
            if (res.download_url) {
                setProgress(total, total, 'Đã xuất xong. Đang tải PDF tổng…');
                window.location = res.download_url;
                running = false;
                capNhatDem();
                $('#xuat-pdf-gxnht-close').prop('disabled', false);
                return;
            }
            setProgress(done, total, 'Đã xuất Word ' + done + '/' + total);
            addNext(jobId, items, index + 1, total);
        }).fail(function (xhr) {
            fail((xhr.responseJSON && xhr.responseJSON.message) || 'Lỗi khi xuất Word.');
        });
    }

    function pdfStepNext(jobId, pdfTotal) {
        $.ajax({
            url: @json(route('qldtoto.3-giay-xac-nhan-hoan-thanh-cua-hv.export-tong.pdf-step')),
            method: 'POST',
            timeout: 0,
            data: {
                job_id: jobId,
                _token: $('meta[name="csrf-token"]').attr('content')
            }
        }).done(function (res) {
            if (res.download_url) {
                setProgress(pdfTotal, pdfTotal, 'Đã xuất xong. Đang tải PDF tổng…');
                window.location = res.download_url;
                running = false;
                capNhatDem();
                $('#xuat-pdf-gxnht-close').prop('disabled', false);
                return;
            }
            if (res.phase === 'pdf') {
                var label = res.name ? (' — ' + res.name) : '';
                setProgress(res.pdf_done || 0, res.pdf_total || pdfTotal,
                    (res.status || 'Đang chuyển PDF…') + label);
                pdfStepNext(jobId, res.pdf_total || pdfTotal);
                return;
            }
            fail('Không hoàn tất được bước chuyển PDF.');
        }).fail(function (xhr) {
            fail((xhr.responseJSON && xhr.responseJSON.message) || 'Lỗi khi chuyển PDF (LibreOffice).');
        });
    }

    $btnPdf.on('click', xuatPdf);
@endif
})(jQuery);
</script>
@endpush
