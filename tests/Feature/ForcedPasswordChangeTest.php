<?php

namespace Tests\Feature;

use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForcedPasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_flagged_with_harus_ganti_password_is_redirected_to_change_password_form(): void
    {
        $guru = Guru::factory()->guru()->harusGantiPassword()->create();

        $this->actingAs($guru)
            ->get('/guru/dashboard')
            ->assertRedirect(route('ganti-password'));
    }

    public function test_user_flagged_can_access_change_password_and_logout(): void
    {
        $guru = Guru::factory()->guru()->harusGantiPassword()->create();

        $this->actingAs($guru)
            ->get('/ganti-password')
            ->assertOk();

        $this->actingAs($guru)
            ->post('/logout')
            ->assertRedirect(route('login'));
    }

    public function test_new_password_must_differ_from_current_password(): void
    {
        $guru = Guru::factory()->guru()->harusGantiPassword()->create([
            'password' => 'secret1234',
        ]);

        $response = $this->actingAs($guru)->post('/ganti-password', [
            'password_saat_ini' => 'secret1234',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue($guru->fresh()->harus_ganti_password);
    }

    public function test_new_password_must_contain_letters_and_numbers_and_min_8_chars(): void
    {
        $guru = Guru::factory()->guru()->harusGantiPassword()->create([
            'password' => 'secret1234',
        ]);

        // Just letters
        $response = $this->actingAs($guru)->post('/ganti-password', [
            'password_saat_ini' => 'secret1234',
            'password' => 'onlyletters',
            'password_confirmation' => 'onlyletters',
        ]);
        $response->assertSessionHasErrors('password');

        // Just numbers
        $response = $this->actingAs($guru)->post('/ganti-password', [
            'password_saat_ini' => 'secret1234',
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ]);
        $response->assertSessionHasErrors('password');

        // Short (< 8)
        $response = $this->actingAs($guru)->post('/ganti-password', [
            'password_saat_ini' => 'secret1234',
            'password' => 'abc12',
            'password_confirmation' => 'abc12',
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_user_can_successfully_change_password_and_is_redirected_to_dashboard(): void
    {
        $guru = Guru::factory()->guru()->harusGantiPassword()->create([
            'password' => 'oldpass123',
        ]);

        $response = $this->actingAs($guru)->post('/ganti-password', [
            'password_saat_ini' => 'oldpass123',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ]);

        $response->assertRedirect(route('guru.dashboard'));
        $this->assertFalse($guru->fresh()->harus_ganti_password);

        // Can now access dashboard normally
        $this->actingAs($guru->fresh())
            ->get('/guru/dashboard')
            ->assertOk();
    }

    public function test_change_password_page_shows_password_toggles_and_indonesian_confirmed_error(): void
    {
        $guru = Guru::factory()->guru()->harusGantiPassword()->create([
            'password' => 'oldpass123',
        ]);

        $this->actingAs($guru)
            ->get('/ganti-password')
            ->assertOk()
            ->assertSee('data-password-toggle="password_saat_ini"', false)
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('data-password-toggle="password_confirmation"', false);

        $response = $this->actingAs($guru)->post('/ganti-password', [
            'password_saat_ini' => 'oldpass123',
            'password' => 'newpass456',
            'password_confirmation' => 'different456',
        ]);

        $response->assertSessionHasErrors([
            'password' => 'Konfirmasi password baru tidak cocok.',
        ]);
    }
}
