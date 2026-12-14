<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusLokasiTest extends TestCase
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
    public function manager_dan_admin_dapat_menghapus_lokasi_yang_tidak_digunakan_aset(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $lokasi = Lokasi::create(['lokasi' => 'Gudang Lama ' . ($idx + 1)]);

            $response = $this->actingAs($user)->delete("/lokasi/{$lokasi->id}");

            $response->assertRedirect('/lokasi');
            $response->assertSessionHas('success', 'Berhasil menghapus data lokasi');
            $this->assertDatabaseMissing('lokasis', ['id' => $lokasi->id]);
        }
    }

    /** @test */
    public function hapus_lokasi_ditolak_jika_masih_digunakan_oleh_aset(): void
    {
        $kategori = Kategori::create(['kategori' => 'Elektronik']);
        $lokasi   = Lokasi::create(['lokasi' => 'Ruang Server']);

        Aset::create([
            'kd_aset'        => 'AST-LOK01',
            'nm_aset'        => 'Switch Core',
            'deskripsi'      => 'Switch jaringan',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $response = $this->actingAs($this->admin)->from('/lokasi')->delete("/lokasi/{$lokasi->id}");

        $response->assertRedirect('/lokasi');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('lokasis', ['id' => $lokasi->id]);
    }
}
