<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UbahUserTest extends TestCase
{
    use RefreshDatabase;

    protected Role $managerRole;
    protected Role $adminRole;
    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $this->adminRole   = Role::create(['id' => 2, 'role' => 'admin']);

        $this->manager = User::factory()->create([
            'role_id' => $this->managerRole->id,
        ]);

        $this->actingAs($this->manager);
    }

    /** @test */
    public function manager_dapat_mengubah_data_user_dengan_atau_tanpa_mengganti_password(): void
    {
        $targetUser = User::factory()->create([
            'name'     => 'Nama Lama',
            'email'    => 'lama@example.com',
            'password' => bcrypt('passwordlama123'),
            'role_id'  => $this->adminRole->id,
        ]);

        $this->get(route('user.edit', $targetUser->id))
            ->assertStatus(200)
            ->assertViewIs('user.edit')
            ->assertSee('Nama Lama');

        // Ubah tanpa mengisi password
        $this->put(route('user.update', $targetUser->id), [
            'name'    => 'Nama Sementara',
            'email'   => 'lama@example.com',
            'role_id' => $this->managerRole->id,
        ])->assertRedirect(route('user.index'));

        $this->assertTrue(Hash::check('passwordlama123', $targetUser->fresh()->password));

        // Ubah dengan password baru
        $response = $this->put(route('user.update', $targetUser->id), [
            'name'                  => 'Nama Baru',
            'email'                 => 'baru@example.com',
            'password'              => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
            'role_id'               => $this->managerRole->id,
        ]);

        $response->assertRedirect(route('user.index'));
        $response->assertSessionHas('success', 'User berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id'      => $targetUser->id,
            'name'    => 'Nama Baru',
            'email'   => 'baru@example.com',
            'role_id' => $this->managerRole->id,
        ]);

        $this->assertTrue(Hash::check('passwordbaru123', $targetUser->fresh()->password));
    }

    /** @test */
    public function ubah_user_gagal_jika_email_sudah_dipakai_user_lain(): void
    {
        User::factory()->create([
            'email'   => 'adminlain@example.com',
            'role_id' => $this->adminRole->id,
        ]);

        $targetUser = User::factory()->create([
            'email'   => 'target@example.com',
            'role_id' => $this->adminRole->id,
        ]);

        $this->put(route('user.update', $targetUser->id), [
            'name'    => 'Target',
            'email'   => 'adminlain@example.com',
            'role_id' => $this->adminRole->id,
        ])->assertSessionHasErrors('email');
    }

    /** @test */
    public function admin_tidak_dapat_mengubah_data_user(): void
    {
        $admin = User::factory()->create(['role_id' => $this->adminRole->id]);
        $targetUser = User::factory()->create([
            'name'    => 'Target Awal',
            'email'   => 'target@example.com',
            'role_id' => $this->adminRole->id,
        ]);

        $this->actingAs($admin)->put(route('user.update', $targetUser->id), [
            'name'    => 'Ilegal',
            'email'   => 'ilegal@example.com',
            'role_id' => $this->adminRole->id,
        ])->assertRedirect('/');

        $this->assertDatabaseHas('users', [
            'id'   => $targetUser->id,
            'name' => 'Target Awal',
        ]);
    }
}
