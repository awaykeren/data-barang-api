<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    private array $barangBaru = [
        'kode' => 'R01',
        'nama' => 'Barang Role',
        'harga' => 1000,
        'stok' => 1,
    ];

    public function test_staf_hanya_boleh_melihat(): void
    {
        $this->actingAs(User::factory()->create(), 'api');

        $barang = Barang::create($this->barangBaru);

        $this->getJson('/api/barang')->assertOk();
        $this->getJson("/api/barang/{$barang->id}")->assertOk();
        $this->getJson('/api/kategori')->assertOk();

        $this->postJson('/api/barang', array_merge($this->barangBaru, ['kode' => 'R02']))
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak punya akses untuk tindakan ini');
        $this->putJson("/api/barang/{$barang->id}", $this->barangBaru)->assertForbidden();
        $this->deleteJson("/api/barang/{$barang->id}")->assertForbidden();
        $this->postJson('/api/kategori', ['nama' => 'Baru'])->assertForbidden();

        $this->assertDatabaseCount('barangs', 1);
    }

    public function test_admin_boleh_mengubah_data(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'api');

        $this->postJson('/api/barang', $this->barangBaru)->assertCreated();
        $this->postJson('/api/kategori', ['nama' => 'Baru'])->assertCreated();
    }

    public function test_role_ikut_dikirim_di_data_user(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'api');

        $this->getJson('/api/auth/me')->assertJsonPath('user.role', 'admin');
    }
}
