<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LihatUserTest extends TestCase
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
    public function manager_dapat_melihat_daftar_user(): void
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
    public function admin_tidak_dapat_mengakses_manajemen_user(): void
    {
        $admin = User::factory()->create(['role_id' => $this->adminRole->id]);

        $this->actingAs($admin)->get(route('user.index'))->assertRedirect('/');
    }
}
