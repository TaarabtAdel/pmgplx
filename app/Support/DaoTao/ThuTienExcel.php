<?php

namespace App\Support\DaoTao;

use App\Models\DaoTao\ThuTienHocVien;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use InvalidArgumentException;

class ThuTienExcel
{
    public static function read(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path, ['Xlsx', 'Xls']);
        $names = $reader->listWorksheetNames($path);
        $name = collect($names)->first(fn ($n) => Str::slug($n) === 'thu-tien') ?? $names[0];
        if (in_array(Str::slug($name), ['khoan-da-huy', 'tong-hop'], true)) {
            throw new InvalidArgumentException('Không tìm thấy sheet Thu tien.');
        }
        $book = $reader->setReadDataOnly(true)->setLoadSheetsOnly($name)->load($path);
        $sheet = $book->getSheet(0);
        $labels = ['duong-truong' => 'duong'];
        foreach (ThuTienHocVien::NHAN_MON as $key => $label) {
            $labels[Str::slug($label)] = $key;
        }
        $columns = $rows = [];
        foreach ($sheet->getRowIterator() as $line => $row) {
            $cells = [];
            $iterator = $row->getCellIterator();
            $iterator->setIterateOnlyExistingCells(true);
            foreach ($iterator as $col => $cell) {
                $cells[$col] = trim((string) $cell->getValue());
            }
            if (! $columns) {
                $header = array_flip(array_map(fn ($v) => Str::slug($v), $cells));
                if (isset($header['cccd'], $header['khoan-nop'], $header['so-tien'])) {
                    $columns = $header;
                }
                continue;
            }
            $get = fn ($key) => $cells[$columns[$key] ?? ''] ?? '';
            $cccd = $get('cccd');
            $label = $get('khoan-nop');
            $amount = $get('so-tien');
            if ($cccd === '' && $get('ho-va-ten') === '' && (($label === '' && $amount === '')
                || preg_match('/^(TỔNG CỘNG|.+ \(\d+ khoản\))$/iu', $label))) {
                continue;
            }
            if (preg_match('/^\d{11}$/D', $cccd)) {
                $cccd = '0'.$cccd;
            }
            $key = $labels[Str::slug($label)] ?? null;
            $error = match (true) {
                ! preg_match('/^\d{12}$/D', $cccd) => 'CCCD không hợp lệ',
                ! $key => 'Không rõ khoản nộp',
                ! ctype_digit($amount) || $amount < 1000 || $amount > 100000000 => 'Số tiền không hợp lệ',
                default => '',
            };
            $hash = hash('sha256', implode('|', [$cccd, $key, $amount, $get('thoi-gian-thu')]));
            $rows[] = compact('line', 'cccd', 'label', 'amount', 'key', 'error', 'hash');
        }
        $book->disconnectWorksheets();
        if (! $rows) {
            throw new InvalidArgumentException('Cần có cột CCCD, Khoản nộp, Số tiền và ít nhất một dòng dữ liệu.');
        }

        return $rows;
    }
}
