<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_renders_the_public_landing_and_configured_categories(): void
    {
        Category::create(['name' => 'Categoría visible', 'description' => 'Opción de prueba.']);

        $this->get('/')
            ->assertOk()
            ->assertSee('TuAlerta')
            ->assertSee('Misión y Visión')
            ->assertSee('Categoría visible')
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertSee(route('public.reports'))
            ->assertSee('data-landing-page', false);
    }

    public function test_guest_report_actions_direct_to_login_without_exposing_citizen_report_route(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Iniciar sesión para reportar')
            ->assertDontSee(route('reports.create'));
    }

    public function test_citizen_report_actions_use_the_existing_protected_report_route(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($citizen)->get(route('home'))
            ->assertOk()
            ->assertSee(route('reports.create'))
            ->assertSee('Reportar un problema ambiental');
    }

    public function test_landing_contains_exactly_the_three_requested_youtube_videos_and_embed_fallbacks(): void
    {
        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-video-id="bR2X6sqsAiY"', false)
            ->assertSee('data-video-id="RQKkLoHFWtk"', false)
            ->assertSee('data-video-id="6auQt24b1zo"', false)
            ->assertSee('https://i.ytimg.com/vi/bR2X6sqsAiY/hqdefault.jpg', false)
            ->assertSee('https://i.ytimg.com/vi/RQKkLoHFWtk/hqdefault.jpg', false)
            ->assertSee('https://i.ytimg.com/vi/6auQt24b1zo/hqdefault.jpg', false)
            ->assertSee('href="https://www.youtube.com/watch?v=bR2X6sqsAiY"', false)
            ->assertSee('href="https://www.youtube.com/watch?v=RQKkLoHFWtk"', false)
            ->assertSee('href="https://www.youtube.com/watch?v=6auQt24b1zo"', false)
            ->assertSee('Contaminación del mundo animado')
            ->assertSee('Responsabilidad ambiental | Yokoi Kenji')
            ->assertSee('¿Cómo podemos AYUDAR al MEDIO AMBIENTE? 7 Consejos para Cuidar el Planeta.')
            ->assertDontSee('youtube-nocookie.com/embed');

        $this->assertSame(3, substr_count($response->getContent(), 'data-video-player'));

        $landingScript = file_get_contents(resource_path('js/landing.js'));
        $this->assertStringContainsString('youtube-nocookie.com/embed/${videoId}?rel=0', $landingScript);
        $this->assertStringNotContainsString('autoplay=1', $landingScript);
    }
}
