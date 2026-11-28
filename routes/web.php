<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::get('/inicio', fn() => Inertia::render('Inicio'))
        ->name('inicio');

    Route::get('/perfil', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])
        ->name('profile.update');

    // Usuarios
    Route::get('/usuarios', [UserController::class, 'index'])
        ->name('usuarios.index')->middleware('can:usuarios.ver');
    Route::post('/usuarios', [UserController::class, 'store'])
        ->name('usuarios.store')->middleware('can:usuarios.crear');
    Route::put('/usuarios/{user}', [UserController::class, 'update'])
        ->name('usuarios.update')->middleware('can:usuarios.editar');
    Route::patch('/usuarios/{user}/estado', [UserController::class, 'toggleEstado'])
        ->name('usuarios.estado')->middleware('can:usuarios.estado');
    Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])
        ->name('usuarios.destroy')->middleware('can:usuarios.eliminar');

    // Roles
    Route::get('/roles', [RoleController::class, 'index'])
        ->name('roles.index')->middleware('can:roles.ver');
    Route::post('/roles', [RoleController::class, 'store'])
        ->name('roles.store')->middleware('can:roles.crear');
    Route::put('/roles/{role}', [RoleController::class, 'update'])
        ->name('roles.update')->middleware('can:roles.editar');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
        ->name('roles.destroy')->middleware('can:roles.eliminar');
});

require __DIR__ . '/auth.php';