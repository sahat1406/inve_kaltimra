<?php

namespace Tests\Feature;

use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TambahLokasiTest extends TestCase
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
    public function manager_dan_admin_dapat_menambahkan_lokasi_baru_dengan_data_valid(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $namaLokasi = 'Gudang ' . ($idx + 1);

            $this->actingAs($user)->get('/lokasi/create')
                ->assertStatus(200)
                ->assertViewIs('lokasi.create');

            $response = $this->actingAs($user)->post('/lokasi', [
                'lokasi' => $namaLokasi,
            ]);

            $response->assertRedirect('/lokasi');
            $response->assertSessionHas('success', 'Berhasil menambahkan lokasi baru');
            $this->assertDatabaseHas('lokasis', ['lokasi' => $namaLokasi]);
        }
    }

    /** @test */
    public function tambah_lokasi_gagal_jika_duplikat_atau_kosong(): void
    {
        Lokasi::create(['lokasi' => 'Gudang 2']);

        $this->actingAs($this->admin)->post('/lokasi', ['lokasi' => 'Gudang 2'])
            ->assertSessionHasErrors('lokasi');

        $this->actingAs($this->admin)->post('/lokasi', ['lokasi' => ''])
            ->assertSessionHasErrors('lokasi');

        $this->assertCount(1, Lokasi::all());
    }
}
