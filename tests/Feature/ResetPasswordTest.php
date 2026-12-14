<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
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
    public function user_dapat_melihat_laman_lupa_password(): void
    {
        $response = $this->get('/password/reset');

        $response->assertStatus(200);
        $response->assertSee('Lupa Kata Sandi?');
        $response->assertSee('Kirim Tautan Reset Kata Sandi');
    }

    /** @test */
    public function manager_dan_admin_berhasil_mengirimkan_tautan_reset_password(): void
    {
        Notification::fake();

        $manager = User::factory()->create([
            'role_id' => $this->managerRole->id,
            'email'   => 'manager@plnnusantarapower.co.id',
        ]);

        $admin = User::factory()->create([
            'role_id' => $this->adminRole->id,
            'email'   => 'admin@plnnusantarapower.co.id',
        ]);

        foreach ([$manager, $admin] as $user) {
            $response = $this->post('/password/email', ['email' => $user->email]);

            $response->assertSessionHas('status');
            Notification::assertSentTo($user, ResetPasswordNotification::class);
        }
    }

    /** @test */
    public function meminta_tautan_reset_dengan_email_tidak_terdaftar_menghasilkan_error(): void
    {
        $response = $this->post('/password/email', [
            'email' => 'tidakada@example.com',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /** @test */
    public function email_wajib_diisi_dan_format_harus_valid_saat_meminta_tautan_reset(): void
    {
        $this->post('/password/email', ['email' => ''])
            ->assertSessionHasErrors('email');

        $this->post('/password/email', ['email' => 'bukan-format-email'])
            ->assertSessionHasErrors('email');
    }

    /** @test */
    public function manager_dan_admin_berhasil_mereset_password_dengan_token_valid(): void
    {
        $user = User::factory()->create([
            'role_id'  => $this->adminRole->id,
            'email'    => 'pegawai@plnnusantarapower.co.id',
            'password' => bcrypt('passwordlama123'),
        ]);

        $token = Password::broker()->createToken($user);

        $this->get('/password/reset/' . $token . '?email=' . urlencode($user->email))
            ->assertStatus(200)
            ->assertSee('Atur Ulang Kata Sandi');

        $response = $this->post('/password/reset', [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ]);

        $response->assertRedirect('/home');
        $response->assertSessionHas('status');
        $this->assertTrue(Hash::check('passwordbaru123', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }
}
