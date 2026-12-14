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
use Tests\TestCase;

class CekStatusPelaporanTest extends TestCase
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
            'kd_aset'        => 'AST-000401',
            'nm_aset'        => 'Printer Kantor',
            'deskripsi'      => 'Printer laser warna',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $this->actingAs($this->admin);
    }

    /** @test */
    public function admin_dapat_melihat_daftar_dan_detail_status_pelaporan()
    {
        $pelaporan = Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Ruang Administrasi Lt 1',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'menunggu',
        ]);

        $this->get('/cek-pelaporan')
            ->assertStatus(200)
            ->assertSeeText('Ruang Administrasi Lt 1')
            ->assertSeeText('menunggu');

        $this->get('/cek-pelaporan/detail/' . $pelaporan->id)
            ->assertStatus(200)
            ->assertSee('Ruang Administrasi Lt 1')
            ->assertSeeText('Belum ada analisis perbaikan.');
    }

    /** @test */
    public function admin_dapat_memberikan_balasan_feedback_dan_gagal_jika_kosong(): void
    {
        $pelaporan = Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Ruang Kontrol Timur',
            'deskripsi' => 'Rusak Berat',
            'status'    => 'selesai',
        ]);

        $feedback = Feedback::create([
            'pelaporan_id'       => $pelaporan->id,
            'user_id'            => $this->manager->id,
            'analisis_perbaikan' => 'Roller kertas sudah diganti',
        ]);

        // Gagal jika balasan feedback dikosongkan
        $this->post('/cek-pelaporan/detail/' . $pelaporan->id, [
            'feedback_id'      => $feedback->id,
            'feedback_replies' => '',
        ])->assertSessionHasErrors('feedback_replies');

        // Berhasil jika balasan feedback diisi valid
        $response = $this->post('/cek-pelaporan/detail/' . $pelaporan->id, [
            'feedback_id'      => $feedback->id,
            'feedback_replies' => 'Printer sudah normal kembali',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('feedback_replies', [
            'feedback_id'      => $feedback->id,
            'feedback_replies' => 'Printer sudah normal kembali',
        ]);
    }

    /** @test */
    public function manager_ditolak_mengakses_halaman_cek_pelaporan(): void
    {
        $this->actingAs($this->manager)->get('/cek-pelaporan')->assertRedirect('/');
    }
}
