<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_replaces_a_teacher_password_and_the_teacher_can_sign_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher', 'password' => 'PreviousExample42']);
        $newPassword = 'NuevaContraseña42';
        $url = "/docentes/{$teacher->id}/contrasena";

        $this->actingAs($admin)->from('/docentes')->patch($url, [
            'password' => $newPassword,
        ])->assertRedirect('/docentes')->assertSessionHas('notice', 'Contraseña del docente actualizada.');

        $teacher->refresh();
        $this->assertTrue(Hash::check($newPassword, $teacher->password));
        $this->assertSame('teacher', $teacher->role);
        $this->get('/docentes')->assertOk()->assertDontSee($teacher->password)->assertDontSee($newPassword);

        $this->post('/salir')->assertRedirect('/ingresar');
        Auth::forgetGuards();

        $this->from('/ingresar')->post('/ingresar', [
            'email' => $teacher->email,
            'password' => 'PreviousExample42',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/ingresar', [
            'email' => $teacher->email,
            'password' => $newPassword,
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_password_changes_are_restricted_and_validate_the_new_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $originalHash = $teacher->password;
        $url = "/docentes/{$teacher->id}/contrasena";
        $valid = ['password' => 'AnotherExample42'];

        $this->patch($url, $valid)->assertRedirect('/ingresar');
        $this->actingAs($teacher)->patch($url, $valid)->assertForbidden();
        $this->actingAs($admin)->patch("/docentes/{$admin->id}/contrasena", $valid)->assertNotFound();

        foreach (['short', str_repeat('ñ', 37)] as $invalid) {
            $this->from('/docentes')->patch($url, ['password' => $invalid])
                ->assertRedirect('/docentes')
                ->assertSessionHasErrors('password')
                ->assertSessionMissing('_old_input.password');
        }

        $this->assertSame($originalHash, $teacher->fresh()->password);
    }
}
