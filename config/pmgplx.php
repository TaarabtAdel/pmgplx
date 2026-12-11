<?php

return [
  /*
   * Ảnh GPLX: đường dẫn UNC từ PM + thư mục đọc được trên server PHP (mount share).
   */
    'anh' => [
        'unc_prefix' => env('GPLX_ANH_UNC_PREFIX', '\\\\192.168.1.212\\ANH GPLX'),
        /** Prefix Windows trên DuongDanAnh (vd. C:\GPLX\CSDT\...). */
        'windows_prefix' => env('GPLX_ANH_WINDOWS_PREFIX', 'C:\\GPLX'),
        'local_root' => env('GPLX_ANH_LOCAL_ROOT', env('GPLX_ANH_UPLOAD_ROOT', storage_path('app/gplx'))),
        'upload_root' => env('GPLX_ANH_UPLOAD_ROOT', env('GPLX_ANH_LOCAL_ROOT', storage_path('app/gplx'))),
    ],

    /** PMGPLX bản cũ: 5 ký tự đầu MaKH / MaDK (vd. 44007 ↔ 45003). */
    'ban_cu' => [
        'ma_csdt_prefix' => env('GPLX_BAN_CU_MA_CSDT_PREFIX', '45003'),
    ],
];
