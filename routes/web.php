<?php

use Illuminate\Support\Facades\Route;

Route::view('/{path?}', 'travel')->where('path', '(?!api(?:/|$)).*')->name('travel');
