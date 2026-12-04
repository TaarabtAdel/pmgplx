<?php

namespace App\Support\QldtOto;

use App\Models\QldtOto\LichSuXuatFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/** Mở lại form từ dòng lịch sử xuất (ThamSoJson) để xem / xuất lại. */
final class LichSuXuatMoLai
{
    /**
     * @return array<string, mixed>
     */
    public static function thamSoTuRequest(Request $request): array
    {
        $id = (int) $request->query('lich_su_id', 0);
        if ($id <= 0) {
            return [];
        }

        return self::thamSoTuId($id);
    }

    /**
     * @return array<string, mixed>
     */
    public static function thamSoTuId(int $id): array
    {
        $row = self::tim($id);
        if ($row === null) {
            return [];
        }

        return self::thamSoTuDong($row);
    }

    public static function tim(int $id): ?LichSuXuatFile
    {
        if ($id <= 0) {
            return null;
        }

        try {
            if (! Schema::connection('sqlsrv_manhlinh')->hasTable('QldtOtoLichSuXuatFile')) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }

        return LichSuXuatFile::query()->find($id);
    }

    /**
     * @return array<string, mixed>
     */
    public static function thamSoTuDong(LichSuXuatFile $row): array
    {
        $raw = trim((string) ($row->ThamSoJson ?? ''));
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        unset($decoded['_route'], $decoded['_token'], $decoded['_method']);

        return $decoded;
    }

    /**
     * Gộp tham số lịch sử vào mảng form (ưu tiên giá trị đã lưu, giữ cấu trúc mặc định).
     *
     * @param  array<string, mixed>  $form
     * @param  array<string, mixed>  $thamSo
     * @return array<string, mixed>
     */
    public static function tronForm(array $form, array $thamSo): array
    {
        if ($thamSo === []) {
            return $form;
        }

        foreach ($thamSo as $key => $value) {
            if (! is_string($key) || $key === '' || str_starts_with($key, '_')) {
                continue;
            }
            if ($key === 'ma_kh' || $key === 'chon') {
                continue;
            }
            $form[$key] = $value;
        }

        if (array_key_exists('co_lan_2', $thamSo)) {
            $form['co_lan_2'] = filter_var($thamSo['co_lan_2'], FILTER_VALIDATE_BOOLEAN)
                || $thamSo['co_lan_2'] === 1
                || $thamSo['co_lan_2'] === '1';
        }

        return $form;
    }

    /**
     * URL trang index kèm ma_kh + lich_su_id để mở lại form.
     */
    public static function urlMoLai(LichSuXuatFile $row): ?string
    {
        $indexRoute = self::routeIndexTuExport((string) $row->TenRoute);
        if ($indexRoute === null || ! Route::has($indexRoute)) {
            return null;
        }

        $query = ['lich_su_id' => $row->Id];
        $thamSo = self::thamSoTuDong($row);
        $maList = self::maKhTuThamSoVaDong($thamSo, $row);
        if (count($maList) === 1) {
            // Một khoá: truyền scalar — nhiều màn index ép (string) ma_kh.
            $query['ma_kh'] = $maList[0];
        } elseif ($maList !== []) {
            $query['ma_kh'] = $maList;
        }

        try {
            return route($indexRoute, $query);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function routeIndexTuExport(string $tenRoute): ?string
    {
        if (! str_contains($tenRoute, '.export')) {
            return null;
        }
        $base = preg_replace('/\.export.*$/', '', $tenRoute);

        return $base !== '' ? $base.'.index' : null;
    }

    /**
     * @param  array<string, mixed>  $thamSo
     * @return list<string>
     */
    public static function maKhTuThamSoVaDong(array $thamSo, ?LichSuXuatFile $row = null): array
    {
        $raw = $thamSo['ma_kh'] ?? null;
        $list = [];
        if (is_array($raw)) {
            foreach ($raw as $m) {
                $m = trim((string) $m);
                if ($m !== '') {
                    $list[] = $m;
                }
            }
        } elseif (is_string($raw) && trim($raw) !== '') {
            foreach (preg_split('/\s*,\s*/', trim($raw)) ?: [] as $m) {
                if ($m !== '') {
                    $list[] = $m;
                }
            }
        }

        if ($list === [] && $row !== null && trim((string) $row->MaKh) !== '') {
            foreach (preg_split('/\s*,\s*/', trim((string) $row->MaKh)) ?: [] as $m) {
                if ($m !== '') {
                    $list[] = $m;
                }
            }
        }

        return array_values(array_unique($list));
    }
}
