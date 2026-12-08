<?php

namespace Tests\Feature;

use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuruProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_is_available_from_the_avatar_menu_instead_of_the_navigation_tabs(): void
    {
        $guru = Guru::factory()->guru()->create(['harus_ganti_password' => false]);

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('guru.profil').'" class="dropdown-item py-2"', false)
            ->assertDontSee('href="'.route('guru.profil').'" class="nav-pill-link', false);
    }

    public function test_guru_can_upload_a_new_profile_photo_and_replace_the_previous_photo(): void
    {
        Storage::fake('public');
        $guru = Guru::factory()->guru()->create([
            'harus_ganti_password' => false,
            'foto_profil' => 'foto-profil/lama.png',
        ]);
        Storage::disk('public')->put('foto-profil/lama.png', 'old image');
        $foto = UploadedFile::fake()->image('foto-baru.png');

        $response = $this->actingAs($guru)->put(route('guru.profil.photo.update'), [
            'foto_profil' => $foto,
        ]);

        $guru->refresh();
        $response->assertRedirectToRoute('guru.profil')
            ->assertSessionHasNoErrors();
        $this->assertSame('foto-profil/'.$foto->hashName(), $guru->foto_profil);
        Storage::disk('public')->assertExists($guru->foto_profil);
        Storage::disk('public')->assertMissing('foto-profil/lama.png');
        $this->get(route('guru.profil'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($guru->foto_profil), false);
        $this->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($guru->foto_profil), false);
    }

    public function test_profile_photo_upload_rejects_non_image_files_without_changing_the_existing_photo(): void
    {
        Storage::fake('public');
        $guru = Guru::factory()->guru()->create([
            'harus_ganti_password' => false,
            'foto_profil' => 'foto-profil/lama.png',
        ]);
        Storage::disk('public')->put('foto-profil/lama.png', 'old image');

        $response = $this->actingAs($guru)->from(route('guru.profil'))->put(route('guru.profil.photo.update'), [
            'foto_profil' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirectToRoute('guru.profil')
            ->assertSessionHasErrors('foto_profil');
        $this->assertSame('foto-profil/lama.png', $guru->refresh()->foto_profil);
        Storage::disk('public')->assertExists('foto-profil/lama.png');
        Storage::disk('public')->assertCount('foto-profil', 1);
    }

    public function test_duty_teacher_can_open_profile_from_the_avatar_menu_and_upload_a_photo(): void
    {
        Storage::fake('public');
        $piket = Guru::factory()->piket()->create(['harus_ganti_password' => false]);

        $this->actingAs($piket)
            ->get(route('piket.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('piket.profil').'" class="dropdown-item py-2"', false);

        $this->get(route('piket.profil'))->assertOk()->assertViewIs('guru.profil');

        $response = $this->put(route('piket.profil.photo.update'), [
            'foto_profil' => UploadedFile::fake()->image('foto-piket.png'),
        ]);

        $response->assertRedirectToRoute('piket.profil')
            ->assertSessionHasNoErrors();
        $this->assertNotNull($piket->refresh()->foto_profil);
        Storage::disk('public')->assertExists($piket->foto_profil);
    }

    public function test_profile_password_fields_include_password_toggle_buttons(): void
    {
        $guru = Guru::factory()->guru()->create(['harus_ganti_password' => false]);

        $this->actingAs($guru)
            ->get(route('guru.profil'))
            ->assertOk()
            ->assertSee('data-password-toggle="password_saat_ini"', false)
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('data-password-toggle="password_confirmation"', false);
    }
}
