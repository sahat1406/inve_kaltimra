<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Pelaporan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;
    protected User $admin;
    protected Aset $aset;
    protected Pelaporan $pelaporan;

    protected function setUp(): void
    {
        parent::setUp();

        $managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $adminRole   = Role::create(['id' => 2, 'role' => 'admin']);

        $this->manager = User::factory()->create(['role_id' => $managerRole->id]);
        $this->admin   = User::factory()->create(['role_id' => $adminRole->id]);

        $kategori = Kategori::create(['kategori' => 'Elektronik']);
        $lokasi   = Lokasi::create(['lokasi' => 'Ruang Server']);

        $this->aset = Aset::create([
            'kd_aset'        => 'AST-RBAC01',
            'nm_aset'        => 'Router Utama',
            'deskripsi'      => 'Router jaringan kantor',
            'tgl_penambahan' => now()->format('Y-m-d'),
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $this->pelaporan = Pelaporan::create([
            'aset_id'   => $this->aset->id,
            'user_id'   => $this->admin->id,
            'judul'     => 'Ruang Server',
            'deskripsi' => 'Rusak Ringan',
            'status'    => 'menunggu',
        ]);
    }

    /** @test */
    public function guest_diarahkan_ke_halaman_login_saat_mengakses_rute_terproteksi()
    {
        $this->get('/home')->assertRedirect('/login');
        $this->get('/asets')->assertRedirect('/login');
        $this->get('/user')->assertRedirect('/login');
        $this->get('/tambah-pelaporan')->assertRedirect('/login');
    }

    /** @test */
    public function admin_ditolak_saat_mengakses_rute_khusus_manager()
    {
        $this->actingAs($this->admin)->get('/user')->assertRedirect('/');
        $this->actingAs($this->admin)->get('/pelaporan-masuk')->assertRedirect('/');
        $this->actingAs($this->admin)->get('/laporan-inventaris')->assertRedirect('/');
        $this->actingAs($this->admin)->get('/laporan-perbaikan')->assertRedirect('/');
    }

    /** @test */
    public function manager_ditolak_saat_mengakses_rute_khusus_admin()
    {
        $this->actingAs($this->manager)->get('/tambah-pelaporan')->assertRedirect('/');
        $this->actingAs($this->manager)->get('/cek-pelaporan')->assertRedirect('/');
        $this->actingAs($this->manager)->get('/get-data-aset?result=AST-RBAC01')->assertRedirect('/');
    }

    /** @test */
    public function manager_dan_admin_dapat_mengakses_rute_bersama()
    {
        $this->actingAs($this->manager)->get('/home')->assertStatus(200);
        $this->actingAs($this->manager)->get('/asets')->assertStatus(200);
        $this->actingAs($this->manager)->get('/kategori')->assertStatus(200);
        $this->actingAs($this->manager)->get('/lokasi')->assertStatus(200);
        $this->actingAs($this->manager)->get('/pelaporan-selesai')->assertStatus(200);

        $this->actingAs($this->admin)->get('/home')->assertStatus(200);
        $this->actingAs($this->admin)->get('/asets')->assertStatus(200);
        $this->actingAs($this->admin)->get('/kategori')->assertStatus(200);
        $this->actingAs($this->admin)->get('/lokasi')->assertStatus(200);
        $this->actingAs($this->admin)->get('/pelaporan-selesai')->assertStatus(200);
    }

    /** @test */
    public function manager_dapat_mengakses_rute_khusus_manager_dan_admin_dapat_mengakses_rute_khusus_admin()
    {
        $this->actingAs($this->manager)->get('/user')->assertStatus(200);
        $this->actingAs($this->manager)->get('/pelaporan-masuk')->assertStatus(200);

        $this->actingAs($this->admin)->get('/tambah-pelaporan')->assertStatus(200);
        $this->actingAs($this->admin)->get('/cek-pelaporan')->assertStatus(200);
    }
}
