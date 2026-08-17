<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El registro público está deshabilitado a propósito: el dashboard es de uso
 * interno (CRUD de proyectos, tecnologías e inbox de contacto) y cualquiera
 * podría crear una cuenta y acceder a todo. /register debe devolver 404.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_get_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_register_post_route_is_disabled(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_route_name_does_not_exist(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('register'));
    }
}
