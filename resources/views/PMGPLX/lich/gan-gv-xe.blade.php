@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Gán giáo viên / xe vào khóa')

@push('styles')
<style>
    .gan-box {
        max-height: 28rem;
        overflow: auto;
        border: 1px solid #c5cdd6;
        background: #fff;
        padding: 0.5rem 0.75rem;
    }
    .gan-item {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        padding: 0.35rem 0;
        border-bottom: 1px dashed #e4e9ee;
        font-size: 0.9rem;
    }
    .gan-item:last-child { border-bottom: 0; }
    .gan-item .meta { color: #667; font-size: 0.78rem; }
    .gan-badge {
        display: inline-block;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.1rem 0.35rem;
        border-radius: 0.2rem;
        margin-left: 0.25rem;
        vertical-align: middle;
    }
    .gan-badge-lich { background: #e8f4ff; color: #1f4e79; }
    .gan-badge-gan { background: #e7f6ea; color: #1e6b34; }
    .gan-badge-thieu { background: #fff3cd; color: #856404; }
</style>
@endpush

@section('content')
    <div class="card card-panel mb-3">
        <div class="card-header">Gán giáo viên / xe vào khóa</div>
        <div class="card-body">
            <p class="mb-2 text-muted small">
                Sửa dòng gán <code>IsKhoaHocGiaoVien=1</code> / <code>IsKhoaHocXeTap=1</code> (không ngày).
                Mỗi giáo viên hoặc mỗi biển số = một dòng. Tick rồi <strong>Lưu gán</strong> để đồng bộ
                (thêm thiếu, bỏ gán thừa). Không đụng buổi lịch <code>Is=0</code>.
            </p>

            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger py-2">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('pmgplx.lich.gan-gv-xe') }}" id="gan-gv-xe-filter" class="form-row align-items-end">
                <div class="form-group col-md-10 mb-2">
                    <label for="ma_kh">Khóa học</label>
                    <select name="ma_kh" id="ma_kh" class="form-control form-control-sm" required>
                        <option value="">— Chọn khóa —</option>
                        @foreach ($khoaHocs as $kh)
                            <option value="{{ $kh->MaKH }}" @selected($maKh === $kh->MaKH)>
                                {{ $kh->TenKH }} ({{ $kh->MaKH }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 mb-2">
                    <button type="submit" class="btn btn-sm btn-outline-secondary btn-block">Xem</button>
                </div>
            </form>
        </div>
    </div>

    @if ($khoa)
        @php
            $gvThieu = collect($giaoVien)->filter(fn ($g) => $g['tu_lich'] && ! $g['da_gan'])->count();
            $xeThieu = collect($xe)->filter(fn ($x) => $x['tu_lich'] && ! $x['da_gan'])->count();
            $gvDaGan = collect($giaoVien)->where('da_gan', true)->count();
            $xeDaGan = collect($xe)->where('da_gan', true)->count();
        @endphp

        <form method="POST" action="{{ route('pmgplx.lich.gan-gv-xe.store') }}">
            @csrf
            <input type="hidden" name="ma_kh" value="{{ $maKh }}">

            <div class="alert alert-light border py-2 small">
                <strong>{{ $khoa->TenKH }}</strong> · <code>{{ $maKh }}</code>
                · Đã gán: {{ $gvDaGan }} GV / {{ $xeDaGan }} xe
                @if ($gvThieu + $xeThieu > 0)
                    · <span class="text-warning font-weight-bold">Thiếu gán từ lịch: {{ $gvThieu }} GV, {{ $xeThieu }} xe</span>
                @endif
            </div>

            <div class="form-row">
                <div class="col-lg-6 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="section-title mb-0">Giáo viên</h5>
                        <div>
                            <button type="button" class="btn btn-link btn-sm p-0 mr-2" data-check="gv" data-mode="lich">Chọn từ lịch</button>
                            <button type="button" class="btn btn-link btn-sm p-0 mr-2" data-check="gv" data-mode="all">Chọn tất cả</button>
                            <button type="button" class="btn btn-link btn-sm p-0" data-check="gv" data-mode="none">Bỏ chọn</button>
                        </div>
                    </div>
                    <div class="gan-box" id="box-gv">
                        @forelse ($giaoVien as $gv)
                            @php
                                $checked = $gv['tu_lich'] || $gv['da_gan'];
                            @endphp
                            <label class="gan-item mb-0">
                                <input type="checkbox" name="ma_gv[]" value="{{ $gv['ma_gv'] }}"
                                       class="mt-1 chk-gv" data-tu-lich="{{ $gv['tu_lich'] ? 1 : 0 }}"
                                       @checked($checked)>
                                <span>
                                    <strong>{{ $gv['ten_gv'] !== '' ? $gv['ten_gv'] : '—' }}</strong>
                                    <code class="small">{{ $gv['ma_gv'] }}</code>
                                    @if ($gv['loai_gv'] !== '')
                                        <span class="badge badge-light border">{{ $gv['loai_gv'] }}</span>
                                    @endif
                                    @if ($gv['tu_lich'])
                                        <span class="gan-badge gan-badge-lich">Từ lịch{{ $gv['so_buoi'] > 0 ? ' · '.$gv['so_buoi'].' buổi' : '' }}</span>
                                    @endif
                                    @if ($gv['da_gan'])
                                        <span class="gan-badge gan-badge-gan">Đã gán</span>
                                    @elseif ($gv['tu_lich'])
                                        <span class="gan-badge gan-badge-thieu">Thiếu gán</span>
                                    @endif
                                    <input type="hidden" name="ten_gv[{{ $gv['ma_gv'] }}]" value="{{ $gv['ten_gv'] }}">
                                    <input type="hidden" name="loai_gv[{{ $gv['ma_gv'] }}]" value="{{ $gv['loai_gv'] }}">
                                </span>
                            </label>
                        @empty
                            <div class="text-muted py-3">Không có giáo viên.</div>
                        @endforelse
                    </div>
                </div>

                <div class="col-lg-6 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="section-title mb-0">Xe tập</h5>
                        <div>
                            <button type="button" class="btn btn-link btn-sm p-0 mr-2" data-check="xe" data-mode="lich">Chọn từ lịch</button>
                            <button type="button" class="btn btn-link btn-sm p-0 mr-2" data-check="xe" data-mode="all">Chọn tất cả</button>
                            <button type="button" class="btn btn-link btn-sm p-0" data-check="xe" data-mode="none">Bỏ chọn</button>
                        </div>
                    </div>
                    <div class="gan-box" id="box-xe">
                        @forelse ($xe as $x)
                            @php
                                $checked = $x['tu_lich'] || $x['da_gan'];
                            @endphp
                            <label class="gan-item mb-0">
                                <input type="checkbox" name="bien_so[]" value="{{ $x['bien_so'] }}"
                                       class="mt-1 chk-xe" data-tu-lich="{{ $x['tu_lich'] ? 1 : 0 }}"
                                       @checked($checked)>
                                <span>
                                    <strong>{{ $x['bien_so'] }}</strong>
                                    @if ($x['tu_lich'])
                                        <span class="gan-badge gan-badge-lich">Từ lịch{{ $x['so_buoi'] > 0 ? ' · '.$x['so_buoi'].' buổi' : '' }}</span>
                                    @endif
                                    @if ($x['da_gan'])
                                        <span class="gan-badge gan-badge-gan">Đã gán</span>
                                    @elseif ($x['tu_lich'])
                                        <span class="gan-badge gan-badge-thieu">Thiếu gán</span>
                                    @endif
                                </span>
                            </label>
                        @empty
                            <div class="text-muted py-3">Không có xe.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-navy btn-lg"
                    onclick="return confirm('Đồng bộ gán GV/xe cho khóa {{ $maKh }} theo danh sách đang tick?');">
                Lưu gán
            </button>
        </form>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    var $maKh = $('#ma_kh');
    if ($maKh.length) {
        $maKh.select2({
            theme: 'bootstrap4',
            placeholder: 'Tìm khóa học...',
            allowClear: true,
            width: '100%',
            dropdownParent: $maKh.closest('.form-group'),
            language: {
                noResults: function () { return 'Không tìm thấy khóa học'; }
            }
        });
        $maKh.on('select2:select select2:clear', function () {
            $('#gan-gv-xe-filter').trigger('submit');
        });
    }

    document.querySelectorAll('[data-check]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var kind = btn.getAttribute('data-check');
            var mode = btn.getAttribute('data-mode');
            var sel = kind === 'gv' ? '.chk-gv' : '.chk-xe';
            document.querySelectorAll(sel).forEach(function (cb) {
                if (mode === 'all') cb.checked = true;
                else if (mode === 'none') cb.checked = false;
                else if (mode === 'lich') cb.checked = cb.getAttribute('data-tu-lich') === '1';
            });
        });
    });
})();
</script>
@endpush
