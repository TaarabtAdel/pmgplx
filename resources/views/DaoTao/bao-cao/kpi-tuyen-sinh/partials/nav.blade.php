@php
    $nam = $nam ?? ($baoCao['nam'] ?? now()->year);
    $quy = $quy ?? ($baoCao['quy'] ?? 1);
    $q = ['nam' => $nam, 'quy' => $quy];
@endphp
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ ($tab ?? '') === 'tong-quan' ? 'active font-weight-bold' : '' }}"
           href="{{ route('daotao.pdt.bc.kpi-tuyen-sinh', $q) }}">Tổng quan</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($tab ?? '') === 'phan-bo' ? 'active font-weight-bold' : '' }}"
           href="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.phan-bo', $q) }}">Phân bổ theo ban</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($tab ?? '') === 'cap-nhat' ? 'active font-weight-bold' : '' }}"
           href="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.cap-nhat', $q) }}">Cập nhật theo ngày</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($tab ?? '') === 'thong-ke' ? 'active font-weight-bold' : '' }}"
           href="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.thong-ke', $q) }}">Thống kê</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($tab ?? '') === 'xep-hang' ? 'active font-weight-bold' : '' }}"
           href="{{ route('daotao.pdt.bc.kpi-tuyen-sinh.xep-hang') }}">Xếp hạng</a>
    </li>
</ul>
