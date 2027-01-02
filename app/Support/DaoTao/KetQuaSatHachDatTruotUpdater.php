<?php

namespace App\Support\DaoTao;

use App\Models\PMGPLX\NguoiLX;
use Illuminate\Support\Facades\DB;

final class KetQuaSatHachDatTruotUpdater
{
    public const LABELS = ['dat' => 'Đạt', 'truot' => 'Trượt', 'vang' => 'Vắng'];

    private static function cccd(string $raw): string
    {
        $digits = preg_replace('/\s+/u', '', $raw);
        if (!preg_match('/^[0-9]{9,12}$/D', $digits) || trim($digits, '0') === '') {
            return '';
        }

        return str_pad($digits, 12, '0', STR_PAD_LEFT);
    }

    public static function marks(array $record): array
    {
        $marks = [];
        foreach (['lt' => 'ly_thuyet', 'sh' => 'sa_hinh'] as $subject => $column) {
            $value = mb_strtoupper(trim($record['mon'][$column]['kq_raw'] ?? ''));
            $marks[$subject] = match ($value) {
                'Đ', 'D' => 'dat',
                'KĐ', 'KD' => 'truot',
                'VLT' => $subject === 'lt' ? 'vang' : null,
                'VH' => $subject === 'sh' ? 'vang' : null,
                default => null,
            };
        }

        return array_filter($marks);
    }

    private function candidates(array $numbers): array
    {
        $lookup = [];
        foreach ($numbers as $number) {
            if ($number === '') {
                continue;
            }
            $digits = ltrim($number, '0');
            for ($size = max(9, strlen($digits)); $size <= 12; $size++) {
                $lookup[] = str_pad($digits, $size, '0', STR_PAD_LEFT);
            }
        }

        $matches = [];
        foreach (array_chunk(array_unique($lookup), 1000) as $chunk) {
            $students = NguoiLX::query()->from('NguoiLX as n')
                ->join('NguoiLX_HoSo as h', 'h.MaDK', '=', 'n.MaDK')
                ->join('KhoaHoc as k', 'k.MaKH', '=', 'h.MaKhoaHoc')
                ->whereIn('n.SoCMT', $chunk)->toBase()
                ->get(['n.SoCMT', 'n.MaDK', 'h.MaKhoaHoc', 'k.TenKH', 'n.HoVaTen']);
            foreach ($students as $student) {
                $number = self::cccd($student->SoCMT);
                $key = trim($student->MaKhoaHoc).'|'.trim($student->MaDK);
                $matches[$number][$key] = $student;
            }
        }

        return $matches;
    }

    public function analyze(array $records): array
    {
        $numbers = array_map(fn ($record) => self::cccd($record['so_dinh_danh_raw']), $records);
        $matches = $this->candidates($numbers);
        $db = DB::connection('sqlsrv_manhlinh');
        $used = $existing = [];
        foreach (array_chunk(array_unique(array_filter($numbers)), 900) as $chunk) {
            $ids = [];
            foreach ($chunk as $number) {
                foreach ($matches[$number] ?? [] as $student) {
                    $ids[] = trim($student->MaDK);
                }
            }
            foreach ($db->table('NhapKetQuaThiCCCD')->whereIn('CCCD', $chunk)->pluck('CCCD') as $number) {
                $used[$number] = true;
            }
            foreach (array_chunk($ids, 900) as $batch) {
                $saved = $db->table('KetQuaThiKhoaHoc')->whereIn('MaHocVien', $batch)
                    ->whereNotNull('KetQua')->get(['MaKhoaHoc', 'MaHocVien']);
                foreach ($saved as $item) {
                    $existing[$item->MaKhoaHoc.'|'.$item->MaHocVien] = true;
                }
            }
        }

        $rows = [];
        $seen = [];
        foreach ($records as $index => $record) {
            $number = $numbers[$index];
            $marks = self::marks($record);
            $found = $matches[$number] ?? [];
            $student = count($found) === 1 ? reset($found) : null;
            $reason = match (true) {
                $number === '' => 'Thiếu hoặc sai CCCD',
                !$marks => 'Không có kết quả LT hoặc TH hợp lệ',
                isset($used[$number]) => 'CCCD đã nhập trước đó',
                !$found => 'Không tìm thấy hồ sơ trong khoá học',
                !$student => 'CCCD khớp nhiều hồ sơ',
                isset($existing[array_key_first($found)]) => 'Hồ sơ đã có kết quả',
                isset($seen[$number]) => 'Trùng CCCD trong file',
                default => null,
            };
            if ($reason === null) {
                $seen[$number] = true;
            }
            $rows[] = [
                'row' => $record['row'], 'cccd' => $number, 'name' => $record['ho_ten'],
                'student' => $student?->HoVaTen, 'courseName' => $student?->TenKH,
                'course' => trim((string) $student?->MaKhoaHoc), 'id' => trim((string) $student?->MaDK),
                'marks' => $marks, 'reason' => $reason,
            ];
        }

        return ['rows' => $rows, 'meta' => ['will_update' => count($seen)]];
    }

    public function apply(array $preview): array
    {
        $pending = array_filter($preview, fn ($row) => $row['reason'] === null);
        $matches = $this->candidates(array_column($pending, 'cccd'));
        $db = DB::connection('sqlsrv_manhlinh');

        return $db->transaction(function () use ($db, $preview, $pending, $matches) {
            $updated = $subjects = 0;
            foreach ($pending as $row) {
                $number = $row['cccd'];
                $found = $matches[$number] ?? [];
                if (count($found) !== 1 || !isset($found[$row['course'].'|'.$row['id']])) {
                    continue;
                }
                $key = ['MaKhoaHoc' => $row['course'], 'MaHocVien' => $row['id']];
                if ($db->table('NhapKetQuaThiCCCD')->where('CCCD', $number)
                    ->orWhere(fn ($query) => $query->where($key))->lockForUpdate()->first()
                    || $db->table('KetQuaThiKhoaHoc')->where($key)->whereNotNull('KetQua')->lockForUpdate()->first()) {
                    continue;
                }
                $db->table('NhapKetQuaThiCCCD')->insert($key + ['CCCD' => $number, 'NgayNhap' => now()]);
                foreach ($row['marks'] as $subject => $mark) {
                    $db->table('KetQuaThiKhoaHoc')->updateOrInsert($key + ['Mon' => $subject], [
                        'KetQua' => $mark, 'NgayCapNhat' => now(),
                    ]);
                    $subjects++;
                }
                $updated++;
            }

            return ['updated_hv' => $updated, 'updated_mon' => $subjects, 'skipped' => count($preview) - $updated];
        }, 3);
    }
}
