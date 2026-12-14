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

class HapusAsetTest extends TestCase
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
    public function manager_dan_admin_dapat_menghapus_satu_data_aset_beserta_gambar_dan_qrcode(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $gambar = UploadedFile::fake()->image("hapus_{$idx}.jpg")->storeAs('gambar', "hapus_{$idx}.jpg", 'public');
            $kdAset = 'AST-00009' . $idx;
            $qrPath = 'qrcode/' . $kdAset . '.png';
            Storage::disk('public')->put($qrPath, 'dummy-qr');

            $aset = Aset::create([
                'kd_aset'        => $kdAset,
                'nm_aset'        => 'Scanner Rusak ' . $idx,
                'deskripsi'      => 'Scanner sudah tidak terpakai',
                'tgl_penambahan' => now()->format('Y-m-d'),
                'gambar'         => $gambar,
                'kategori_id'    => $this->kategori->id,
                'lokasi_id'      => $this->lokasi->id,
            ]);

            $response = $this->actingAs($user)->from('/asets')->delete('/asets/' . $aset->id);

            $response->assertRedirect('/asets');
            $response->assertSessionHas('success', 'Berhasil menghapus data aset');
            $this->assertDatabaseMissing('asets', ['id' => $aset->id]);
            Storage::disk('public')->assertMissing($gambar);
            Storage::disk('public')->assertMissing($qrPath);
        }
    }

    /** @test */
    public function user_dapat_menghapus_beberapa_aset_terpilih_sekaligus(): void
    {
        $aset1 = Aset::create([
            'kd_aset'        => 'AST-000101',
            'nm_aset'        => 'Meja 1',
            'deskripsi'      => 'Meja kerja',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/meja1.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        $aset2 = Aset::create([
            'kd_aset'        => 'AST-000102',
            'nm_aset'        => 'Meja 2',
            'deskripsi'      => 'Meja kerja',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/meja2.jpg',
            'kategori_id'    => $this->kategori->id,
            'lokasi_id'      => $this->lokasi->id,
        ]);

        $response = $this->delete('/asets/hapus-terpilih', [
            'ids' => [$aset1->id, $aset2->id],
        ]);

        $response->assertRedirect('/asets');
        $response->assertSessionHas('success', 'Berhasil menghapus 2 data aset terpilih');
        $this->assertDatabaseMissing('asets', ['id' => $aset1->id]);
        $this->assertDatabaseMissing('asets', ['id' => $aset2->id]);
    }
}
