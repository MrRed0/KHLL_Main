<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Publieke routes
Route::get('/', fn() => Inertia::render('public/Home'))->name('Home');
Route::get('/HarmonieLentekrans', fn() => Inertia::render('public/HarmonieLentekrans'))->name('harmonieLentekrans');
Route::get('/OpleidingsOrkest', fn() => Inertia::render('public/OpleidingsOrkest'))->name('opleidingsOrkest');
Route::get('/Contact', fn() => Inertia::render('public/Contact'))->name('contact');
Route::get('/login', fn() => Inertia::render('public/Login'))->name('login');

//privacy policy route
Route::get('/Privacy', fn() => Inertia::render('public/Juridisch/Privacy'))->name('privacy');
Route::get('/Disclaimer', fn() => Inertia::render('public/Juridisch/Disclaimer'))->name('disclaimer');


// Agenda routes
Route::get('/Agenda', fn() => Inertia::render('public/Agenda'))->name('agenda');
Route::get('/Agenda/{id}', fn() => Inertia::render('public/AgendaDetail'))->name('agenda.detail');

// Admin routes (beschermd)
Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
    Route::get('/', fn() => Inertia::render('private/Dashboard'))->name('dashboard');
    Route::get('/Components', fn() => Inertia::render('private/Components'))->name('components');
    Route::get('/Agenda', fn() => Inertia::render('private/Agenda'))->name('admin.agenda');
    Route::get('/Information', fn() => Inertia::render('private/Informatie'))->name('admin.information');
    Route::get('/Users', fn() => Inertia::render('private/Users'))->name('admin.users')->middleware('admin');
    Route::get('/Components', fn() => Inertia::render('private/Components'))->name('admin.components')->middleware('admin');
});
