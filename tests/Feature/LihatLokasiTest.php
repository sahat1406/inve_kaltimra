<?php

namespace Tests\Feature;

use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LihatLokasiTest extends TestCase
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
    public function manager_dan_admin_dapat_melihat_daftar_lokasi_aset(): void
    {
        $this->actingAs($this->admin)->get('/lokasi')
            ->assertStatus(200)
            ->assertViewIs('lokasi.index')
            ->assertViewHas('lokasis', fn ($lokasis) => $lokasis->isEmpty());

        Lokasi::create(['lokasi' => 'Gedung Utama']);
        Lokasi::create(['lokasi' => 'Ruang Server']);

        foreach ([$this->manager, $this->admin] as $user) {
            $response = $this->actingAs($user)->get('/lokasi');

            $response->assertStatus(200);
            $response->assertViewIs('lokasi.index');
            $response->assertViewHas('lokasis');
            $response->assertSeeText('Gedung Utama');
            $response->assertSeeText('Ruang Server');
        }
    }
}
