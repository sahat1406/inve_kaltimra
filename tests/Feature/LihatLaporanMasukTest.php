<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Pelaporan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LihatLaporanMasukTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;
    protected User $admin;
    protected Aset $aset;

    protected function setUp(): void
    {
        parent::setUp();

        $managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $adminRole   = Role::create(['id' => 2, 'role' => 'admin']);

        $this->manager = User::factory()->create(['role_id' => $managerRole->id]);
        $this->admin   = User::factory()->create(['role_id' => $adminRole->id]);

        $kategori = Kategori::create(['kategori' => 'Elektronik']);
        $lokasi   = Lokasi::create(['lokasi' => 'Ruang Panel']);

        $this->aset = Aset::create([
            'kd_aset'        => 'AST-000501',
            'nm_aset'        => 'Panel Listrik Utama',
            'deskripsi'      => 'Panel distribusi daya',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $this->actingAs($this->manager);
    }

    /** @test */
    public function manager_dapat_melihat_daftar_dan_detail_laporan_masuk(): void
    {
        $menunggu = Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Panel Lantai 1',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'menunggu',
        ]);

        Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Panel Lantai 2 Selesai',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'selesai',
        ]);

        $this->get('/pelaporan-masuk')
            ->assertStatus(200)
            ->assertSeeText('Panel Lantai 1')
            ->assertDontSeeText('Panel Lantai 2 Selesai');

        $this->get('/pelaporan-masuk/detail/' . $menunggu->id)
            ->assertStatus(200)
            ->assertSee('Panel Lantai 1')
            ->assertSee('Panel Listrik Utama');
    }

    /** @test */
    public function admin_tidak_dapat_mengakses_menu_pelaporan_masuk(): void
    {
        $this->actingAs($this->admin)->get('/pelaporan-masuk')->assertRedirect('/');
    }
}
