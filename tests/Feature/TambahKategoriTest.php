<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TambahKategoriTest extends TestCase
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
    }

    /** @test */
    public function manager_dan_admin_dapat_menambah_kategori_baru_dengan_data_valid(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $namaKategori = 'Kategori ' . ($idx + 1);

            $this->actingAs($user)->get('/kategori/create')
                ->assertStatus(200)
                ->assertViewIs('kategori.create');

            $response = $this->actingAs($user)->post('/kategori', [
                'kategori' => $namaKategori,
            ]);

            $response->assertRedirect('/kategori');
            $response->assertSessionHas('success', 'Berhasil menambahkan kategori baru');
            $this->assertDatabaseHas('kategoris', ['kategori' => $namaKategori]);
        }
    }

    /** @test */
    public function tambah_kategori_gagal_jika_duplikat_atau_kosong(): void
    {
        Kategori::create(['kategori' => 'Elektronik']);

        $this->actingAs($this->admin)->post('/kategori', ['kategori' => 'Elektronik'])
            ->assertSessionHasErrors('kategori');

        $this->actingAs($this->admin)->post('/kategori', [])
            ->assertSessionHasErrors('kategori');

        $this->assertCount(1, Kategori::all());
    }
}
