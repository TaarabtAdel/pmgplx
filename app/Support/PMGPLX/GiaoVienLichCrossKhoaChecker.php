<?php

namespace App\Support\PMGPLX;

use App\Models\PMGPLX\KhoaHocGiaoVien;
use App\Models\PMGPLX\KhoaHocXeTap;
use App\Support\DaoTao\DatPhanCongGiaoVienThayResolver;
use App\Support\DaoTao\DatPhanCongHocVienSaver;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Quy tắc trùng lịch nhập từ file / PMGPLX:
 * 1) Một GV không được chồng khung giờ với khóa khác (KhoaHocGiaoVien / KhoaHocXeTap).
 * 2) Hai GV khác nhau (vd. sáng / chiều) dùng chung một xe không được chồng khung giờ
 *    (cùng khóa hay khác khóa) — xe chỉ chạy một ca tại một thời điểm.
 */
class GiaoVienLichCrossKhoaChecker
{
    /**
     * @return array{
     *     ma_kh: string,
     *     ngay_bd: string,
     *     ngay_kt: string,
     *     nguon: 'gv'|'xe',
     *     ma_lich: int
     * }|null
     */
    public static function findConflict(
        string $maGv,
        string $ngayBD,
        string $ngayKT,
        string $forMaKh,
        ?int $ignoreMaLichLv = null,
        ?int $ignoreMaLichSd = null
    ): ?array {
        $maGvNorm = DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGv);
        if ($maGvNorm === '') {
            return null;
        }

        $forMaKh = trim($forMaKh);
        if ($forMaKh === '') {
            return null;
        }

        try {
            $bd = Carbon::parse($ngayBD);
            $kt = Carbon::parse($ngayKT);
        } catch (\Throwable) {
            return null;
        }

        $gvHit = KhoaHocGiaoVien::query()
            ->whereNotNull('NgayBD')
            ->where('MaKH', '!=', $forMaKh)
            ->where('NgayBD', '<', $kt)
            ->where('NgayKT', '>', $bd)
            ->when($ignoreMaLichLv !== null, fn ($q) => $q->where('MaLichLV', '!=', $ignoreMaLichLv))
            ->orderBy('MaLichLV')
            ->get(['MaLichLV', 'MaGV', 'MaKH', 'NgayBD', 'NgayKT']);

        foreach ($gvHit as $row) {
            if (self::maGvMatches((string) $row->MaGV, $maGvNorm)) {
                return self::conflictFromRow($row->MaKH, $row->NgayBD, $row->NgayKT, 'gv', (int) $row->MaLichLV);
            }
        }

        $xeHit = KhoaHocXeTap::query()
            ->whereNotNull('NgayBD')
            ->where('MaKH', '!=', $forMaKh)
            ->where('NgayBD', '<', $kt)
            ->where('NgayKT', '>', $bd)
            ->when($ignoreMaLichSd !== null, fn ($q) => $q->where('MaLichSD', '!=', $ignoreMaLichSd))
            ->orderBy('MaLichSD')
            ->get(['MaLichSD', 'MaGV', 'MaKH', 'NgayBD', 'NgayKT']);

        foreach ($xeHit as $row) {
            if (self::maGvMatches((string) $row->MaGV, $maGvNorm)) {
                return self::conflictFromRow($row->MaKH, $row->NgayBD, $row->NgayKT, 'xe', (int) $row->MaLichSD);
            }
        }

        return null;
    }

    /**
     * @return list<array{
     *     ma_kh: string,
     *     ngay_bd: string,
     *     ngay_kt: string,
     *     nguon: 'gv'|'xe',
     *     ma_lich: int,
     *     ma_gv: string,
     *     ten_gv: string,
     *     bien_so_xe?: string
     * }>
     */
    public static function findAllConflicts(
        string $maGv,
        string $ngayBD,
        string $ngayKT,
        string $forMaKh,
        ?int $ignoreMaLichLv = null,
        ?int $ignoreMaLichSd = null,
        bool $includeXe = true
    ): array {
        $maGvNorm = DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGv);
        if ($maGvNorm === '') {
            return [];
        }

        $forMaKh = trim($forMaKh);
        if ($forMaKh === '') {
            return [];
        }

        try {
            $bd = Carbon::parse($ngayBD);
            $kt = Carbon::parse($ngayKT);
        } catch (\Throwable) {
            return [];
        }

        $hits = [];

        $gvRows = KhoaHocGiaoVien::query()
            ->whereNotNull('NgayBD')
            ->where('MaKH', '!=', $forMaKh)
            ->where('NgayBD', '<', $kt)
            ->where('NgayKT', '>', $bd)
            ->when($ignoreMaLichLv !== null, fn ($q) => $q->where('MaLichLV', '!=', $ignoreMaLichLv))
            ->orderBy('MaLichLV')
            ->limit(50)
            ->get(['MaLichLV', 'MaGV', 'MaKH', 'TenGV', 'NgayBD', 'NgayKT']);

        foreach ($gvRows as $row) {
            if (! self::maGvMatches((string) $row->MaGV, $maGvNorm)) {
                continue;
            }
            $hits[] = array_merge(
                self::conflictFromRow($row->MaKH, $row->NgayBD, $row->NgayKT, 'gv', (int) $row->MaLichLV),
                [
                    'ma_gv' => trim((string) $row->MaGV),
                    'ten_gv' => trim((string) ($row->TenGV ?? '')),
                ]
            );
        }

        if ($includeXe) {
            $xeRows = KhoaHocXeTap::query()
                ->whereNotNull('NgayBD')
                ->where('MaKH', '!=', $forMaKh)
                ->where('NgayBD', '<', $kt)
                ->where('NgayKT', '>', $bd)
                ->when($ignoreMaLichSd !== null, fn ($q) => $q->where('MaLichSD', '!=', $ignoreMaLichSd))
                ->orderBy('MaLichSD')
                ->limit(50)
                ->get(['MaLichSD', 'MaGV', 'MaKH', 'TenGV', 'BienSoXe', 'NgayBD', 'NgayKT']);

            foreach ($xeRows as $row) {
                if (! self::maGvMatches((string) $row->MaGV, $maGvNorm)) {
                    continue;
                }
                $hits[] = array_merge(
                    self::conflictFromRow($row->MaKH, $row->NgayBD, $row->NgayKT, 'xe', (int) $row->MaLichSD),
                    [
                        'ma_gv' => trim((string) $row->MaGV),
                        'ten_gv' => trim((string) ($row->TenGV ?? '')),
                        'bien_so_xe' => trim((string) ($row->BienSoXe ?? '')),
                    ]
                );
            }
        }

        return $hits;
    }

    /**
     * Kiểm tra GV dạy thay: các buổi TH của GV gốc trên khóa hiện tại (trong khoảng ngày thay)
     * không được trùng giờ với lịch GV dạy thay trên khóa khác.
     *
     * @throws ValidationException
     */
    public static function assertSubstituteThayHasNoCrossKhoaConflict(
        string $maKhoaHoc,
        string $maGiaoVienGoc,
        string $maGiaoVienThay,
        Carbon $tuNgay,
        ?Carbon $denNgay,
        ?string $tuGio = null,
        ?string $denGio = null
    ): void {
        $maKh = trim($maKhoaHoc);
        $maGoc = DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGiaoVienGoc);
        $maThay = DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGiaoVienThay);

        if ($maKh === '' || $maGoc === '' || $maThay === '') {
            return;
        }

        $subEnd = ($denNgay ?? $tuNgay->copy())->toDateString();
        $subStart = $tuNgay->toDateString();

        $slots = self::courseMainGvThSlots($maKh, $maGoc, $subStart, $subEnd)
            ->filter(fn (array $slot): bool => DatPhanCongGiaoVienThayResolver::gioTrongKhung(
                DatPhanCongGiaoVienThayResolver::gioTuThoiDiem($slot['ngay_bd']),
                $tuGio,
                $denGio
            ))
            ->values();
        if ($slots->isEmpty()) {
            return;
        }

        foreach ($slots as $slot) {
            $hit = self::findConflict(
                $maThay,
                $slot['ngay_bd'],
                $slot['ngay_kt'],
                $maKh
            );
            if ($hit === null) {
                continue;
            }

            throw ValidationException::withMessages([
                'ma_giao_vien' => self::formatConflictMessage(
                    $maThay,
                    $maKh,
                    $slot['ngay_bd'],
                    $slot['ngay_kt'],
                    $hit
                ),
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $gvRows  Rows slated for insert/update (lich_giao_vien payload)
     * @return list<string>
     */
    public static function validateImportGvRowsForCrossKhoa(array $gvRows): array
    {
        $errors = [];
        $pending = [];

        foreach ($gvRows as $index => $row) {
            $maKh = trim((string) ($row['MaKH'] ?? ''));
            $maGv = trim((string) ($row['MaGV'] ?? ''));
            $ngayBD = (string) ($row['NgayBD'] ?? '');
            $ngayKT = (string) ($row['NgayKT'] ?? '');

            if ($maKh === '' || $maGv === '' || $ngayBD === '' || $ngayKT === '') {
                continue;
            }

            $ignoreLv = null;
            if (($row['_action'] ?? '') === 'update' && ! empty($row['MaLichLV'])) {
                $ignoreLv = (int) $row['MaLichLV'];
            }

            $hit = self::findConflict($maGv, $ngayBD, $ngayKT, $maKh, $ignoreLv);
            if ($hit !== null) {
                $errors[] = 'Dòng GV #'.($index + 1).': '.self::formatConflictMessage(
                    $maGv,
                    $maKh,
                    $ngayBD,
                    $ngayKT,
                    $hit
                );

                continue;
            }

            $pending[] = [
                'line' => $index + 1,
                'ma_gv' => DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGv),
                'ma_kh' => $maKh,
                'bd' => Carbon::parse($ngayBD),
                'kt' => Carbon::parse($ngayKT),
            ];
        }

        $count = count($pending);
        for ($a = 0; $a < $count; $a++) {
            for ($b = $a + 1; $b < $count; $b++) {
                $left = $pending[$a];
                $right = $pending[$b];
                if ($left['ma_gv'] !== $right['ma_gv']) {
                    continue;
                }
                if ($left['ma_kh'] === $right['ma_kh']) {
                    continue;
                }
                if ($left['bd']->lt($right['kt']) && $left['kt']->gt($right['bd'])) {
                    $errors[] = sprintf(
                        'Dòng GV #%d và #%d: giáo viên %s trùng khung giờ giữa khóa %s và %s.',
                        $left['line'],
                        $right['line'],
                        $left['ma_gv'],
                        $left['ma_kh'],
                        $right['ma_kh']
                    );
                }
            }
        }

        return $errors;
    }

    /**
     * Trùng lịch xe tập: cùng xe (biển số) và chồng khung giờ với bản ghi khác (GV khác hoặc cùng GV khóa khác).
     *
     * @param  list<string>  $excludeMaKh  Khóa sẽ bị xóa/ghi đè toàn bộ — bỏ qua lịch cũ của các khóa này.
     */
    public static function findOverlappingXeLich(
        string $maGv,
        string $bienSoXe,
        string $ngayBD,
        string $ngayKT,
        array $excludeMaKh = [],
        ?int $ignoreMaLichSd = null
    ): ?KhoaHocXeTap {
        $maGvNorm = DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGv);
        $plateNorm = LichExcelBienSo::normalize($bienSoXe);
        if ($plateNorm === '' && trim($maGv) !== '') {
            $plateNorm = LichExcelBienSo::normalize(GiaoVienXeGan::bienSoMacDinh($maGv));
        }

        try {
            $bd = Carbon::parse($ngayBD);
            $kt = Carbon::parse($ngayKT);
        } catch (\Throwable) {
            return null;
        }

        $query = KhoaHocXeTap::query()
            ->whereNotNull('NgayBD')
            ->where('NgayBD', '<', $kt)
            ->where('NgayKT', '>', $bd);

        if ($excludeMaKh !== []) {
            $query->whereNotIn('MaKH', $excludeMaKh);
        }
        if ($ignoreMaLichSd !== null) {
            $query->where('MaLichSD', '!=', $ignoreMaLichSd);
        }

        foreach ($query->orderBy('MaLichSD')->limit(200)->get() as $row) {
            $sameGv = $maGvNorm !== '' && self::maGvMatches((string) $row->MaGV, $maGvNorm);
            $samePlate = $plateNorm !== '' && LichExcelBienSo::normalize((string) $row->BienSoXe) === $plateNorm;

            // Cùng GV (mọi khóa còn lại) hoặc cùng xe với GV khác / khóa khác → xung đột.
            if ($sameGv || $samePlate) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Trong cùng file import: cùng một GV, khác khóa, chồng khung giờ.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return int số dòng được đánh conflict mới
     */
    public static function markCrossKhoaConflictsAmongImportRows(array &$rows): int
    {
        $pending = [];
        foreach ($rows as $index => $row) {
            if (! empty($row['skip_save']) || ! empty($row['conflict'])) {
                continue;
            }
            $maGv = DatPhanCongHocVienSaver::normalizeMaGiaoVien((string) ($row['MaGV'] ?? ''));
            $maKh = trim((string) ($row['MaKH'] ?? ''));
            if ($maGv === '' || $maKh === '') {
                continue;
            }
            try {
                $bd = Carbon::parse((string) ($row['NgayBD'] ?? ''));
                $kt = Carbon::parse((string) ($row['NgayKT'] ?? ''));
            } catch (\Throwable) {
                continue;
            }
            $pending[] = [
                'index' => $index,
                'ma_gv' => $maGv,
                'ma_kh' => $maKh,
                'bd' => $bd,
                'kt' => $kt,
            ];
        }

        $marked = 0;
        $count = count($pending);
        for ($a = 0; $a < $count; $a++) {
            for ($b = $a + 1; $b < $count; $b++) {
                $left = $pending[$a];
                $right = $pending[$b];
                if ($left['ma_gv'] !== $right['ma_gv'] || $left['ma_kh'] === $right['ma_kh']) {
                    continue;
                }
                if (! ($left['bd']->lt($right['kt']) && $left['kt']->gt($right['bd']))) {
                    continue;
                }
                foreach ([$left, $right] as $slot) {
                    $idx = $slot['index'];
                    if (! empty($rows[$idx]['conflict'])) {
                        continue;
                    }
                    $other = $slot === $left ? $right : $left;
                    $rows[$idx]['conflict'] = true;
                    $rows[$idx]['trung_chi_tiet'] = sprintf(
                        'cùng file: khóa %s, %s',
                        $other['ma_kh'],
                        self::formatRangeLabel(
                            $other['bd']->format('Y-m-d H:i:s'),
                            $other['kt']->format('Y-m-d H:i:s')
                        )
                    );
                    $rows[$idx]['ghi_chu'] = 'Trùng lịch GV khóa khác (trong file nhập)';
                    $marked++;
                }
            }
        }

        return $marked;
    }

    /**
     * Trong cùng file import: hai GV khác nhau, cùng xe, chồng khung giờ
     * (ca sáng / ca chiều chung xe không được trùng giờ).
     *
     * @param  list<array<string, mixed>>  $rows
     * @return int số dòng được đánh conflict mới
     */
    public static function markSharedXeConflictsAmongImportRows(array &$rows): int
    {
        $maGvs = [];
        foreach ($rows as $row) {
            if (! empty($row['skip_save'])) {
                continue;
            }
            $ma = trim((string) ($row['MaGV'] ?? ''));
            if ($ma !== '') {
                $maGvs[] = $ma;
            }
        }
        $xeMacDinh = GiaoVienXeGan::mapTheoMaGv(array_values(array_unique($maGvs)));

        $pending = [];
        foreach ($rows as $index => $row) {
            if (! empty($row['skip_save'])) {
                continue;
            }
            $maGvRaw = trim((string) ($row['MaGV'] ?? ''));
            $maGv = DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGvRaw);
            if ($maGv === '') {
                continue;
            }
            $plate = self::bienSoTuDongImport($row);
            if ($plate === '') {
                $plate = LichExcelBienSo::normalize((string) ($xeMacDinh[$maGvRaw] ?? ''));
            }
            if ($plate === '') {
                continue;
            }
            try {
                $bd = Carbon::parse((string) ($row['NgayBD'] ?? ''));
                $kt = Carbon::parse((string) ($row['NgayKT'] ?? ''));
            } catch (\Throwable) {
                continue;
            }
            $pending[] = [
                'index' => $index,
                'ma_gv' => $maGv,
                'ma_kh' => trim((string) ($row['MaKH'] ?? '')),
                'plate' => $plate,
                'bd' => $bd,
                'kt' => $kt,
            ];
        }

        $marked = 0;
        $count = count($pending);
        for ($a = 0; $a < $count; $a++) {
            for ($b = $a + 1; $b < $count; $b++) {
                $left = $pending[$a];
                $right = $pending[$b];
                if ($left['plate'] !== $right['plate']) {
                    continue;
                }
                if ($left['ma_gv'] === $right['ma_gv']) {
                    continue;
                }
                if ($left['bd']->lt($right['kt']) && $left['kt']->gt($right['bd'])) {
                    foreach ([$left, $right] as $slot) {
                        $idx = $slot['index'];
                        if (! empty($rows[$idx]['conflict'])) {
                            continue;
                        }
                        $rows[$idx]['conflict'] = true;
                        $other = $slot === $left ? $right : $left;
                        $rows[$idx]['trung_chi_tiet'] = sprintf(
                            'GV %s (khóa %s), %s',
                            $other['ma_gv'],
                            $other['ma_kh'] !== '' ? $other['ma_kh'] : '—',
                            self::formatRangeLabel(
                                $other['bd']->format('Y-m-d H:i:s'),
                                $other['kt']->format('Y-m-d H:i:s')
                            )
                        );
                        $rows[$idx]['ghi_chu'] = 'Trùng xe '.$slot['plate']
                            .' (GV sáng/chiều khác nhau, cùng khung giờ — một xe không chạy hai ca chồng giờ)';
                        $marked++;
                    }
                }
            }
        }

        return $marked;
    }

    /**
     * @param  list<array<string, mixed>>  $xeRows  Hàng chuẩn bị lưu (sau buildDbPayload)
     * @return list<string>
     */
    public static function validateImportXeRowsForSharedVehicle(array $xeRows): array
    {
        $errors = [];
        $pending = [];
        $maGvs = [];
        foreach ($xeRows as $row) {
            if (! empty($row['_skip_reason'])) {
                continue;
            }
            $ma = trim((string) ($row['MaGV'] ?? ''));
            if ($ma !== '') {
                $maGvs[] = $ma;
            }
        }
        $xeMacDinh = GiaoVienXeGan::mapTheoMaGv(array_values(array_unique($maGvs)));

        foreach ($xeRows as $index => $row) {
            if (! empty($row['_skip_reason'])) {
                continue;
            }
            if (! isset($row['NgayBD'], $row['NgayKT'])) {
                continue;
            }
            $maGvRaw = trim((string) ($row['MaGV'] ?? ''));
            $maGv = DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGvRaw);
            if ($maGv === '') {
                continue;
            }
            $plate = LichExcelBienSo::normalize((string) ($row['BienSoXe'] ?? ''));
            if ($plate === '') {
                $plate = LichExcelBienSo::normalize((string) ($xeMacDinh[$maGvRaw] ?? ''));
            }
            if ($plate === '') {
                continue;
            }
            try {
                $bd = Carbon::parse((string) $row['NgayBD']);
                $kt = Carbon::parse((string) $row['NgayKT']);
            } catch (\Throwable) {
                continue;
            }
            $pending[] = [
                'index' => $index,
                'ma_gv' => $maGv,
                'plate' => $plate,
                'bd' => $bd,
                'kt' => $kt,
                'ma_kh' => trim((string) ($row['MaKH'] ?? '')),
            ];
        }

        $count = count($pending);
        for ($a = 0; $a < $count; $a++) {
            for ($b = $a + 1; $b < $count; $b++) {
                $left = $pending[$a];
                $right = $pending[$b];
                if ($left['plate'] !== $right['plate'] || $left['ma_gv'] === $right['ma_gv']) {
                    continue;
                }
                if ($left['bd']->lt($right['kt']) && $left['kt']->gt($right['bd'])) {
                    $errors[] = sprintf(
                        'Xe %s: GV %s (dòng %d) trùng khung giờ với GV %s (dòng %d).',
                        $left['plate'],
                        $left['ma_gv'],
                        $left['index'] + 1,
                        $right['ma_gv'],
                        $right['index'] + 1
                    );
                }
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function bienSoTuDongImport(array $row): string
    {
        $plate = LichExcelBienSo::normalize((string) ($row['BienSoXe'] ?? $row['bien_so_xe'] ?? ''));
        if ($plate !== '') {
            return $plate;
        }

        return LichExcelBienSo::extractFromTuDong(
            (string) ($row['noi_dung'] ?? ''),
            (string) ($row['chi_tiet'] ?? '')
        ) ?? '';
    }

    /**
     * @return Collection<int, array{ngay_bd: string, ngay_kt: string}>
     */
    private static function courseMainGvThSlots(string $maKh, string $maGvGoc, string $subStart, string $subEnd): Collection
    {
        $slots = collect();

        $gvRows = KhoaHocGiaoVien::query()
            ->where('MaKH', $maKh)
            ->where('LoaiGV', 'TH')
            ->whereNotNull('NgayBD')
            ->orderBy('NgayBD')
            ->get(['MaGV', 'NgayBD', 'NgayKT']);

        foreach ($gvRows as $row) {
            if (! self::maGvMatches((string) $row->MaGV, $maGvGoc)) {
                continue;
            }
            if (! self::slotOverlapsDateRange($row->NgayBD, $row->NgayKT, $subStart, $subEnd)) {
                continue;
            }
            $slots->push(self::slotTimes($row->NgayBD, $row->NgayKT));
        }

        $xeRows = KhoaHocXeTap::query()
            ->where('MaKH', $maKh)
            ->whereNotNull('NgayBD')
            ->orderBy('NgayBD')
            ->get(['MaGV', 'NgayBD', 'NgayKT']);

        foreach ($xeRows as $row) {
            if (! self::maGvMatches((string) $row->MaGV, $maGvGoc)) {
                continue;
            }
            if (! self::slotOverlapsDateRange($row->NgayBD, $row->NgayKT, $subStart, $subEnd)) {
                continue;
            }
            $slots->push(self::slotTimes($row->NgayBD, $row->NgayKT));
        }

        return $slots->unique(fn (array $s): string => $s['ngay_bd'].'|'.$s['ngay_kt'])->values();
    }

    /**
     * @return array{ngay_bd: string, ngay_kt: string}
     */
    private static function slotTimes(mixed $ngayBd, mixed $ngayKt): array
    {
        $bd = Carbon::parse($ngayBd);
        $kt = Carbon::parse($ngayKt ?? $ngayBd);

        return [
            'ngay_bd' => $bd->format('Y-m-d H:i:s'),
            'ngay_kt' => $kt->format('Y-m-d H:i:s'),
        ];
    }

    private static function slotOverlapsDateRange(mixed $ngayBd, mixed $ngayKt, string $rangeStart, string $rangeEnd): bool
    {
        try {
            $slotStart = Carbon::parse($ngayBd)->toDateString();
            $slotEnd = Carbon::parse($ngayKt ?? $ngayBd)->toDateString();
        } catch (\Throwable) {
            return false;
        }

        return $rangeStart <= $slotEnd && $slotStart <= $rangeEnd;
    }

    /**
     * @param  array{ma_kh: string, ngay_bd: string, ngay_kt: string, nguon: string, ma_lich: int}  $hit
     */
    public static function formatConflictMessage(
        string $maGv,
        string $forMaKh,
        string $slotBd,
        string $slotKt,
        array $hit
    ): string {
        $slotLabel = self::formatRangeLabel($slotBd, $slotKt);
        $otherLabel = self::formatRangeLabel($hit['ngay_bd'], $hit['ngay_kt']);

        return sprintf(
            'Giáo viên %s đã có lịch khóa %s (%s) trùng khung giờ với buổi khóa %s (%s).',
            DatPhanCongHocVienSaver::normalizeMaGiaoVien($maGv),
            $hit['ma_kh'],
            $otherLabel,
            $forMaKh,
            $slotLabel
        );
    }

    private static function formatRangeLabel(string $bd, string $kt): string
    {
        try {
            $start = Carbon::parse($bd);
            $end = Carbon::parse($kt);

            return $start->format('d/m/Y H:i').' – '.$end->format('H:i');
        } catch (\Throwable) {
            return $bd.' – '.$kt;
        }
    }

    /**
     * @return array{ma_kh: string, ngay_bd: string, ngay_kt: string, nguon: 'gv'|'xe', ma_lich: int}
     */
    private static function conflictFromRow(
        mixed $maKh,
        mixed $ngayBd,
        mixed $ngayKt,
        string $nguon,
        int $maLich
    ): array {
        $times = self::slotTimes($ngayBd, $ngayKt);

        return [
            'ma_kh' => trim((string) $maKh),
            'ngay_bd' => $times['ngay_bd'],
            'ngay_kt' => $times['ngay_kt'],
            'nguon' => $nguon,
            'ma_lich' => $maLich,
        ];
    }

    private static function maGvMatches(string $a, string $b): bool
    {
        return DatPhanCongHocVienSaver::normalizeMaGiaoVien($a) === DatPhanCongHocVienSaver::normalizeMaGiaoVien($b);
    }
}
