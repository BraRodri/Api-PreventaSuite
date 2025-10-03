<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

//Iniciar Sesión
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function() {

    //Cerrar Sesión
    Route::controller(AuthController::class)
        ->group(function () {
        Route::get('/me', 'me');
        Route::post('/logout', 'logout');
        Route::post('/logout-all', 'logoutAll');
        Route::post('/post/update/profile', 'updateProfile');
    });

    //usuarios
    Route::controller(UserController::class)
        ->prefix('/users')->group(function () {
        Route::post('/post/save', 'save')->middleware('permission:Crear Usuarios');
        Route::get('/get/all', 'all')->middleware('permission:Ver Usuarios');
        Route::get('/get/data/{id}', 'getData')->middleware('permission:Editar Usuarios');
        Route::post('/post/update', 'update')->middleware('permission:Editar Usuarios');
        Route::get('/get/delete/{id}', 'delete')->middleware('permission:Eliminar Usuarios');
    });

    #Roles y Permisos
    Route::controller(RolesController::class)
    ->prefix('/roles-and-permissions')->group(function () {
        Route::post('/post/save', 'save')->middleware('permission:Crear Roles');
        Route::get('/get/all', 'all')->middleware('permission:Ver Roles y Permisos');
        Route::get('/get/data/{id}', 'getData')->middleware('permission:Editar Roles');
        Route::post('/post/update', 'update')->middleware('permission:Editar Roles');
        Route::get('/get/delete/{id}', 'delete')->middleware('permission:Eliminar Roles');

        Route::get('/get/load-select', 'loadSelect');
        Route::get('/get/permissions/list', 'permissionsList');
    });

});
