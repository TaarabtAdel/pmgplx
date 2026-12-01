{{-- $hang: list hàng đã flatten từ MenuQldt::hangBang --}}
@foreach ($hang as $row)
    @if ($row['loai'] === 'nhom')
        <tr class="{{ $row['cap'] === 0 ? 'table-primary' : ($row['cap'] === 1 ? 'table-light' : '') }}">
            <td class="text-muted text-center small">—</td>
            <td style="padding-left: {{ 0.75 + $row['cap'] * 1.25 }}rem;">
                <span class="{{ $row['cap'] === 0 ? 'font-weight-bold' : 'font-weight-bold small' }}">{{ $row['title'] }}</span>
            </td>
            <td class="small text-muted">{{ $row['mo_ta'] }}</td>
            <td></td>
        </tr>
    @else
        <tr>
            <td class="text-center text-muted small">{{ $row['stt'] }}</td>
            <td style="padding-left: {{ 0.75 + $row['cap'] * 1.25 }}rem;">
                @if ($row['url'] !== '#')
                    <a href="{{ $row['url'] }}">{{ $row['title'] }}</a>
                @else
                    {{ $row['title'] }}
                @endif
            </td>
            <td class="small text-muted">{{ $row['mo_ta'] }}</td>
            <td class="text-center">
                @if ($row['url'] !== '#')
                    <a href="{{ $row['url'] }}" class="btn btn-sm btn-outline-primary py-0 px-2">Mở</a>
                @endif
            </td>
        </tr>
    @endif
@endforeach
