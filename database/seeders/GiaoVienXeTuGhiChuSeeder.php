<?php

namespace Database\Seeders;

use App\Models\PMGPLX\GiaoVien;
use App\Models\PMGPLX\GiaoVienXe;
use App\Models\PMGPLX\XeTap;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tạo bảng GiaoVien_Xe trên MANHLINH (nếu chưa) + chuyển biển số từ GiaoVien.GhiChu
 * (và/hoặc copy từ bảng cũ trên sqlsrv nếu còn), rồi xoá GhiChu khi đã gắn được.
 *
 *   php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh
 *   php artisan db:seed --class=GiaoVienXeTuGhiChuSeeder --force
 */
class GiaoVienXeTuGhiChuSeeder extends Seeder
{
    public function run(): void
    {
        $manhlinh = 'sqlsrv_manhlinh';

        if (! Schema::connection($manhlinh)->hasTable('GiaoVien_Xe')) {
            Artisan::call('migrate', [
                '--database' => $manhlinh,
                '--path' => 'database/migrations/manhlinh',
                '--force' => true,
            ]);
            $this->command?->info(trim(Artisan::output()));
        }

        if (! Schema::connection($manhlinh)->hasTable('GiaoVien_Xe')) {
            throw new \RuntimeException(
                'Chưa có bảng GiaoVien_Xe — chạy: php artisan migrate --database=sqlsrv_manhlinh --path=database/migrations/manhlinh'
            );
        }

        $copied = $this->copyTuSqlsrvCuNeuCo();
        if ($copied > 0) {
            $this->command?->info("Đã copy {$copied} dòng từ sqlsrv.GiaoVien_Xe sang MANHLINH.");
        }

        $xeHopLe = XeTap::query()->pluck('BienSoXe')->map(fn ($b) => (string) $b)->flip();

        $rows = GiaoVien::query()
            ->whereNotNull('GhiChu')
            ->where('GhiChu', '!=', '')
            ->get(['MaGV', 'GhiChu']);

        $inserted = 0;
        $skipped = 0;
        $cleared = 0;

        foreach ($rows as $gv) {
            $ma = trim((string) $gv->MaGV);
            $bien = trim((string) $gv->GhiChu);
            if ($ma === '' || $bien === '') {
                continue;
            }

            if (! isset($xeHopLe[$bien])) {
                $skipped++;
                $this->command?->warn("Bỏ qua {$ma}: «{$bien}» không có trong XeTap — giữ GhiChu.");

                continue;
            }

            $exists = GiaoVienXe::query()
                ->where('MaGV', $ma)
                ->where('BienSoXe', $bien)
                ->exists();

            if (! $exists) {
                GiaoVienXe::query()->where('MaGV', $ma)->update(['IsMacDinh' => false]);
                GiaoVienXe::query()->create([
                    'MaGV' => $ma,
                    'BienSoXe' => $bien,
                    'IsMacDinh' => true,
                    'NgayTao' => now(),
                    'NgaySua' => now(),
                ]);
                $inserted++;
            }

            GiaoVien::query()->where('MaGV', $ma)->update([
                'GhiChu' => null,
                'NgaySua' => now(),
            ]);
            $cleared++;
        }

        $this->dropBangCuTrenSqlsrv();

        $this->command?->info(
            "GiaoVien_Xe (MANHLINH): thêm từ GhiChu {$inserted} dòng; xoá GhiChu {$cleared} GV; bỏ qua {$skipped}."
        );
    }

    private function copyTuSqlsrvCuNeuCo(): int
    {
        if (! Schema::connection('sqlsrv')->hasTable('GiaoVien_Xe')) {
            return 0;
        }

        $old = DB::connection('sqlsrv')->table('GiaoVien_Xe')->get();
        $n = 0;
        foreach ($old as $row) {
            $ma = trim((string) ($row->MaGV ?? ''));
            $bien = trim((string) ($row->BienSoXe ?? ''));
            if ($ma === '' || $bien === '') {
                continue;
            }
            $exists = GiaoVienXe::query()
                ->where('MaGV', $ma)
                ->where('BienSoXe', $bien)
                ->exists();
            if ($exists) {
                continue;
            }
            GiaoVienXe::query()->create([
                'MaGV' => $ma,
                'BienSoXe' => $bien,
                'IsMacDinh' => (bool) ($row->IsMacDinh ?? true),
                'NgayTao' => $row->NgayTao ?? now(),
                'NgaySua' => $row->NgaySua ?? now(),
            ]);
            $n++;
        }

        return $n;
    }

    private function dropBangCuTrenSqlsrv(): void
    {
        if (! Schema::connection('sqlsrv')->hasTable('GiaoVien_Xe')) {
            return;
        }
        Schema::connection('sqlsrv')->drop('GiaoVien_Xe');
        $this->command?->warn('Đã xoá bảng cũ sqlsrv.GiaoVien_Xe (đã chuyển sang MANHLINH).');

        // Xoá record migrate pmgplx cũ nếu còn (tránh confuse).
        try {
            DB::connection('sqlsrv')->table('migrations')
                ->where('migration', '2026_12_01_140000_create_giao_vien_xe_table')
                ->delete();
        } catch (\Throwable) {
            // ignore
        }
    }
}
