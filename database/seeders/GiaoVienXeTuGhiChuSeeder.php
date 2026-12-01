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
 * Tạo bảng GiaoVien_Xe (nếu chưa) + chuyển biển số từ GiaoVien.GhiChu sang bảng phụ, rồi xoá GhiChu.
 *
 *   php artisan migrate --path=database/migrations/pmgplx
 *   php artisan db:seed --class=GiaoVienXeTuGhiChuSeeder --force
 */
class GiaoVienXeTuGhiChuSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('GiaoVien_Xe')) {
            Artisan::call('migrate', [
                '--path' => 'database/migrations/pmgplx',
                '--force' => true,
            ]);
            $this->command?->info(trim(Artisan::output()));
        }

        if (! Schema::hasTable('GiaoVien_Xe')) {
            throw new \RuntimeException('Chưa có bảng GiaoVien_Xe — chạy migrate --path=database/migrations/pmgplx trước.');
        }

        $xeHopLe = XeTap::query()->pluck('BienSoXe')->map(fn ($b) => (string) $b)->flip();

        $rows = GiaoVien::query()
            ->whereNotNull('GhiChu')
            ->where('GhiChu', '!=', '')
            ->get(['MaGV', 'GhiChu']);

        $inserted = 0;
        $skipped = 0;
        $cleared = 0;

        DB::transaction(function () use ($rows, $xeHopLe, &$inserted, &$skipped, &$cleared): void {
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
        });

        $this->command?->info("GiaoVien_Xe: thêm {$inserted} dòng; xoá GhiChu {$cleared} GV; bỏ qua {$skipped} (biển không hợp lệ).");
    }
}
