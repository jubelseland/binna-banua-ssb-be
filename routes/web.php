<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');

Route::redirect('login-redirect', 'login')->name('login');
