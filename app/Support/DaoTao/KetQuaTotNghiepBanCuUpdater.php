<?php

namespace App\Support\DaoTao;

use App\Models\PMGPLXOLD\NguoiLX as NguoiLxCu;
use App\Models\PMGPLXOLD\NguoiLXHoSo as NguoiLxHoSoCu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Đối chiếu file kèm QĐ hoàn thành → ghi tốt nghiệp lên PMGPLX bản cũ (sqlsrv_old).
 *
 * PM cũ (UI): Số sổ CNTN / Số QĐ / Số CNTN (2 ô: hạng- + phần số) → DB:
 * SoSoTN, SoQuyetDinhTN, SoCCN (B.01-1604), SoGiayCNTN (B.01-|1604).
 * Ngày QĐ (A2) → NgayVaoSoTN + NgayRaQDTN + NgayInGiayTN (3 ô ngày trên form).
 */
final class KetQuaTotNghiepBanCuUpdater
{
    public const CONNECTION = 'sqlsrv_old';

    /** Số sổ CNTN mặc định khi nhập từ file QĐ. */
    public const SO_SO_TN_MAC_DINH = '01';

    /**
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     meta: array<string, mixed>
     * }
     */
    public function analyzeFromFile(string $path): array
    {
        $spreadsheet = DatDSPhienExcelParser::loadSpreadsheet($path);
        try {
            $parsed = (new KetQuaTotNghiepBanCuExcelParser())->parse($spreadsheet, basename($path));
        } finally {
            DatDSPhienExcelParser::releaseSpreadsheet($spreadsheet);
        }

        return $this->analyzeRecords(
            $parsed['records'],
            $parsed['meta']['ngay_qd'] ?? null,
            $parsed['meta']['so_qd'] ?? null
        );
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function analyzeRecords(array $records, ?string $ngayQd, ?string $soQd = null): array
    {
        $this->assertOldDbReady();

        $index = $this->buildOldIndex($records);
        $rows = [];
        $matched = 0;
        $notFound = 0;
        $ambiguous = 0;
        $missingSoCcn = 0;
        $willUpdate = 0;
        $unchanged = 0;

        foreach ($records as $record) {
            $row = $this->planRow($record, $index, $ngayQd, $soQd);
            $rows[] = $row;

            match ($row['status']) {
                'matched' => $matched++,
                'not_found' => $notFound++,
                'ambiguous' => $ambiguous++,
                'missing_so_ccn' => $missingSoCcn++,
                default => null,
            };

            if ($row['will_apply'] ?? false) {
                $willUpdate++;
            } elseif (($row['status'] ?? '') === 'matched') {
                $unchanged++;
            }
        }

        return [
            'rows' => $rows,
            'meta' => [
                'record_count' => count($records),
                'matched' => $matched,
                'not_found' => $notFound,
                'ambiguous' => $ambiguous,
                'missing_so_ccn' => $missingSoCcn,
                'will_update' => $willUpdate,
                'unchanged' => $unchanged,
                'ngay_qd' => $ngayQd,
                'so_qd' => $soQd,
                'so_so_tn' => self::SO_SO_TN_MAC_DINH,
            ],
        ];
    }

    /**
     * @return array{updated: int, skipped: int}
     */
    public function applyFromFile(string $path): array
    {
        $analysis = $this->analyzeFromFile($path);
        $updated = 0;
        $skipped = 0;

        DB::connection(self::CONNECTION)->transaction(function () use ($analysis, &$updated, &$skipped): void {
            foreach ($analysis['rows'] as $row) {
                if (! ($row['will_apply'] ?? false) || empty($row['ma_dk_cu']) || empty($row['payload'])) {
                    $skipped++;

                    continue;
                }

                NguoiLxHoSoCu::query()
                    ->where('MaDK', $row['ma_dk_cu'])
                    ->update($row['payload']);
                $updated++;
            }
        });

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    /**
     * Nhập thử 1 học viên theo CCCD (cột E file).
     *
     * @return array{updated: int, so_cccd: string, ma_dk_cu: string, ho_ten: string}
     */
    public function applyOneFromFile(string $path, string $soCccd): array
    {
        $soCccd = KetQuaSatHachExcelParser::normalizeCccd($soCccd);
        if ($soCccd === '') {
            throw new \RuntimeException('Nhập Số CCCD hợp lệ.');
        }

        $analysis = $this->analyzeFromFile($path);
        $row = null;
        foreach ($analysis['rows'] as $r) {
            if (KetQuaSatHachExcelParser::cccdMatches($soCccd, (string) ($r['so_cccd'] ?? ''))) {
                $row = $r;
                break;
            }
        }

        if ($row === null) {
            throw new \RuntimeException('Không thấy CCCD «'.$soCccd.'» trong file xem trước.');
        }
        if (($row['status'] ?? '') !== 'matched') {
            throw new \RuntimeException((string) ($row['ghi_chu'] ?? 'Học viên chưa khớp PM bản cũ.'));
        }
        if (! ($row['will_apply'] ?? false) || empty($row['ma_dk_cu']) || empty($row['payload'])) {
            throw new \RuntimeException('Học viên «'.($row['ho_ten'] ?? $soCccd).'» không có gì cần cập nhật.');
        }

        NguoiLxHoSoCu::query()
            ->where('MaDK', $row['ma_dk_cu'])
            ->update($row['payload']);

        return [
            'updated' => 1,
            'so_cccd' => (string) $row['so_cccd'],
            'ma_dk_cu' => (string) $row['ma_dk_cu'],
            'ho_ten' => (string) ($row['ho_ten'] ?? ''),
        ];
    }

    /**
     * SoCCN cột G (vd. B.01-1604) → SoGiayCNTN PM cũ 2 ô (B.01- | 1604) lưu `B.01-|1604`.
     */
    public static function soGiayCntnFromSoCcn(string $soCcn): string
    {
        $soCcn = trim($soCcn);
        if ($soCcn === '') {
            return '';
        }
        if (str_contains($soCcn, '|')) {
            return $soCcn;
        }

        $mapped = preg_replace('/-(\d+)$/u', '-|$1', $soCcn);

        return is_string($mapped) ? $mapped : $soCcn;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return array<string, list<array{ma_dk: string, ho_ten: string, ma_khoa_hoc: ?string, ten_khoa: string, so_ccn: string, so_giay_cntn: string, so_so_tn: string, so_quyet_dinh_tn: string, ngay_ra_qdtn: ?string, tt_xu_ly: string, hang_dao_tao: ?string, cccd_norm: string}>>
     */
    private function buildOldIndex(array $records): array
    {
        $need = [];
        foreach ($records as $record) {
            $n = KetQuaSatHachExcelParser::normalizeCccd($record['so_cccd'] ?? '');
            if ($n !== '') {
                $need[$n] = true;
            }
        }
        if ($need === []) {
            return [];
        }

        $index = [];
        foreach (array_chunk(array_keys($need), 40) as $chunk) {
            $query = NguoiLxCu::query()
                ->from('NguoiLX as n')
                ->leftJoin('NguoiLX_HoSo as h', 'h.MaDK', '=', 'n.MaDK')
                ->leftJoin('KhoaHoc as k', 'k.MaKH', '=', 'h.MaKhoaHoc')
                ->whereNotNull('n.SoCMT')
                ->where('n.SoCMT', '!=', '')
                ->where(function ($q) use ($chunk): void {
                    foreach ($chunk as $cccd) {
                        $q->orWhere('n.SoCMT', 'like', '%'.$cccd);
                    }
                })
                ->get([
                    'n.MaDK', 'n.HoVaTen', 'n.SoCMT',
                    'h.MaKhoaHoc', 'h.SoCCN', 'h.SoGiayCNTN', 'h.SoSoTN', 'h.SoQuyetDinhTN',
                    'h.NgayVaoSoTN', 'h.NgayRaQDTN', 'h.NgayInGiayTN', 'h.TT_XuLy', 'h.HangDaoTao',
                    'k.TenKH',
                ]);

            foreach ($query as $hv) {
                $cccdNorm = KetQuaSatHachExcelParser::normalizeCccd($hv->SoCMT);
                if ($cccdNorm === '') {
                    continue;
                }
                foreach ($chunk as $fileCccd) {
                    if (! KetQuaSatHachExcelParser::cccdMatches($fileCccd, $cccdNorm)) {
                        continue;
                    }
                    $fmtNgay = static function (mixed $v): ?string {
                        return $v ? (string) \Carbon\Carbon::parse($v)->format('Y-m-d') : null;
                    };
                    $index[$fileCccd][] = [
                        'ma_dk' => (string) $hv->MaDK,
                        'ho_ten' => mb_strtoupper(trim((string) ($hv->HoVaTen ?? '')), 'UTF-8'),
                        'ma_khoa_hoc' => $hv->MaKhoaHoc !== null ? (string) $hv->MaKhoaHoc : null,
                        'ten_khoa' => mb_strtoupper(trim((string) ($hv->TenKH ?? '')), 'UTF-8'),
                        'so_ccn' => trim((string) ($hv->SoCCN ?? '')),
                        'so_giay_cntn' => trim((string) ($hv->SoGiayCNTN ?? '')),
                        'so_so_tn' => trim((string) ($hv->SoSoTN ?? '')),
                        'so_quyet_dinh_tn' => trim((string) ($hv->SoQuyetDinhTN ?? '')),
                        'ngay_vao_so_tn' => $fmtNgay($hv->NgayVaoSoTN ?? null),
                        'ngay_ra_qdtn' => $fmtNgay($hv->NgayRaQDTN ?? null),
                        'ngay_in_giay_tn' => $fmtNgay($hv->NgayInGiayTN ?? null),
                        'tt_xu_ly' => trim((string) ($hv->TT_XuLy ?? '')),
                        'hang_dao_tao' => $hv->HangDaoTao !== null ? (string) $hv->HangDaoTao : null,
                        'cccd_norm' => $cccdNorm,
                    ];
                }
            }
        }

        return $index;
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array<string, list<array<string, mixed>>>  $index
     * @return array<string, mixed>
     */
    private function planRow(array $record, array $index, ?string $ngayQd, ?string $soQd = null): array
    {
        $base = [
            'stt' => $record['stt'] ?? null,
            'excel_row' => $record['excel_row'] ?? null,
            'ho_ten' => $record['ho_ten'] ?? '',
            'so_cccd' => $record['so_cccd'] ?? '',
            'ngay_sinh' => $record['ngay_sinh'] ?? '',
            'ten_khoa_file' => $record['ten_khoa'] ?? '',
            'so_giay_ht' => $record['so_giay_ht'] ?? '',
            'so_ccn_file' => $record['so_ccn'] ?? '',
            'ma_dk_cu' => null,
            'ho_ten_cu' => null,
            'ma_khoa_hoc_cu' => null,
            'ten_khoa_cu' => null,
            'so_ccn_hien_tai' => null,
            'so_giay_cntn_hien_tai' => null,
            'so_so_tn_hien_tai' => null,
            'so_quyet_dinh_tn_hien_tai' => null,
            'ngay_vao_so_tn_hien_tai' => null,
            'ngay_ra_qdtn_hien_tai' => null,
            'ngay_in_giay_tn_hien_tai' => null,
            'tt_xu_ly_hien_tai' => null,
            'payload' => null,
            'changes' => [],
            'will_apply' => false,
            'status' => 'not_found',
            'ghi_chu' => '',
        ];

        $soCcn = trim((string) ($record['so_ccn'] ?? ''));
        if ($soCcn === '') {
            return array_merge($base, [
                'status' => 'missing_so_ccn',
                'ghi_chu' => 'Thiếu số GCN PM cũ (cột G)',
            ]);
        }
        if (mb_strlen($soCcn) > 20) {
            return array_merge($base, [
                'status' => 'missing_so_ccn',
                'ghi_chu' => 'Số GCN PM cũ dài hơn 20 ký tự',
                'so_ccn_file' => $soCcn,
            ]);
        }

        $soGiayCntn = self::soGiayCntnFromSoCcn($soCcn);
        if (mb_strlen($soGiayCntn) > 20) {
            return array_merge($base, [
                'status' => 'missing_so_ccn',
                'ghi_chu' => 'SoGiayCNTN (tách ô) dài hơn 20 ký tự',
                'so_ccn_file' => $soCcn,
            ]);
        }

        $cccd = KetQuaSatHachExcelParser::normalizeCccd($record['so_cccd'] ?? '');
        if ($cccd === '') {
            return array_merge($base, [
                'status' => 'not_found',
                'ghi_chu' => 'Thiếu CCCD',
            ]);
        }

        $candidates = $index[$cccd] ?? [];
        if ($candidates === []) {
            foreach ($index as $key => $list) {
                if (KetQuaSatHachExcelParser::cccdMatches($key, $cccd)) {
                    $candidates = array_merge($candidates, $list);
                }
            }
        }

        if ($candidates === []) {
            return array_merge($base, [
                'status' => 'not_found',
                'ghi_chu' => 'Không có trên PM bản cũ',
            ]);
        }

        $khoaFile = mb_strtoupper(trim((string) ($record['ten_khoa'] ?? '')), 'UTF-8');
        if ($khoaFile !== '' && count($candidates) > 1) {
            $filtered = array_values(array_filter(
                $candidates,
                static fn (array $c): bool => self::khoaKhops($khoaFile, (string) ($c['ten_khoa'] ?? ''), $c['ma_khoa_hoc'] ?? null)
            ));
            if ($filtered !== []) {
                $candidates = $filtered;
            }
        }

        $uniq = [];
        foreach ($candidates as $c) {
            $uniq[$c['ma_dk']] = $c;
        }
        $candidates = array_values($uniq);

        if (count($candidates) > 1) {
            return array_merge($base, [
                'status' => 'ambiguous',
                'ghi_chu' => 'Trùng '.count($candidates).' hồ sơ PM cũ ('.implode(', ', array_column($candidates, 'ma_dk')).')',
            ]);
        }

        $hv = $candidates[0];
        $soSoTn = self::SO_SO_TN_MAC_DINH;
        $soQd = $soQd !== null ? trim($soQd) : '';

        // UI PM cũ: SoCCN = cả chuỗi; SoGiayCNTN = «hãng-|phần số»; sổ CNTN mặc định 01; Số QĐ từ A2.
        $payload = [
            'SoCCN' => $soCcn,
            'SoGiayCNTN' => $soGiayCntn,
            'SoSoTN' => $soSoTn,
        ];
        $changes = [];
        if ((string) ($hv['so_ccn'] ?? '') !== $soCcn) {
            $changes[] = 'SoCCN: '.((string) ($hv['so_ccn'] ?? '') !== '' ? $hv['so_ccn'] : '∅').' → '.$soCcn;
        }
        if ((string) ($hv['so_giay_cntn'] ?? '') !== $soGiayCntn) {
            $changes[] = 'SoGiayCNTN: '.((string) ($hv['so_giay_cntn'] ?? '') !== '' ? $hv['so_giay_cntn'] : '∅').' → '.$soGiayCntn;
        }
        if ((string) ($hv['so_so_tn'] ?? '') !== $soSoTn) {
            $changes[] = 'SoSoTN: '.((string) ($hv['so_so_tn'] ?? '') !== '' ? $hv['so_so_tn'] : '∅').' → '.$soSoTn;
        }

        if ($soQd !== '') {
            $payload['SoQuyetDinhTN'] = $soQd;
            if ((string) ($hv['so_quyet_dinh_tn'] ?? '') !== $soQd) {
                $changes[] = 'SoQuyetDinhTN: '.((string) ($hv['so_quyet_dinh_tn'] ?? '') !== '' ? $hv['so_quyet_dinh_tn'] : '∅').' → '.$soQd;
            }
        }

        // 3 ô ngày form PM cũ ← cùng ngày QĐ trên A2.
        if ($ngayQd !== null && $ngayQd !== '') {
            foreach ([
                'NgayVaoSoTN' => 'ngay_vao_so_tn',
                'NgayRaQDTN' => 'ngay_ra_qdtn',
                'NgayInGiayTN' => 'ngay_in_giay_tn',
            ] as $col => $key) {
                $payload[$col] = $ngayQd;
                if (($hv[$key] ?? null) !== $ngayQd) {
                    $changes[] = $col.': '.(($hv[$key] ?? null) ?: '∅').' → '.$ngayQd;
                }
            }
        }

        $ttDat = KetQuaDaoTaoUpdater::TT_XULY_DAT_TOT_NGHIEP;
        if ((string) ($hv['tt_xu_ly'] ?? '') !== $ttDat) {
            $payload['TT_XuLy'] = $ttDat;
            $changes[] = 'TT_XuLy: '.((string) ($hv['tt_xu_ly'] ?? '') !== '' ? $hv['tt_xu_ly'] : '∅').' → '.$ttDat;
        }

        $willApply = $changes !== [];

        return array_merge($base, [
            'status' => 'matched',
            'ma_dk_cu' => $hv['ma_dk'],
            'ho_ten_cu' => $hv['ho_ten'],
            'ma_khoa_hoc_cu' => $hv['ma_khoa_hoc'],
            'ten_khoa_cu' => $hv['ten_khoa'],
            'so_ccn_hien_tai' => $hv['so_ccn'],
            'so_giay_cntn_hien_tai' => $hv['so_giay_cntn'],
            'so_so_tn_hien_tai' => $hv['so_so_tn'],
            'so_quyet_dinh_tn_hien_tai' => $hv['so_quyet_dinh_tn'],
            'ngay_vao_so_tn_hien_tai' => $hv['ngay_vao_so_tn'],
            'ngay_ra_qdtn_hien_tai' => $hv['ngay_ra_qdtn'],
            'ngay_in_giay_tn_hien_tai' => $hv['ngay_in_giay_tn'],
            'tt_xu_ly_hien_tai' => $hv['tt_xu_ly'],
            'payload' => $willApply ? $payload : null,
            'changes' => $changes,
            'will_apply' => $willApply,
            'ghi_chu' => $willApply ? 'Sẽ cập nhật' : 'Đã khớp, không đổi',
        ]);
    }

    private static function khoaKhops(string $khoaFile, string $tenKhoaCu, ?string $maKhoaHoc): bool
    {
        $needle = self::normalizeKhoaKey($khoaFile);
        if ($needle === '') {
            return true;
        }

        $hay = self::normalizeKhoaKey($tenKhoaCu.' '.(string) $maKhoaHoc);
        if ($hay === '') {
            return false;
        }

        return str_contains($hay, $needle) || str_ends_with($hay, $needle);
    }

    private static function normalizeKhoaKey(string $s): string
    {
        $s = mb_strtoupper(trim($s), 'UTF-8');
        $s = str_replace(['.', ' '], '', $s);

        return preg_replace('/[^A-Z0-9]/', '', $s) ?? '';
    }

    private function assertOldDbReady(): void
    {
        if (! Schema::connection(self::CONNECTION)->hasTable('NguoiLX_HoSo')) {
            throw new \RuntimeException('Không kết nối được bảng NguoiLX_HoSo trên PM bản cũ.');
        }
        foreach (['SoCCN', 'SoGiayCNTN', 'SoSoTN', 'SoQuyetDinhTN', 'NgayVaoSoTN', 'NgayRaQDTN', 'NgayInGiayTN', 'TT_XuLy'] as $col) {
            if (! Schema::connection(self::CONNECTION)->hasColumn('NguoiLX_HoSo', $col)) {
                throw new \RuntimeException('PM bản cũ thiếu cột '.$col.'.');
            }
        }
    }
}
