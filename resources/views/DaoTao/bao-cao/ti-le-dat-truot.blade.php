@extends('PMGPLX.layouts.quan-ly')
@section('title', 'Báo cáo tỉ lệ đạt trượt các khoá')
@push('styles')
<style>
.exam-scroll { max-height: 68vh; }
.exam-grid { min-width: 990px; }
.exam-grid thead { position: sticky; top: 0; z-index: 1; }
.exam-grid :is(th,td) { vertical-align: middle; }
.exam-grid .exam-result { width: 6%; }
.exam-result button { min-height: 32px; }
</style>
@endpush
@section('content')
@php
    $subjects = ['lt' => 'Pháp luật', 'sh' => 'Sa hình'];
    $colors = ['vang' => 'danger', 'dat' => 'success', 'truot' => 'warning'];
    $options = ['vang' => 'Vắng', 'dat' => 'Đạt', 'truot' => 'Trượt'];
@endphp
<h4>Báo cáo tỉ lệ đạt trượt các khoá</h4>
<form class="form-row align-items-end mb-3" id="exam-filter">
    <div class="col-md-6 col-lg-5">
        <label for="exam-course" class="small mb-1">Khoá học</label>
        <select class="form-control form-control-sm" id="exam-course" name="ma_khoa_hoc">
            <option value="">Chọn khoá học</option>
            @foreach ($courses as $item)
                <option value="{{ $item->MaKhoaHoc }}" @selected($course === $item->MaKhoaHoc)>{{ $item->TenKhoaHoc }} · {{ $item->MaKhoaHoc }}</option>
            @endforeach
        </select>
    </div>
    @if ($groups->isNotEmpty())
        <div class="col-md-auto mt-2">
            <button type="button" class="btn btn-sm btn-success" id="exam-save" disabled>Cập nhật kết quả</button>
            <span class="ml-2" role="status" id="exam-status"></span>
        </div>
    @endif
</form>
@if ($groups->isNotEmpty())
    @php($courseName = $courses->firstWhere('MaKhoaHoc', '===', $course)?->TenKhoaHoc ?: $course)
    <div class="table-responsive bg-white mb-3">
        <table id="exam-summary" class="table table-sm table-bordered table-striped table-hover text-center mb-0">
            <thead>
                <tr class="table-success">
                    <th colspan="7" class="h6 font-weight-bold py-2">Thống kê sát hạch theo khoá {{ $courseName }}</th>
                </tr>
                <tr class="thead-light">
                    <th>STT</th>
                    <th class="text-left">Họ tên GVTH</th>
                    <th>Tổng số hồ sơ dự thi</th>
                    <th>Tham gia TH</th>
                    <th>Không đạt TH</th>
                    <th>Đạt thực hành</th>
                    <th>Tỉ lệ đạt thực hành</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($groups as $students)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <th scope="row" class="text-left text-nowrap">{{ $students->first()['teacher'] }}</th>
                        <td>{{ $students->count() }}</td>
                        <td data-taken></td>
                        <td data-failed></td>
                        <td data-passed></td>
                        <td data-rate class="font-weight-bold"></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="table-success font-weight-bold">
                <tr>
                    <th colspan="2" scope="row">TỔNG CỘNG</th>
                    <td>{{ $groups->sum(fn ($students) => $students->count()) }}</td>
                    <td data-taken></td>
                    <td data-failed></td>
                    <td data-passed></td>
                    <td data-rate></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="table-responsive bg-white mb-3">
        <table id="theory-summary" class="table table-sm table-bordered table-striped table-hover text-center mb-0">
            <thead>
                <tr class="table-success">
                    <th colspan="7" class="h6 font-weight-bold py-2">Thống kê tỉ lệ lý thuyết khoá {{ $courseName }}</th>
                </tr>
                <tr class="thead-light">
                    <th>STT</th>
                    <th>Khoá</th>
                    <th>Tổng số hồ sơ</th>
                    <th>HV tham gia sát hạch</th>
                    <th>Không đạt lý thuyết</th>
                    <th>Tỉ lệ đạt Lý</th>
                    <th>Vắng thi</th>
                </tr>
            </thead>
            <tbody class="font-weight-bold">
                <tr>
                    <td>1</td>
                    <th scope="row" class="text-nowrap">{{ $courseName }}</th>
                    <td>{{ $groups->sum(fn ($students) => $students->count()) }}</td>
                    <td data-taken></td>
                    <td data-failed></td>
                    <td data-rate></td>
                    <td data-absent class="table-warning"></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="row">
        @foreach ($subjects as $key => $label)
            <div class="col-lg-6 mb-2"><div class="bg-white border rounded p-2">
                <strong>{{ $label }}</strong> · <span id="summary-{{ $key }}"></span>
            </div></div>
        @endforeach
    </div>
    <p class="small mb-2">Tỉ lệ tính trên số dự thi (đạt + trượt). Bấm ô để chọn, bấm lại để bỏ chọn.</p>
    <div class="table-responsive bg-white exam-scroll">
        <table class="table table-sm table-bordered table-striped table-hover text-center mb-0 exam-grid">
            <thead class="thead-light">
                <tr>
                    @foreach (['STT', 'Họ và tên', 'CCCD', 'Giáo viên'] as $title)
                        <th rowspan="2">{{ $title }}</th>
                    @endforeach
                    <th colspan="3">LT</th><th colspan="3">TH</th>
                </tr>
                <tr>
                    @foreach ($subjects as $subject)
                        @foreach ($options as $label)
                            <th>{{ $label }}</th>
                        @endforeach
                    @endforeach
                </tr>
            </thead>
            @foreach ($groups as $students)
                <tbody>
                @foreach ($students as $student)
                    <tr data-id="{{ $student['id'] }}">
                        <td>{{ $loop->iteration }}</td>
                        <td class="text-left">{{ $student['name'] }}</td>
                        <td>{{ $student['cccd'] }}</td>
                        @if ($loop->first)
                            <th rowspan="{{ $students->count() }}">{{ $student['teacher'] }}</th>
                        @endif
                        @foreach ($subjects as $key => $subject)
                            @foreach ($options as $value => $label)
                                @php($selected = ($results[$student['id']][$key] ?? null) === $value)
                                <td class="exam-result p-0"><button type="button"
                                    class="btn btn-sm btn-block rounded-0 font-weight-bold {{ $selected ? 'btn-'.$colors[$value] : '' }}"
                                    data-color="btn-{{ $colors[$value] }}" data-subject="{{ $key }}" data-value="{{ $value }}"
                                    aria-label="{{ $student['name'] }} · {{ $subject }} · {{ $label }}"
                                    aria-pressed="{{ $selected ? 'true' : 'false' }}">{{ $selected ? '1' : '' }}</button></td>
                            @endforeach
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            @endforeach
        </table>
    </div>
@elseif ($course !== '')
    <p>Khoá này chưa có học viên.</p>
@else
    @include('DaoTao.bao-cao.tong-hop-dat-truot', $annual)
@endif
@endsection
@push('scripts')
<script>
(() => {
    const course = document.getElementById('exam-course');
    const changes = new Map();
    const $course = $(course).select2({
        theme: 'bootstrap4',
        width: '100%',
        allowClear: true,
        placeholder: 'Chọn khoá học'
    });
    $course.on('change', () => {
        if (changes.size && !confirm('Đổi khoá sẽ bỏ các thay đổi chưa lưu. Tiếp tục?')) {
            $course.val(@json($course)).trigger('change.select2');
            return;
        }
        changes.clear();
        course.form.submit();
    });
    const grid = document.querySelector('.exam-grid');
    if (!grid) return;
    const save = document.getElementById('exam-save');
    const status = document.getElementById('exam-status');
    const total = grid.querySelectorAll('tbody tr').length;
    const counts = {};
    for (const subject of ['lt', 'sh']) {
        counts[subject] = {vang: 0, dat: 0, truot: 0};
    }
    for (const button of grid.querySelectorAll('button[aria-pressed="true"]')) {
        counts[button.dataset.subject][button.dataset.value]++;
    }
    const summary = document.getElementById('exam-summary');
    const theory = document.getElementById('theory-summary');
    function showExamStats(row, passed, failed) {
        const taken = passed + failed;
        row.querySelector('[data-taken]').textContent = taken;
        row.querySelector('[data-failed]').textContent = failed;
        const passedCell = row.querySelector('[data-passed]');
        if (passedCell) passedCell.textContent = passed;
        row.querySelector('[data-rate]').textContent = taken ? (100 * passed / taken).toFixed(2) + '%' : '—';
    }
    function summarize() {
        Array.from(grid.tBodies).forEach((group, index) => {
            const count = value => group.querySelectorAll(`[data-subject="sh"][data-value="${value}"][aria-pressed="true"]`).length;
            showExamStats(summary.tBodies[0].rows[index], count('dat'), count('truot'));
        });
        showExamStats(summary.tFoot, counts.sh.dat, counts.sh.truot);
        showExamStats(theory, counts.lt.dat, counts.lt.truot);
        theory.querySelector('[data-absent]').textContent = counts.lt.vang;
        for (const [key, {dat, truot, vang}] of Object.entries(counts)) {
            const taken = dat + truot;
            const rate = n => taken ? (100 * n / taken).toLocaleString('vi-VN', {maximumFractionDigits: 1}) + '%' : '—';
            document.getElementById('summary-' + key).textContent =
                `Đạt ${dat} (${rate(dat)}) · Trượt ${truot} (${rate(truot)}) · Vắng ${vang} · Chưa nhập ${total - taken - vang}`;
        }
    }
    summarize();
    window.addEventListener('beforeunload', event => {
        if (changes.size) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    grid.onclick = event => {
        const button = event.target.closest('button');
        if (!button || course.disabled) return;
        const row = button.closest('tr');
        const {subject, value} = button.dataset;
        const previous = row.querySelector(`[data-subject="${subject}"][aria-pressed="true"]`);
        if (previous) {
            counts[subject][previous.dataset.value]--;
            previous.classList.remove(previous.dataset.color);
            previous.setAttribute('aria-pressed', 'false');
            previous.textContent = '';
        }
        const result = previous === button ? null : value;
        if (result) {
            counts[subject][result]++;
            button.classList.add(button.dataset.color);
            button.setAttribute('aria-pressed', 'true');
            button.textContent = '1';
        }
        const id = row.dataset.id;
        changes.set(id + ':' + subject, {id, subject, result});
        summarize();
        save.disabled = false;
        status.textContent = 'Chưa lưu';
    };
    save.onclick = async () => {
        save.disabled = course.disabled = true;
        status.textContent = 'Đang lưu…';
        try {
            const response = await fetch(@json(route('daotao.pdt.bc.ti-le-dat-truot.store')), {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({ma_khoa_hoc: course.value, changes: [...changes.values()]})
            });
            if (!response.ok || (await response.json()).saved !== changes.size) throw new Error();
            changes.clear();
            status.textContent = 'Đã lưu';
        } catch {
            status.textContent = 'Chưa lưu được. Vui lòng thử lại.';
        } finally {
            course.disabled = false;
            save.disabled = !changes.size;
        }
    };
})();
</script>
@endpush
