<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Alamat proxy yang dipercaya untuk membaca X-Forwarded-For/Proto/Host.
    | Pisahkan dengan koma, atau "*" untuk memercayai semua. Kosong = tidak ada
    | proxy yang dipercaya (perilaku sebelum upgrade). Dibaca dari config agar
    | tetap berfungsi setelah `php artisan config:cache`.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') === '*'
        ? '*'
        : array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        ))),

];
