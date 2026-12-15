<?php

return [
    // Secara default scheduler NONAKTIF agar tidak mengubah beban server tiba-tiba.
    // Tambahkan NOCTURNE_SCHEDULE_REBUILD=true ke .env jika sudah siap.
    'schedule_rebuild' => (bool) env('NOCTURNE_SCHEDULE_REBUILD', false),
    'schedule_timezone' => env('NOCTURNE_SCHEDULE_TZ', 'Asia/Jakarta'),
];
