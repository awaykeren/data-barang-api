<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarangApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create(), 'api');
    }

    private function buatBarang(array $data = []): Barang
    {
        static $nomor = 0;
        $nomor++;

        return Barang::create(array_merge([
            'kode' => sprintf('BRG%03d', $nomor),
            'nama' => "Barang {$nomor}",
            'harga' => 10000,
            'stok' => 5,
        ], $data));
    }

    public function test_tanpa_token_ditolak(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/barang')->assertUnauthorized();
    }

    public function test_cari_barang_berdasarkan_nama_atau_kode(): void
    {
        $this->buatBarang(['kode' => 'MS01', 'nama' => 'Mouse Wireless']);
        $this->buatBarang(['kode' => 'KB01', 'nama' => 'Keyboard']);
        $this->buatBarang(['kode' => 'XMOUSE', 'nama' => 'Lainnya']);

        $this->getJson('/api/barang?search=mouse')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/barang?search=KB01')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Keyboard');
    }

    public function test_daftar_barang_dibagi_per_halaman(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->buatBarang();
        }

        $this->getJson('/api/barang')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.total', 25);

        $this->getJson('/api/barang?page=3')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.from', 21)
            ->assertJsonPath('meta.to', 25);

        $this->getJson('/api/barang?per_page=500')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_urutkan_barang_berdasarkan_kolom(): void
    {
        $this->buatBarang(['nama' => 'Sedang', 'harga' => 50000]);
        $this->buatBarang(['nama' => 'Murah', 'harga' => 1000]);
        $this->buatBarang(['nama' => 'Mahal', 'harga' => 900000]);

        $this->getJson('/api/barang?sort=harga&dir=asc')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Murah')
            ->assertJsonPath('data.2.nama', 'Mahal');

        $this->getJson('/api/barang?sort=harga&dir=desc')
            ->assertJsonPath('data.0.nama', 'Mahal');

        // Kolom yang tidak diizinkan diabaikan, tidak error
        $this->getJson('/api/barang?sort=password')->assertOk();
    }

    public function test_pesan_validasi_berbahasa_indonesia(): void
    {
        $this->buatBarang(['kode' => 'SAMA']);

        $this->postJson('/api/barang', ['kode' => 'SAMA', 'harga' => -5])
            ->assertUnprocessable()
            ->assertJsonPath('errors.kode.0', 'Kode barang sudah dipakai.')
            ->assertJsonPath('errors.nama.0', 'Nama wajib diisi.')
            ->assertJsonPath('errors.harga.0', 'Harga minimal 0.');
    }

    public function test_urutkan_barang_berdasarkan_kategori(): void
    {
        $atk = Kategori::create(['nama' => 'ATK']);
        $furnitur = Kategori::create(['nama' => 'Furnitur']);

        $this->buatBarang(['nama' => 'Meja', 'kategori_id' => $furnitur->id]);
        $this->buatBarang(['nama' => 'Tanpa Kategori']);
        $this->buatBarang(['nama' => 'Pulpen', 'kategori_id' => $atk->id]);
        $this->buatBarang(['nama' => 'Kursi', 'kategori_id' => $furnitur->id]);

        $urutan = fn ($dir) => collect(
            $this->getJson("/api/barang?sort=kategori&dir={$dir}")->assertOk()->json('data')
        )->pluck('nama')->all();

        $this->assertSame(['Pulpen', 'Kursi', 'Meja', 'Tanpa Kategori'], $urutan('asc'));
        $this->assertSame(['Kursi', 'Meja', 'Pulpen', 'Tanpa Kategori'], $urutan('desc'));
    }
}
