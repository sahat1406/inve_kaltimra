<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Feedback;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Pelaporan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LihatDetailAsetTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;
    protected User $admin;
    protected Kategori $kategori;
    protected Lokasi $lokasi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $adminRole   = Role::create(['id' => 2, 'role' => 'admin']);

        $this->manager = User::factory()->create(['role_id' => $managerRole->id]);
        $this->admin   = User::factory()->create(['role_id' => $adminRole->id]);

        $this->kategori = Kategori::create(['kategori' => 'Elektronik']);
        $this->lokasi   = Lokasi::create(['lokasi' => 'Ruang Server UP Kaltimra']);
    }

    /** @test */
    public function manager_dan_admin_dapat_melihat_daftar_dan_detail_aset_lengkap_beserta_qrcode(): void
    {
        $aset = Aset::create([
            'kd_aset'        => 'AST-000002',
            'nm_aset'        => 'AC Ruang Rapat',
            'satuan'         => 'unit',
            'deskripsi'      => 'Pendingin ruangan utama',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'ket_lok'        => 'Lantai 2 Gedung Administrasi',
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        $pelaporan = Pelaporan::create([
            'aset_id'   => $aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Ruang Rapat Lt 2',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'selesai',
        ]);

        Feedback::create([
            'pelaporan_id'       => $pelaporan->id,
            'user_id'            => $this->manager->id,
            'analisis_perbaikan' => 'Filter dibersihkan dan freon diisi ulang',
        ]);

        foreach ([$this->manager, $this->admin] as $user) {
            $this->actingAs($user)->get('/asets')
                ->assertStatus(200)
                ->assertViewIs('asets.index')
                ->assertSeeText($aset->kd_aset)
                ->assertSeeText($aset->nm_aset);

            $this->actingAs($user)->get('/asets/' . $aset->id)
                ->assertStatus(200)
                ->assertViewIs('asets.show')
                ->assertSeeText('AC Ruang Rapat')
                ->assertSeeText('AST-000002')
                ->assertSeeText('Elektronik')
                ->assertSeeText('Ruang Server UP Kaltimra')
                ->assertSeeText('Lantai 2 Gedung Administrasi')
                ->assertSeeText('Filter dibersihkan dan freon diisi ulang');

            Storage::disk('public')->assertExists('qrcode/' . $aset->kd_aset . '.png');
        }
    }
}
