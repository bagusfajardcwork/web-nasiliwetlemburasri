<?php

// use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\ModulController;
use App\Http\Controllers\Api\V1\ReferensiController;
use App\Http\Controllers\Api\V1\SelectizeController;
use App\Http\Controllers\Api\V1\ProdukController;

// AUTH
Route::prefix('v1/auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// API V1
Route::prefix('v1')
    ->middleware('auth:sanctum')
    ->group(function () {

        // USERS
        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.read');

        Route::get('/users/{id}', [UserController::class, 'show'])
            ->middleware('permission:users.read');

        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.create');

        Route::put('/users/{id}', [UserController::class, 'update'])
            ->middleware('permission:users.update');

        Route::delete('/users/{id}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete');

        // ROLES
        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.read');
        Route::get('/roles_paging', [RoleController::class, 'roles_paging'])
            ->middleware('permission:roles.read');
        Route::get('/roles/{id}', [RoleController::class, 'show'])
            ->middleware('permission:roles.read');

        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.create');

        Route::put('/roles/{id}', [RoleController::class, 'update'])
            ->middleware('permission:roles.update');

        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.delete');

        // PERMISSIONS
        Route::get('/permissions', [PermissionController::class, 'index'])
            ->middleware('permission:permissions.read');

        Route::get('/permissions_paging', [PermissionController::class, 'permissions_paging'])
            ->middleware('permission:permissions.read');

        Route::get('/permissions/{id}', [PermissionController::class, 'show'])
            ->middleware('permission:permissions.read');

        Route::post('/permissions', [PermissionController::class, 'store'])
            ->middleware('permission:permissions.create');

        Route::put('/permissions/{id}', [PermissionController::class, 'update'])
            ->middleware('permission:permissions.update');

        Route::delete('/permissions/{id}', [PermissionController::class, 'destroy'])
            ->middleware('permission:permissions.delete');

        // MODUL
        Route::get('/moduls', [ModulController::class, 'index'])
            ->middleware('permission:modul.read');

        Route::get('/moduls_paging', [ModulController::class, 'moduls_paging'])
            ->middleware('permission:modul.read');

        Route::get('/moduls/{id}', [ModulController::class, 'show'])
            ->middleware('permission:modul.read');

        Route::post('/moduls', [ModulController::class, 'store'])
            ->middleware('permission:modul.create');

        Route::put('/moduls/{id}', [ModulController::class, 'update'])
            ->middleware('permission:modul.update');

        Route::delete('/moduls/{id}', [ModulController::class, 'destroy'])
            ->middleware('permission:modul.delete');

        // REFERENSI
        Route::get('/referensi', [ReferensiController::class, 'index'])
            ->middleware('permission:referensi.read');

        Route::get('/referensi_paging', [ReferensiController::class, 'referensi_paging'])
            ->middleware('permission:referensi.read');

        // KATEGORI PRODUK (referensi jenis = 2)
        // WAJIB didaftarkan SEBELUM /referensi/{id} agar tidak tertangkap sebagai {id}.
        Route::get('/referensi/kategori-produk', [ReferensiController::class, 'kategoriProdukTree'])
            ->middleware('permission:produk.read');

        Route::get('/referensi/kategori-produk/flat', [ReferensiController::class, 'kategoriProdukFlat'])
            ->middleware('permission:produk.read');

        Route::post('/referensi/kategori-produk', [ReferensiController::class, 'storeKategoriProduk'])
            ->middleware('permission:produk.create');

        Route::put('/referensi/kategori-produk/reorder', [ReferensiController::class, 'reorderKategoriProduk'])
            ->middleware('permission:produk.update');

        Route::put('/referensi/kategori-produk/{id}', [ReferensiController::class, 'updateKategoriProduk'])
            ->whereNumber('id')
            ->middleware('permission:produk.update');

        Route::delete('/referensi/kategori-produk/{id}', [ReferensiController::class, 'destroyKategoriProduk'])
            ->whereNumber('id')
            ->middleware('permission:produk.delete');

        Route::get('/referensi/{id}', [ReferensiController::class, 'show'])
            ->middleware('permission:referensi.read');

        Route::post('/referensi', [ReferensiController::class, 'store'])
            ->middleware('permission:referensi.create');

        Route::put('/referensi/{id}', [ReferensiController::class, 'update'])
            ->middleware('permission:referensi.update');

        Route::delete('/referensi/{id}', [ReferensiController::class, 'destroy'])
            ->middleware('permission:referensi.delete');

        Route::get('/jenis_referensi_paging/{jenis_referensi}', [ReferensiController::class, 'jenis_referensi_paging'])
            ->middleware('permission:referensi.read');

        // PRODUK
        Route::get('/produk', [ProdukController::class, 'index'])
            ->middleware('permission:produk.read');

        Route::get('/produk/{id}', [ProdukController::class, 'show'])
            ->whereNumber('id')
            ->middleware('permission:produk.read');

        Route::post('/produk', [ProdukController::class, 'store'])
            ->middleware('permission:produk.create');

        Route::put('/produk/{id}', [ProdukController::class, 'update'])
            ->whereNumber('id')
            ->middleware('permission:produk.update');

        Route::delete('/produk/{id}', [ProdukController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware('permission:produk.delete');

        // PRODUK - GAMBAR DETAIL
        Route::post('/produk/{id}/gambar', [ProdukController::class, 'storeGambar'])
            ->whereNumber('id')
            ->middleware('permission:produk.update');

        Route::delete('/produk/{id}/gambar/{gambarId}', [ProdukController::class, 'destroyGambar'])
            ->whereNumber(['id', 'gambarId'])
            ->middleware('permission:produk.update');

        // PRODUK - VARIAN
        Route::post('/produk/{id}/varian', [ProdukController::class, 'storeVarian'])
            ->whereNumber('id')
            ->middleware('permission:produk.update');

        Route::put('/produk/{id}/varian/{varianId}', [ProdukController::class, 'updateVarian'])
            ->whereNumber(['id', 'varianId'])
            ->middleware('permission:produk.update');

        Route::delete('/produk/{id}/varian/{varianId}', [ProdukController::class, 'destroyVarian'])
            ->whereNumber(['id', 'varianId'])
            ->middleware('permission:produk.update');

        // SELECTIZE (pusat data untuk dropdown/selectize)
        Route::prefix('selectize')->group(function () {
            Route::get('/modul', [SelectizeController::class, 'modulOptions'])
                ->middleware('permission:modul.read');

            Route::get('/referensi/{jenis}', [SelectizeController::class, 'referensiOptions'])
                ->whereNumber('jenis')
                ->middleware('permission:referensi.read');
        });
    });