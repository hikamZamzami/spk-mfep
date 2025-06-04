<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\PerhitunganController as AdminPerhitunganController; 
use App\Http\Controllers\User\DashboardController as UserDashboard;
use App\Http\Controllers\User\PerhitunganController as UserPerhitungan;




/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


Route::get('/', function () {
    if (Auth::check()) {
        if (Auth::user()->role === 'admin') {
            return redirect('/admin/dashboard');
        } elseif (Auth::user()->role === 'user') {
            return redirect('/user/dashboard');
        }
    }

    return redirect()->route('login');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminDashboard::class, 'index']);
});

Route::prefix('admin')->middleware(['auth', 'role:admin'])->name('admin.')->group(function () {
    Route::resource('users', App\Http\Controllers\Admin\UserController::class);
    Route::resource('perhitungan', App\Http\Controllers\Admin\PerhitunganController::class);
    Route::get('/perhitungan/{id}/cetak-hasil', [AdminPerhitunganController::class, 'cetakHasilPdf'])->name('perhitungan.cetakHasil');
});

Route::middleware(['auth', 'role:user'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', [UserDashboard::class, 'index'])->name('dashboard');
    Route::get('/input', [App\Http\Controllers\User\PerhitunganController::class, 'inputList'])->name('perhitungan.input');
    Route::post('/input/{id}', [App\Http\Controllers\User\PerhitunganController::class, 'store'])->name('perhitungan.store');
    Route::get('/perhitungan/{id}/kriteria', [UserPerhitungan::class, 'getKriteria'])->name('perhitungan.kriteria');
    Route::get('/lihat-perhitungan', [UserPerhitungan::class, 'index'])->name('perhitungan.index');
    Route::get('/lihat-perhitungan/{id}/cetak', [UserPerhitungan::class, 'cetakPdf'])->name('perhitungan.cetak');
});




