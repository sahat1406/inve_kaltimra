<?php

namespace Tests\Feature;

use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UbahLokasiTest extends TestCase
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
    public function manager_dan_admin_dapat_mengubah_data_lokasi_dengan_input_valid(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $lokasi = Lokasi::create(['lokasi' => 'Gudang Lama ' . ($idx + 1)]);

            $this->actingAs($user)->get("/lokasi/{$lokasi->id}/edit")
                ->assertStatus(200)
                ->assertViewIs('lokasi.edit')
                ->assertSee($lokasi->lokasi);

            $response = $this->actingAs($user)->put("/lokasi/{$lokasi->id}", [
                'lokasi' => 'Gudang Baru ' . ($idx + 1),
            ]);

            $response->assertRedirect('/lokasi');
            $response->assertSessionHas('success', 'Berhasil memperbarui data lokasi');
            $this->assertDatabaseHas('lokasis', [
                'id'     => $lokasi->id,
                'lokasi' => 'Gudang Baru ' . ($idx + 1),
            ]);
        }
    }

    /** @test */
    public function ubah_lokasi_gagal_jika_kosong_atau_duplikat(): void
    {
        Lokasi::create(['lokasi' => 'Gedung Utama']);
        $target = Lokasi::create(['lokasi' => 'Gudang Timur']);

        $this->actingAs($this->admin)->put("/lokasi/{$target->id}", ['lokasi' => ''])
            ->assertSessionHasErrors('lokasi');

        $this->actingAs($this->admin)->put("/lokasi/{$target->id}", ['lokasi' => 'Gedung Utama'])
            ->assertSessionHasErrors('lokasi');

        $this->assertDatabaseHas('lokasis', [
            'id'     => $target->id,
            'lokasi' => 'Gudang Timur',
        ]);
    }
}
