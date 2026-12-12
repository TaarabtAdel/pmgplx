<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Support\PMGPLX\Jp2PhotoEncoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ChuyenDoiAnhController extends Controller
{
    private const OUTPUT_WIDTH = 354;
    private const OUTPUT_HEIGHT = 471;

    public function create(): View
    {
        return view('DaoTao.cong-cu-nhap.chuyen-doi-anh');
    }

    public function convert(Request $request, Jp2PhotoEncoder $encoder): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'cropped_image' => ['required', 'string'],
        ]);

        $base64 = $request->input('cropped_image');
        if (! preg_match('/^data:image\/png;base64,(.+)$/s', $base64, $matches)) {
            return response()->json(['message' => 'Dữ liệu ảnh cắt không hợp lệ.'], 422);
        }

        $binary = base64_decode($matches[1], true);
        if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
            return response()->json(['message' => 'Ảnh cắt quá lớn hoặc không hợp lệ.'], 422);
        }

        $directory = storage_path('app/temp/chuyen-doi-anh/'.bin2hex(random_bytes(12)));
        if (! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return response()->json(['message' => 'Không tạo được thư mục xử lý ảnh.'], 500);
        }

        $sourcePath = $directory.'/source.png';
        $jp2Path = $directory.'/photo.jp2';

        try {
            if (file_put_contents($sourcePath, $binary, LOCK_EX) === false) {
                throw new \RuntimeException('Không lưu được ảnh cắt tạm.');
            }

            $imageSize = @getimagesize($sourcePath);
            if ($imageSize === false || $imageSize[0] !== self::OUTPUT_WIDTH || $imageSize[1] !== self::OUTPUT_HEIGHT) {
                throw new \RuntimeException('Khung ảnh đầu ra phải là 354 x 471 pixel.');
            }

            $result = $encoder->encode($sourcePath, $jp2Path);
            $jp2 = file_get_contents($jp2Path);
            if ($jp2 === false) {
                throw new \RuntimeException('Không đọc được ảnh JP2.');
            }

            $name = trim($request->input('name'));
            $name = preg_replace('/[^A-Za-z0-9._-]+/u', '-', $name) ?: 'anh';
            $name = trim($name, '.-');

            return response()->json([
                'jp2_name' => $name.'.jp2',
                'jp2_base64' => base64_encode($jp2),
                'width' => $result['width'],
                'height' => $result['height'],
                'bytes' => $result['bytes'],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Không chuyển đổi được sang JP2: '.$exception->getMessage(),
            ], 422);
        } finally {
            @unlink($sourcePath);
            @unlink($jp2Path);
            @rmdir($directory);
        }
    }
}
