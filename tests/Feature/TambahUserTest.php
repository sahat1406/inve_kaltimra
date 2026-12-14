<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TambahUserTest extends TestCase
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
    public function manager_dapat_menambah_user_baru_dengan_data_valid(): void
    {
        $this->get(route('user.create'))
            ->assertStatus(200)
            ->assertViewIs('user.create');

        $response = $this->post(route('user.store'), [
            'name'                  => 'User Baru',
            'email'                 => 'userbaru@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role_id'               => $this->adminRole->id,
        ]);

        $response->assertRedirect(route('user.index'));
        $response->assertSessionHas('success', 'User berhasil ditambahkan.');

        $created = User::where('email', 'userbaru@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue(Hash::check('password123', $created->password));

        $this->post('/logout');
        $this->post('/login', [
            'email'    => 'userbaru@example.com',
            'password' => 'password123',
        ])->assertRedirect('/home');
    }

    /** @test */
    public function tambah_user_gagal_jika_input_kosong_atau_email_duplikat(): void
    {
        User::factory()->create([
            'email'   => 'sudahada@example.com',
            'role_id' => $this->adminRole->id,
        ]);

        $this->post(route('user.store'), [])
            ->assertSessionHasErrors(['name', 'email', 'password', 'role_id']);

        $this->post(route('user.store'), [
            'name'                  => 'Duplikat',
            'email'                 => 'sudahada@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role_id'               => $this->adminRole->id,
        ])->assertSessionHasErrors('email');
    }

    /** @test */
    public function admin_tidak_dapat_menambah_user(): void
    {
        $admin = User::factory()->create(['role_id' => $this->adminRole->id]);

        $this->actingAs($admin)->post(route('user.store'), [
            'name'                  => 'Ilegal',
            'email'                 => 'ilegal@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role_id'               => $this->adminRole->id,
        ])->assertRedirect('/');

        $this->assertDatabaseMissing('users', ['email' => 'ilegal@example.com']);
    }
}
