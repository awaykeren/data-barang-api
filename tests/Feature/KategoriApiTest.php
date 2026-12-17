<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create(), 'api');
    }

    public function test_crud_kategori(): void
    {
        $id = $this->postJson('/api/kategori', ['nama' => 'Elektronik'])
            ->assertCreated()
            ->json('data.id');

        $this->postJson('/api/kategori', ['nama' => 'Elektronik'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama');

        $this->putJson("/api/kategori/{$id}", ['nama' => 'Komputer'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Komputer');

        $this->getJson('/api/kategori')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Komputer')
            ->assertJsonPath('data.0.barang_count', 0);

        $this->deleteJson("/api/kategori/{$id}")->assertOk();
        $this->assertDatabaseMissing('kategoris', ['id' => $id]);
    }

    public function test_barang_punya_kategori_dan_bisa_difilter(): void
    {
        $atk = Kategori::create(['nama' => 'ATK']);
        $furnitur = Kategori::create(['nama' => 'Furnitur']);

        $this->postJson('/api/barang', [
            'kategori_id' => $atk->id,
            'kode' => 'P01',
            'nama' => 'Pulpen',
            'harga' => 3000,
            'stok' => 10,
        ])->assertCreated()->assertJsonPath('data.kategori.nama', 'ATK');

        Barang::create([
            'kategori_id' => $furnitur->id,
            'kode' => 'M01', 'nama' => 'Meja', 'harga' => 1, 'stok' => 1,
        ]);

        $this->getJson("/api/barang?kategori_id={$atk->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Pulpen');

        $this->postJson('/api/barang', [
            'kategori_id' => 999,
            'kode' => 'X', 'nama' => 'X', 'harga' => 1, 'stok' => 1,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.kategori_id.0', 'Kategori yang dipilih tidak ditemukan.');
    }

    public function test_hapus_kategori_tidak_menghapus_barang(): void
    {
        $kategori = Kategori::create(['nama' => 'Sementara']);
        $barang = Barang::create([
            'kategori_id' => $kategori->id,
            'kode' => 'B01', 'nama' => 'Barang', 'harga' => 1, 'stok' => 1,
        ]);

        $this->deleteJson("/api/kategori/{$kategori->id}")->assertOk();

        $this->assertDatabaseHas('barangs', [
            'id' => $barang->id,
            'kategori_id' => null,
        ]);
    }
}
