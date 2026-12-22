@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Danh sách chăm sóc học viên')

@push('styles')
<style>
    .cshv-table td, .cshv-table th { vertical-align: middle; font-size: 0.88rem; }
    .cshv-table .col-ten { min-width: 11rem; white-space: normal; }
    .cshv-table .col-tt { min-width: 10rem; }
    .cshv-table .col-gc { min-width: 12rem; }
    .cshv-table tbody tr.cshv-hs-du > td { background-color: #e8f5e9; }
    .cshv-table tbody tr.cshv-hs-thieu > td { background-color: #fff8e1; }
    .cshv-table tbody tr.cshv-hs-rut > td { background-color: #ffebee; }
    .cshv-table .cshv-btn-log { padding: .1rem .35rem; line-height: 1.2; font-size: .75rem; }
    .cshv-ngay-khoa { line-height: 1.25; }
    .cshv-ngay-khoa .dong-2 { font-size: .78rem; color: #495057; }
    .cshv-anh {
        width: 45px; height: 60px; object-fit: cover; border: 1px solid #ced4da;
        background: #f8f9fa; display: block; border-radius: 2px;
    }
    .cshv-anh-trong {
        width: 45px; height: 60px; border: 1px dashed #adb5bd; border-radius: 2px;
        display: flex; align-items: center; justify-content: center;
        font-size: .65rem; color: #6c757d; background: #f8f9fa; text-align: center; line-height: 1.1;
    }
    .cshv-anh-wrap { width: 45px; }
    .cshv-anh-wrap input[type=file] { display: none; }
    .cshv-anh-mo {
        padding: 0; border: 0; background: transparent; cursor: pointer; display: block;
    }
    .cshv-anh-mo:focus { outline: 2px solid #6c9bd2; outline-offset: 1px; }
    .cshv-anh-lon {
        width: 240px; height: 320px; object-fit: contain; background: #f8f9fa;
        border: 1px solid #dee2e6; border-radius: 2px;
    }
    .cshv-anh-modal-trong {
        width: 240px; height: 320px; margin: 0 auto; border: 1px dashed #adb5bd;
        display: flex; align-items: center; justify-content: center;
        color: #6c757d; background: #f8f9fa;
    }
    #cshv-log-modal .cshv-log-tomtat dt { font-weight: 600; }
    #cshv-log-modal .cshv-log-tomtat dd { margin-bottom: .5rem; }
</style>
@endpush

@section('content')
    <div class="card card-panel">
        <div class="card-header">Chăm sóc học viên — danh sách</div>
        <div class="card-body">

            <form method="GET" action="{{ route('tuyensinh.cshv.danh-sach') }}" class="form-row align-items-end mb-3">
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
                    <label for="tt_hs">TT hồ sơ <span class="text-muted">(chọn nhiều)</span></label>
                    <select name="tt_hs[]" id="tt_hs" class="form-control form-control-sm" multiple size="4">
                        <option value="__empty__" @selected(in_array('__empty__', $filters['tt_hs'], true))>— Trống —</option>
                        @foreach ($ttHoSoOptions as $opt)
                            <option value="{{ $opt }}" @selected(in_array($opt, $filters['tt_hs'], true))>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-1 mb-2">
                    <button type="submit" class="btn btn-sm btn-outline-primary btn-block">Lọc</button>
                </div>
            </form>

            <div class="mb-2 text-right">
                <a href="{{ route('tuyensinh.cshv.danh-sach.export', request()->except('page')) }}" class="btn btn-sm btn-outline-secondary">Xuất Excel theo bộ lọc</a>
                <button type="button" id="tai-anh-3x4" class="btn btn-sm btn-outline-primary"
                    data-url="{{ route('tuyensinh.cshv.danh-sach.tai-anh', request()->except(['page', 'ids'])) }}">Tải ảnh 3x4 theo bộ lọc</button>
                <div id="anh-3x4-status" role="status" class="small"></div>
                <div id="anh-3x4-parts"></div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered cshv-table mb-2">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Ngày · Hạng / Khóa</th>
                            <th>Ảnh</th>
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
                                    'Rút', 'Chuyển' => 'cshv-hs-rut',
                                    default => '',
                                };
                            @endphp
                            <tr class="{{ $hsClass }}"
                                data-id="{{ $row->Id }}"
                                data-ten="{{ $row->HoTen }}"
                                data-url="{{ route('tuyensinh.cshv.danh-sach.update', $row->Id) }}"
                                data-log-url="{{ route('tuyensinh.cshv.danh-sach.logs', $row->Id) }}"
                                data-anh-url="{{ route('tuyensinh.cshv.danh-sach.anh.store', $row->Id) }}"
                                data-anh-xoa="{{ route('tuyensinh.cshv.danh-sach.anh.xoa', $row->Id) }}">
                                <td class="text-muted">{{ $items->firstItem() + $loop->index }}</td>
                                <td class="cshv-ngay-khoa">
                                    <div>{{ $row->Ngay?->format('d/m/Y') ?? '—' }}</div>
                                    @php
                                        $hangKhoa = collect([$row->Hang, $row->Khoa])->filter(fn ($v) => filled($v))->implode(' / ');
                                    @endphp
                                    <div class="dong-2">{{ $hangKhoa !== '' ? $hangKhoa : '—' }}</div>
                                </td>
                                <td>
                                    <div class="cshv-anh-wrap">
                                        <button type="button" class="cshv-anh-mo" title="Xem ảnh thẻ">
                                            @if (filled($row->anh_the))
                                                <img class="cshv-anh" src="{{ route('tuyensinh.cshv.danh-sach.anh', $row->Id) }}" alt="Ảnh thẻ {{ $row->HoTen }}">
                                            @else
                                                <div class="cshv-anh-trong">3×4</div>
                                            @endif
                                        </button>
                                        <input type="file" class="cshv-anh-file" accept="image/jpeg,image/png,image/webp">
                                    </div>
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
                                <td colspan="10" class="text-muted text-center py-4">Chưa có dữ liệu hoặc không thuộc khóa được phân công.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        </div>
    </div>

    <div class="modal fade" id="cshv-anh-modal" tabindex="-1" role="dialog" aria-labelledby="cshv-anh-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h5 class="modal-title" id="cshv-anh-modal-title">Ảnh thẻ</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body text-center">
                    <img id="cshv-anh-modal-img" class="cshv-anh-lon d-none" alt="Ảnh thẻ">
                    <div id="cshv-anh-modal-trong" class="cshv-anh-modal-trong">Chưa có ảnh</div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-navy" id="cshv-anh-modal-tai">Tải ảnh</button>
                    <button type="button" class="btn btn-sm btn-outline-danger d-none" id="cshv-anh-modal-xoa">Xoá ảnh</button>
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Đóng</button>
                </div>
            </div>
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
(function ($) {
    $(function () {
        const download = document.getElementById('tai-anh-3x4');
        const status = document.getElementById('anh-3x4-status');
        const parts = document.getElementById('anh-3x4-parts');

        async function requestPhotos(url, type) {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            if (response.status === 422) throw new Error((await response.json()).message);
            if (!response.ok || !response.headers.get('Content-Type')?.includes(type)) {
                throw new Error('Không thể tải ảnh 3x4. Vui lòng thử lại.');
            }
            return response;
        }

        async function savePart(ids, number, total, button) {
            button.disabled = true;
            button.textContent = 'Đang tải phần ' + number + '/' + total;
            try {
                const url = new URL(download.dataset.url, location.href);
                ids.forEach(id => url.searchParams.append('ids[]', id));
                const response = await requestPhotos(url, 'application/zip');
                const link = document.createElement('a');
                link.href = URL.createObjectURL(await response.blob());
                link.download = total === 1 ? 'anh-3x4.zip' : 'anh-3x4-phan-' + number + '.zip';
                link.click();
                setTimeout(() => URL.revokeObjectURL(link.href), 10000);
                button.textContent = 'Tải lại phần ' + number;
                button.className = 'btn btn-sm btn-outline-secondary ml-1 mt-1';
            } catch (err) {
                button.textContent = 'Thử lại phần ' + number + ' — ' + err.message;
                button.className = 'btn btn-sm btn-outline-danger ml-1 mt-1';
            } finally {
                button.disabled = false;
            }
        }

        download.addEventListener('click', async function () {
            download.disabled = true;
            parts.replaceChildren();
            status.textContent = 'Đang lấy danh sách ảnh…';
            try {
                const response = await requestPhotos(download.dataset.url, 'application/json');
                const { parts: batches } = await response.json();
                const total = batches.length;
                status.textContent = total > 1
                    ? 'Có ' + total + ' tệp ZIP. Hãy cho phép trình duyệt tải nhiều tệp. Nếu thiếu tệp, chọn phần cần tải lại.'
                    : '';
                for (const [index, ids] of batches.entries()) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-sm btn-outline-primary ml-1 mt-1';
                    const save = () => savePart(ids, index + 1, total, button);
                    button.addEventListener('click', save);
                    parts.append(button);
                    await save();
                }
            } catch (err) {
                status.textContent = err.message;
            } finally {
                download.disabled = false;
            }
        });

        $('#khoa').select2({ width: '100%' });
        $('#tt_hs').select2({
            width: '100%',
            closeOnSelect: false,
            placeholder: 'Chọn trạng thái hồ sơ...'
        });
    });
})(window.jQuery);

(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]')
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        : '{{ csrf_token() }}';
    var hsClassMap = {
        'Đủ hồ sơ': 'cshv-hs-du',
        'Thiếu hồ sơ': 'cshv-hs-thieu',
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

        var nutAnh = tr.querySelector('.cshv-anh-mo');
        if (nutAnh) {
            nutAnh.addEventListener('click', function () {
                moAnhModal(tr);
            });
        }

        var fileAnh = tr.querySelector('.cshv-anh-file');
        if (fileAnh) {
            fileAnh.addEventListener('change', function () {
                if (!fileAnh.files || !fileAnh.files[0]) return;
                var wrap = tr.querySelector('.cshv-anh-wrap');
                var fd = new FormData();
                fd.append('anh', fileAnh.files[0]);
                fetch(tr.getAttribute('data-anh-url'), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: fd
                }).then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (json) {
                        if (!res.ok) throw new Error(json.message || ('Lỗi ' + res.status));
                        var img = wrap.querySelector('img.cshv-anh');
                        if (!img) {
                            var trong = wrap.querySelector('.cshv-anh-trong');
                            img = document.createElement('img');
                            img.className = 'cshv-anh';
                            img.alt = 'Ảnh thẻ';
                            if (trong) trong.replaceWith(img);
                            else {
                                var nut = wrap.querySelector('.cshv-anh-mo');
                                if (nut) nut.appendChild(img);
                            }
                        }
                        img.src = json.url;
                        if (anhTr === tr) ganAnhModal(json.url);
                    });
                }).catch(function (err) {
                    alert(err.message || 'Tải ảnh thất bại');
                }).finally(function () {
                    fileAnh.value = '';
                });
            });
        }
    });

    var anhModal = document.getElementById('cshv-anh-modal');
    var anhTitle = document.getElementById('cshv-anh-modal-title');
    var anhImg = document.getElementById('cshv-anh-modal-img');
    var anhTrong = document.getElementById('cshv-anh-modal-trong');
    var anhTai = document.getElementById('cshv-anh-modal-tai');
    var anhXoa = document.getElementById('cshv-anh-modal-xoa');
    var anhTr = null;

    function ganAnhModal(src) {
        if (!anhImg || !anhTrong) return;
        if (src) {
            anhImg.src = src;
            anhImg.classList.remove('d-none');
            anhTrong.classList.add('d-none');
            if (anhXoa) anhXoa.classList.remove('d-none');
        } else {
            anhImg.removeAttribute('src');
            anhImg.classList.add('d-none');
            anhTrong.classList.remove('d-none');
            if (anhXoa) anhXoa.classList.add('d-none');
        }
    }

    function xoaAnhTrenDong(tr) {
        var wrap = tr.querySelector('.cshv-anh-wrap');
        var img = wrap ? wrap.querySelector('img.cshv-anh') : null;
        if (!img || !wrap) return;
        var trong = document.createElement('div');
        trong.className = 'cshv-anh-trong';
        trong.textContent = '3×4';
        img.replaceWith(trong);
    }

    function moAnhModal(tr) {
        anhTr = tr;
        var ten = tr.getAttribute('data-ten') || '';
        if (anhTitle) anhTitle.textContent = 'Ảnh thẻ' + (ten ? ' — ' + ten : '');
        var img = tr.querySelector('img.cshv-anh');
        ganAnhModal(img && img.getAttribute('src') ? img.getAttribute('src') : '');
        if (window.jQuery && anhModal) {
            window.jQuery(anhModal).modal('show');
        } else if (anhModal) {
            anhModal.classList.add('show');
            anhModal.style.display = 'block';
        }
    }

    if (anhXoa) {
        anhXoa.addEventListener('click', function () {
            if (!anhTr) return;
            var url = anhTr.getAttribute('data-anh-xoa');
            if (!url) return;
            if (!window.confirm('Xoá ảnh thẻ của học viên này?')) return;
            anhXoa.disabled = true;
            fetch(url, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    if (!res.ok) throw new Error(json.message || ('Lỗi ' + res.status));
                    xoaAnhTrenDong(anhTr);
                    ganAnhModal('');
                });
            }).catch(function (err) {
                alert(err.message || 'Xoá ảnh thất bại');
            }).finally(function () {
                anhXoa.disabled = false;
            });
        });
    }

    if (anhTai) {
        anhTai.addEventListener('click', function () {
            if (!anhTr) return;
            var file = anhTr.querySelector('.cshv-anh-file');
            if (file) file.click();
        });
    }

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