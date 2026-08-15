<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Home', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

use App\Http\Controllers\RoomController;

Route::middleware(['auth'])->group(function () {
    Route::get('/salles', [RoomController::class, 'index'])->name('salles.index');

    Route::post('/salles', [RoomController::class, 'store'])->name('salles.store');
    Route::put('/salles/{salle}', [RoomController::class, 'update'])->name('salles.update');
    Route::delete('/salles/{salle}', [RoomController::class, 'destroy'])->name('salles.destroy');

    // create/edit routes optionnels (Inertia modal peut s’en servir)
    Route::get('/salles/create', [RoomController::class, 'create'])->name('salles.create');
    Route::get('/salles/{salle}/edit', [RoomController::class, 'edit'])->name('salles.edit');
});

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\IcsController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\VoteController;

Route::middleware(['auth'])->group(function () {
    Route::get('/reunions/create', [MeetingController::class, 'create'])->name('reunions.create');
    Route::post('/reunions', [MeetingController::class, 'store'])->name('reunions.store');
    Route::get('/reunions/users', [MeetingController::class, 'getUsers'])->name('reunions.users');
    Route::post('/reunions/{meeting}/publish', [MeetingController::class, 'publish'])->name('reunions.publish');
    Route::get('/reunions/{meeting}/vote', [VoteController::class, 'index'])->name('reunions.vote');
    Route::post('/reunions/{meeting}/vote', [VoteController::class, 'store'])->name('reunions.vote.store');
    Route::put('/reunions/{meeting}/vote', [VoteController::class, 'update'])->name('reunions.vote.update');
    Route::get('/reunions/{meeting}/confirm', [MeetingController::class, 'confirmPage'])->name('reunions.confirm.page');
    Route::post('/reunions/{meeting}/confirm', [MeetingController::class, 'confirm'])->name('reunions.confirm');
    Route::get('/reunions/{meeting}/download-ics', [IcsController::class, 'download'])->name('reunions.download-ics');

    // Attachments
    Route::get('/reunions/{meeting}/attachments', [AttachmentController::class, 'index'])->name('attachments.index');
    Route::post('/reunions/{meeting}/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
});

use App\Http\Controllers\UserController;

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

require __DIR__.'/auth.php';
