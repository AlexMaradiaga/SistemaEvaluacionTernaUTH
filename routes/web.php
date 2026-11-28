<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExpedientController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

Route::middleware('guest')->group(function (): void {
    Route::get('/ingresar', fn () => Inertia::render('Login'))->name('login');
    Route::post('/ingresar', function (Request $request) {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $credentials['email'] = strtolower($credentials['email']);
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña son incorrectos.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    })->middleware('throttle:8,1');
});

Route::middleware(['auth', 'cache.headers:private;no_store'])->group(function (): void {
    Route::post('/salir', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    });
    Route::get('/', [ExpedientController::class, 'index'])->name('home');
    Route::get('/docentes', [ExpedientController::class, 'teachers']);
    Route::post('/docentes', [ExpedientController::class, 'createTeacher']);
    Route::patch('/docentes/{teacher}/contrasena', [ExpedientController::class, 'updateTeacherPassword']);
    Route::post('/expedientes', [ExpedientController::class, 'create']);
    Route::patch('/expedientes/{expedient}', [ExpedientController::class, 'update']);
    Route::get('/expedientes/{expedient}', [ExpedientController::class, 'show'])->name('expedients.show');
    Route::post('/expedientes/{expedient}/asesorias/{role}', [ExpedientController::class, 'saveSession']);
    Route::patch('/expedientes/{expedient}/asesorias/{role}/{session}', [ExpedientController::class, 'saveSession']);
    Route::put('/expedientes/{expedient}/evaluaciones/{role}', [ExpedientController::class, 'saveEvaluation']);
    Route::get('/expedientes/{expedient}/documentos/{role}/{format}', [DocumentController::class, 'download']);
    Route::post('/expedientes/{expedient}/documentos/{role}/{format}', [DocumentController::class, 'publish']);
});
