<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 6: the Blade host page of the Vue explorer. Lab 7 moved its JSON calls
 * to /api/v1, so the JSON tests now live in tests/Feature/Api/.
 */
class ExplorerTest extends TestCase
{
    use RefreshDatabase;

    public function test_explorer_page_has_one_mount_element_with_configuration_only(): void
    {
        $html = $this->get('/explorer')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'id="event-explorer"'));
        $this->assertStringContainsString('data-api-base="'.url('/api/v1').'"', $html);
        $this->assertStringContainsString('data-csrf-token="', $html);
        $this->assertStringContainsString('Use the standard event list', $html); // fallback with JS off
    }

    public function test_explorer_config_tells_vue_who_is_logged_in_without_email(): void
    {
        $this->get('/explorer')->assertSee('data-user="null"', false);

        $html = $this->actingAs($this->student(['name' => 'Sara Student', 'email' => 'sara@example.test']))
            ->get('/explorer')->getContent();
        $this->assertStringContainsString('data-user="{&quot;name&quot;:&quot;Sara Student&quot;,&quot;role&quot;:&quot;student&quot;}"', $html);
        $this->assertStringNotContainsString('sara@example.test', $html);
    }

    public function test_old_lab6_endpoints_are_gone_and_vue_uses_api_v1(): void
    {
        $this->getJson('/explorer/api/events')->assertNotFound();
        $this->getJson('/api/v1/events')->assertOk();
    }
}
