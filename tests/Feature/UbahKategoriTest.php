<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UbahKategoriTest extends TestCase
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
    public function manager_dan_admin_dapat_mengubah_data_kategori_dengan_input_valid(): void
    {
        foreach ([$this->manager, $this->admin] as $idx => $user) {
            $kategori = Kategori::create(['kategori' => 'Kategori Lama ' . ($idx + 1)]);

            $this->actingAs($user)->get("/kategori/{$kategori->id}/edit")
                ->assertStatus(200)
                ->assertViewIs('kategori.edit')
                ->assertSee($kategori->kategori);

            $response = $this->actingAs($user)->put("/kategori/{$kategori->id}", [
                'kategori' => 'Kategori Baru ' . ($idx + 1),
            ]);

            $response->assertRedirect('/kategori');
            $response->assertSessionHas('success', 'Berhasil mengedit data kategori !');
            $this->assertDatabaseHas('kategoris', [
                'id'       => $kategori->id,
                'kategori' => 'Kategori Baru ' . ($idx + 1),
            ]);
        }
    }

    /** @test */
    public function ubah_kategori_gagal_jika_kosong_atau_duplikat(): void
    {
        Kategori::create(['kategori' => 'Komputer']);
        $kategori2 = Kategori::create(['kategori' => 'Laptop']);

        $this->actingAs($this->admin)->put("/kategori/{$kategori2->id}", [
            'kategori' => '',
        ])->assertSessionHasErrors('kategori');

        $this->actingAs($this->admin)->put("/kategori/{$kategori2->id}", [
            'kategori' => 'Komputer',
        ])->assertSessionHasErrors('kategori');

        $this->assertDatabaseHas('kategoris', [
            'id'       => $kategori2->id,
            'kategori' => 'Laptop',
        ]);
    }
}
