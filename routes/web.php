<?php


use App\Http\Controllers\InstitutionalNoticeController;
use App\Http\Controllers\Permissions\PermissionController;
use App\Http\Controllers\Roles\RoleController;
use App\Http\Controllers\Users\UserController;
use App\Http\Middleware\CheckIfActive;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // return view('welcome');
    return view('auth.login');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/aviso-institucional', [InstitutionalNoticeController::class, 'show'])
        ->name('institutional-notice.show');
    Route::post('/aviso-institucional/aceptar', [InstitutionalNoticeController::class, 'accept'])
        ->name('institutional-notice.accept');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    CheckIfActive::class,
    'institutional-notice.accepted',
])->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

        Route::group(['middleware' => ['role:Tecnologías|SuperAdmin']], function () {
            //Rutas de Usuarios
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::get('/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
            // Rutas de Permisos
            Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
            Route::get('/permissions/create', [PermissionController::class, 'create'])->name('permissions.create');
            Route::get('/permissions/{id}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');
            Route::put('/permissions/{id}', [PermissionController::class, 'update'])->name('permissions.update');
        });

        // Rutas de Roles: autorización granular mediante permisos.
        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.index')
            ->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])
            ->middleware('permission:roles.create')
            ->name('roles.create');
        Route::get('/roles/{id}/edit', [RoleController::class, 'edit'])
            ->middleware('permission:roles.edit')
            ->name('roles.edit');
        Route::get('/roles/manage', [RoleController::class, 'manage'])
            ->middleware('permission:roles.manage')
            ->name('roles.manage');
        
            require __DIR__.'/human.php';
            require __DIR__.'/medical.php';
            require __DIR__.'/socioeconomic.php';
            require __DIR__.'/material.php';

});
