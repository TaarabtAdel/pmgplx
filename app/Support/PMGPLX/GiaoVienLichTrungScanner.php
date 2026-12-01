<?php

namespace App\Support\PMGPLX;

use App\Models\PMGPLX\KhoaHocGiaoVien;
use App\Models\PMGPLX\KhoaHocXeTap;
use App\Support\DaoTao\DatPhanCongHocVienSaver;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Dò trùng lịch PMGPLX theo 2 quy tắc nghiệp vụ:
 * - by_gv: một GV không chồng giờ với khóa khác
 * - by_xe: hai GV khác nhau chung một xe không chồng giờ (sáng/chiều cùng xe)
 */
class GiaoVienLichTrungScanner
{
    public const MODE_PROBE = 'probe';

    /** Rà giáo viên — cùng GV chồng giờ giữa các khóa. */
    public const MODE_BY_GV = 'by_gv';

    /** Rà giáo viên chung xe — khác GV, cùng biển số, chồng khung giờ. */
    public const MODE_BY_XE = 'by_xe';

    /** @deprecated Dùng MODE_BY_GV + «Tất cả giáo viên» (AJAX). */
    public const MODE_BY_RANGE = 'by_range';

    /** AJAX quét từng GV nên cho phép khoảng dài hơn (≈ 1 năm). */
    public const MAX_RANGE_DAYS = 366;

    /** Giới hạn buổi nạp trong 1 request. */
    public const MAX_SLOTS = 20_000;

    public const MAX_PAIRS = 1_000;

    /**
     * @param  array{
     *     mode: string,
     *     ma_gv?: string,
     *     ma_kh?: string,
     *     tu_ngay?: string,
     *     den_ngay?: string,
     *     probe_ngay_bd?: string,
     *     probe_ngay_kt?: string,
     *     include_xe?: bool,
     *     loai_gv?: string,
     *     only_cross_khoa?: bool,
     *     trang_thai?: string|int|null,
     *     bien_so_xe?: string,
     * }  $input
     * @return array{
     *     ok: bool,
     *     errors: list<string>,
     *     mode: string,
     *     filters: array<string, mixed>,
     *     pairs: list<array<string, mixed>>,
     *     probe_hits: list<array<string, mixed>>,
     *     stats: array<string, int|bool>
     * }
     */
    public static function scan(array $input): array
    {
        $mode = (string) ($input['mode'] ?? self::MODE_BY_GV);
        if ($mode === self::MODE_BY_RANGE) {
            // Link cũ: quy về rà GV (client nên chọn «Tất cả» + AJAX).
            $mode = self::MODE_BY_GV;
            $input['mode'] = self::MODE_BY_GV;
        }

        $includeXe = ! empty($input['include_xe']);
        $onlyCrossKhoa = ! isset($input['only_cross_khoa']) || (bool) $input['only_cross_khoa'];
        $loaiGv = trim((string) ($input['loai_gv'] ?? 'TH'));
        $trangThai = $input['trang_thai'] ?? '1';
        $maKh = trim((string) ($input['ma_kh'] ?? ''));
        $maGv = trim((string) ($input['ma_gv'] ?? ''));

        $errors = [];
        if (! in_array($mode, [self::MODE_PROBE, self::MODE_BY_GV, self::MODE_BY_XE], true)) {
            $errors[] = 'Chế độ kiểm tra không hợp lệ.';
        }

        if ($mode === self::MODE_PROBE) {
            if ($maGv === '') {
                $errors[] = 'Chọn giáo viên cần thử.';
            }
            if ($maKh === '') {
                $errors[] = 'Chọn khóa học của buổi cần thử.';
            }
            $probeBd = trim((string) ($input['probe_ngay_bd'] ?? ''));
            $probeKt = trim((string) ($input['probe_ngay_kt'] ?? ''));
            if ($probeBd === '' || $probeKt === '') {
                $errors[] = 'Nhập đầy đủ thời gian bắt đầu và kết thúc buổi thử.';
            } else {
                try {
                    $bd = Carbon::parse($probeBd);
                    $kt = Carbon::parse($probeKt);
                    if ($kt->lte($bd)) {
                        $errors[] = 'Thời gian kết thúc phải sau thời gian bắt đầu.';
                    }
                } catch (\Throwable) {
                    $errors[] = 'Thời gian buổi thử không hợp lệ.';
                }
            }

            if ($errors !== []) {
                return self::emptyResult($mode, $input, $errors);
            }

            $hits = GiaoVienLichCrossKhoaChecker::findAllConflicts(
                $maGv,
                $probeBd,
                $probeKt,
                $maKh,
                null,
                null,
                $includeXe
            );

            return [
                'ok' => true,
                'errors' => [],
                'mode' => $mode,
                'filters' => self::filtersSnapshot($input),
                'pairs' => [],
                'probe_hits' => $hits,
                'stats' => [
                    'probe_hit_count' => count($hits),
                    'slots_loaded' => 0,
                    'slots_truncated' => false,
                    'pairs_total' => 0,
                    'pairs_shown' => 0,
                ],
            ];
        }

        $tuNgay = trim((string) ($input['tu_ngay'] ?? ''));
        $denNgay = trim((string) ($input['den_ngay'] ?? ''));
        if ($tuNgay === '' || $denNgay === '') {
            $errors[] = 'Chọn khoảng ngày (từ ngày – đến ngày).';
        } else {
            try {
                $from = Carbon::parse($tuNgay)->startOfDay();
                $to = Carbon::parse($denNgay)->endOfDay();
                if ($to->lt($from)) {
                    $errors[] = 'Đến ngày phải sau hoặc bằng từ ngày.';
                } elseif ($from->diffInDays($to) > self::MAX_RANGE_DAYS) {
                    $errors[] = 'Khoảng ngày tối đa '.self::MAX_RANGE_DAYS.' ngày (thu hẹp bộ lọc nếu cần).';
                }
            } catch (\Throwable) {
                $errors[] = 'Khoảng ngày không hợp lệ.';
            }
        }

        if ($mode === self::MODE_BY_GV && $maGv === '') {
            $errors[] = 'Chọn giáo viên cần quét (hoặc «Tất cả giáo viên»).';
        }

        if ($errors !== []) {
            return self::emptyResult($mode, $input, $errors);
        }

        $from = Carbon::parse($tuNgay)->startOfDay();
        $to = Carbon::parse($denNgay)->endOfDay();

        $maGvNorm = $maGv !== '' ? DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGv) : '';

        if ($mode === self::MODE_BY_XE) {
            $bienSo = LichExcelBienSo::normalize((string) ($input['bien_so_xe'] ?? ''));

            return self::scanSharedXe(
                $input,
                $from,
                $to,
                $maGvNorm !== '' ? $maGvNorm : null,
                $maKh !== '' ? $maKh : null,
                $trangThai,
                $bienSo !== '' ? $bienSo : null
            );
        }

        // MODE_BY_GV: 1 GV không chồng giờ với khóa khác (mặc định only_cross_khoa).
        $loaded = self::loadSlotsForScan(
            $from,
            $to,
            $maGvNorm !== '' ? $maGvNorm : null,
            $maKh !== '' ? $maKh : null,
            $includeXe,
            $loaiGv,
            $trangThai
        );

        $slots = $loaded['slots'];
        $pairs = self::findConflictPairs($slots, $onlyCrossKhoa, $maKh !== '' ? $maKh : null);
        $pairsTotal = count($pairs);
        if ($pairsTotal > self::MAX_PAIRS) {
            $pairs = array_slice($pairs, 0, self::MAX_PAIRS);
        }

        return [
            'ok' => true,
            'errors' => [],
            'mode' => $mode,
            'filters' => self::filtersSnapshot($input),
            'pairs' => $pairs,
            'probe_hits' => [],
            'stats' => [
                'probe_hit_count' => 0,
                'slots_loaded' => $slots->count(),
                'slots_truncated' => $loaded['truncated'],
                'pairs_total' => $pairsTotal,
                'pairs_shown' => count($pairs),
                'pair_kind' => 'gv_cross_khoa',
            ],
        ];
    }

    /**
     * Rà GV chung xe: khác GV, cùng biển số, chồng khung giờ (lịch xe tập).
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     ok: bool,
     *     errors: list<string>,
     *     mode: string,
     *     filters: array<string, mixed>,
     *     pairs: list<array<string, mixed>>,
     *     probe_hits: list<array<string, mixed>>,
     *     stats: array<string, int|bool|string>
     * }
     */
    /**
     * Danh sách biển số có lịch xe trong khoảng ngày (để AJAX quét từng xe).
     *
     * @return array{ok: bool, errors: list<string>, plates: list<string>, count: int}
     */
    public static function listPlatesInRange(array $input): array
    {
        $tuNgay = trim((string) ($input['tu_ngay'] ?? ''));
        $denNgay = trim((string) ($input['den_ngay'] ?? ''));
        $maKh = trim((string) ($input['ma_kh'] ?? ''));
        $trangThai = $input['trang_thai'] ?? '1';
        $errors = [];

        if ($tuNgay === '' || $denNgay === '') {
            $errors[] = 'Chọn khoảng ngày (từ ngày – đến ngày).';
        } else {
            try {
                $from = Carbon::parse($tuNgay)->startOfDay();
                $to = Carbon::parse($denNgay)->endOfDay();
                if ($to->lt($from)) {
                    $errors[] = 'Đến ngày phải sau hoặc bằng từ ngày.';
                } elseif ($from->diffInDays($to) > self::MAX_RANGE_DAYS) {
                    $errors[] = 'Khoảng ngày tối đa '.self::MAX_RANGE_DAYS.' ngày.';
                }
            } catch (\Throwable) {
                $errors[] = 'Khoảng ngày không hợp lệ.';
            }
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'plates' => [], 'count' => 0];
        }

        $from = Carbon::parse($tuNgay)->startOfDay();
        $to = Carbon::parse($denNgay)->endOfDay();

        $query = KhoaHocXeTap::query()
            ->where('IsKhoaHocXeTap', 0)
            ->whereNotNull('NgayBD')
            ->whereNotNull('BienSoXe')
            ->where('BienSoXe', '!=', '')
            ->where('NgayBD', '<=', $to->format('Y-m-d H:i:s'))
            ->where('NgayKT', '>=', $from->format('Y-m-d H:i:s'));

        if ($maKh !== '') {
            $query->where('MaKH', $maKh);
        }
        if ($trangThai !== '' && $trangThai !== null) {
            $query->where('TrangThai', (int) $trangThai);
        }

        $raw = $query->distinct()->orderBy('BienSoXe')->pluck('BienSoXe');
        $plates = [];
        $seen = [];
        foreach ($raw as $plate) {
            $norm = LichExcelBienSo::normalize((string) $plate);
            if ($norm === '' || isset($seen[$norm])) {
                continue;
            }
            $seen[$norm] = true;
            // Giữ biển gốc trong DB (truy vấn exact); ưu tiên bản đã chuẩn hóa nếu trùng.
            $plates[] = trim((string) $plate);
        }

        return [
            'ok' => true,
            'errors' => [],
            'plates' => $plates,
            'count' => count($plates),
        ];
    }

    private static function scanSharedXe(
        array $input,
        Carbon $from,
        Carbon $to,
        ?string $maGvNorm,
        ?string $maKh,
        mixed $trangThai,
        ?string $bienSoXe = null
    ): array {
        $rangeStart = $from->format('Y-m-d H:i:s');
        $rangeEnd = $to->format('Y-m-d H:i:s');

        $slots = self::fetchXeSlots(
            $rangeStart,
            $rangeEnd,
            null,
            $maKh,
            $trangThai,
            self::MAX_SLOTS + 1,
            $bienSoXe
        );

        $truncated = $slots->count() > self::MAX_SLOTS;
        if ($truncated) {
            $slots = $slots->take(self::MAX_SLOTS);
        }

        $pairs = self::findSharedXePairs($slots, $maGvNorm, $maKh);
        $pairsTotal = count($pairs);
        if ($pairsTotal > self::MAX_PAIRS) {
            $pairs = array_slice($pairs, 0, self::MAX_PAIRS);
        }

        return [
            'ok' => true,
            'errors' => [],
            'mode' => self::MODE_BY_XE,
            'filters' => self::filtersSnapshot($input),
            'pairs' => $pairs,
            'probe_hits' => [],
            'stats' => [
                'probe_hit_count' => 0,
                'slots_loaded' => $slots->count(),
                'slots_truncated' => $truncated,
                'pairs_total' => $pairsTotal,
                'pairs_shown' => count($pairs),
                'pair_kind' => 'shared_xe',
                'bien_so_xe' => $bienSoXe ?? '',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, errors: list<string>, mode: string, filters: array<string, mixed>, pairs: list<array<string, mixed>>, probe_hits: list<array<string, mixed>>, stats: array<string, int|bool>}
     */
    private static function emptyResult(string $mode, array $input, array $errors): array
    {
        return [
            'ok' => false,
            'errors' => $errors,
            'mode' => $mode,
            'filters' => self::filtersSnapshot($input),
            'pairs' => [],
            'probe_hits' => [],
            'stats' => [
                'probe_hit_count' => 0,
                'slots_loaded' => 0,
                'slots_truncated' => false,
                'pairs_total' => 0,
                'pairs_shown' => 0,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function filtersSnapshot(array $input): array
    {
        return [
            'mode' => (string) ($input['mode'] ?? ''),
            'ma_gv' => trim((string) ($input['ma_gv'] ?? '')),
            'ma_kh' => trim((string) ($input['ma_kh'] ?? '')),
            'tu_ngay' => trim((string) ($input['tu_ngay'] ?? '')),
            'den_ngay' => trim((string) ($input['den_ngay'] ?? '')),
            'probe_ngay_bd' => trim((string) ($input['probe_ngay_bd'] ?? '')),
            'probe_ngay_kt' => trim((string) ($input['probe_ngay_kt'] ?? '')),
            'include_xe' => ! empty($input['include_xe']),
            'loai_gv' => trim((string) ($input['loai_gv'] ?? 'TH')),
            'only_cross_khoa' => ! isset($input['only_cross_khoa']) || (bool) $input['only_cross_khoa'],
            'trang_thai' => (string) ($input['trang_thai'] ?? '1'),
            'bien_so_xe' => trim((string) ($input['bien_so_xe'] ?? '')),
        ];
    }

    /**
     * @return array{slots: Collection<int, array<string, mixed>>, truncated: bool}
     */
    private static function loadSlotsForScan(
        Carbon $from,
        Carbon $to,
        ?string $maGvNorm,
        ?string $scopeMaKh,
        bool $includeXe,
        string $loaiGv,
        mixed $trangThai
    ): array {
        $rangeStart = $from->format('Y-m-d H:i:s');
        $rangeEnd = $to->format('Y-m-d H:i:s');

        if ($scopeMaKh !== null && $scopeMaKh !== '') {
            $seed = self::fetchGvSlots($rangeStart, $rangeEnd, null, $scopeMaKh, $loaiGv, $trangThai, self::MAX_SLOTS + 1);
            if ($includeXe) {
                $seed = $seed->merge(self::fetchXeSlots($rangeStart, $rangeEnd, null, $scopeMaKh, $trangThai, self::MAX_SLOTS + 1));
            }

            $gvCodes = $seed->pluck('ma_gv_norm')->unique()->filter()->values();
            if ($maGvNorm !== null && $maGvNorm !== '') {
                $gvCodes = collect([$maGvNorm]);
            }

            if ($gvCodes->isEmpty()) {
                return ['slots' => collect(), 'truncated' => false];
            }

            $slots = collect();
            foreach ($gvCodes as $code) {
                $remaining = self::MAX_SLOTS + 1 - $slots->count();
                if ($remaining <= 0) {
                    break;
                }
                $slots = $slots->merge(self::fetchGvSlots($rangeStart, $rangeEnd, $code, null, $loaiGv, $trangThai, $remaining));
                if ($includeXe) {
                    $remaining = self::MAX_SLOTS + 1 - $slots->count();
                    if ($remaining > 0) {
                        $slots = $slots->merge(self::fetchXeSlots($rangeStart, $rangeEnd, $code, null, $trangThai, $remaining));
                    }
                }
            }
        } else {
            $slots = self::fetchGvSlots($rangeStart, $rangeEnd, $maGvNorm, null, $loaiGv, $trangThai, self::MAX_SLOTS + 1);
            if ($includeXe) {
                $remaining = self::MAX_SLOTS + 1 - $slots->count();
                if ($remaining > 0) {
                    $slots = $slots->merge(self::fetchXeSlots($rangeStart, $rangeEnd, $maGvNorm, null, $trangThai, $remaining));
                }
            }
        }

        $truncated = $slots->count() > self::MAX_SLOTS;
        if ($truncated) {
            $slots = $slots->take(self::MAX_SLOTS);
        }

        return [
            'slots' => $slots->sortBy('ngay_bd')->values(),
            'truncated' => $truncated,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function fetchGvSlots(
        string $rangeStart,
        string $rangeEnd,
        ?string $maGvNorm,
        ?string $maKh,
        string $loaiGv,
        mixed $trangThai,
        int $limit
    ): Collection {
        $query = KhoaHocGiaoVien::query()
            ->where('IsKhoaHocGiaoVien', 0)
            ->whereNotNull('NgayBD')
            ->where('NgayBD', '<=', $rangeEnd)
            ->where('NgayKT', '>=', $rangeStart);

        if ($maKh !== null && $maKh !== '') {
            $query->where('MaKH', $maKh);
        }

        if ($loaiGv !== '' && $loaiGv !== 'all') {
            $query->where('LoaiGV', $loaiGv);
        }

        if ($trangThai !== '' && $trangThai !== null) {
            $query->where('TrangThai', (int) $trangThai);
        }

        if ($maGvNorm !== null && $maGvNorm !== '') {
            self::applyMaGvFilter($query, 'MaGV', $maGvNorm);
        }

        $rows = $query
            ->orderBy('NgayBD')
            ->limit($limit)
            ->get(['MaLichLV', 'MaKH', 'MaGV', 'TenGV', 'LoaiGV', 'NgayBD', 'NgayKT']);

        // Support\Collection (không dùng Eloquent\Collection::merge — getKey() trên array).
        return collect($rows->all())->map(function (KhoaHocGiaoVien $row): array {
            $norm = DatPhanCongHocVienSaver::normalizeMaGiaoVien((string) $row->MaGV);

            return self::slotFromGvRow($row, $norm);
        })->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function fetchXeSlots(
        string $rangeStart,
        string $rangeEnd,
        ?string $maGvNorm,
        ?string $maKh,
        mixed $trangThai,
        int $limit,
        ?string $bienSoXe = null
    ): Collection {
        $query = KhoaHocXeTap::query()
            ->where('IsKhoaHocXeTap', 0)
            ->whereNotNull('NgayBD')
            ->where('NgayBD', '<=', $rangeEnd)
            ->where('NgayKT', '>=', $rangeStart);

        if ($maKh !== null && $maKh !== '') {
            $query->where('MaKH', $maKh);
        }

        if ($trangThai !== '' && $trangThai !== null) {
            $query->where('TrangThai', (int) $trangThai);
        }

        if ($maGvNorm !== null && $maGvNorm !== '') {
            self::applyMaGvFilter($query, 'MaGV', $maGvNorm);
        }

        if ($bienSoXe !== null && $bienSoXe !== '') {
            $plate = LichExcelBienSo::normalize($bienSoXe);
            // Khớp biển đã chuẩn hóa hoặc đúng chuỗi DB (AJAX từng xe).
            $query->where(function ($q) use ($bienSoXe, $plate): void {
                $q->where('BienSoXe', $bienSoXe);
                if ($plate !== '' && $plate !== $bienSoXe) {
                    $q->orWhere('BienSoXe', $plate);
                }
            });
        }

        $rows = $query
            ->orderBy('NgayBD')
            ->limit($limit)
            ->get(['MaLichSD', 'MaKH', 'MaGV', 'TenGV', 'BienSoXe', 'NgayBD', 'NgayKT']);

        return collect($rows->all())->map(function (KhoaHocXeTap $row): ?array {
            $norm = DatPhanCongHocVienSaver::normalizeMaGiaoVien((string) $row->MaGV);
            if ($norm === '') {
                return null;
            }

            return self::slotFromXeRow($row, $norm);
        })->filter()->values();
    }

    /**
     * @return array<string, mixed>
     */
    private static function slotFromGvRow(KhoaHocGiaoVien $row, string $maGvNorm): array
    {
        return [
            'key' => 'gv:'.(int) $row->MaLichLV,
            'nguon' => 'gv',
            'ma_lich' => (int) $row->MaLichLV,
            'ma_kh' => trim((string) $row->MaKH),
            'ma_gv' => trim((string) $row->MaGV),
            'ma_gv_norm' => $maGvNorm,
            'ten_gv' => trim((string) ($row->TenGV ?? '')),
            'loai_gv' => trim((string) ($row->LoaiGV ?? '')),
            'bien_so_xe' => '',
            'ngay_bd' => Carbon::parse($row->NgayBD)->format('Y-m-d H:i:s'),
            'ngay_kt' => Carbon::parse($row->NgayKT ?? $row->NgayBD)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function slotFromXeRow(KhoaHocXeTap $row, string $maGvNorm): array
    {
        return [
            'key' => 'xe:'.(int) $row->MaLichSD,
            'nguon' => 'xe',
            'ma_lich' => (int) $row->MaLichSD,
            'ma_kh' => trim((string) $row->MaKH),
            'ma_gv' => trim((string) $row->MaGV),
            'ma_gv_norm' => $maGvNorm,
            'ten_gv' => trim((string) ($row->TenGV ?? '')),
            'loai_gv' => 'TH',
            'bien_so_xe' => trim((string) ($row->BienSoXe ?? '')),
            'ngay_bd' => Carbon::parse($row->NgayBD)->format('Y-m-d H:i:s'),
            'ngay_kt' => Carbon::parse($row->NgayKT ?? $row->NgayBD)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $slots
     * @return list<array<string, mixed>>
     */
    private static function findConflictPairs(Collection $slots, bool $onlyCrossKhoa, ?string $mustTouchMaKh): array
    {
        $pairs = [];
        $seen = [];

        foreach ($slots->groupBy('ma_gv_norm') as $maGvNorm => $group) {
            $maGvNorm = (string) $maGvNorm;
            if ($maGvNorm === '') {
                continue;
            }
            $list = $group->values()->all();
            $count = count($list);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = $list[$i];
                    $b = $list[$j];
                    if ($onlyCrossKhoa && $a['ma_kh'] === $b['ma_kh']) {
                        continue;
                    }
                    if (! self::timesOverlap($a['ngay_bd'], $a['ngay_kt'], $b['ngay_bd'], $b['ngay_kt'])) {
                        continue;
                    }
                    if ($mustTouchMaKh !== null && $mustTouchMaKh !== ''
                        && $a['ma_kh'] !== $mustTouchMaKh && $b['ma_kh'] !== $mustTouchMaKh) {
                        continue;
                    }

                    $pairKey = self::pairKey($a['key'], $b['key']);
                    if (isset($seen[$pairKey])) {
                        continue;
                    }
                    $seen[$pairKey] = true;

                    $pairs[] = [
                        'kind' => 'gv_cross_khoa',
                        'ma_gv_norm' => $maGvNorm,
                        'ten_gv' => $a['ten_gv'] !== '' ? $a['ten_gv'] : ($b['ten_gv'] ?? ''),
                        'bien_so_xe' => '',
                        'slot_a' => $a,
                        'slot_b' => $b,
                        'overlap_label' => self::overlapLabel($a, $b),
                    ];
                }
            }
        }

        usort($pairs, fn (array $x, array $y): int => strcmp($x['slot_a']['ngay_bd'], $y['slot_a']['ngay_bd']));

        return $pairs;
    }

    /**
     * Cùng xe (biển số), khác GV, chồng khung giờ — gồm sáng/chiều cùng khóa.
     *
     * @param  Collection<int, array<string, mixed>>  $slots
     * @return list<array<string, mixed>>
     */
    private static function findSharedXePairs(Collection $slots, ?string $filterMaGvNorm, ?string $mustTouchMaKh): array
    {
        $pairs = [];
        $seen = [];

        $byPlate = [];
        foreach ($slots as $slot) {
            $plate = LichExcelBienSo::normalize((string) ($slot['bien_so_xe'] ?? ''));
            if ($plate === '') {
                continue;
            }
            $slot['plate_norm'] = $plate;
            $byPlate[$plate][] = $slot;
        }

        foreach ($byPlate as $plate => $list) {
            $count = count($list);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = $list[$i];
                    $b = $list[$j];
                    if (($a['ma_gv_norm'] ?? '') === '' || ($b['ma_gv_norm'] ?? '') === '') {
                        continue;
                    }
                    if ($a['ma_gv_norm'] === $b['ma_gv_norm']) {
                        continue;
                    }
                    if (! self::timesOverlap($a['ngay_bd'], $a['ngay_kt'], $b['ngay_bd'], $b['ngay_kt'])) {
                        continue;
                    }
                    if ($filterMaGvNorm !== null && $filterMaGvNorm !== ''
                        && $a['ma_gv_norm'] !== $filterMaGvNorm && $b['ma_gv_norm'] !== $filterMaGvNorm) {
                        continue;
                    }
                    if ($mustTouchMaKh !== null && $mustTouchMaKh !== ''
                        && $a['ma_kh'] !== $mustTouchMaKh && $b['ma_kh'] !== $mustTouchMaKh) {
                        continue;
                    }

                    $pairKey = self::pairKey($a['key'], $b['key']);
                    if (isset($seen[$pairKey])) {
                        continue;
                    }
                    $seen[$pairKey] = true;

                    $tenA = $a['ten_gv'] !== '' ? $a['ten_gv'] : $a['ma_gv_norm'];
                    $tenB = $b['ten_gv'] !== '' ? $b['ten_gv'] : $b['ma_gv_norm'];

                    $pairs[] = [
                        'kind' => 'shared_xe',
                        'ma_gv_norm' => $a['ma_gv_norm'].'+'.$b['ma_gv_norm'],
                        'ten_gv' => $tenA.' ↔ '.$tenB,
                        'bien_so_xe' => (string) $plate,
                        'slot_a' => $a,
                        'slot_b' => $b,
                        'overlap_label' => self::overlapLabel($a, $b),
                    ];
                }
            }
        }

        usort($pairs, fn (array $x, array $y): int => strcmp($x['slot_a']['ngay_bd'], $y['slot_a']['ngay_bd']));

        return $pairs;
    }

    private static function pairKey(string $a, string $b): string
    {
        return $a < $b ? $a.'|'.$b : $b.'|'.$a;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     */
    private static function applyMaGvFilter($query, string $column, string $maGvNorm): void
    {
        $variants = array_values(array_unique(array_filter([
            $maGvNorm,
            ltrim($maGvNorm, '0'),
        ])));

        $query->whereIn($column, $variants);
    }

    private static function timesOverlap(string $bdA, string $ktA, string $bdB, string $ktB): bool
    {
        try {
            $a0 = Carbon::parse($bdA);
            $a1 = Carbon::parse($ktA);
            $b0 = Carbon::parse($bdB);
            $b1 = Carbon::parse($ktB);
        } catch (\Throwable) {
            return false;
        }

        return $a0->lt($b1) && $a1->gt($b0);
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private static function overlapLabel(array $a, array $b): string
    {
        try {
            $start = Carbon::parse(max($a['ngay_bd'], $b['ngay_bd']));
            $end = Carbon::parse(min($a['ngay_kt'], $b['ngay_kt']));

            return $start->format('d/m/Y H:i').' – '.$end->format('H:i');
        } catch (\Throwable) {
            return '';
        }
    }
}
