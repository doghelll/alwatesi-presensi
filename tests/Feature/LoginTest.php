<?php

namespace Tests\Feature;

use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Selamat Datang');
        $response->assertSee('data-password-toggle="password"', false);
        $response->assertSee('aria-label="Tampilkan password"', false);
        $response->assertSee('aria-pressed="false"', false);
    }

    public function test_authenticated_guru_is_redirected_to_guru_dashboard(): void
    {
        $guru = Guru::factory()->guru()->create();

        $this->actingAs($guru)
            ->get('/')
            ->assertRedirect(route('guru.dashboard'));
    }

    public function test_authenticated_piket_is_redirected_to_piket_dashboard(): void
    {
        $piket = Guru::factory()->piket()->create();

        $this->actingAs($piket)
            ->get('/')
            ->assertRedirect(route('piket.dashboard'));
    }

    public function test_can_login_with_valid_username_and_redirects_by_role(): void
    {
        $guru = Guru::factory()->guru()->create([
            'username' => 'guru_budi',
            'password' => 'secret123',
            'status' => 'aktif',
            'harus_ganti_password' => false,
        ]);

        $response = $this->post('/login', [
            'username' => 'guru_budi',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('guru.dashboard'));
        $this->assertAuthenticatedAs($guru);
    }

    public function test_can_login_with_valid_nuptk(): void
    {
        $piket = Guru::factory()->piket()->create([
            'nuptk' => '1234567890123456',
            'password' => 'secret123',
            'status' => 'aktif',
            'harus_ganti_password' => false,
        ]);

        $response = $this->post('/login', [
            'username' => '1234567890123456',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('piket.dashboard'));
        $this->assertAuthenticatedAs($piket);
    }

    public function test_fails_with_wrong_password_and_shows_proper_error(): void
    {
        Guru::factory()->guru()->create([
            'username' => 'guru_budi',
            'password' => 'secret123',
            'status' => 'aktif',
        ]);

        $response = $this->post('/login', [
            'username' => 'guru_budi',
            'password' => 'salah_password',
        ]);

        $response->assertSessionHas('error', 'Username atau password salah');
        $this->assertGuest();
    }

    public function test_inactive_user_with_correct_password_shows_akun_tidak_aktif(): void
    {
        Guru::factory()->nonaktif()->create([
            'username' => 'guru_nonaktif',
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'username' => 'guru_nonaktif',
            'password' => 'secret123',
        ]);

        $response->assertSessionHas('error', 'Akun tidak aktif');
        $this->assertGuest();
    }

    public function test_inactive_user_with_wrong_password_shows_invalid_credentials_not_inactive(): void
    {
        Guru::factory()->nonaktif()->create([
            'username' => 'guru_nonaktif',
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'username' => 'guru_nonaktif',
            'password' => 'salah',
        ]);

        $response->assertSessionHas('error', 'Username atau password salah');
        $this->assertGuest();
    }

    public function test_rate_limiting_triggers_after_5_failed_attempts(): void
    {
        RateLimiter::clear('guru_test|127.0.0.1');

        Guru::factory()->guru()->create([
            'username' => 'guru_test',
            'password' => 'secret123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'username' => 'guru_test',
                'password' => 'wrong',
            ]);
        }

        // 6th attempt should be throttled
        $response = $this->post('/login', [
            'username' => 'guru_test',
            'password' => 'wrong',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('error'));
    }

    public function test_rate_limit_is_cleared_on_successful_login(): void
    {
        RateLimiter::clear('guru_clear|127.0.0.1');

        $guru = Guru::factory()->guru()->create([
            'username' => 'guru_clear',
            'password' => 'secret123',
            'status' => 'aktif',
            'harus_ganti_password' => false,
        ]);

        // Fail 2 times
        $this->post('/login', ['username' => 'guru_clear', 'password' => 'bad']);
        $this->post('/login', ['username' => 'guru_clear', 'password' => 'bad']);

        // Succeed on 3rd attempt
        $this->post('/login', ['username' => 'guru_clear', 'password' => 'secret123']);

        $this->assertSame(0, RateLimiter::attempts('guru_clear|127.0.0.1'));
    }

    public function test_user_can_logout(): void
    {
        $guru = Guru::factory()->guru()->create();

        $response = $this->actingAs($guru)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
