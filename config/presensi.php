<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas Edit Absensi
    |--------------------------------------------------------------------------
    |
    | Menentukan batas waktu seorang guru dapat mengubah absensi yang
    | telah dicatatnya. Format: 'end_of_day' (sampai pukul 23:59:59 hari yang sama)
    | atau jumlah menit tertentu (integer).
    |
    */
    'batas_edit_absensi' => 'end_of_day',

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting Login
    |--------------------------------------------------------------------------
    |
    | Jumlah percobaan login gagal maksimum sebelum akun dikunci sementara,
    | dan durasi penguncian dalam hitungan menit.
    |
    */
    'rate_limit_attempts' => 5,
    'rate_limit_decay_minutes' => 1,
];
