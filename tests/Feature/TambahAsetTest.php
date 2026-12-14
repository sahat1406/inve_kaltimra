<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TambahAsetTest extends TestCase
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

        $this->manager  = User::factory()->create(['role_id' => $managerRole->id]);
        $this->admin    = User::factory()->create(['role_id' => $adminRole->id]);
        $this->kategori = Kategori::create(['kategori' => 'Elektronik']);
        $this->lokasi   = Lokasi::create(['lokasi' => 'Gedung Utama']);

        $this->actingAs($this->admin);
    }

    /** @test */
    public function manager_dan_admin_dapat_menambah_aset_baru_dengan_data_valid(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $this->actingAs($user)->get('/asets/create')
                ->assertStatus(200)
                ->assertViewIs('asets.create');

            $nama = 'Proyektor Epson ' . ($idx + 1);
            $file = UploadedFile::fake()->image("proyektor_{$idx}.jpg");

            $response = $this->actingAs($user)->post('/asets', [
                'nm_aset'        => $nama,
                'deskripsi'      => 'Proyektor ruang rapat utama',
                'kategori_id'    => $this->kategori->id,
                'lokasi_id'      => $this->lokasi->id,
                'gambar'         => $file,
                'tgl_penambahan' => now()->format('Y-m-d'),
                'tgl_aku'        => now()->subDays(3)->format('Y-m-d'),
            ]);

            $response->assertRedirect('/asets');
            $response->assertSessionHas('success', 'Berhasil menambahkan data aset baru');

            $aset = Aset::where('nm_aset', $nama)->first();
            $this->assertNotNull($aset);
            Storage::disk('public')->assertExists($aset->gambar);
            Storage::disk('public')->assertExists('qrcode/' . $aset->kd_aset . '.png');
        }
    }

    /** @test */
    public function tambah_aset_gagal_jika_input_wajib_kosong(): void
    {
        $response = $this->post('/asets', []);

        $response->assertSessionHasErrors([
            'nm_aset',
            'deskripsi',
            'gambar',
            'kategori_id',
            'lokasi_id',
        ]);
    }

    /** @test */
    public function tambah_aset_gagal_jika_format_berkas_bukan_gambar(): void
    {
        $response = $this->post('/asets', [
            'nm_aset'     => 'Printer Kantor',
            'deskripsi'   => 'Printer warna',
            'kategori_id' => $this->kategori->id,
            'lokasi_id'   => $this->lokasi->id,
            'gambar'      => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('gambar');
        $this->assertDatabaseCount('asets', 0);
    }

    /** @test */
    public function tambah_aset_gagal_jika_tanggal_pengakuan_awal_di_masa_depan(): void
    {
        $response = $this->post('/asets', [
            'nm_aset'     => 'Router Baru',
            'deskripsi'   => 'Router cadangan',
            'kategori_id' => $this->kategori->id,
            'lokasi_id'   => $this->lokasi->id,
            'gambar'      => UploadedFile::fake()->image('router.jpg'),
            'tgl_aku'     => now()->addDay()->format('Y-m-d'),
        ]);

        $response->assertSessionHasErrors('tgl_aku');
        $this->assertDatabaseCount('asets', 0);
    }
}
