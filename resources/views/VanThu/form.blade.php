@extends('PMGPLX.layouts.quan-ly')
@section('title', $title)
@section('content')
@if ($loai === 'di')
    <aside class="rounded px-3 py-2 mb-3" style="background:#eef7ff;border:1px solid #c8e3fa;color:#184973" aria-labelledby="vt-guide">
        <h2 id="vt-guide" class="h6 font-weight-bold mb-1">Hướng dẫn chọn trạng thái công văn</h2>
        <p class="mb-1"><strong>Người lập</strong> chọn <strong>Chờ chuyển</strong> khi chưa gửi công văn cho người lưu sổ. Sau khi gửi, chọn <strong>Đã chuyển</strong>.</p>
        <p class="mb-0"><strong>Người lưu sổ</strong> chọn <strong>Đã ký nhận</strong> sau khi nhận và ký công văn.</p>
    </aside>
@endif
<div class="card card-panel w-100">
    <div class="card-header">{{ $item ? 'Cập nhật' : 'Thêm' }} {{ $loai === 'luu' ? 'văn bản · Sổ lập lưu' : mb_strtolower($title) }}</div>
    <form class="card-body" method="post" enctype="multipart/form-data"
          action="{{ $item ? route($prefix.'update', $item->Id) : route($prefix.'store') }}">
        @csrf
        @if ($item)
            @method('PUT')
        @endif
        <div class="row">
            @foreach ($fields as $key => [$label, $type, $rule])
                @php
                    $value = old($key, $item->$key ?? $defaults[$key] ?? '');
                    $halfWidthNote = $loai === 'di' && $key === 'GhiChu';
                    $width = $type === 'textarea' && !$halfWidthNote ? 'col-12' : 'col-md-6';
                    if (in_array($key, ['So', 'KyHieu', 'SoBan'], true)) {
                        $width = 'col-md-4';
                    }
                    $required = str_starts_with($rule, 'required');
                @endphp
                <div class="form-group {{ $width }}">
                    <label for="{{ $key }}">{{ $label }} @if ($required)<span class="text-danger">*</span>@endif</label>
                    @if ($type === 'textarea')
                        <textarea class="form-control" name="{{ $key }}" id="{{ $key }}" rows="3" @required($required)>{{ $value }}</textarea>
                    @elseif ($type === 'select')
                        <select class="form-control" name="{{ $key }}" id="{{ $key }}" required>
                            @foreach ($statuses as $status)
                                <option @selected($value === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    @elseif ($key === 'NguoiKy')
                        <div class="input-group">
                            <input class="form-control" name="NguoiKy" id="NguoiKy" value="{{ $value }}" maxlength="255">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                        data-toggle="dropdown" aria-expanded="false">Chọn người ký</button>
                                <div class="dropdown-menu dropdown-menu-right">
                                    @foreach (['Giám đốc', 'Phó giám đốc'] as $role)
                                        <button type="button" class="dropdown-item"
                                                onclick="this.form.elements.NguoiKy.value = this.textContent.trim()">{{ $role }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <input class="form-control" name="{{ $key }}" id="{{ $key }}" type="{{ $type }}"
                            value="{{ $type === 'date' ? substr($value, 0, 10) : $value }}" @required($required)
                            @if ($key === 'So') placeholder="Ví dụ 001" @endif
                            @if ($key === 'So' && (!$item || $loai === 'luu' || ctype_digit($item->So)))
                                inputmode="numeric" pattern="[0-9]+" maxlength="100"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                            @endif
                            @if ($key === 'KyHieu') placeholder="Ví dụ CV-ML" @endif
                            @if ($type === 'number') min="1" max="999999" @endif>
                    @endif
                </div>
            @endforeach
        </div>
        <h5 class="border-top pt-3">Tệp đính kèm</h5>
        <p class="small text-muted">Mỗi lần lưu có thể thêm tối đa 10 tệp mỗi nhóm, 10 MB mỗi tệp. Các tệp cũ được giữ lại trừ khi bạn chọn gỡ.</p>
        <div class="row">
            @foreach ($groups as $group => [$label, $extensions])
                <div class="col-md-6 mb-3">
                    <div class="border rounded p-3 h-100">
                        <label class="font-weight-bold" for="{{ $group }}">{{ $label }}</label>
                        @foreach ($files->get($group, []) as $file)
                            <div class="d-flex justify-content-between border-bottom mb-2">
                                <a class="text-break" href="{{ route($prefix.'download', [$item->Id, $file->Id]) }}">{{ $file->TenTep }}</a>
                                <label class="text-danger text-nowrap ml-2">
                                    <input type="checkbox" name="remove[]" value="{{ $file->Id }}"> Gỡ khi lưu
                                </label>
                            </div>
                        @endforeach
                        <input class="form-control-file" type="file" multiple id="{{ $group }}" name="{{ $group }}[]"
                               accept=".{{ str_replace(',', ',.', $extensions) }}">
                        <small class="form-text text-muted">{{ strtoupper(str_replace(',', ', ', $extensions)) }}</small>
                    </div>
                </div>
            @endforeach
        </div>
        <button class="btn btn-primary">Lưu công văn</button>
        <a class="btn btn-light" href="{{ route($prefix.'index') }}">Quay lại sổ</a>
    </form>
</div>
@endsection
