<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CariAsetTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manager;
    protected Kategori $kategori;
    protected Lokasi $lokasi;

    protected function setUp(): void
    {
        parent::setUp();

        $managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $adminRole   = Role::create(['id' => 2, 'role' => 'admin']);

        $this->manager = User::factory()->create(['role_id' => $managerRole->id]);
        $this->admin   = User::factory()->create(['role_id' => $adminRole->id]);

        $this->kategori = Kategori::create(['kategori' => 'Elektronik']);
        $this->lokasi   = Lokasi::create(['lokasi' => 'Gedung Utama']);
    }

    /** @test */
    public function manager_dan_admin_dapat_mencari_aset_dengan_kata_kunci_valid(): void
    {
        $aset1 = Aset::create([
            'kd_aset'        => 'AST-000011',
            'nm_aset'        => 'Laptop Dell Latitude',
            'deskripsi'      => 'Laptop operasional',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        $aset2 = Aset::create([
            'kd_aset'        => 'AST-000012',
            'nm_aset'        => 'Printer Epson L3210',
            'deskripsi'      => 'Printer administrasi',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        foreach ([$this->admin, $this->manager] as $user) {
            $response = $this->actingAs($user)->get('/asets?search=Epson');

            $response->assertStatus(200);
            $response->assertSee('id="table_id"', false);
            $response->assertSee('DataTable', false);
            $response->assertSeeText($aset2->kd_aset);
            $response->assertSeeText($aset2->nm_aset);
            $response->assertDontSeeText($aset1->nm_aset);
        }
    }

    /** @test */
    public function pencarian_aset_dengan_kata_kunci_tidak_ditemukan_tidak_menampilkan_data(): void
    {
        $aset1 = Aset::create([
            'kd_aset'        => 'AST-000011',
            'nm_aset'        => 'Laptop Dell Latitude',
            'deskripsi'      => 'Laptop operasional',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        $aset2 = Aset::create([
            'kd_aset'        => 'AST-000012',
            'nm_aset'        => 'Printer Epson L3210',
            'deskripsi'      => 'Printer administrasi',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        foreach ([$this->admin, $this->manager] as $user) {
            $response = $this->actingAs($user)->get('/asets?search=xyz');

            $response->assertStatus(200);
            $response->assertViewHas('asets', fn ($asets) => $asets->isEmpty());
            $response->assertDontSeeText($aset1->nm_aset);
            $response->assertDontSeeText($aset2->nm_aset);
        }
    }
}
