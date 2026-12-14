<?php

namespace Tests\Feature;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class UnduhRekapAsetTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function manager_dapat_mengunduh_rekap_aset_terpilih_maupun_semua_dalam_format_pdf()
    {
        $managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $manager     = User::factory()->create(['role_id' => $managerRole->id]);

        $kategori = Kategori::create(['kategori' => 'Elektronik']);
        $lokasi   = Lokasi::create(['lokasi' => 'Ruang Server']);

        $aset1 = Aset::create([
            'kd_aset'        => 'AST-INV-01',
            'nm_aset'        => 'UPS Server 3000VA',
            'deskripsi'      => 'Backup daya ruang server',
            'tgl_penambahan' => '2026-11-26',
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $aset2 = Aset::create([
            'kd_aset'        => 'AST-INV-02',
            'nm_aset'        => 'Switch Core 24 Port',
            'deskripsi'      => 'Switch jaringan utama',
            'tgl_penambahan' => '2026-11-26',
            'gambar'         => 'gambar/default.jpg',
            'kategori_id'    => $kategori->id,
            'lokasi_id'      => $lokasi->id,
        ]);

        $capturedViewData = null;
        View::composer('laporan-inventaris.laporan', function ($view) use (&$capturedViewData) {
            $capturedViewData = $view->getData();
        });

        $selectedResponse = $this->actingAs($manager)->get('/laporan-inventaris/laporan?ids=' . $aset2->id);
        $selectedResponse->assertStatus(200);
        $selectedResponse->assertHeader('content-type', 'application/pdf');
        $this->assertCount(1, $capturedViewData['asets']);
        $this->assertSame($aset2->id, $capturedViewData['asets']->first()->id);

        $allResponse = $this->actingAs($manager)->get('/laporan-inventaris/laporan');
        $allResponse->assertStatus(200);
        $allResponse->assertHeader('content-type', 'application/pdf');
        $this->assertCount(2, $capturedViewData['asets']);
    }

    /** @test */
    public function admin_tidak_dapat_mengunduh_rekap_aset(): void
    {
        $adminRole = Role::create(['id' => 2, 'role' => 'admin']);
        $admin     = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)->get('/laporan-inventaris/laporan')->assertRedirect('/');
    }
}
