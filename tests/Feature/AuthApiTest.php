<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private function login(): string
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        return $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertOk()->json('access_token');
    }

    // Di test, semua request berjalan di satu proses PHP. Guard dan token
    // yang tersimpan dari request sebelumnya dibuang dulu, supaya setiap
    // request membaca token dari header-nya sendiri seperti di server sungguhan.
    private function api(string $method, string $uri, string $token)
    {
        $this->app['auth']->forgetGuards();
        $this->app['tymon.jwt']->unsetToken();

        return $this->withToken($token)->json($method, $uri);
    }

    public function test_login_salah_ditolak(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $this->postJson('/api/auth/login', [
            'email' => 'a@example.com',
            'password' => 'salah',
        ])->assertUnauthorized();
    }

    public function test_token_kedaluwarsa_bisa_ditukar_token_baru(): void
    {
        $lama = $this->login();

        $this->api('GET', '/api/auth/me', $lama)->assertOk();

        // Maju 2 jam: token (berlaku 60 menit) sudah kedaluwarsa
        $this->travel(2)->hours();

        $this->api('GET', '/api/auth/me', $lama)->assertUnauthorized();

        $baru = $this->api('POST', '/api/auth/refresh', $lama)
            ->assertOk()
            ->json('access_token');

        $this->assertNotSame($lama, $baru);
        $this->api('GET', '/api/auth/me', $baru)->assertOk();

        // Token lama sudah di-blacklist, tidak bisa di-refresh lagi
        $this->api('POST', '/api/auth/refresh', $lama)
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Sesi sudah berakhir, silakan login lagi');
    }

    public function test_refresh_tanpa_token_ditolak(): void
    {
        $this->postJson('/api/auth/refresh')->assertUnauthorized();
    }

    public function test_logout_membuat_token_tidak_berlaku(): void
    {
        $token = $this->login();

        $this->api('POST', '/api/auth/logout', $token)->assertOk();
        $this->api('GET', '/api/auth/me', $token)->assertUnauthorized();
    }

    public function test_dibuka_di_browser_tanpa_token_tetap_401_json(): void
    {
        // Tanpa header Accept: application/json, seperti membuka URL di browser
        $this->get('/api/barang')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }
}
