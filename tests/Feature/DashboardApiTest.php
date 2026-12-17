<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ringkasan_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'api');

        $atk = Kategori::create(['nama' => 'ATK']);
        Kategori::create(['nama' => 'Kosong']);

        $pulpen = Barang::create(['kategori_id' => $atk->id, 'kode' => 'A', 'nama' => 'Pulpen', 'harga' => 2000, 'stok' => 50]);
        Barang::create(['kategori_id' => $atk->id, 'kode' => 'B', 'nama' => 'Spidol', 'harga' => 10000, 'stok' => 3]);
        Barang::create(['kode' => 'C', 'nama' => 'Meja', 'harga' => 500000, 'stok' => 0]);

        $stok = app(StokService::class);
        $stok->catat($pulpen->id, 'keluar', 10, $user, now()->toDateString());
        $stok->catat($pulpen->id, 'masuk', 4, $user, now()->subDays(2)->toDateString());
        $stok->catat($pulpen->id, 'masuk', 1, $user, now()->subDays(30)->toDateString());

        // Stok pulpen: 50 - 10 + 4 + 1 = 45
        $response = $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.total_barang', 3)
            ->assertJsonPath('data.ringkasan.total_kategori', 2)
            ->assertJsonPath('data.ringkasan.total_stok', 48)
            ->assertJsonPath('data.ringkasan.jumlah_stok_menipis', 2)
            ->assertJsonPath('data.stok_menipis.0.nama', 'Meja')
            ->assertJsonPath('data.stok_menipis.1.nama', 'Spidol')
            ->assertJsonPath('data.barang_per_kategori.0', ['nama' => 'ATK', 'jumlah' => 2])
            ->assertJsonCount(7, 'data.transaksi_7_hari')
            ->assertJsonCount(3, 'data.transaksi_terbaru');

        // 45 x 2.000 + 3 x 10.000 + 0 x 500.000
        $this->assertEquals(120000, $response->json('data.ringkasan.nilai_stok'));

        $perHari = collect($response->json('data.transaksi_7_hari'))->keyBy('tanggal');
        $this->assertSame(10, $perHari[now()->toDateString()]['keluar']);
        $this->assertSame(4, $perHari[now()->subDays(2)->toDateString()]['masuk']);
        $this->assertSame(0, $perHari[now()->subDays(1)->toDateString()]['masuk']);

        $kategori = collect($response->json('data.barang_per_kategori'))->pluck('jumlah', 'nama');
        $this->assertSame(1, $kategori['Tanpa kategori']);
    }
}
