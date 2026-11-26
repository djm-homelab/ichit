<?php

use App\Livewire\ClubApp;
use Illuminate\Support\Facades\Route;

Route::get('/', ClubApp::class)->name('home');
