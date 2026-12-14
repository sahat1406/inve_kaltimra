<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LihatKategoriTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $adminRole   = Role::create(['id' => 2, 'role' => 'admin']);

        $this->manager = User::factory()->create(['role_id' => $managerRole->id]);
        $this->admin   = User::factory()->create(['role_id' => $adminRole->id]);
    }

    /** @test */
    public function manager_dan_admin_dapat_melihat_daftar_kategori(): void
    {
        Kategori::create(['kategori' => 'Elektronik']);
        Kategori::create(['kategori' => 'Furniture']);

        foreach ([$this->manager, $this->admin] as $user) {
            $response = $this->actingAs($user)->get('/kategori');

            $response->assertStatus(200);
            $response->assertViewIs('kategori.index');
            $response->assertViewHas('kategories');
            $response->assertSeeText('Elektronik');
            $response->assertSeeText('Furniture');
        }
    }
}
