<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserControllerTest extends TestCase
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
    public function manager_dapat_melihat_daftar_user()
    {
        $adminLain = User::factory()->create([
            'name'    => 'Operator Admin',
            'email'   => 'operator@example.com',
            'role_id' => $this->adminRole->id,
        ]);

        $response = $this->get(route('user.index'));

        $response->assertStatus(200);
        $response->assertViewIs('user.index');
        $response->assertSeeText($adminLain->name);
        $response->assertSeeText($adminLain->email);
        $response->assertDontSeeText($this->manager->email);
    }

    /** @test */
    public function manager_dapat_menambah_user_baru()
    {
        $newUserData = [
            'name'                  => 'User Baru',
            'email'                 => 'userbaru@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role_id'               => $this->adminRole->id,
        ];

        $response = $this->post(route('user.store'), $newUserData);

        $response->assertRedirect(route('user.index'));
        $response->assertSessionHas('success', 'User berhasil ditambahkan.');

        $this->assertDatabaseHas('users', [
            'name'    => 'User Baru',
            'email'   => 'userbaru@example.com',
            'role_id' => $this->adminRole->id,
        ]);
    }

    /** @test */
    public function manager_dapat_mengubah_data_user()
    {
        $targetUser = User::factory()->create([
            'name'    => 'Nama Lama',
            'email'   => 'lama@example.com',
            'role_id' => $this->adminRole->id,
        ]);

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
    public function manager_dapat_menghapus_user_lain_tetapi_tidak_dapat_menghapus_diri_sendiri()
    {
        $targetUser = User::factory()->create([
            'role_id' => $this->adminRole->id,
        ]);

        $deleteSelf = $this->delete(route('user.destroy', $this->manager->id));
        $deleteSelf->assertRedirect(route('user.index'));
        $deleteSelf->assertSessionHas('error', 'Anda tidak dapat menghapus diri sendiri.');
        $this->assertDatabaseHas('users', ['id' => $this->manager->id]);

        $deleteOther = $this->delete(route('user.destroy', $targetUser->id));
        $deleteOther->assertRedirect(route('user.index'));
        $deleteOther->assertSessionHas('success', 'User berhasil dihapus.');
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);
    }
}
