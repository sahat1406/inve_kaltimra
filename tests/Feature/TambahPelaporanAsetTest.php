<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TambahPelaporanAsetTest extends TestCase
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
        $lokasi   = Lokasi::create(['lokasi' => 'Gedung Administrasi']);

        $this->aset = Aset::create([
            'kd_aset'        => 'AST-000301',
            'nm_aset'        => 'AC Ruang Rapat',
            'deskripsi'      => 'Pendingin ruangan rapat',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $this->actingAs($this->admin);
    }

    /** @test */
    public function admin_dapat_mengirimkan_laporan_kerusakan_dengan_data_valid(): void
    {
        $this->get('/tambah-pelaporan')
            ->assertStatus(200)
            ->assertViewIs('tambah-pelaporan.index');

        $response = $this->post('/tambah-pelaporan', [
            'aset_id'         => $this->aset->id,
            'judul'           => 'AC Ruang Rapat Kurang Dingin',
            'titik_koordinat' => 'Lantai 2 Ruang Rapat',
            'kondisi_aset'    => 'Rusak Ringan',
        ]);

        $response->assertRedirect('/tambah-pelaporan');
        $response->assertSessionHas('success', 'Berhasil menambahkan pelaporan baru');

        $this->assertDatabaseHas('pelaporans', [
            'aset_id'         => $this->aset->id,
            'judul'           => 'AC Ruang Rapat Kurang Dingin',
            'titik_koordinat' => 'Lantai 2 Ruang Rapat',
            'deskripsi'       => 'Rusak Ringan',
            'status'          => 'menunggu',
            'user_id'         => $this->admin->id,
        ]);
    }

    /** @test */
    public function tambah_pelaporan_gagal_jika_kolom_wajib_kosong(): void
    {
        $response = $this->post('/tambah-pelaporan', [
            'aset_id'         => '',
            'judul'           => '',
            'titik_koordinat' => '',
            'kondisi_aset'    => '',
        ]);

        $response->assertSessionHasErrors(['aset_id', 'judul', 'titik_koordinat', 'kondisi_aset']);
    }

    /** @test */
    public function manager_ditolak_mengakses_tambah_pelaporan(): void
    {
        $this->actingAs($this->manager)->get('/tambah-pelaporan')->assertRedirect('/');
        $this->actingAs($this->manager)->post('/tambah-pelaporan', [
            'aset_id'         => $this->aset->id,
            'judul'           => 'Tes',
            'titik_koordinat' => 'Kantor',
            'kondisi_aset'    => 'Rusak',
        ])->assertRedirect('/');
    }
}
