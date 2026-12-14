<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LihatLaporanAsetTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $managerRole   = Role::create(['id' => 1, 'role' => 'manager']);
        $this->manager = User::factory()->create(['role_id' => $managerRole->id]);

        $this->actingAs($this->manager);
    }

    /** @test */
    public function manager_dapat_melihat_halaman_hasil_laporan_aset()
    {
        $kategori = Kategori::create(['kategori' => 'Elektronik']);
        $lokasi   = Lokasi::create(['lokasi' => 'Ruang Server']);

        $aset = Aset::create([
            'kd_aset'        => 'AST-000801',
            'nm_aset'        => 'Server Rack Utama',
            'deskripsi'      => 'Rak server pusat data',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $response = $this->get('/laporan-inventaris');

        $response->assertStatus(200);
        $response->assertViewIs('laporan-inventaris.index');
        $response->assertSeeText($aset->kd_aset);
        $response->assertSeeText($aset->nm_aset);
        $response->assertSee('Cetak Terpilih');
        $response->assertSee('Cetak Semua');
    }

    /** @test */
    public function admin_ditolak_mengakses_halaman_hasil_laporan_aset(): void
    {
        $adminRole = Role::create(['id' => 2, 'role' => 'admin']);
        $admin     = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)->get('/laporan-inventaris')->assertRedirect('/');
    }
}
