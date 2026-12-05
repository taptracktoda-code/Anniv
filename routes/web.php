<?php

use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\AnniversaryController as Anniversary;
use Illuminate\Support\Facades\Route;

Route::get('/', [Anniversary::class, 'show'])->name('home');
Route::get('/access', [Anniversary::class, 'access'])->name('access');
Route::post('/access', [Anniversary::class, 'verify'])->middleware('throttle:6,1');
Route::get('/invitation/revision', [Anniversary::class, 'revision'])->name('invitation.revision');
Route::get('/invitation/session', [Anniversary::class, 'sessionToken'])->middleware('throttle:20,1')->name('invitation.session');
Route::post('/invitation/accept', [Anniversary::class, 'accept'])->middleware('throttle:20,1')->block()->name('accept');
Route::post('/invitation/date-rsvp', [Anniversary::class, 'acceptDate'])->middleware('throttle:20,1')->block()->name('date-rsvp');
Route::post('/invitation/gift/{id}', [Anniversary::class, 'gift'])->whereNumber('id')->middleware('throttle:20,1')->block()->name('gift');
Route::post('/invitation/replay', [Anniversary::class, 'replay'])->middleware('throttle:20,1')->block()->name('replay');
Route::get('/media/{type}/{id}/{field}', [Anniversary::class, 'media'])->whereNumber('id')->name('media');

Route::prefix('admin')->group(function () {
    Route::get('login', [Admin::class, 'loginForm'])->middleware('guest')->name('login');
    Route::post('login', [Admin::class, 'login'])->middleware(['guest', 'throttle:6,1']);
    Route::middleware('auth')->name('admin.')->group(function () {
        Route::post('logout', [Admin::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/dashboard');
        Route::get('dashboard', [Admin::class, 'dashboard'])->name('dashboard');
        Route::put('date-invitation', [Admin::class, 'saveDateInvitation'])->name('date-invitation.update');
        foreach (['features', 'profile', 'acceptances', 'preview'] as $action) {
            Route::get($action, [Admin::class, $action])->name($action);
        }
        Route::put('features', [Admin::class, 'saveFeatures']);
        Route::put('profile', [Admin::class, 'saveProfile']);
        Route::delete('acceptances', [Admin::class, 'resetAcceptances']);
        Route::get('{module}', [Admin::class, 'index'])->name('index');
        Route::get('{module}/create', [Admin::class, 'edit'])->name('create');
        Route::post('{module}', [Admin::class, 'save'])->name('store');
        Route::post('{module}/reorder', [Admin::class, 'reorder'])->name('reorder');
        Route::get('{module}/{id}/edit', [Admin::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('{module}/{id}', [Admin::class, 'save'])->whereNumber('id')->name('update');
        Route::delete('{module}/{id}', [Admin::class, 'delete'])->whereNumber('id')->name('delete');
    });
});
