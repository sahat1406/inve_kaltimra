<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected Role $managerRole;
    protected Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $this->adminRole   = Role::create(['id' => 2, 'role' => 'admin']);
    }

    /** @test */
    public function guest_berhasil_mengakses_halaman_login(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    /** @test */
    public function manager_dan_admin_berhasil_login_dengan_kredensial_valid_dan_diarahkan_ke_dashboard(): void
    {
        $users = [
            User::factory()->create([
                'role_id'  => $this->managerRole->id,
                'email'    => 'manager@example.com',
                'password' => bcrypt('password123'),
            ]),
            User::factory()->create([
                'role_id'  => $this->adminRole->id,
                'email'    => 'admin@example.com',
                'password' => bcrypt('password123'),
            ]),
        ];

        foreach ($users as $user) {
            $response = $this->post('/login', [
                'email'    => $user->email,
                'password' => 'password123',
            ]);

            $response->assertRedirect('/home');
            $this->assertAuthenticatedAs($user);
            $this->get('/home')->assertStatus(200);

            $this->post('/logout');
            $this->assertGuest();
        }
    }

    /** @test */
    public function manager_dan_admin_gagal_login_dan_tetap_di_halaman_login_jika_password_salah(): void
    {
        $users = [
            User::factory()->create([
                'role_id'  => $this->managerRole->id,
                'email'    => 'manager@example.com',
                'password' => bcrypt('password123'),
            ]),
            User::factory()->create([
                'role_id'  => $this->adminRole->id,
                'email'    => 'admin@example.com',
                'password' => bcrypt('password123'),
            ]),
        ];

        foreach ($users as $user) {
            $response = $this->from('/login')->post('/login', [
                'email'    => $user->email,
                'password' => 'passwordsalah',
            ]);

            $response->assertRedirect('/login');
            $response->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    /** @test */
    public function login_gagal_dan_menampilkan_validasi_jika_email_dan_password_kosong(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email'    => '',
            'password' => '',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }
}
