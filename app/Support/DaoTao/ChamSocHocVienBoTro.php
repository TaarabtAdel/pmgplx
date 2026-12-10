<?php

namespace App\Support\DaoTao;

use App\Models\DaoTao\ChamSocHocVien;
use App\Models\DaoTao\ChamSocPhanCongKhoa;
use App\Models\HeThong\NguoiDung;
use App\Support\HeThong\PhanQuyenNguoiDung;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/** Hàm dùng chung các màn chăm sóc học viên. */
final class ChamSocHocVienBoTro
{
    public static function bangSanSang(): bool
    {
        try {
            return Schema::connection('sqlsrv_manhlinh')->hasTable('ChamSocHocVien');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function bangLogSanSang(): bool
    {
        try {
            return Schema::connection('sqlsrv_manhlinh')->hasTable('ChamSocHocVienLog');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function bangPhanCongSanSang(): bool
    {
        try {
            return Schema::connection('sqlsrv_manhlinh')->hasTable('ChamSocPhanCongKhoa');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{q: string, khoa: string, hang: string, tt_moi: string, tt_hs: list<string>}
     */
    public static function docBoLoc(Request $request): array
    {
        $ttHoSo = $request->query('tt_hs', []);
        if (is_string($ttHoSo)) {
            $ttHoSo = $ttHoSo === '' ? [] : [$ttHoSo];
        }
        if (! is_array($ttHoSo)) {
            $ttHoSo = [];
        }
        $ttHoSo = array_values(array_unique(array_filter(
            $ttHoSo,
            fn ($value): bool => is_string($value)
                && ($value === '__empty__' || in_array($value, ChamSocHocVien::TRANG_THAI_HO_SO_CHAM_SOC, true))
        )));

        return [
            'q' => trim((string) $request->query('q', '')),
            'khoa' => trim((string) $request->query('khoa', '')),
            'hang' => trim((string) $request->query('hang', '')),
            'tt_moi' => trim((string) $request->query('tt_moi', '')),
            'tt_hs' => $ttHoSo,
        ];
    }

    /**
     * @param  array{q: string, khoa: string, hang: string, tt_moi: string, tt_hs: list<string>}  $filters
     */
    public static function queryTheoBoLoc(array $filters): Builder
    {
        $query = ChamSocHocVien::query();
        if ($filters['q'] !== '') {
            $q = $filters['q'];
            $query->where(function ($w) use ($q): void {
                $w->where('HoTen', 'like', '%'.$q.'%')
                    ->orWhere('CCCD', 'like', '%'.$q.'%')
                    ->orWhere('SDT', 'like', '%'.$q.'%')
                    ->orWhere('TuyenSinh', 'like', '%'.$q.'%');
            });
        }
        if ($filters['khoa'] !== '') {
            $query->where('Khoa', $filters['khoa']);
        }
        if ($filters['hang'] !== '') {
            $query->where('Hang', $filters['hang']);
        }
        if ($filters['tt_moi'] !== '') {
            if ($filters['tt_moi'] === '__empty__') {
                $query->where(function ($w): void {
                    $w->whereNull('TrangThaiMoiHV')->orWhere('TrangThaiMoiHV', '');
                });
            } else {
                $query->where('TrangThaiMoiHV', $filters['tt_moi']);
            }
        }
        if ($filters['tt_hs'] !== []) {
            $trangThaiHoSo = $filters['tt_hs'];
            $coTrangThaiTrong = in_array('__empty__', $trangThaiHoSo, true);
            $trangThaiHoSo = array_values(array_filter($trangThaiHoSo, fn (string $value): bool => $value !== '__empty__'));

            if ($coTrangThaiTrong && $trangThaiHoSo !== []) {
                $query->where(function ($w) use ($trangThaiHoSo): void {
                    $w->whereNull('TrangThaiHoSo')
                        ->orWhere('TrangThaiHoSo', '')
                        ->orWhereIn('TrangThaiHoSo', $trangThaiHoSo);
                });
            } elseif ($coTrangThaiTrong) {
                $query->where(function ($w): void {
                    $w->whereNull('TrangThaiHoSo')->orWhere('TrangThaiHoSo', '');
                });
            } else {
                $query->whereIn('TrangThaiHoSo', $trangThaiHoSo);
            }
        }

        return $query;
    }

    /** @return Collection<int, string> */
    public static function danhSachKhoa(): Collection
    {
        return ChamSocHocVien::query()
            ->whereNotNull('Khoa')
            ->where('Khoa', '!=', '')
            ->distinct()
            ->orderBy('Khoa')
            ->pluck('Khoa');
    }

    /** @return Collection<int, string> */
    public static function danhSachHang(): Collection
    {
        return ChamSocHocVien::query()
            ->whereNotNull('Hang')
            ->where('Hang', '!=', '')
            ->distinct()
            ->orderBy('Hang')
            ->pluck('Hang');
    }

    /** Khoá được phân công cho user hiện tại. Admin / chưa có bảng → null (xem tất cả). */
    public static function khoaDuocPhanCong(?NguoiDung $user = null): ?array
    {
        $user ??= auth()->user() instanceof NguoiDung ? auth()->user() : null;
        if ($user === null) {
            return [];
        }
        if (PhanQuyenNguoiDung::laAdmin($user) || ! self::bangPhanCongSanSang()) {
            return null;
        }

        return ChamSocPhanCongKhoa::query()
            ->where('NguoiDungId', (int) $user->getKey())
            ->orderBy('Khoa')
            ->pluck('Khoa')
            ->map(fn ($k) => (string) $k)
            ->values()
            ->all();
    }

    public static function apDungPhanCong(Builder $query, ?NguoiDung $user = null): Builder
    {
        $khoas = self::khoaDuocPhanCong($user);
        if ($khoas === null) {
            return $query;
        }
        if ($khoas === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('Khoa', $khoas);
    }

    public static function tenNguoi(?int $nguoiId): ?string
    {
        if ($nguoiId === null) {
            return null;
        }
        $user = auth()->user();
        if ($user instanceof NguoiDung && (int) $user->getKey() === $nguoiId) {
            $ten = trim((string) ($user->Ten ?? ''));

            return $ten !== '' ? $ten : ('#'.$nguoiId);
        }
        $ten = trim((string) (NguoiDung::query()->whereKey($nguoiId)->value('Ten') ?? ''));

        return $ten !== '' ? $ten : ('#'.$nguoiId);
    }

    /**
     * @param  array{q: string, khoa: string, hang: string, tt_moi: string, tt_hs: list<string>}  $filters
     */
    public static function moTaBoLoc(array $filters): string
    {
        $parts = [];
        if ($filters['q'] !== '') {
            $parts[] = 'Tìm «'.$filters['q'].'»';
        }
        if ($filters['hang'] !== '') {
            $parts[] = 'Hạng '.$filters['hang'];
        }
        if ($filters['khoa'] !== '') {
            $parts[] = 'Khóa '.$filters['khoa'];
        }
        if ($filters['tt_moi'] !== '') {
            $parts[] = 'TT mời: '.($filters['tt_moi'] === '__empty__' ? 'trống' : $filters['tt_moi']);
        }
        if ($filters['tt_hs'] !== []) {
            $trangThaiHoSo = array_map(
                fn (string $value): string => $value === '__empty__' ? 'trống' : $value,
                $filters['tt_hs']
            );
            $parts[] = 'TT hồ sơ: '.implode(', ', $trangThaiHoSo);
        }

        return $parts === [] ? 'tất cả' : implode(' · ', $parts);
    }
}
