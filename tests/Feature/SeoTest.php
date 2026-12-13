<?php

namespace Tests\Feature;

use App\Models\Reflection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_include_favicon_seo_image_open_graph_twitter_canonical_and_json_ld(): void
    {
        $response = $this->get(route('overview'));

        $response->assertOk();
        $response->assertSee('images/favicon.png', false);
        $response->assertSee('rel="apple-touch-icon"', false);
        $response->assertSee('rel="manifest"', false);
        $response->assertSee('images/seo.jpeg', false);
        $response->assertSee('property="og:image:width" content="1600"', false);
        $response->assertSee('property="og:image:height" content="900"', false);
        $response->assertSee('property="og:image:type" content="image/jpeg"', false);
        $response->assertSee('name="twitter:card" content="summary_large_image"', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('"@type":"WebApplication"', false);
        $response->assertSee('index, follow', false);
    }

    public function test_private_reflection_pages_emit_noindex_nofollow(): void
    {
        $user = User::create([
            'name' => 'SEO Test User',
            'email' => 'seo@example.com',
            'google_id' => 'google-seo-test',
            'login_count' => 1,
        ]);

        $reflection = Reflection::create([
            'user_id' => $user->id,
            'category' => 'Work',
            'original_text' => 'Private thought for SEO robots check.',
            'feeling' => 'Frustrated',
            'what_matters_beneath' => 'Clarity',
            'action_statement' => 'Let us clarify priorities before Friday.',
            'one_next_step' => 'Send a short message outlining scope.',
            'insight' => 'Clear expectations reduce friction.',
        ]);

        $this->actingAs($user)
            ->get(route('pivot.result', $reflection))
            ->assertOk()
            ->assertSee('name="robots" content="noindex, nofollow"', false);

        $this->actingAs($user)
            ->get(route('reflections.show', $reflection))
            ->assertOk()
            ->assertSee('name="robots" content="noindex, nofollow"', false);
    }

    public function test_sitemap_xml_returns_valid_xml_with_public_urls(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);
        $response->assertSee(route('overview'), false);
        $response->assertSee(route('pivot.create'), false);
        $response->assertSee(route('reflections.index'), false);
    }
}
