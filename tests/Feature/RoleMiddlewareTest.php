<?php

namespace Tests\Feature;

use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_protected_routes(): void
    {
        $this->get('/guru/dashboard')->assertRedirect(route('login'));
        $this->get('/piket/dashboard')->assertRedirect(route('login'));
    }

    public function test_guru_can_access_guru_dashboard_but_is_forbidden_from_piket(): void
    {
        $guru = Guru::factory()->guru()->create([
            'harus_ganti_password' => false,
        ]);

        $this->actingAs($guru)
            ->get('/guru/dashboard')
            ->assertOk();

        $this->actingAs($guru)
            ->get('/piket/dashboard')
            ->assertForbidden();
    }

    public function test_guru_piket_can_access_piket_dashboard_but_is_forbidden_from_guru(): void
    {
        $piket = Guru::factory()->piket()->create([
            'harus_ganti_password' => false,
        ]);

        $this->actingAs($piket)
            ->get('/piket/dashboard')
            ->assertOk();

        $this->actingAs($piket)
            ->get('/guru/dashboard')
            ->assertForbidden();
    }
}
