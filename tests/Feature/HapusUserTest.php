<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusUserTest extends TestCase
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
    public function manager_dapat_menghapus_user_lain_dan_user_tidak_bisa_login(): void
    {
        $targetUser = User::factory()->create([
            'email'    => 'targethapus@example.com',
            'password' => bcrypt('password123'),
            'role_id'  => $this->adminRole->id,
        ]);

        $response = $this->delete(route('user.destroy', $targetUser->id));

        $response->assertRedirect(route('user.index'));
        $response->assertSessionHas('success', 'User berhasil dihapus.');
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);

        $this->post('/logout');
        $this->post('/login', [
            'email'    => 'targethapus@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test */
    public function manager_tidak_dapat_menghapus_akun_diri_sendiri(): void
    {
        $response = $this->delete(route('user.destroy', $this->manager->id));

        $response->assertRedirect(route('user.index'));
        $response->assertSessionHas('error', 'Anda tidak dapat menghapus diri sendiri.');
        $this->assertDatabaseHas('users', ['id' => $this->manager->id]);
    }

    /** @test */
    public function admin_tidak_dapat_menghapus_akun_user(): void
    {
        $admin = User::factory()->create(['role_id' => $this->adminRole->id]);
        $other = User::factory()->create(['role_id' => $this->adminRole->id]);

        $this->actingAs($admin)->delete(route('user.destroy', $other->id))->assertRedirect('/');
        $this->assertDatabaseHas('users', ['id' => $other->id]);
    }
}
