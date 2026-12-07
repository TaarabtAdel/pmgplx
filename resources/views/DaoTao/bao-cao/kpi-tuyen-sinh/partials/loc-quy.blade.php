<form method="GET" action="{{ $action }}" class="form-inline flex-wrap kpi-ts-filters mb-3">
    <label class="mr-2 mb-1 font-weight-bold" for="kpi-nam">Năm</label>
    <select name="nam" id="kpi-nam" class="form-control form-control-sm mr-3 mb-1" onchange="this.form.submit()">
        @foreach ($namOptions as $y)
            <option value="{{ $y }}" @selected((int) $nam === (int) $y)>{{ $y }}</option>
        @endforeach
    </select>
    <label class="mr-2 mb-1 font-weight-bold" for="kpi-quy">Quý</label>
    <select name="quy" id="kpi-quy" class="form-control form-control-sm mr-3 mb-1" onchange="this.form.submit()">
        @foreach ([1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'] as $q => $label)
            <option value="{{ $q }}" @selected((int) $quy === (int) $q)>Quý {{ $label }}</option>
        @endforeach
    </select>
    @foreach (($hidden ?? []) as $k => $v)
        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    <button type="submit" class="btn btn-sm btn-primary mb-1">Xem</button>
</form>
