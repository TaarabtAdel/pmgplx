@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Dò trùng lịch giáo viên')

@section('content')
    <div class="d-flex flex-wrap align-items-center mb-3">
        <h5 class="mb-2 mr-3">Dò trùng lịch giáo viên</h5>
        <a href="{{ route('pmgplx.lich.gv.index') }}" class="btn btn-sm btn-outline-secondary mb-2 mr-1">← Danh sách lịch GV</a>
        <a href="{{ route('pmgplx.lich.gv.do-trong') }}" class="btn btn-sm btn-outline-success mb-2">Dò lịch trống</a>
    </div>

    <div class="card card-panel mb-3">
        <div class="card-header">Tiêu chí kiểm tra</div>
        <div class="card-body">
            <p class="text-muted small mb-3">
                Quy tắc: <strong>cùng giáo viên</strong>, <strong>trùng khung giờ</strong> (TG bắt đầu – kết thúc),
                <strong>khác mã khóa học</strong> → xung đột (không thể dạy hai khóa cùng lúc).
                Có thể gộp thêm lịch xe tập (GV trên <code>KhoaHoc_XeTap</code>).
            </p>

            <form method="GET" action="{{ route('pmgplx.lich.gv.do-trung') }}" id="form_do_trung">
                <input type="hidden" name="run" value="1">

                <div class="form-group">
                    <label class="d-block mb-2">Chế độ</label>
                    @php
                        $modes = [
                            \App\Support\PMGPLX\GiaoVienLichTrungScanner::MODE_PROBE => 'Thử một buổi — kiểm tra trước khi thêm lịch / dạy thay',
                            \App\Support\PMGPLX\GiaoVienLichTrungScanner::MODE_BY_GV => 'Quét theo giáo viên — tìm mọi cặp trùng trong khoảng ngày',
                            \App\Support\PMGPLX\GiaoVienLichTrungScanner::MODE_BY_RANGE => 'Quét theo khoảng ngày — tất cả GV (có thể lọc khóa)',
                        ];
                    @endphp
                    @foreach ($modes as $value => $label)
                        <div class="custom-control custom-radio">
                            <input type="radio" id="mode_{{ $value }}" name="mode" value="{{ $value }}"
                                   class="custom-control-input mode-radio"
                                   @checked($input['mode'] === $value)>
                            <label class="custom-control-label" for="mode_{{ $value }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4" data-field="ma_gv">
                        <label for="ma_gv">Giáo viên</label>
                        <select name="ma_gv" id="ma_gv" class="form-control form-control-sm">
                            <option value="">—Chọn—</option>
                            <option value="{{ $maGvAll }}" @selected($input['ma_gv'] === $maGvAll) data-all="1">
                                — Tất cả giáo viên —
                            </option>
                            @foreach ($giaoViens as $gv)
                                <option value="{{ $gv->MaGV }}" @selected($input['ma_gv'] === $gv->MaGV)
                                        data-ten="{{ $gv->ho_ten }}">
                                    {{ $gv->ho_ten }} ({{ $gv->MaGV }})
                                </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted mode-hint mode-hint-all-gv d-none">
                            Quét lần lượt từng GV (cùng khoảng ngày / bộ lọc) — tránh timeout khi quét cả danh sách.
                        </small>
                    </div>
                    <div class="form-group col-md-4" data-field="ma_kh">
                        <label for="ma_kh">Khóa học (lọc / buổi thử)</label>
                        <select name="ma_kh" id="ma_kh" class="form-control form-control-sm">
                            <option value="">—Không lọc—</option>
                            @foreach ($khoaHocs as $kh)
                                <option value="{{ $kh->MaKH }}" @selected($input['ma_kh'] === $kh->MaKH)>
                                    {{ $kh->TenKH }} ({{ $kh->MaKH }})
                                </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted mode-hint mode-hint-probe">Bắt buộc: khóa của buổi bạn định xếp.</small>
                        <small class="form-text text-muted mode-hint mode-hint-range d-none">Tùy chọn: chỉ báo xung đột có liên quan khóa này.</small>
                    </div>
                    <div class="form-group col-md-4" data-field="loai_gv">
                        <label for="loai_gv">Loại lịch GV</label>
                        <select name="loai_gv" id="loai_gv" class="form-control form-control-sm">
                            <option value="TH" @selected($input['loai_gv'] === 'TH')>Thực hành (TH)</option>
                            <option value="LT" @selected($input['loai_gv'] === 'LT')>Lý thuyết (LT)</option>
                            <option value="all" @selected($input['loai_gv'] === 'all')>TH + LT</option>
                        </select>
                    </div>
                </div>

                <div class="form-row panel-range">
                    <div class="form-group col-md-3">
                        <label for="khoang_ngay_preset">Chọn nhanh</label>
                        <select id="khoang_ngay_preset" class="form-control form-control-sm">
                            <option value="">— Tự nhập từ / đến —</option>
                            <option value="past93">93 ngày vừa qua → hôm nay</option>
                            <option value="next93">Hôm nay → 93 ngày tới</option>
                            <option value="center93">93 ngày quanh hôm nay (giữa)</option>
                            <option value="this_month">Tháng này</option>
                            <option value="last_month">Tháng trước</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="tu_ngay">Từ ngày</label>
                        <input type="date" name="tu_ngay" id="tu_ngay" class="form-control form-control-sm"
                               value="{{ $input['tu_ngay'] }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="den_ngay">Đến ngày</label>
                        <input type="date" name="den_ngay" id="den_ngay" class="form-control form-control-sm"
                               value="{{ $input['den_ngay'] }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label class="d-block">&nbsp;</label>
                        <small class="form-text text-muted mt-0">
                            Tối đa {{ \App\Support\PMGPLX\GiaoVienLichTrungScanner::MAX_RANGE_DAYS }} ngày mỗi lần quét.
                        </small>
                    </div>
                </div>

                <div class="form-row panel-probe d-none">
                    <div class="form-group col-md-4">
                        <label>Bắt đầu buổi thử</label>
                        <input type="datetime-local" name="probe_ngay_bd" class="form-control form-control-sm"
                               value="{{ $input['probe_ngay_bd'] }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Kết thúc buổi thử</label>
                        <input type="datetime-local" name="probe_ngay_kt" class="form-control form-control-sm"
                               value="{{ $input['probe_ngay_kt'] }}">
                    </div>
                </div>

                <div class="form-row align-items-end">
                    <div class="form-group col-md-3">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="include_xe" name="include_xe" value="1"
                                   @checked($input['include_xe'])>
                            <label class="custom-control-label" for="include_xe">Gồm lịch xe tập (GV trên xe)</label>
                        </div>
                    </div>
                    <div class="form-group col-md-3 panel-range">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="only_cross_khoa" name="only_cross_khoa" value="1"
                                   @checked($input['only_cross_khoa'])>
                            <label class="custom-control-label" for="only_cross_khoa">Chỉ khác khóa (khuyến nghị)</label>
                        </div>
                        <small class="form-text text-muted">Bỏ tick để thấy cả trùng giờ trên cùng một khóa.</small>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="trang_thai">Trạng thái lịch</label>
                        <select name="trang_thai" id="trang_thai" class="form-control form-control-sm">
                            <option value="1" @selected($input['trang_thai'] === '1')>Chỉ hiệu lực</option>
                            <option value="0" @selected($input['trang_thai'] === '0')>Không hiệu lực</option>
                            <option value="" @selected($input['trang_thai'] === '')>Tất cả</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <button type="submit" class="btn btn-primary btn-sm btn-block" id="btn_chay_do_trung">Chạy kiểm tra</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-panel mb-3 d-none" id="card_tien_do_all">
        <div class="card-header">Đang quét tất cả giáo viên</div>
        <div class="card-body">
            <p class="mb-1 small text-muted" id="tien_do_all_scope"></p>
            <p class="mb-2" id="tien_do_all_status">Đang chuẩn bị…</p>
            <div class="progress" style="height: 18px;">
                <div class="progress-bar bg-info" id="tien_do_all_bar" role="progressbar" style="width: 0%">0%</div>
            </div>
            <p class="small text-danger mt-2 mb-0 d-none" id="tien_do_all_error"></p>
            <button type="button" class="btn btn-sm btn-outline-secondary mt-2 d-none" id="tien_do_all_stop">Dừng</button>
        </div>
    </div>

    <div class="card card-panel @if (! $submitted || $result === null) d-none @endif" id="card_ket_qua">
        <div class="card-header">Kết quả</div>
        <div class="card-body" id="ket_qua_body">
            @if ($submitted && $result !== null)
                @if (! $result['ok'])
                    <div class="alert alert-warning mb-0">
                        <ul class="mb-0 pl-3">
                            @foreach ($result['errors'] as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($input['mode'] === \App\Support\PMGPLX\GiaoVienLichTrungScanner::MODE_PROBE)
                    @if (count($result['probe_hits']) === 0)
                        <div class="alert alert-success mb-0">
                            Không thấy lịch khóa khác trùng khung giờ với buổi thử.
                        </div>
                    @else
                        <div class="alert alert-danger">
                            Có <strong>{{ count($result['probe_hits']) }}</strong> buổi khóa khác trùng giờ — không nên xếp lịch này.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>Khóa trùng</th>
                                        <th>Nguồn</th>
                                        <th>Mã lịch</th>
                                        <th>Thời gian</th>
                                        <th>Ghi chú</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($result['probe_hits'] as $hit)
                                        <tr>
                                            <td>
                                                <a href="{{ route('pmgplx.lich.gv.index', ['ma_kh' => $hit['ma_kh']]) }}" target="_blank" rel="noopener">
                                                    {{ $hit['ma_kh'] }}
                                                </a>
                                            </td>
                                            <td>{{ $hit['nguon'] === 'xe' ? 'Lịch xe' : 'Lịch GV' }}</td>
                                            <td>{{ $hit['ma_lich'] }}</td>
                                            <td>
                                                @php
                                                    try {
                                                        $s = \Carbon\Carbon::parse($hit['ngay_bd']);
                                                        $e = \Carbon\Carbon::parse($hit['ngay_kt']);
                                                        $label = $s->format('d/m/Y H:i').' – '.$e->format('H:i');
                                                    } catch (\Throwable) {
                                                        $label = $hit['ngay_bd'].' – '.$hit['ngay_kt'];
                                                    }
                                                @endphp
                                                {{ $label }}
                                            </td>
                                            <td>
                                                @if (! empty($hit['bien_so_xe']))
                                                    Xe {{ $hit['bien_so_xe'] }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @else
                    @php
                        $stats = $result['stats'];
                    @endphp
                    <p class="mb-2">
                        Đã nạp <strong>{{ number_format($stats['slots_loaded']) }}</strong> buổi;
                        tìm thấy <strong>{{ number_format($stats['pairs_total']) }}</strong> cặp trùng
                        @if ($stats['pairs_shown'] < $stats['pairs_total'])
                            (hiển thị {{ number_format($stats['pairs_shown']) }} đầu)
                        @endif
                        .
                    </p>
                    @if ($stats['slots_truncated'])
                        <div class="alert alert-warning py-2">
                            Vượt giới hạn {{ number_format(\App\Support\PMGPLX\GiaoVienLichTrungScanner::MAX_SLOTS) }} buổi/lần — thu hẹp khoảng ngày hoặc chọn thêm GV/khóa.
                        </div>
                    @endif

                    @if ($stats['pairs_total'] === 0)
                        <div class="alert alert-success mb-0">Không phát hiện trùng lịch theo tiêu chí đã chọn.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>GV</th>
                                        <th>Khóa A</th>
                                        <th>Buổi A</th>
                                        <th>Khóa B</th>
                                        <th>Buổi B</th>
                                        <th>Giao trùng</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($result['pairs'] as $pair)
                                        @php
                                            $a = $pair['slot_a'];
                                            $b = $pair['slot_b'];
                                            $fmt = function ($slot) {
                                                try {
                                                    $s = \Carbon\Carbon::parse($slot['ngay_bd']);
                                                    $e = \Carbon\Carbon::parse($slot['ngay_kt']);
                                                    $src = ($slot['nguon'] ?? '') === 'xe' ? ' (xe' . ($slot['bien_so_xe'] ? ' '.$slot['bien_so_xe'] : '') . ')' : '';
                                                    return $s->format('d/m/Y H:i').' – '.$e->format('H:i').$src;
                                                } catch (\Throwable) {
                                                    return $slot['ngay_bd'];
                                                }
                                            };
                                        @endphp
                                        <tr>
                                            <td>
                                                {{ $pair['ten_gv'] ?: $pair['ma_gv_norm'] }}
                                                <br><span class="text-muted small">{{ $pair['ma_gv_norm'] }}</span>
                                            </td>
                                            <td>
                                                <a href="{{ route('pmgplx.lich.gv.index', ['ma_kh' => $a['ma_kh'], 'ma_gv' => $a['ma_gv']]) }}" target="_blank" rel="noopener">{{ $a['ma_kh'] }}</a>
                                            </td>
                                            <td class="small">{{ $fmt($a) }}</td>
                                            <td>
                                                <a href="{{ route('pmgplx.lich.gv.index', ['ma_kh' => $b['ma_kh'], 'ma_gv' => $b['ma_gv']]) }}" target="_blank" rel="noopener">{{ $b['ma_kh'] }}</a>
                                            </td>
                                            <td class="small">{{ $fmt($b) }}</td>
                                            <td class="small text-danger">{{ $pair['overlap_label'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var MODE_PROBE = @json(\App\Support\PMGPLX\GiaoVienLichTrungScanner::MODE_PROBE);
        var MODE_BY_GV = @json(\App\Support\PMGPLX\GiaoVienLichTrungScanner::MODE_BY_GV);
        var MODE_BY_RANGE = @json(\App\Support\PMGPLX\GiaoVienLichTrungScanner::MODE_BY_RANGE);
        var MA_GV_ALL = @json($maGvAll);
        var MAX_PAIRS = @json(\App\Support\PMGPLX\GiaoVienLichTrungScanner::MAX_PAIRS);
        var URL_DO_TRUNG = @json(route('pmgplx.lich.gv.do-trung'));
        var URL_LICH_GV = @json(route('pmgplx.lich.gv.index'));

        function currentMode() {
            var el = document.querySelector('input.mode-radio:checked');
            return el ? el.value : MODE_BY_GV;
        }

        function syncPanels() {
            var mode = currentMode();
            var isProbe = mode === MODE_PROBE;
            var isRange = mode === MODE_BY_RANGE;
            var isByGv = mode === MODE_BY_GV;
            document.querySelectorAll('.panel-probe').forEach(function (el) {
                el.classList.toggle('d-none', !isProbe);
            });
            document.querySelectorAll('.panel-range').forEach(function (el) {
                el.classList.toggle('d-none', isProbe);
            });
            document.querySelectorAll('.mode-hint-probe').forEach(function (el) {
                el.classList.toggle('d-none', !isProbe);
            });
            document.querySelectorAll('.mode-hint-range').forEach(function (el) {
                el.classList.toggle('d-none', !isRange);
            });
            document.querySelectorAll('.mode-hint-all-gv').forEach(function (el) {
                el.classList.toggle('d-none', !isByGv);
            });
            var maGvRequired = mode === MODE_PROBE || mode === MODE_BY_GV;
            document.querySelector('[data-field="ma_gv"] label').textContent = maGvRequired
                ? 'Giáo viên *'
                : 'Giáo viên (tùy chọn)';

            var $allOpt = $('#ma_gv option[value="' + MA_GV_ALL + '"]');
            $allOpt.prop('disabled', !isByGv);
            if (!isByGv && $('#ma_gv').val() === MA_GV_ALL) {
                $('#ma_gv').val('').trigger('change');
            }
        }

        document.querySelectorAll('.mode-radio').forEach(function (r) {
            r.addEventListener('change', syncPanels);
        });
        syncPanels();

        $('#ma_gv, #ma_kh').select2({
            theme: 'bootstrap4',
            allowClear: true,
            width: '100%',
            placeholder: 'Chọn…',
        });

        var MAX_SPAN_DAYS = @json(\App\Support\PMGPLX\GiaoVienLichTrungScanner::MAX_RANGE_DAYS);

        function pad2(n) {
            return n < 10 ? '0' + n : String(n);
        }

        function formatDateLocal(d) {
            return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
        }

        function startOfToday() {
            var t = new Date();
            return new Date(t.getFullYear(), t.getMonth(), t.getDate());
        }

        function addDays(d, days) {
            var x = new Date(d.getTime());
            x.setDate(x.getDate() + days);
            return x;
        }

        function applyDatePreset(key) {
            if (!key) {
                return;
            }
            var today = startOfToday();
            var tu = today;
            var den = today;
            var spanInclusive = MAX_SPAN_DAYS;

            if (key === 'past93') {
                tu = addDays(today, -(spanInclusive - 1));
                den = today;
            } else if (key === 'next93') {
                tu = today;
                den = addDays(today, spanInclusive - 1);
            } else if (key === 'center93') {
                var before = Math.floor((spanInclusive - 1) / 2);
                var after = spanInclusive - 1 - before;
                tu = addDays(today, -before);
                den = addDays(today, after);
            } else if (key === 'this_month') {
                tu = new Date(today.getFullYear(), today.getMonth(), 1);
                den = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            } else if (key === 'last_month') {
                tu = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                den = new Date(today.getFullYear(), today.getMonth(), 0);
            }

            document.getElementById('tu_ngay').value = formatDateLocal(tu);
            document.getElementById('den_ngay').value = formatDateLocal(den);
        }

        var presetEl = document.getElementById('khoang_ngay_preset');
        if (presetEl) {
            presetEl.addEventListener('change', function () {
                var key = presetEl.value;
                applyDatePreset(key);
                presetEl.value = '';
            });
        }

        function escapeHtml(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function fmtSlot(slot) {
            try {
                var s = new Date(String(slot.ngay_bd).replace(' ', 'T'));
                var e = new Date(String(slot.ngay_kt).replace(' ', 'T'));
                if (isNaN(s) || isNaN(e)) return escapeHtml(slot.ngay_bd || '');
                var src = (slot.nguon === 'xe')
                    ? (' (xe' + (slot.bien_so_xe ? ' ' + slot.bien_so_xe : '') + ')')
                    : '';
                var pad = function (n) { return n < 10 ? '0' + n : '' + n; };
                var dmy = pad(s.getDate()) + '/' + pad(s.getMonth() + 1) + '/' + s.getFullYear();
                var hmS = pad(s.getHours()) + ':' + pad(s.getMinutes());
                var hmE = pad(e.getHours()) + ':' + pad(e.getMinutes());
                return escapeHtml(dmy + ' ' + hmS + ' – ' + hmE + src);
            } catch (err) {
                return escapeHtml(slot.ngay_bd || '');
            }
        }

        function lichGvUrl(maKh, maGv) {
            var q = [];
            if (maKh) q.push('ma_kh=' + encodeURIComponent(maKh));
            if (maGv) q.push('ma_gv=' + encodeURIComponent(maGv));
            return URL_LICH_GV + (q.length ? '?' + q.join('&') : '');
        }

        function renderPairsTable(pairs, summaryHtml) {
            var $card = $('#card_ket_qua');
            var $body = $('#ket_qua_body');
            $card.removeClass('d-none');
            if (!pairs.length) {
                $body.html((summaryHtml || '') + '<div class="alert alert-success mb-0">Không phát hiện trùng lịch theo tiêu chí đã chọn.</div>');
                return;
            }
            var rows = pairs.map(function (pair) {
                var a = pair.slot_a || {};
                var b = pair.slot_b || {};
                return '<tr>'
                    + '<td>' + escapeHtml(pair.ten_gv || pair.ma_gv_norm || '')
                    + '<br><span class="text-muted small">' + escapeHtml(pair.ma_gv_norm || '') + '</span></td>'
                    + '<td><a href="' + lichGvUrl(a.ma_kh, a.ma_gv) + '" target="_blank" rel="noopener">' + escapeHtml(a.ma_kh || '') + '</a></td>'
                    + '<td class="small">' + fmtSlot(a) + '</td>'
                    + '<td><a href="' + lichGvUrl(b.ma_kh, b.ma_gv) + '" target="_blank" rel="noopener">' + escapeHtml(b.ma_kh || '') + '</a></td>'
                    + '<td class="small">' + fmtSlot(b) + '</td>'
                    + '<td class="small text-danger">' + escapeHtml(pair.overlap_label || '') + '</td>'
                    + '</tr>';
            }).join('');
            $body.html(
                (summaryHtml || '')
                + '<div class="table-responsive"><table class="table table-sm table-bordered table-striped mb-0">'
                + '<thead><tr><th>GV</th><th>Khóa A</th><th>Buổi A</th><th>Khóa B</th><th>Buổi B</th><th>Giao trùng</th></tr></thead>'
                + '<tbody>' + rows + '</tbody></table></div>'
            );
        }

        var stopAll = false;
        var runningAll = false;

        $('#tien_do_all_stop').on('click', function () {
            stopAll = true;
            $(this).prop('disabled', true).text('Đang dừng…');
        });

        function listAllGiaoVien() {
            var list = [];
            $('#ma_gv option').each(function () {
                var v = $(this).attr('value') || '';
                if (!v || v === MA_GV_ALL) return;
                list.push({
                    ma: v,
                    ten: $(this).attr('data-ten') || $(this).text().trim()
                });
            });
            return list;
        }

        function formBaseParams() {
            var $form = $('#form_do_trung');
            var data = {
                run: 1,
                format_json: 1,
                mode: MODE_BY_GV,
                ma_kh: $form.find('[name="ma_kh"]').val() || '',
                tu_ngay: $form.find('[name="tu_ngay"]').val() || '',
                den_ngay: $form.find('[name="den_ngay"]').val() || '',
                loai_gv: $form.find('[name="loai_gv"]').val() || 'TH',
                trang_thai: $form.find('[name="trang_thai"]').val(),
                include_xe: $form.find('[name="include_xe"]').is(':checked') ? 1 : 0,
                only_cross_khoa: $form.find('[name="only_cross_khoa"]').is(':checked') ? 1 : 0
            };
            return data;
        }

        function setProgress(done, total, text) {
            var pct = total > 0 ? Math.round(done * 100 / total) : 0;
            $('#tien_do_all_status').text(text);
            $('#tien_do_all_bar').css('width', pct + '%').text(pct + '%');
        }

        function scanAllSequential() {
            if (runningAll) return;
            var list = listAllGiaoVien();
            if (!list.length) {
                alert('Không có giáo viên trong danh sách.');
                return;
            }
            var base = formBaseParams();
            if (!base.tu_ngay || !base.den_ngay) {
                alert('Chọn khoảng ngày (từ ngày – đến ngày).');
                return;
            }

            runningAll = true;
            stopAll = false;
            $('#card_tien_do_all').removeClass('d-none');
            $('#tien_do_all_error').addClass('d-none').text('');
            $('#tien_do_all_stop').removeClass('d-none').prop('disabled', false).text('Dừng');
            $('#tien_do_all_scope').text(list.length + ' giáo viên · ' + base.tu_ngay + ' → ' + base.den_ngay);
            $('#btn_chay_do_trung').prop('disabled', true);
            $('#card_ket_qua').addClass('d-none');
            $('#ket_qua_body').empty();

            var pairs = [];
            var slotsLoaded = 0;
            var pairsTotal = 0;
            var truncated = false;
            var errors = [];
            var index = 0;
            var total = list.length;

            function finish() {
                runningAll = false;
                $('#btn_chay_do_trung').prop('disabled', false);
                $('#tien_do_all_stop').addClass('d-none');
                var shown = pairs.length;
                var summary = '<p class="mb-2">Đã quét <strong>' + index + '/' + total + '</strong> giáo viên'
                    + (stopAll ? ' (đã dừng sớm)' : '')
                    + '; nạp <strong>' + slotsLoaded.toLocaleString('vi-VN') + '</strong> buổi;'
                    + ' tìm thấy <strong>' + pairsTotal.toLocaleString('vi-VN') + '</strong> cặp trùng'
                    + (shown < pairsTotal ? ' (hiển thị ' + shown.toLocaleString('vi-VN') + ' đầu)' : '')
                    + '.</p>';
                if (truncated) {
                    summary += '<div class="alert alert-warning py-2">Một số GV vượt giới hạn buổi/lần — thu hẹp khoảng ngày nếu cần.</div>';
                }
                if (errors.length) {
                    summary += '<div class="alert alert-warning py-2"><ul class="mb-0 pl-3">'
                        + errors.slice(0, 10).map(function (e) { return '<li>' + escapeHtml(e) + '</li>'; }).join('')
                        + (errors.length > 10 ? '<li>… và ' + (errors.length - 10) + ' lỗi khác</li>' : '')
                        + '</ul></div>';
                }
                setProgress(index, total, stopAll ? 'Đã dừng.' : 'Hoàn tất.');
                renderPairsTable(pairs, summary);
            }

            function next() {
                if (stopAll || index >= total) {
                    finish();
                    return;
                }
                if (pairs.length >= MAX_PAIRS) {
                    truncated = true;
                    finish();
                    return;
                }
                var gv = list[index];
                setProgress(index, total, 'Đang quét ' + (index + 1) + '/' + total + ': ' + gv.ten + ' (' + gv.ma + ')…');
                var params = $.extend({}, base, { ma_gv: gv.ma });
                $.ajax({
                    url: URL_DO_TRUNG,
                    method: 'GET',
                    data: params,
                    dataType: 'json',
                    timeout: 0
                }).done(function (res) {
                    if (res && res.ok) {
                        slotsLoaded += (res.stats && res.stats.slots_loaded) ? Number(res.stats.slots_loaded) : 0;
                        pairsTotal += (res.stats && res.stats.pairs_total) ? Number(res.stats.pairs_total) : 0;
                        if (res.stats && res.stats.slots_truncated) truncated = true;
                        (res.pairs || []).forEach(function (p) {
                            if (pairs.length < MAX_PAIRS) pairs.push(p);
                        });
                    } else {
                        var msg = ((res && res.errors) || []).join('; ') || ('Lỗi khi quét ' + gv.ma);
                        errors.push(gv.ma + ': ' + msg);
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.join('; '))
                        || (xhr.responseJSON && xhr.responseJSON.message)
                        || ('HTTP ' + xhr.status);
                    errors.push(gv.ma + ': ' + msg);
                }).always(function () {
                    index += 1;
                    next();
                });
            }

            next();
        }

        $('#form_do_trung').on('submit', function (e) {
            if (currentMode() === MODE_BY_GV && $('#ma_gv').val() === MA_GV_ALL) {
                e.preventDefault();
                scanAllSequential();
            }
        });
    })();
</script>
@endpush
