<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CetakQrAsetTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manager;
    protected Kategori $kategori;
    protected Lokasi $lokasi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $adminRole   = Role::create(['id' => 2, 'role' => 'admin']);

        $this->manager  = User::factory()->create(['role_id' => $managerRole->id]);
        $this->admin    = User::factory()->create(['role_id' => $adminRole->id]);
        $this->kategori = Kategori::create(['kategori' => 'Elektronik']);
        $this->lokasi   = Lokasi::create(['lokasi' => 'Ruang Kontrol']);
    }

    /** @test */
    public function manager_dan_admin_dapat_mencetak_qrcode_satuan_dan_semua_aset(): void
    {
        $aset1 = Aset::create([
            'kd_aset'        => 'AST-000201',
            'nm_aset'        => 'UPS Ruang Server',
            'deskripsi'      => 'Backup daya listrik',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        $aset2 = Aset::create([
            'kd_aset'        => 'AST-000202',
            'nm_aset'        => 'Switch Jaringan',
            'deskripsi'      => 'Switch core 24 port',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        foreach ([$this->manager, $this->admin] as $user) {
            $this->actingAs($user)->get('/asets/' . $aset1->id . '/cetak-qr')
                ->assertStatus(200)
                ->assertSee($aset1->kd_aset)
                ->assertSee($aset1->nm_aset);

            $this->actingAs($user)->get('/asets/cetak-semua-qr')
                ->assertStatus(200)
                ->assertSee($aset1->kd_aset)
                ->assertSee($aset2->kd_aset);

            Storage::disk('public')->assertExists('qrcode/' . $aset1->kd_aset . '.png');
            Storage::disk('public')->assertExists('qrcode/' . $aset2->kd_aset . '.png');
        }
    }
}
