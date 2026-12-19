<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_requests_forwarded_as_https_generate_https_vite_form_and_navigation_urls(): void
    {
        $this->withVite();

        $cssPath = $this->builtAssetPath('resources/css/app.css');
        $jsPath = $this->builtAssetPath('resources/js/app.js');

        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
        ])->get('/login');

        $response->assertOk()
            ->assertSee('href="https://localhost'.$cssPath.'"', false)
            ->assertSee('src="https://localhost'.$jsPath.'"', false)
            ->assertSee('action="https://localhost/login"', false)
            ->assertSee('href="https://localhost/register"', false)
            ->assertSee('href="https://localhost/forgot-password"', false);

        $this->assertStringNotContainsString('http://localhost', $response->getContent());
    }

    public function test_direct_http_requests_without_forwarded_headers_remain_http(): void
    {
        $this->withVite();

        $cssPath = $this->builtAssetPath('resources/css/app.css');
        $jsPath = $this->builtAssetPath('resources/js/app.js');

        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('href="http://localhost'.$cssPath.'"', false)
            ->assertSee('src="http://localhost'.$jsPath.'"', false)
            ->assertSee('action="http://localhost/login"', false)
            ->assertSee('href="http://localhost/register"', false)
            ->assertSee('href="http://localhost/forgot-password"', false);

        $this->assertStringNotContainsString('https://localhost', $response->getContent());
    }

    private function builtAssetPath(string $entry): string
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath, 'Run npm run build before running the trusted proxy tests.');

        $manifest = json_decode(File::get($manifestPath), true, flags: JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey($entry, $manifest);
        $this->assertArrayHasKey('file', $manifest[$entry]);

        return '/build/'.$manifest[$entry]['file'];
    }
}
