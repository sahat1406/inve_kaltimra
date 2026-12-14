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

class ValidasiLaporanTest extends TestCase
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
        $lokasi   = Lokasi::create(['lokasi' => 'Ruang Kontrol']);

        $this->aset = Aset::create([
            'kd_aset'        => 'AST-000601',
            'nm_aset'        => 'Generator Cadangan',
            'deskripsi'      => 'Genset gedung utama',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $this->actingAs($this->manager);
    }

    /** @test */
    public function manager_dapat_memvalidasi_laporan_menjadi_sedang_diperbaiki_dan_selesai(): void
    {
        $pelaporan = Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Area Genset Utara',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'menunggu',
        ]);

        $this->put('/pelaporan-masuk/detail/' . $pelaporan->id . '/perbaiki')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pelaporans', [
            'id'     => $pelaporan->id,
            'status' => 'sedang diperbaiki',
        ]);

        $this->put('/pelaporan-masuk/detail/' . $pelaporan->id . '/selesai', [
            'pelaporan_id'       => $pelaporan->id,
            'analisis_perbaikan' => 'Aki dan filter oli telah diganti baru',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pelaporans', [
            'id'     => $pelaporan->id,
            'status' => 'selesai',
        ]);

        $this->assertDatabaseHas('feedback', [
            'pelaporan_id'       => $pelaporan->id,
            'analisis_perbaikan' => 'Aki dan filter oli telah diganti baru',
            'user_id'            => $this->manager->id,
        ]);
    }

    /** @test */
    public function admin_tidak_dapat_memvalidasi_laporan(): void
    {
        $pelaporan = Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Area Genset Barat',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'menunggu',
        ]);

        $this->actingAs($this->admin)
            ->put('/pelaporan-masuk/detail/' . $pelaporan->id . '/perbaiki')
            ->assertRedirect('/');

        $this->assertDatabaseHas('pelaporans', [
            'id'     => $pelaporan->id,
            'status' => 'menunggu',
        ]);
    }
}
