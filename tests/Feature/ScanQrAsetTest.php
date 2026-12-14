<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanQrAsetTest extends TestCase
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

        $this->actingAs($this->admin);
    }

    /** @test */
    public function admin_dapat_memuat_data_aset_otomatis_dari_hasil_scan_qrcode(): void
    {
        $kategori = Kategori::create(['kategori' => 'Elektronik']);
        $lokasi   = Lokasi::create(['lokasi' => 'Ruang Kontrol']);

        $aset = Aset::create([
            'kd_aset'        => 'AST-000123',
            'nm_aset'        => 'Monitor Kontrol 27 Inch',
            'deskripsi'      => 'Monitor utama operator',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $response = $this->getJson('/get-data-aset?result=AST-000123');

        $response->assertStatus(200)
            ->assertJson([
                'id'       => $aset->id,
                'nm_aset'  => 'Monitor Kontrol 27 Inch',
                'kategori' => 'Elektronik',
                'lokasi'   => 'Ruang Kontrol',
            ]);
    }

    /** @test */
    public function scan_qrcode_mengembalikan_data_kosong_jika_kode_aset_tidak_ditemukan(): void
    {
        $response = $this->getJson('/get-data-aset?result=AST-TIDAKADA');

        $response->assertStatus(200)
            ->assertJson([
                'id'       => null,
                'nm_aset'  => null,
                'kategori' => null,
                'lokasi'   => null,
            ]);
    }

}
