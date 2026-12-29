<?php

namespace Tests\Feature;

use App\Models\Media;
use Database\Seeders\MediaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_page_shows_matching_titles(): void
    {
        Media::factory()->create([
            'title' => 'The Amber Map',
            'slug' => 'the-amber-map',
        ]);
        Media::factory()->create([
            'title' => 'Paper Boats',
            'slug' => 'paper-boats',
        ]);

        $this->get('/?q=Amber')
            ->assertOk()
            ->assertSee('The Amber Map')
            ->assertDontSee('Paper Boats');
    }

    public function test_catalog_page_shows_each_seeded_title_with_its_matching_thumbnail(): void
    {
        $thumbnailsByTitle = [
            'Sousou no Frieren' => 'thumbnails/uRzLWQIw3JHyxgT4CwM8soKvtclZx43As17rPlR8.jpg',
            'Cowboy Bebop' => 'thumbnails/grqLeW1eUAaUdr3PNuXYIt4LG1jY6HmYwW0t32MK.webp',
            'Crash Landing on You' => 'thumbnails/aeXVYpQ86BTGK4kvuwmtzL0paSsQxrD9jlZQIaeQ.jpg',
            'Reply 1988' => 'thumbnails/RjlakcX1NQZDXmkA0Su4PDq5DTjB0u3e2sNtjkL4.jpg',
            'Monster' => 'thumbnails/nT52vUgoogmvYkOQKOfPNVD8qLoHkmc1SNP3h6h9.jpg',
            'Vagabond' => 'thumbnails/sNUqFkjg104FaFpyNRiWkENEcncHSab74qEgfe3j.webp',
            'The Melancholy of Haruhi Suzumiya' => 'thumbnails/6FwAvFl43YJ3GyCRaH3YThuL38tU668dvG3DTBMh.jpg',
            'Jujutsu Kaisen' => 'thumbnails/FLYSgOGZnQdzQ1CqgE8Av4uftaqoKsExaGTcISBd.jpg',
        ];
        Storage::fake('public');

        foreach ($thumbnailsByTitle as $thumbnailPath) {
            Storage::disk('public')->put($thumbnailPath, 'thumbnail');
        }

        $this->seed(MediaSeeder::class);

        $response = $this->get('/');

        $response->assertOk();

        foreach ($thumbnailsByTitle as $title => $thumbnailPath) {
            $this->assertDatabaseHas('media', [
                'title' => $title,
                'cover_path' => $thumbnailPath,
            ]);
            $response->assertSee($thumbnailPath);
        }
    }

    public function test_catalog_page_uses_placeholders_when_seeded_thumbnails_are_missing(): void
    {
        Storage::fake('public');
        $this->seed(MediaSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('cover-placeholder')
            ->assertDontSee('/storage/thumbnails/');
    }

    public function test_registration_creates_a_web_session_and_member_profile(): void
    {
        $this->post('/register', [
            'name' => 'Nara Wulan',
            'email' => 'nara@example.test',
            'password' => 'private-pass-123',
            'password_confirmation' => 'private-pass-123',
        ])->assertRedirect(route('catalog.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('members', ['name' => 'Nara Wulan']);
    }
}
