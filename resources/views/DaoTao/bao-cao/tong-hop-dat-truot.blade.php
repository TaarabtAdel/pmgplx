<div class="d-flex flex-wrap align-items-center mb-3">
    <h5 class="mb-0 mr-3">Tổng hợp năm {{ $year }}</h5>
    <form method="get" class="form-inline mr-2">
        <label for="report-year" class="mr-2">Năm khai giảng</label>
        <select id="report-year" class="form-control form-control-sm" name="nam" onchange="this.form.submit()">
            @foreach ($years as $value)
                <option value="{{ $value }}" @selected($year === $value)>{{ $value }}</option>
            @endforeach
        </select>
    </form>
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#course-picker">
        Chọn khoá tổng hợp ({{ $selected->count() }})
    </button>
    <a class="btn btn-link btn-sm" href="{{ route('daotao.pdt.bc.ti-le-dat-truot', ['nam' => $year]) }}">Lấy toàn bộ khoá năm {{ $year }}</a>
</div>
<div class="modal fade" id="course-picker" tabindex="-1" aria-labelledby="picker-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="get" class="modal-content">
            <input type="hidden" name="nam" value="{{ $year }}">
            <div class="modal-header">
                <h5 class="modal-title" id="picker-title">Chọn khoá tổng hợp</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">&times;</button>
            </div>
            <div class="px-3 pt-3">
                <input class="form-control form-control-sm mb-2" type="search" placeholder="Tìm tên khoá, mã khoá hoặc năm khai giảng" aria-label="Tìm khoá">
                <label><input type="checkbox" id="all-visible"> Chọn tất cả khoá đang hiển thị</label>
                <span class="float-right text-muted" id="picked-count" aria-live="polite"></span>
            </div>
            <div class="modal-body pt-0">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light"><tr><th>Khoá học</th><th>Mã khoá</th><th>Ngày khai giảng</th></tr></thead>
                    <tbody>
                    @foreach ($options as $code => $item)
                        <tr>
                            <td><label class="d-block mb-0">
                                <input type="checkbox" name="khoa[]" value="{{ $code }}" class="mr-2" @checked($selected->has($code))>
                                {{ $item->TenKH ?: $code }}
                            </label></td>
                            <td>{{ $code }}</td>
                            <td>{{ $item->NgayKG?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <p class="text-muted text-center my-3" id="no-courses" hidden>Không tìm thấy khoá học.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Huỷ</button>
                <button type="submit" class="btn btn-sm btn-primary">Tổng hợp</button>
            </div>
        </form>
    </div>
</div>
<p class="small text-muted">Tổng hợp theo các khoá đã chọn, kể cả khoá khác năm. Tỉ lệ đạt tính trên số dự thi (đạt + trượt). Hồ sơ chưa nhập kết quả không tính là vắng.</p>
@foreach (['courses' => 'Theo khoá học', 'teachers' => 'Theo giáo viên thực hành'] as $mode => $heading)
    <div class="table-responsive bg-white mb-3">
        <table class="table table-sm table-bordered table-striped table-hover text-center mb-0">
            <thead class="thead-light">
                <tr><th colspan="13" class="bg-light text-left">{{ $heading }}</th></tr>
                <tr>
                    <th rowspan="2" class="align-middle">STT</th>
                    <th rowspan="2" class="align-middle">{{ $mode === 'courses' ? 'Khoá học' : 'Họ tên GVTH' }}</th>
                    <th rowspan="2" class="align-middle">Tổng hồ sơ</th>
                    <th colspan="5">Lý thuyết</th><th colspan="5">Thực hành</th>
                </tr>
                <tr>
                    @foreach (['lt', 'sh'] as $subject)
                        <th>Dự thi</th><th>Vắng</th><th>Đạt</th><th>Trượt</th><th>Tỉ lệ đạt</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach (($mode === 'courses' ? $rows : $teachers->all()) + ['__total__' => $total] as $key => $stats)
                    <tr @class(['table-success font-weight-bold' => $loop->last])>
                        @if ($loop->last)
                            <th colspan="2">TỔNG CỘNG</th>
                        @else
                            <td>{{ $loop->iteration }}</td>
                            <th class="text-left text-nowrap">
                                @if ($mode === 'courses')
                                    <a href="{{ route('daotao.pdt.bc.ti-le-dat-truot', ['ma_khoa_hoc' => $key]) }}">{{ $options[$key]->TenKH ?: $key }}</a>
                                    <small class="text-muted">{{ $options[$key]->NgayKG?->format('d/m/Y') }}</small>
                                @else
                                    {{ $stats['name'] }}
                                @endif
                            </th>
                        @endif
                        <td>{{ $stats['total'] }}</td>
                        @foreach (['lt', 'sh'] as $subject)
                            @php($taken = $stats[$subject]['dat'] + $stats[$subject]['truot'])
                            <td>{{ $taken }}</td>
                            <td>{{ $stats[$subject]['vang'] }}</td>
                            <td>{{ $stats[$subject]['dat'] }}</td>
                            <td>{{ $stats[$subject]['truot'] }}</td>
                            <td class="font-weight-bold">{{ $taken ? number_format(100 * $stats[$subject]['dat'] / $taken, 2).'%' : '—' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endforeach
@push('scripts')
<script>
(() => {
    const modal = document.getElementById('course-picker');
    const form = modal.querySelector('form');
    const search = form.querySelector('input[type=search]');
    const all = form.querySelector('#all-visible');
    const boxes = Array.from(form.querySelectorAll('tbody input'));
    const visible = () => boxes.filter(box => !box.closest('tr').hidden);
    function update() {
        const shown = visible();
        const count = boxes.filter(box => box.checked).length;
        const checked = shown.filter(box => box.checked).length;
        all.checked = checked > 0 && checked === shown.length;
        all.indeterminate = checked > 0 && checked < shown.length;
        all.disabled = !shown.length;
        form.querySelector('#no-courses').hidden = !!shown.length;
        form.querySelector('#picked-count').textContent = 'Đã chọn ' + count + ' khoá';
        form.querySelector('[type=submit]').disabled = !count;
    }
    function filter() {
        const term = search.value.trim().toLowerCase();
        boxes.forEach(box => {
            const row = box.closest('tr');
            row.hidden = !row.textContent.toLowerCase().includes(term);
        });
        update();
    }
    search.oninput = filter;
    form.onchange = event => {
        if (event.target === all) visible().forEach(box => box.checked = all.checked);
        update();
    };
    $(modal).on('show.bs.modal', () => {
        form.reset();
        filter();
    });
})();
</script>
@endpush
