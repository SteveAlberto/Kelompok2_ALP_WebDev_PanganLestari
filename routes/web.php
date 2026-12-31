<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/katalog');

require __DIR__.'/web_auth.php';
require __DIR__.'/web_buyer.php';
require __DIR__.'/web_seller_admin.php';
