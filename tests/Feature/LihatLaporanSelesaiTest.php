<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Feedback;
use App\Models\FeedbackReply;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Pelaporan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LihatLaporanSelesaiTest extends TestCase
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
            'kd_aset'        => 'AST-000701',
            'nm_aset'        => 'Proyektor Ruang Rapat',
            'deskripsi'      => 'Proyektor LCD',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);
    }

    /** @test */
    public function manager_dan_admin_dapat_melihat_daftar_dan_cetak_pdf_laporan_selesai(): void
    {
        $selesai = Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Ruang Rapat Utama',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'selesai',
        ]);

        Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Laporan Masih Menunggu',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'menunggu',
        ]);

        $feedback = Feedback::create([
            'pelaporan_id'       => $selesai->id,
            'user_id'            => $this->manager->id,
            'analisis_perbaikan' => 'Lampu proyektor sudah diganti',
        ]);

        FeedbackReply::create([
            'feedback_id'      => $feedback->id,
            'feedback_replies' => 'Sudah terang kembali',
        ]);

        foreach ([$this->manager, $this->admin] as $user) {
            $this->actingAs($user)->get('/pelaporan-selesai')
                ->assertStatus(200)
                ->assertSeeText('Ruang Rapat Utama')
                ->assertDontSeeText('Laporan Masih Menunggu');

            $this->actingAs($user)->get('/pelaporan-selesai/cetak-laporan/' . $selesai->id)
                ->assertStatus(200)
                ->assertHeader('content-type', 'application/pdf');
        }
    }
}
