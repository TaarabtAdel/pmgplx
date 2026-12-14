@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Xem trước nhập học viên từ file')

@section('content')
    @php
        $columns = [
            'ma_dk' => 'Mã đăng ký',
            'so_ho_so' => 'Số hồ sơ',
            'ho_ten' => 'Họ và tên',
            'ngay_sinh' => 'Ngày sinh',
            'gioi_tinh' => 'Giới tính',
            'cccd' => 'Số CCCD',
            'noi_sinh' => 'Nơi đăng ký khai sinh',
            'noi_cu_tru' => 'Nơi cư trú',
            'so_gplx' => 'Số GPLX cũ',
            'hang_gplx' => 'Hạng GPLX cũ',
        ];
    @endphp

    <div class="card card-panel">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Xem trước — Nhập học viên từ file</span>
            <a href="{{ route('pmgplx.dm.hoc-vien.nhap-file.cancel') }}" class="btn btn-sm btn-outline-secondary">← Chọn file khác</a>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <div><strong>File:</strong> {{ $preview['file_name'] ?? '' }}</div>
                <div><strong>Khóa học:</strong> {{ $preview['khoa_hoc']['MaKH'] }} — {{ $preview['khoa_hoc']['TenKH'] }}</div>
                <div><strong>Số học viên:</strong> {{ number_format($totalRows) }} · <strong>Có lỗi:</strong> {{ number_format($errorCount) }}</div>
            </div>

            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if ($errorCount > 0)
                <div class="alert alert-warning mb-3">Có dòng chưa đủ điều kiện lưu. Hãy sửa dữ liệu nguồn và tải lại file.</div>
            @endif
            @if ($manualConflictCount > 0)
                <div class="alert alert-warning mb-3">Có {{ number_format($manualConflictCount) }} dòng có CCCD trùng nhiều mã đăng ký. Hãy chọn đúng mã đăng ký ở cột “Thao tác” trước khi lưu.</div>
            @endif

            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Dòng</th>
                            <th>Thao tác</th>
                            @foreach ($columns as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                            <th>Kiểm tra</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($displayRows as $row)
                            @php
                                $nguoi = $row['nguoi_lx'];
                                foreach ($row['dvhc_names'] ?? [] as $prefix => $name) {
                                    foreach (['_MaDVHC', '_MaDVQL'] as $suffix) {
                                        $field = $prefix.$suffix;
                                        if ($name !== '' && ($nguoi[$field] ?? '') !== '') {
                                            $nguoi[$field] .= ' ('.$name.')';
                                        }
                                    }
                                }
                                $hoSo = $row['ho_so'];
                                $values = [
                                    'ma_dk' => $row['ma_dk'],
                                    'so_ho_so' => $row['so_ho_so'],
                                    'ho_ten' => $nguoi['HoVaTen'],
                                    'ngay_sinh' => $nguoi['NgaySinh'],
                                    'gioi_tinh' => $nguoi['GioiTinh'],
                                    'cccd' => $nguoi['SoCMT'],
                                    'noi_sinh' => $nguoi['NoiTT_MaDVHC'],
                                    'noi_cu_tru' => $nguoi['NoiCT_MaDVHC'],
                                    'so_gplx' => $hoSo['SoGPLXDaCo'],
                                    'hang_gplx' => $hoSo['HangGPLXDaCo'],
                                ];
                            @endphp
                            <tr>
                                <td>{{ $row['row_number'] }}</td>
                                <td>
                                    @if (($row['manual_required'] ?? false) === true)
                                        <div class="mb-1 font-weight-bold text-danger">Chọn mã đăng ký thủ công</div>
                                        <select name="selected_ma_dk[{{ $row['preview_index'] }}]" class="form-control form-control-sm manual-ma-dk" form="{{ $row['preview_index'] === 0 ? 'confirm-preview-first' : 'confirm-preview-all' }}">
                                            <option value="">-- Chọn MaDK --</option>
                                            @foreach ($row['conflict_candidates'] as $candidate)
                                                @php
                                                    $dossierLabels = collect($candidate['dossiers'])->map(fn (array $dossier) => $dossier['MaKhoaHoc'].' / HS '.$dossier['SoHoSo'])->implode(', ');
                                                @endphp
                                                <option value="{{ $candidate['ma_dk'] }}">
                                                    {{ $candidate['ma_dk'] }}{{ $dossierLabels !== '' ? ' — '.$dossierLabels : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        {{ match ($row['operation']) {
                                            'update' => 'Cập nhật thông tin',
                                            'move' => 'Chuyển hồ sơ sang khóa',
                                            'enroll' => 'Ghi danh vào khóa',
                                            'insert' => 'Thêm học viên mới',
                                            default => 'Cần kiểm tra trùng CCCD',
                                        } }}
                                    @endif
                                </td>
                                @foreach ($columns as $key => $label)
                                    <td>{{ $values[$key] ?? '—' }}</td>
                                @endforeach
                                <td>
                                    @if (($row['manual_required'] ?? false) === true)
                                        <span class="text-danger">Chưa chọn mã đăng ký</span>
                                    @elseif ($row['errors'] === [])
                                        <span class="text-success">Hợp lệ</span>
                                    @else
                                        <ul class="text-danger mb-0 pl-3">
                                            @foreach ($row['errors'] as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td colspan="13" class="bg-light">
                                    <details>
                                        <summary>Chi tiết dữ liệu sẽ ghi vào 3 bảng</summary>
                                        <div class="row mt-2">
                                            @foreach (['NguoiLX' => $nguoi, 'NguoiLX_HoSo' => $hoSo] as $tableName => $payload)
                                                <div class="col-lg-6 mb-3">
                                                    <strong>{{ $tableName }}</strong>
                                                    <table class="table table-sm table-bordered bg-white mt-1 mb-0">
                                                        <tbody>
                                                            @foreach ($payload as $field => $value)
                                                                <tr>
                                                                    <th>{{ $field }}</th>
                                                                    <td>{{ $value === null || $value === '' ? '—' : $value }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endforeach
                                            <div class="col-lg-6 mb-3">
                                                <strong>NguoiLXHS_GiayTo</strong>
                                                <table class="table table-sm table-bordered bg-white mt-1 mb-0">
                                                    <thead><tr><th>MaGT</th><th>MaDK</th><th>SoHoSo</th><th>TenGT</th><th>TrangThai</th></tr></thead>
                                                    <tbody>
                                                        @foreach ($row['giay_to'] as $giayTo)
                                                            <tr>
                                                                <td>{{ $giayTo['MaGT'] }}</td>
                                                                <td>{{ $giayTo['MaDK'] }}</td>
                                                                <td>{{ $giayTo['SoHoSo'] }}</td>
                                                                <td>{{ $giayTo['TenGT'] }}</td>
                                                                <td>{{ $giayTo['TrangThai'] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($totalRows > $displayLimit)
                <p class="text-muted small mt-2 mb-0">
                    … và {{ number_format($totalRows - $displayLimit) }} dòng nữa (chưa hiển thị).
                </p>
            @endif

            <div class="mt-3">
                <a href="{{ route('pmgplx.dm.hoc-vien.nhap-file.cancel') }}" class="btn btn-outline-secondary">Chọn file khác</a>
                <form id="confirm-preview-first" method="POST" action="{{ route('pmgplx.dm.hoc-vien.nhap-file.confirm') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="limit" value="1">
                    <button type="submit" class="btn btn-warning ml-2" @disabled(empty($displayRows) || !empty($displayRows[0]['errors']) || ($displayRows[0]['manual_required'] ?? false) === true)>Lưu thử 1 học viên đầu tiên</button>
                </form>
                <form id="confirm-preview-all" method="POST" action="{{ route('pmgplx.dm.hoc-vien.nhap-file.confirm') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="limit" value="all">
                    <button type="submit" class="btn btn-success ml-2" @disabled($errorCount > 0 || $manualConflictCount > 0)>Lưu toàn bộ {{ number_format($totalRows) }} học viên</button>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('.manual-ma-dk').forEach(function (select) {
                select.addEventListener('change', function () {
                    const allSelects = Array.from(document.querySelectorAll('.manual-ma-dk'));
                    const allButton = document.querySelector('#confirm-preview-all button[type="submit"]');
                    if (allButton) {
                        allButton.disabled = allSelects.some(function (item) {
                            return item.value === '';
                        });
                    }

                    const firstSelect = document.querySelector('select[form="confirm-preview-first"]');
                    const firstButton = document.querySelector('#confirm-preview-first button[type="submit"]');
                    if (firstSelect && firstButton) {
                        firstButton.disabled = firstSelect.value === '';
                    }
                });
            });
        </script>
    @endpush
@endsection
