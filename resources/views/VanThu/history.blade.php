@extends('PMGPLX.layouts.quan-ly')
@section('title', 'Lịch sử công văn')
@section('content')
<div class="card card-panel">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Lịch sử · {{ $title }} {{ $item->SoKyHieu }}</span>
        <a class="btn btn-light btn-sm" href="{{ route($prefix.($item->NgayXoa ? 'trash' : 'index')) }}">
            {{ $item->NgayXoa ? 'Quay lại thùng rác' : 'Quay lại sổ' }}
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive mb-3">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light text-nowrap">
                    <tr>
                        <th scope="col">Thời gian</th>
                        <th scope="col">Người thực hiện</th>
                        <th scope="col">Thao tác</th>
                        <th scope="col">Nội dung thay đổi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $changes = [];
                            foreach (json_decode($log->ChiTiet, true) as $key => $value) {
                                $label = $fields[$key][0] ?? ($key === 'SoKyHieu' ? 'Số, ký hiệu' : $key);
                                $changes[] = $label.' · '.$value;
                            }
                            $summary = implode('  |  ', $changes) ?: '—';
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($log->ThoiGian)->format('d/m/Y H:i:s') }}</td>
                            <td class="text-nowrap">{{ $log->Ten }} <small class="text-muted">#{{ $log->NguoiDungId }}</small></td>
                            <td class="text-nowrap font-weight-bold">{{ $log->HanhDong }}</td>
                            <td style="width:100%; min-width:18rem; max-width:0; overflow-wrap:anywhere">
                                @if (mb_strlen($summary) > 65 || str_contains($summary, "\n"))
                                    <details>
                                        <summary class="text-primary" style="cursor:pointer">
                                            <span class="float-right ml-2">Chi tiết</span>
                                            <span class="d-inline-block text-truncate align-top text-body" style="max-width:calc(100% - 6rem)">{{ \Illuminate\Support\Str::limit($summary, 60) }}</span>
                                        </summary>
                                        <div class="mt-2" style="white-space:pre-wrap">{{ implode("\n", $changes) }}</div>
                                    </details>
                                @else
                                    {{ $summary }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Chưa có thao tác nào được ghi nhật ký.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
