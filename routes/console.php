<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('terna:admin {email} {--name=Administración UTH}', function (): int {
    $email = strtolower(trim($this->argument('email')));
    $password = $this->secret('Contraseña del administrador');
    $validation = Validator::make(['email' => $email, 'password' => $password], [
        'email' => ['required', 'email', 'unique:users,email'],
        'password' => ['required', Password::min(12)],
    ]);
    if ($validation->fails()) {
        $this->error($validation->errors()->first());

        return 1;
    }
    User::forceCreate(['name' => $this->option('name'), 'email' => $email, 'password' => Hash::make($password), 'role' => 'admin']);
    $this->info('Cuenta de administración creada.');

    return 0;
})->purpose('Crear una cuenta de administración para el sistema de graduación');
