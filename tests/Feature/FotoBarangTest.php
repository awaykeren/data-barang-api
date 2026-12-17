<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoBarangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create(), 'api');
    }

    private function dataBarang(array $tambahan = []): array
    {
        return array_merge([
            'kode' => 'F01',
            'nama' => 'Kamera',
            'harga' => 1000,
            'stok' => 1,
        ], $tambahan);
    }

    public function test_tambah_barang_dengan_foto(): void
    {
        $response = $this->post('/api/barang', $this->dataBarang([
            'foto' => UploadedFile::fake()->image('kamera.jpg'),
        ]), ['Accept' => 'application/json'])->assertCreated();

        $path = $response->json('data.foto');

        Storage::disk('public')->assertExists($path);
        $this->assertStringEndsWith($path, $response->json('data.foto_url'));
    }

    public function test_ganti_dan_hapus_foto_lewat_method_spoofing(): void
    {
        $id = $this->post('/api/barang', $this->dataBarang([
            'foto' => UploadedFile::fake()->image('lama.jpg'),
        ]), ['Accept' => 'application/json'])->json('data.id');

        $lama = $this->getJson("/api/barang/{$id}")->json('data.foto');

        // POST + _method=PUT, seperti yang dikirim dari React
        $baru = $this->post("/api/barang/{$id}", $this->dataBarang([
            '_method' => 'PUT',
            'foto' => UploadedFile::fake()->image('baru.png'),
        ]), ['Accept' => 'application/json'])->assertOk()->json('data.foto');

        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);

        $this->post("/api/barang/{$id}", $this->dataBarang([
            '_method' => 'PUT',
            'hapus_foto' => '1',
        ]), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.foto_url', null);

        Storage::disk('public')->assertMissing($baru);
    }

    public function test_file_bukan_gambar_ditolak(): void
    {
        $this->post('/api/barang', $this->dataBarang([
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto');
    }

    public function test_hapus_barang_ikut_menghapus_foto(): void
    {
        $response = $this->post('/api/barang', $this->dataBarang([
            'foto' => UploadedFile::fake()->image('x.jpg'),
        ]), ['Accept' => 'application/json']);

        $this->deleteJson('/api/barang/'.$response->json('data.id'))->assertOk();

        Storage::disk('public')->assertMissing($response->json('data.foto'));
    }
}
