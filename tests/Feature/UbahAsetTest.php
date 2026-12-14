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

class UbahAsetTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;
    protected User $admin;
    protected Kategori $kategori;
    protected Lokasi $lokasi;
    protected Lokasi $lokasiBaru;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $adminRole   = Role::create(['id' => 2, 'role' => 'admin']);

        $this->manager    = User::factory()->create(['role_id' => $managerRole->id]);
        $this->admin      = User::factory()->create(['role_id' => $adminRole->id]);
        $this->kategori   = Kategori::create(['kategori' => 'Elektronik']);
        $this->lokasi     = Lokasi::create(['lokasi' => 'Gedung Utama']);
        $this->lokasiBaru = Lokasi::create(['lokasi' => 'Ruang Kontrol']);

        $this->actingAs($this->admin);
    }

    /** @test */
    public function manager_dan_admin_dapat_mengubah_data_aset_dengan_input_valid(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $gambarAwal = UploadedFile::fake()->image("awal_{$idx}.jpg")->storeAs('gambar', "awal_{$idx}.jpg", 'public');

            $aset = Aset::create([
                'kd_aset'        => 'AST-00002' . $idx,
                'nm_aset'        => 'Printer Lama ' . $idx,
                'deskripsi'      => 'Printer ruang admin',
                'tgl_penambahan' => now()->format('Y-m-d'),
                'gambar'         => $gambarAwal,
                'kategori_id'    => $this->kategori->id,
                'lokasi_id'      => $this->lokasi->id,
            ]);

            $this->actingAs($user)->get('/asets/' . $aset->id . '/edit')
                ->assertStatus(200)
                ->assertViewIs('asets.edit')
                ->assertSee($aset->nm_aset);

            $gambarBaru = UploadedFile::fake()->image("baru_{$idx}.jpg");

            $response = $this->actingAs($user)->put('/asets/' . $aset->id, [
                'nm_aset'     => 'Printer Baru ' . $idx,
                'deskripsi'   => 'Printer laser warna terbaru',
                'kategori_id' => $this->kategori->id,
                'lokasi_id'   => $this->lokasiBaru->id,
                'gambar'      => $gambarBaru,
            ]);

            $response->assertRedirect('/asets');
            $response->assertSessionHas('success', 'Berhasil memperbarui data aset');

            $this->assertDatabaseHas('asets', [
                'id'        => $aset->id,
                'nm_aset'   => 'Printer Baru ' . $idx,
                'deskripsi' => 'Printer laser warna terbaru',
                'lokasi_id' => $this->lokasiBaru->id,
            ]);

            Storage::disk('public')->assertMissing($gambarAwal);
            Storage::disk('public')->assertExists($aset->fresh()->gambar);
        }
    }

    /** @test */
    public function ubah_aset_gagal_jika_kolom_wajib_kosong(): void
    {
        $aset = Aset::create([
            'kd_aset'        => 'AST-000029',
            'nm_aset'        => 'Monitor Kantor',
            'deskripsi'      => 'Monitor 24 inch',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        $response = $this->put('/asets/' . $aset->id, [
            'nm_aset'     => '',
            'deskripsi'   => '',
            'kategori_id' => '',
            'lokasi_id'   => '',
        ]);

        $response->assertSessionHasErrors(['nm_aset', 'deskripsi', 'kategori_id', 'lokasi_id']);
    }
}
