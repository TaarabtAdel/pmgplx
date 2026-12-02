@extends('PMGPLX.layouts.quan-ly')

@section('title', 'Tiến độ chăm sóc học viên')

@push('styles')
<style>
    #cshv-tien-do-bang tbody tr { cursor: pointer; }
    #cshv-tien-do-bang tbody tr.cshv-row-chon > td { background-color: #dbeafe !important; }
</style>
@endpush

@section('content')
    <div class="card card-panel">
        <div class="card-header">Chăm sóc học viên — tiến độ theo khóa</div>
        <div class="card-body">

            <div class="table-responsive">
                <table id="cshv-tien-do-bang" class="table table-sm table-bordered mb-0" style="font-size: 0.82rem;">
                    <thead class="thead-light">
                        <tr>
                            <th rowspan="2" class="align-middle">Khóa</th>
                            <th rowspan="2" class="text-center align-middle">Tổng</th>
                            <th colspan="{{ count($ttMoiOptions) + 1 }}" class="text-center">TT mời HV</th>
                            <th colspan="{{ count($ttHoSoOptions) + 1 }}" class="text-center">TT hồ sơ</th>
                        </tr>
                        <tr>
                            <th class="text-center" style="min-width:5.5rem;">Chưa xử lý</th>
                            @foreach ($ttMoiOptions as $opt)
                                <th class="text-center" style="min-width:5.5rem;">{{ $opt }}</th>
                            @endforeach
                            <th class="text-center" style="min-width:5.5rem;">Chưa xử lý</th>
                            @foreach ($ttHoSoOptions as $opt)
                                <th class="text-center" style="min-width:5.5rem;">{{ $opt }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>
                                    <strong>{{ $row['khoa'] }}</strong>
                                    @if (($row['nhan_vien'] ?? []) !== [])
                                        <span class="text-muted font-weight-normal">({{ implode(', ', $row['nhan_vien']) }})</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $row['tong'] }}</td>
                                <td class="text-center">{{ $row['tt_moi']['__empty__'] ?? 0 }}</td>
                                @foreach ($ttMoiOptions as $opt)
                                    <td class="text-center">{{ $row['tt_moi'][$opt] ?? 0 }}</td>
                                @endforeach
                                <td class="text-center">{{ $row['tt_hs']['__empty__'] ?? 0 }}</td>
                                @foreach ($ttHoSoOptions as $opt)
                                    <td class="text-center">{{ $row['tt_hs'][$opt] ?? 0 }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="100" class="text-muted text-center py-4">Chưa có dữ liệu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rows !== [])
                        <tfoot class="font-weight-bold bg-light">
                            <tr>
                                <td>Tổng</td>
                                <td class="text-center">{{ $tongAll }}</td>
                                <td class="text-center">{{ $tongMoi['__empty__'] ?? 0 }}</td>
                                @foreach ($ttMoiOptions as $opt)
                                    <td class="text-center">{{ $tongMoi[$opt] ?? 0 }}</td>
                                @endforeach
                                <td class="text-center">{{ $tongHs['__empty__'] ?? 0 }}</td>
                                @foreach ($ttHoSoOptions as $opt)
                                    <td class="text-center">{{ $tongHs[$opt] ?? 0 }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var bang = document.getElementById('cshv-tien-do-bang');
    if (!bang) return;
    bang.querySelector('tbody').addEventListener('click', function (e) {
        var tr = e.target.closest('tr');
        if (!tr || !tr.parentElement || tr.parentElement.tagName !== 'TBODY') return;
        bang.querySelectorAll('tbody tr.cshv-row-chon').forEach(function (r) {
            r.classList.remove('cshv-row-chon');
        });
        tr.classList.add('cshv-row-chon');
    });
})();
</script>
@endpush