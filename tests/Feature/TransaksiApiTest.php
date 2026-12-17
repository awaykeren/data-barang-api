<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiApiTest extends TestCase
{
    use RefreshDatabase;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->barang = Barang::create([
            'kode' => 'T01', 'nama' => 'Kertas', 'harga' => 50000, 'stok' => 10,
        ]);
    }

    public function test_staf_bisa_mencatat_barang_masuk_dan_keluar(): void
    {
        $staf = User::factory()->create();
        $this->actingAs($staf, 'api');

        $this->postJson('/api/transaksi', [
            'barang_id' => $this->barang->id,
            'jenis' => 'masuk',
            'jumlah' => 5,
        ])->assertCreated()
            ->assertJsonPath('message', 'Barang masuk berhasil dicatat')
            ->assertJsonPath('data.stok_sesudah', 15)
            ->assertJsonPath('data.user.name', $staf->name)
            ->assertJsonPath('data.tanggal', now()->toDateString());

        $this->postJson('/api/transaksi', [
            'barang_id' => $this->barang->id,
            'jenis' => 'keluar',
            'jumlah' => 12,
            'keterangan' => 'Untuk rapat',
        ])->assertCreated()->assertJsonPath('data.stok_sesudah', 3);

        $this->assertSame(3, $this->barang->fresh()->stok);

        $this->getJson('/api/transaksi?jenis=keluar')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.barang.nama', 'Kertas');
    }

    public function test_barang_keluar_melebihi_stok_ditolak(): void
    {
        $this->actingAs(User::factory()->create(), 'api');

        $this->postJson('/api/transaksi', [
            'barang_id' => $this->barang->id,
            'jenis' => 'keluar',
            'jumlah' => 11,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.jumlah.0', 'Stok tidak cukup. Stok Kertas sekarang 10.');

        $this->assertSame(10, $this->barang->fresh()->stok);
        $this->assertDatabaseCount('transaksis', 0);
    }

    public function test_validasi_transaksi(): void
    {
        $this->actingAs(User::factory()->create(), 'api');

        $this->postJson('/api/transaksi', [
            'barang_id' => 999,
            'jenis' => 'pinjam',
            'jumlah' => 0,
            'tanggal' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.barang_id.0', 'Barang yang dipilih tidak ditemukan.')
            ->assertJsonPath('errors.jenis.0', 'Jenis transaksi yang dipilih tidak valid.')
            ->assertJsonPath('errors.jumlah.0', 'Jumlah minimal 1.')
            ->assertJsonPath('errors.tanggal.0', 'Tanggal tidak boleh di masa depan.');
    }

    public function test_stok_tidak_bisa_diubah_lewat_edit_barang(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'api');

        $this->putJson("/api/barang/{$this->barang->id}", [
            'kode' => 'T01', 'nama' => 'Kertas A4', 'harga' => 55000, 'stok' => 999,
        ])->assertOk()->assertJsonPath('data.stok', 10);
    }

    public function test_barang_dengan_riwayat_transaksi_tidak_bisa_dihapus(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'api');

        $this->postJson('/api/transaksi', [
            'barang_id' => $this->barang->id, 'jenis' => 'masuk', 'jumlah' => 1,
        ])->assertCreated();

        $this->deleteJson("/api/barang/{$this->barang->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Barang tidak bisa dihapus karena sudah punya riwayat transaksi');
    }
}
