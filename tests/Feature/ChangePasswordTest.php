<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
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
    public function tamu_tidak_dapat_mengakses_halaman_profil_dan_ubah_password(): void
    {
        $this->get('/profil')->assertRedirect('/login');
        $this->get('/ubah-password')->assertRedirect('/login');
    }

    /** @test */
    public function manager_dan_admin_berhasil_mengubah_password_secara_mandiri(): void
    {
        $users = [
            User::factory()->create([
                'role_id'  => $this->managerRole->id,
                'email'    => 'manager@plnnusantarapower.co.id',
                'password' => bcrypt('passwordlama123'),
            ]),
            User::factory()->create([
                'role_id'  => $this->adminRole->id,
                'email'    => 'admin@plnnusantarapower.co.id',
                'password' => bcrypt('passwordlama123'),
            ]),
        ];

        foreach ($users as $user) {
            $this->actingAs($user);

            $this->get('/profil')->assertStatus(200)->assertSee('Pengaturan Kata Sandi');
            $this->get('/ubah-password')->assertStatus(200)->assertSee('Profil');

            $response = $this->put('/profil', [
                'current_password'      => 'passwordlama123',
                'password'              => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ]);

            $response->assertSessionHas('success');
            $this->assertTrue(Hash::check('passwordbaru123', $user->fresh()->password));

            auth()->logout();

            $this->post('/login', [
                'email'    => $user->email,
                'password' => 'passwordbaru123',
            ])->assertRedirect('/home');
            $this->assertAuthenticatedAs($user);

            $this->post('/logout');
        }
    }

    /** @test */
    public function ubah_password_gagal_jika_validasi_tidak_terpenuhi(): void
    {
        $admin = User::factory()->create([
            'role_id'  => $this->adminRole->id,
            'password' => bcrypt('passwordlama123'),
        ]);

        $this->actingAs($admin);

        // Kata sandi saat ini salah
        $this->put('/profil', [
            'current_password'      => 'passwordsalah123',
            'password'              => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertSessionHasErrors('current_password');

        // Konfirmasi tidak cocok
        $this->put('/profil', [
            'current_password'      => 'passwordlama123',
            'password'              => 'passwordbaru123',
            'password_confirmation' => 'passwordberbeda123',
        ])->assertSessionHasErrors('password');

        // Kurang dari 8 karakter
        $this->put('/profil', [
            'current_password'      => 'passwordlama123',
            'password'              => '12345',
            'password_confirmation' => '12345',
        ])->assertSessionHasErrors('password');

        // Sama dengan kata sandi saat ini
        $this->put('/profil', [
            'current_password'      => 'passwordlama123',
            'password'              => 'passwordlama123',
            'password_confirmation' => 'passwordlama123',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('passwordlama123', $admin->fresh()->password));
    }
}
