<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AlternativaInversion;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolesUsuariosPermisosTest extends TestCase
{
    public function test_economista_tiene_crud_completo_de_alternativas_y_no_ve_panel_admin(): void
    {
        $economista = User::where('email', 'economista@4seasons.com')->firstOrFail();
        $empresa = Empresa::firstOrFail();

        // No ve el botón "Panel admin" en dashboard ni en reemplazo
        $this->actingAs($economista)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Panel admin');

        $this->actingAs($economista)
            ->get(route('reemplazo'))
            ->assertOk()
            ->assertDontSee('Panel admin');

        // Bloqueado en rutas exclusivas de admin
        $this->actingAs($economista)->get(route('admin.index'))->assertForbidden();
        $this->actingAs($economista)->get(route('admin.usuarios.index'))->assertForbidden();

        // Puede listar alternativas
        $this->actingAs($economista)
            ->get(route('admin.alternativas.index'))
            ->assertOk()
            ->assertSee('Nueva alternativa');

        // Puede crear, editar y eliminar una alternativa
        $nombre = 'Alternativa Test Economista ' . uniqid();
        $this->actingAs($economista)
            ->post(route('admin.alternativas.store'), [
                'empresa_id' => $empresa->id,
                'nombre' => $nombre,
                'descripcion' => 'Prueba de permisos economista',
                'inversion_inicial' => 500,
                'costo_operativo_anual' => 200,
                'ingreso_anual' => 450,
                'vida_util_anios' => 4,
                'valor_salvamento' => 50,
                'tasa_tmar' => 12,
                'porcentaje_sensibilidad' => 10,
            ])
            ->assertRedirect();

        $alt = AlternativaInversion::where('nombre', $nombre)->firstOrFail();

        $this->actingAs($economista)
            ->get(route('admin.alternativas.edit', $alt))
            ->assertOk()
            ->assertSee($nombre);

        $this->actingAs($economista)
            ->put(route('admin.alternativas.update', $alt), [
                'empresa_id' => $empresa->id,
                'nombre' => $nombre . ' Editada',
                'descripcion' => 'Actualizada por economista',
                'inversion_inicial' => 550,
                'costo_operativo_anual' => 210,
                'ingreso_anual' => 480,
                'vida_util_anios' => 4,
                'valor_salvamento' => 50,
                'tasa_tmar' => 12,
                'porcentaje_sensibilidad' => 10,
            ])
            ->assertRedirect(route('admin.alternativas.edit', $alt));

        $this->actingAs($economista)
            ->delete(route('admin.alternativas.destroy', $alt))
            ->assertRedirect(route('admin.alternativas.index'));

        $this->assertDatabaseMissing('alternativas_inversion', ['id' => $alt->id]);
    }

    public function test_admin_puede_gestionar_usuarios_pero_no_eliminarse_a_si_mismo(): void
    {
        $admin = User::where('email', 'admin@4seasons.com')->firstOrFail();

        // Admin sí ve "Panel admin" en dashboard y enlace Usuarios
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panel admin');

        $this->actingAs($admin)
            ->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee($admin->email);

        $emailPrueba = 'qa_' . uniqid() . '@4seasons.com';

        // Crear usuario
        $this->actingAs($admin)
            ->post(route('admin.usuarios.store'), [
                'name' => 'Usuario QA',
                'email' => $emailPrueba,
                'role' => UserRole::CONTADOR->value,
                'password' => 'clave1234',
                'password_confirmation' => 'clave1234',
            ])
            ->assertRedirect(route('admin.usuarios.index'));

        $creado = User::where('email', $emailPrueba)->firstOrFail();
        $this->assertSame(UserRole::CONTADOR, $creado->role);

        // Editar sin cambiar contraseña
        $this->actingAs($admin)
            ->put(route('admin.usuarios.update', $creado), [
                'name' => 'Usuario QA Actualizado',
                'email' => $emailPrueba,
                'role' => UserRole::ECONOMISTA->value,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.usuarios.index'));

        $creado->refresh();
        $this->assertSame('Usuario QA Actualizado', $creado->name);
        $this->assertSame(UserRole::ECONOMISTA, $creado->role);
        $this->assertTrue(Hash::check('clave1234', $creado->password));

        // No puede eliminarse a sí mismo
        $this->actingAs($admin)
            ->delete(route('admin.usuarios.destroy', $admin))
            ->assertSessionHasErrors('usuario');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Sí puede eliminar al usuario creado
        $this->actingAs($admin)
            ->delete(route('admin.usuarios.destroy', $creado))
            ->assertRedirect(route('admin.usuarios.index'));
        $this->assertDatabaseMissing('users', ['id' => $creado->id]);
    }
}
