<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_protected_area(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/mi-cuenta')->assertRedirect('/login');
        $this->get('/barbero')->assertRedirect('/login');
    }

    public function test_admin_can_access_all_admin_pages(): void
    {
        $admin = $this->makeAdmin();

        $urls = [
            '/admin',
            '/admin/calendario',
            '/admin/citas',
            '/admin/solicitudes',
            '/admin/barberos',
            '/admin/servicios',
            '/admin/clientes',
            '/admin/ingresos',
            '/admin/configuracion',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk($url);
        }
    }

    public function test_client_cannot_access_admin_area(): void
    {
        $client = $this->makeClient();

        $this->actingAs($client)->get('/admin')->assertForbidden();
        $this->actingAs($client)->get('/barbero')->assertForbidden();
    }

    public function test_barber_cannot_access_admin_area(): void
    {
        [$barber] = $this->makeBarber();

        $this->actingAs($barber->user)->get('/admin')->assertForbidden();
    }

    public function test_client_can_access_client_area(): void
    {
        $client = $this->makeClient();

        $this->actingAs($client)->get('/mi-cuenta')->assertOk();
    }

    public function test_barber_can_access_barber_pages(): void
    {
        [$barber] = $this->makeBarber();

        $this->actingAs($barber->user)->get('/barbero')->assertOk();
        $this->actingAs($barber->user)->get('/barbero/disponibilidad')->assertOk();
        $this->actingAs($barber->user)->get('/barbero/clientes')->assertOk();
    }

    public function test_admin_redirected_to_dashboard_after_login(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->post('/acceso', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_barber_and_client_redirect_to_their_home_after_login(): void
    {
        [$barber] = $this->makeBarber();
        $client = $this->makeClient();

        $this->post('/acceso', ['email' => $barber->user->email, 'password' => 'password'])
            ->assertRedirect('/barbero');

        $this->post('/logout');

        $this->post('/login', ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect('/mi-cuenta');
    }

    public function test_client_cannot_login_through_staff_portal(): void
    {
        $client = $this->makeClient();

        $this->post('/acceso', ['email' => $client->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_staff_cannot_login_through_client_portal(): void
    {
        $admin = $this->makeAdmin();
        [$barber] = $this->makeBarber();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $barber->user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_login_page_loads(): void
    {
        $this->get('/acceso')->assertOk();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $client = $this->makeClient();

        $this->post('/login', ['email' => $client->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_stay_logged_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_creates_client_and_authenticates(): void
    {
        $response = $this->post('/registro', [
            'name' => 'Nuevo Cliente',
            'email' => 'nuevo@example.test',
            'phone' => '+52 555 999 8888',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/mi-cuenta');

        $user = User::where('email', 'nuevo@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_CLIENT, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_clears_session(): void
    {
        $client = $this->makeClient();

        $this->actingAs($client)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
