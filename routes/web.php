<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (TERKUNCI PASCA FASE 0)
|--------------------------------------------------------------------------
| Jangan ubah file ini di branch fitur. Setiap anggota hanya mengedit
| file route miliknya masing-masing untuk mencegah konflik merge.
*/

Route::redirect('/', '/katalog');

require __DIR__.'/web_auth.php';
require __DIR__.'/web_buyer.php';
require __DIR__.'/web_seller_admin.php';
