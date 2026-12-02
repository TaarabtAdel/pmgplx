@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Chăm sóc học viên')

@push('styles')
<style>
    .cshv-table td, .cshv-table th { vertical-align: middle; font-size: 0.88rem; }
    .cshv-table .col-ten { min-width: 11rem; white-space: normal; }
    .cshv-table .col-tt { min-width: 10rem; }
    .cshv-table .col-gc { min-width: 12rem; }
    .cshv-sheet-list { max-height: 14rem; overflow: auto; border: 1px solid #dee2e6; background: #fff; padding: .5rem .75rem; }
    .cshv-table tbody tr.cshv-hs-du > td { background-color: #e8f5e9; }
    .cshv-table tbody tr.cshv-hs-thieu > td { background-color: #fff8e1; }
    .cshv-table tbody tr.cshv-hs-rut > td { background-color: #ffebee; }
    .cshv-table .cshv-btn-log { padding: .1rem .35rem; line-height: 1.2; font-size: .75rem; }
    #cshv-log-modal .cshv-log-tomtat dt { font-weight: 600; }
    #cshv-log-modal .cshv-log-tomtat dd { margin-bottom: .5rem; }
</style>
@endpush

@section('content')
    <div class="card card-panel mb-3" id="nhap-file">
        <div class="card-header">Chăm sóc học viên — nhập danh sách mời vào nhóm</div>
        <div class="card-body">
            <p class="small text-muted mb-3">
                Lưu trên MANHLINH. File Excel: <code>STT, NGÀY, HẠNG, KHÓA, HỌ TÊN, CCCD, SĐT, TUYỂN SINH</code>
                (+ <code>NGÀY SINH</code> / <code>ĐỊA CHỈ</code> nếu có). Nhiều sheet → chọn sheet trước khi nhập.
                Nhập lại theo <strong>CCCD</strong>: cập nhật thông tin danh sách, <strong>không đổi</strong>
                trạng thái mời / hồ sơ / ghi chú / ngày cập nhật.
            </p>

            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger py-2">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('daotao.pdt.bc.cham-soc-hoc-vien.upload') }}" enctype="multipart/form-data" class="form-row align-items-end mb-3">
                @csrf
                <div class="form-group col-md-6 mb-0">
                    <label for="file">File Excel (.xlsx)</label>
                    <input type="file" name="file" id="file" class="form-control-file" accept=".xlsx,.xls" required>
                </div>
                <div class="form-group col-md-3 mb-0">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Tải lên &amp; xem sheet</button>
                </div>
                <div class="form-group col-md-3 mb-0 text-right">
                    <a href="{{ route('daotao.pdt.bc.cham-soc-hoc-vien.export', request()->except('page')) }}" class="btn btn-sm btn-outline-secondary">Xuất Excel theo bộ lọc</a>
                </div>
            </form>

            @if ($hasPendingFile && is_array($sheets))
                <form method="POST" action="{{ route('daotao.pdt.bc.cham-soc-hoc-vien.import') }}" class="border rounded p-3 bg-light">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Chọn sheet để nhập</strong>
                        <div>
                            <button type="button" class="btn btn-link btn-sm p-0 mr-2" id="cshv-sheet-all">Chọn tất cả</button>
                            <button type="button" class="btn btn-link btn-sm p-0" id="cshv-sheet-none">Bỏ chọn</button>
                        </div>
                    </div>
                    <div class="cshv-sheet-list mb-2">
                        @foreach ($sheets as $sh)
                            <label class="d-block mb-1">
                                <input type="checkbox" name="sheets[]" value="{{ $sh['index'] }}" class="cshv-sheet-chk" checked>
                                <code>{{ $sh['name'] }}</code>
                                <span class="text-muted small">(~{{ $sh['rows'] }} dòng dữ liệu)</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-navy btn-sm"
                            onclick="return confirm('Nhập các sheet đã chọn? CCCD trùng sẽ cập nhật thông tin, giữ nguyên trạng thái.');">
                        Nhập sheet đã chọn
                    </button>
                    <a href="{{ route('daotao.pdt.bc.cham-soc-hoc-vien.cancel-upload') }}" class="btn btn-outline-secondary btn-sm">Hủy file</a>
                </form>
            @endif
        </div>
    </div>

    <div class="card card-panel">
        <div class="card-header">Danh sách chăm sóc</div>
        <div class="card-body">
            <form method="GET" action="{{ route('daotao.pdt.bc.cham-soc-hoc-vien') }}" class="form-row align-items-end mb-3">
                <div class="form-group col-md-3 mb-2">
                    <label for="q">Tìm (tên / CCCD / SĐT / tuyển sinh)</label>
                    <input type="search" name="q" id="q" class="form-control form-control-sm" value="{{ $filters['q'] }}">
                </div>
                <div class="form-group col-md-2 mb-2">
                    <label for="khoa">Khóa</label>
                    <select name="khoa" id="khoa" class="form-control form-control-sm">
                        <option value="">— Tất cả —</option>
                        @foreach ($khoaOptions as $k)
                            <option value="{{ $k }}" @selected($filters['khoa'] === $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 mb-2">
                    <label for="hang">Hạng</label>
                    <select name="hang" id="hang" class="form-control form-control-sm">
                        <option value="">— Tất cả —</option>
                        @foreach ($hangOptions as $h)
                            <option value="{{ $h }}" @selected($filters['hang'] === $h)>{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 mb-2">
                    <label for="tt_moi">TT mời HV</label>
                    <select name="tt_moi" id="tt_moi" class="form-control form-control-sm">
                        <option value="">— Tất cả —</option>
                        <option value="__empty__" @selected($filters['tt_moi'] === '__empty__')>— Trống —</option>
                        @foreach ($ttMoiOptions as $opt)
                            <option value="{{ $opt }}" @selected($filters['tt_moi'] === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 mb-2">
                    <label for="tt_hs">TT hồ sơ</label>
                    <select name="tt_hs" id="tt_hs" class="form-control form-control-sm">
                        <option value="">— Tất cả —</option>
                        <option value="__empty__" @selected($filters['tt_hs'] === '__empty__')>— Trống —</option>
                        @foreach ($ttHoSoOptions as $opt)
                            <option value="{{ $opt }}" @selected($filters['tt_hs'] === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-1 mb-2">
                    <button type="submit" class="btn btn-sm btn-outline-primary btn-block">Lọc</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered cshv-table mb-2">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Ngày</th>
                            <th>Hạng / Khóa</th>
                            <th class="col-ten">Họ tên / CCCD</th>
                            <th>SĐT / Ngày sinh</th>
                            <th>Tuyển sinh</th>
                            <th class="col-tt">TT mời HV</th>
                            <th class="col-tt">TT hồ sơ</th>
                            <th class="col-gc">Ghi chú</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $row)
                            @php
                                $hsClass = match ($row->TrangThaiHoSo) {
                                    'Đủ hồ sơ' => 'cshv-hs-du',
                                    'Thiếu hồ sơ' => 'cshv-hs-thieu',
                                    'Rút hoặc chuyển', 'Rút', 'Chuyển' => 'cshv-hs-rut',
                                    default => '',
                                };
                            @endphp
                            <tr class="{{ $hsClass }}"
                                data-id="{{ $row->Id }}"
                                data-ten="{{ $row->HoTen }}"
                                data-url="{{ route('daotao.pdt.bc.cham-soc-hoc-vien.update', $row->Id) }}"
                                data-log-url="{{ route('daotao.pdt.bc.cham-soc-hoc-vien.logs', $row->Id) }}">
                                <td class="text-muted">{{ $items->firstItem() + $loop->index }}</td>
                                <td>{{ $row->Ngay?->format('d/m/Y') ?? '—' }}</td>
                                <td>
                                    @php
                                        $hangKhoa = collect([$row->Hang, $row->Khoa])->filter(fn ($v) => filled($v))->implode(' / ');
                                    @endphp
                                    {{ $hangKhoa !== '' ? $hangKhoa : '—' }}
                                </td>
                                <td class="col-ten">
                                    <strong>{{ $row->HoTen ?: '—' }}</strong>
                                    <div class="small text-monospace text-muted">{{ $row->CCCD }}</div>
                                </td>
                                <td>
                                    <div class="text-monospace">{{ $row->SDT ?: '—' }}</div>
                                    <div class="small text-muted">{{ $row->NgaySinh?->format('d/m/Y') ?? '—' }}</div>
                                </td>
                                <td>{{ $row->TuyenSinh ?: '—' }}</td>
                                <td>
                                    <select class="form-control form-control-sm cshv-tt-moi" data-field="TrangThaiMoiHV">
                                        <option value="">—</option>
                                        @foreach ($ttMoiOptions as $opt)
                                            <option value="{{ $opt }}" @selected($row->TrangThaiMoiHV === $opt)>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select class="form-control form-control-sm cshv-tt-hs" data-field="TrangThaiHoSo">
                                        <option value="">—</option>
                                        @foreach ($ttHoSoOptions as $opt)
                                            <option value="{{ $opt }}" @selected($row->TrangThaiHoSo === $opt)>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <textarea class="form-control form-control-sm cshv-ghi-chu" data-field="GhiChu" rows="2" maxlength="1000">{{ $row->GhiChu }}</textarea>
                                    <div class="small text-muted mt-1 cshv-ngay-cn">
                                        @if ($row->NgayCapNhat)
                                            Cập nhật: {{ $row->NgayCapNhat->format('d/m/Y H:i') }}
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-secondary cshv-btn-log" title="Xem log cập nhật">Log</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-muted text-center py-4">Chưa có dữ liệu — nhập file Excel ở trên.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        </div>
    </div>

    <div class="modal fade" id="cshv-log-modal" tabindex="-1" role="dialog" aria-labelledby="cshv-log-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h5 class="modal-title" id="cshv-log-modal-title">Log cập nhật</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div id="cshv-log-tomtat" class="cshv-log-tomtat mb-3 small"></div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width:9rem">Thời gian</th>
                                    <th style="width:7rem">Trường</th>
                                    <th>Giá trị mới</th>
                                    <th style="width:8rem">Người cập nhật</th>
                                </tr>
                            </thead>
                            <tbody id="cshv-log-tbody">
                                <tr><td colspan="4" class="text-muted text-center">Đang tải…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var all = document.getElementById('cshv-sheet-all');
    var none = document.getElementById('cshv-sheet-none');
    if (all) all.addEventListener('click', function () {
        document.querySelectorAll('.cshv-sheet-chk').forEach(function (c) { c.checked = true; });
    });
    if (none) none.addEventListener('click', function () {
        document.querySelectorAll('.cshv-sheet-chk').forEach(function (c) { c.checked = false; });
    });

    var csrf = document.querySelector('meta[name="csrf-token"]')
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        : '{{ csrf_token() }}';
    var hsClassMap = {
        'Đủ hồ sơ': 'cshv-hs-du',
        'Thiếu hồ sơ': 'cshv-hs-thieu',
        'Rút hoặc chuyển': 'cshv-hs-rut',
        'Rút': 'cshv-hs-rut',
        'Chuyển': 'cshv-hs-rut'
    };
    var hsClassAll = ['cshv-hs-du', 'cshv-hs-thieu', 'cshv-hs-rut'];

    function capNhatNenHs(tr, value) {
        hsClassAll.forEach(function (c) { tr.classList.remove(c); });
        if (hsClassMap[value]) tr.classList.add(hsClassMap[value]);
    }

    function luuAjax(tr, body, el) {
        var url = tr.getAttribute('data-url');
        if (!url) return;
        if (el) el.classList.add('border-info');
        return fetch(url, {
            method: 'PUT',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(body)
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                if (!res.ok) {
                    throw new Error(json.message || ('Lỗi ' + res.status));
                }
                var nc = tr.querySelector('.cshv-ngay-cn');
                if (nc && json.NgayCapNhat) {
                    nc.textContent = 'Cập nhật: ' + json.NgayCapNhat;
                }
                if (el) {
                    el.classList.remove('border-info', 'border-danger');
                    el.classList.add('border-success');
                    setTimeout(function () { el.classList.remove('border-success'); }, 800);
                }
                return json;
            });
        }).catch(function (err) {
            if (el) {
                el.classList.remove('border-info');
                el.classList.add('border-danger');
            }
            console.error(err);
            alert(err.message || 'Lưu thất bại');
        });
    }

    document.querySelectorAll('tr[data-url]').forEach(function (tr) {
        var selMoi = tr.querySelector('.cshv-tt-moi');
        var selHs = tr.querySelector('.cshv-tt-hs');
        var ta = tr.querySelector('.cshv-ghi-chu');
        var timer = null;
        var lastGc = ta ? ta.value : '';

        if (selMoi) {
            selMoi.addEventListener('change', function () {
                luuAjax(tr, { TrangThaiMoiHV: selMoi.value }, selMoi);
            });
        }
        if (selHs) {
            selHs.addEventListener('change', function () {
                capNhatNenHs(tr, selHs.value);
                luuAjax(tr, { TrangThaiHoSo: selHs.value }, selHs);
            });
        }
        if (ta) {
            ta.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    if (ta.value === lastGc) return;
                    luuAjax(tr, { GhiChu: ta.value }, ta).then(function (json) {
                        if (json && json.ok) lastGc = ta.value;
                    });
                }, 2000);
            });
            ta.addEventListener('blur', function () {
                clearTimeout(timer);
                if (ta.value === lastGc) return;
                luuAjax(tr, { GhiChu: ta.value }, ta).then(function (json) {
                    if (json && json.ok) lastGc = ta.value;
                });
            });
        }

        var btnLog = tr.querySelector('.cshv-btn-log');
        if (btnLog) {
            btnLog.addEventListener('click', function () {
                moLogModal(tr);
            });
        }
    });

    var modalEl = document.getElementById('cshv-log-modal');
    var logTitle = document.getElementById('cshv-log-modal-title');
    var logTomTat = document.getElementById('cshv-log-tomtat');
    var logTbody = document.getElementById('cshv-log-tbody');

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function moLogModal(tr) {
        var url = tr.getAttribute('data-log-url');
        var ten = tr.getAttribute('data-ten') || '';
        if (!url || !modalEl) return;
        logTitle.textContent = 'Log cập nhật — ' + (ten || ('#' + tr.getAttribute('data-id')));
        logTomTat.innerHTML = '<span class="text-muted">Đang tải…</span>';
        logTbody.innerHTML = '<tr><td colspan="4" class="text-muted text-center">Đang tải…</td></tr>';
        if (window.jQuery) {
            window.jQuery(modalEl).modal('show');
        } else {
            modalEl.classList.add('show');
            modalEl.style.display = 'block';
        }
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    if (!res.ok) throw new Error(json.message || ('Lỗi ' + res.status));
                    return json;
                });
            })
            .then(function (json) {
                var moi = json.moi_nhat || {};
                var nhanMacDinh = {
                    TrangThaiMoiHV: 'TT mời HV',
                    TrangThaiHoSo: 'TT hồ sơ',
                    GhiChu: 'Ghi chú'
                };
                var tomtat = ['TrangThaiMoiHV', 'TrangThaiHoSo', 'GhiChu'].map(function (k) {
                    var x = moi[k];
                    if (!x) {
                        return '<div><strong>' + esc(nhanMacDinh[k]) + ':</strong> <span class="text-muted">chưa có lần cập nhật</span></div>';
                    }
                    return '<div><strong>' + esc(x.nhan) + ':</strong> '
                        + esc(x.nguoi) + ' · ' + esc(x.ngay)
                        + (x.gia_tri_moi ? ' → <em>' + esc(x.gia_tri_moi) + '</em>' : '')
                        + '</div>';
                }).join('');
                logTomTat.innerHTML = tomtat;

                var items = json.items || [];
                if (!items.length) {
                    logTbody.innerHTML = '<tr><td colspan="4" class="text-muted text-center">Chưa có log.</td></tr>';
                    return;
                }
                logTbody.innerHTML = items.map(function (it) {
                    return '<tr>'
                        + '<td class="text-nowrap">' + esc(it.ngay) + '</td>'
                        + '<td>' + esc(it.nhan) + '</td>'
                        + '<td>' + esc(it.gia_tri_moi || '—')
                        + (it.gia_tri_cu ? '<div class="small text-muted">Trước: ' + esc(it.gia_tri_cu) + '</div>' : '')
                        + '</td>'
                        + '<td>' + esc(it.nguoi) + '</td>'
                        + '</tr>';
                }).join('');
            })
            .catch(function (err) {
                logTomTat.innerHTML = '';
                logTbody.innerHTML = '<tr><td colspan="4" class="text-danger text-center">' + esc(err.message || 'Không tải được log') + '</td></tr>';
            });
    }
})();
</script>
@endpush
