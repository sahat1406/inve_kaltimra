<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusKategoriTest extends TestCase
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
    public function manager_dan_admin_dapat_menghapus_data_kategori_yang_tidak_digunakan_aset(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $kategori = Kategori::create(['kategori' => 'Akan Dihapus ' . ($idx + 1)]);

            $response = $this->actingAs($user)->from('/kategori')->delete("/kategori/{$kategori->id}");

            $response->assertRedirect('/kategori');
            $response->assertSessionHas('success', 'Berhasil menghapus data kategori');
            $this->assertDatabaseMissing('kategoris', ['id' => $kategori->id]);
        }
    }

    /** @test */
    public function hapus_kategori_ditolak_jika_masih_digunakan_oleh_aset(): void
    {
        $kategori = Kategori::create(['kategori' => 'Elektronik']);
        $lokasi   = Lokasi::create(['lokasi' => 'Gedung Utama']);

        Aset::create([
            'kd_aset'        => 'AST-KAT01',
            'nm_aset'        => 'Laptop Operasional',
            'deskripsi'      => 'Laptop inventaris',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $response = $this->actingAs($this->admin)->from('/kategori')->delete("/kategori/{$kategori->id}");

        $response->assertRedirect('/kategori');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id]);
    }
}
