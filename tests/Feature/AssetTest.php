<?php

namespace Tests\Feature;

use Tests\TestCase;

/** /assets/… serves public/ files when the web server will not (ASSET_URL). */
class AssetTest extends TestCase
{
    public function test_public_files_are_served(): void
    {
        $r = $this->get('/assets/css/site.css')->assertOk();
        $this->assertStringStartsWith('text/css', $r->headers->get('Content-Type'));
        $this->assertStringContainsString('max-age', $r->headers->get('Cache-Control'));
        $this->assertNull($r->headers->get('Set-Cookie')); // no session for files
        $this->get('/assets/js/portal-theme.js')->assertOk()->assertHeader('Content-Type', 'application/javascript; charset=UTF-8');
        $this->get('/assets/images/prox-mark.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_nothing_else_is_served(): void
    {
        $this->get('/assets/index.php')->assertNotFound();
        $this->get('/assets/.htaccess')->assertNotFound();
        $this->get('/assets/../.env')->assertNotFound();
        $this->get('/assets/%2e%2e/.env')->assertNotFound();
        $this->get('/assets/%2e%2e/composer.json')->assertNotFound();
        $this->get('/assets/css/nothing.css')->assertNotFound();
    }

    public function test_asset_url_points_pages_at_it(): void
    {
        config(['app.asset_url' => 'https://example.test/assets']);
        app()->forgetInstance('url');
        $this->assertSame('https://example.test/assets/css/site.css', asset('css/site.css'));
    }
}
