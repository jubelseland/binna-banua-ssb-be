<?php

use App\Livewire\Form;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');

Route::get('form', Form::class);

Route::redirect('login-redirect', 'login')->name('login');
