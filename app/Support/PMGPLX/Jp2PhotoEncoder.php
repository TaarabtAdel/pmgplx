<?php

namespace App\Support\PMGPLX;

use RuntimeException;
use Symfony\Component\Process\Process;

final class Jp2PhotoEncoder
{
    private const WIDTH = 354;

    private const HEIGHT = 471;

    private const MAX_BYTES = 50 * 1024;

    /** @return array{width: int, height: int, bytes: int} */
    public function encode(string $sourcePath, string $outputPath): array
    {
        $profile = $this->srgbProfilePath();
        $workDir = storage_path('app/temp/jp2-encode/'.bin2hex(random_bytes(12)));
        if (! mkdir($workDir, 0755, true) && ! is_dir($workDir)) {
            throw new RuntimeException('Không tạo được thư mục xử lý ảnh tạm.');
        }

        $tiffPath = $workDir.'/photo.tif';
        $candidatePath = $workDir.'/photo.jp2';
        $profiledPath = $workDir.'/photo-profile.jp2';
        $imageMagickDir = base_path('bin/Image-Magick');
        $magickBinary = $this->resolveExecutable('magick', [
            base_path('bin/magick.exe'),
            base_path('bin/Image-Magick/magick.exe'),
        ]);
        $openJpegBinary = $this->resolveExecutable('opj_compress', [
            base_path('bin/opj_compress.exe'),
        ]);

        try {
            $resize = new Process([
                $magickBinary, $sourcePath,
                '-auto-orient',
                '-resize', self::WIDTH.'x'.self::HEIGHT.'^',
                '-gravity', 'center',
                '-extent', self::WIDTH.'x'.self::HEIGHT,
                '-alpha', 'remove',
                '-alpha', 'off',
                '-colorspace', 'sRGB',
                '-strip',
                '-profile', $profile,
                '-type', 'TrueColor',
                '-depth', '8',
                'TIFF:'.$tiffPath,
            ], null, is_dir($imageMagickDir) ? [
                'PATH' => $imageMagickDir.PATH_SEPARATOR.(getenv('PATH') ?: ''),
            ] : null);
            $resize->setTimeout(60)->mustRun();

            $rates = [6, 8, 10, 12, 15, 20, 25, 30, 40, 50, 64, 80];
            foreach ($rates as $rate) {
                @unlink($candidatePath);
                @unlink($profiledPath);
                $encode = new Process([
                    $openJpegBinary,
                    '-i', $tiffPath,
                    '-o', $candidatePath,
                    '-r', (string) $rate,
                    '-I',
                    '-threads', '2',
                ]);
                $encode->setTimeout(60)->mustRun();
                $this->embedIccProfile($candidatePath, $profile, $profiledPath);
                $bytes = filesize($profiledPath);
                if ($bytes !== false && $bytes <= self::MAX_BYTES) {
                    $directory = dirname($outputPath);
                    if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
                        throw new RuntimeException('Không tạo được thư mục lưu ảnh.');
                    }
                    if (! rename($profiledPath, $outputPath)) {
                        throw new RuntimeException('Không lưu được ảnh JP2.');
                    }

                    return ['width' => self::WIDTH, 'height' => self::HEIGHT, 'bytes' => $bytes];
                }
                @unlink($candidatePath);
                @unlink($profiledPath);
            }

            throw new RuntimeException('Không thể nén ảnh xuống dưới 50 KB.');
        } finally {
            @unlink($tiffPath);
            @unlink($candidatePath);
            @unlink($profiledPath);
            @rmdir($workDir);
        }
    }

    /** @param list<string> $candidates */
    private function resolveExecutable(string $command, array $candidates): string
    {
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return $command;
    }

    private function srgbProfilePath(): string
    {
        foreach ([
            '/usr/share/color/icc/colord/sRGB.icc',
            '/usr/share/color/icc/sRGB.icc',
            '/usr/share/color/icc/ghostscript/srgb.icc',
            'C:/Windows/System32/spool/drivers/color/sRGB Color Space Profile.icm',
        ] as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        throw new RuntimeException('Không tìm thấy ICC profile sRGB trên máy chủ.');
    }

    private function embedIccProfile(string $jp2Path, string $profilePath, string $outputPath): void
    {
        $jp2 = file_get_contents($jp2Path);
        $icc = file_get_contents($profilePath);
        if ($jp2 === false || $icc === false || $jp2 === '' || $icc === '') {
            throw new RuntimeException('Không đọc được ảnh JP2 hoặc ICC profile.');
        }

        $jp2Length = strlen($jp2);
        $offset = 0;
        $output = '';
        $foundHeader = false;
        while ($offset < $jp2Length) {
            [$boxLength, $headerLength, $boxType] = $this->readBoxHeader($jp2, $offset, $jp2Length);
            $box = substr($jp2, $offset, $boxLength);
            if ($boxType === 'jp2h') {
                $foundHeader = true;
                $headerPayload = substr($box, $headerLength);
                $headerPayload = $this->replaceColourSpecification($headerPayload, $icc);
                $box = pack('N', strlen($headerPayload) + 8).'jp2h'.$headerPayload;
            }
            $output .= $box;
            $offset += $boxLength;
        }

        if (! $foundHeader || file_put_contents($outputPath, $output, LOCK_EX) !== strlen($output)) {
            throw new RuntimeException('Không thể nhúng ICC profile vào ảnh JP2.');
        }
    }

    private function replaceColourSpecification(string $payload, string $icc): string
    {
        $length = strlen($payload);
        $offset = 0;
        $output = '';
        $foundColour = false;
        $iccBox = pack('N', strlen($icc) + 11).'colr'."\x02\x00\x00".$icc;

        while ($offset < $length) {
            [$boxLength, $headerLength, $boxType] = $this->readBoxHeader($payload, $offset, $length);
            $box = substr($payload, $offset, $boxLength);
            if ($boxType === 'colr') {
                if (! $foundColour) {
                    $output .= $iccBox;
                    $foundColour = true;
                }
            } else {
                $output .= $box;
            }
            $offset += $boxLength;
        }

        if (! $foundColour) {
            throw new RuntimeException('Không tìm thấy color specification box trong JP2.');
        }

        return $output;
    }

    /** @return array{int, int, string} */
    private function readBoxHeader(string $binary, int $offset, int $boundary): array
    {
        if ($boundary - $offset < 8) {
            throw new RuntimeException('Cấu trúc box JP2 không hợp lệ.');
        }

        $shortLength = unpack('Nlength', substr($binary, $offset, 4))['length'];
        $boxType = substr($binary, $offset + 4, 4);
        $headerLength = 8;
        if ($shortLength === 1) {
            if ($boundary - $offset < 16) {
                throw new RuntimeException('Cấu trúc extended box JP2 không hợp lệ.');
            }
            $parts = unpack('Nhigh/Nlow', substr($binary, $offset + 8, 8));
            $boxLength = $parts['high'] * 4294967296 + $parts['low'];
            $headerLength = 16;
        } else {
            $boxLength = $shortLength === 0 ? $boundary - $offset : $shortLength;
        }

        if ($boxLength < $headerLength || $offset + $boxLength > $boundary) {
            throw new RuntimeException('Độ dài box JP2 không hợp lệ.');
        }

        return [(int) $boxLength, $headerLength, $boxType];
    }
}