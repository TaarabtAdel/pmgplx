<?php

namespace App\Console\Commands;

use App\Support\QldtOto\GiayXacNhanHoanThanhDocx;
use Illuminate\Console\Command;
use PhpOffice\PhpWord\TemplateProcessor;

class BuildGiayXacNhanHoanThanhTemplate extends Command
{
    protected $signature = 'qldtoto:build-giay-xac-nhan-hoan-thanh-template';

    protected $description = 'Tạo giay-xac-nhan-hoan-thanh.docx (placeholder PhpWord) từ mẫu gốc';

    public function handle(): int
    {
        try {
            $path = GiayXacNhanHoanThanhDocx::buildTemplate();
            $vars = (new TemplateProcessor($path))->getVariables();
            $this->info('Đã ghi: '.$path);
            $this->line('Biến mẫu: '.implode(', ', array_unique($vars)));

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
