<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_responses_include_security_headers(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString(
            "default-src 'self'",
            (string) $response->headers->get('Content-Security-Policy')
        );
        $this->assertStringContainsString(
            "frame-ancestors 'self'",
            (string) $response->headers->get('Content-Security-Policy')
        );
        $this->assertFalse($response->headers->has('X-Powered-By'));

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertDoesNotMatchRegularExpression("/script-src\\s[^;]*'unsafe-inline'/", $csp);
        $this->assertDoesNotMatchRegularExpression("/style-src\\s[^;]*'unsafe-inline'/", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([^']+)'/", $csp);
        $this->assertMatchesRegularExpression("/style-src 'self' 'nonce-([^']+)'/", $csp);

        preg_match("/script-src 'self' 'nonce-([^']+)'/", $csp, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertStringContainsString('nonce="'.$matches[1].'"', (string) $response->getContent());
    }

    public function test_cookies_only_contain_httponly_session_cookie(): void
    {
        $response = $this->get('/login');
        $response->assertOk();

        $cookies = $response->headers->getCookies();
        $names = array_map(fn ($cookie) => $cookie->getName(), $cookies);

        $this->assertNotContains('XSRF-TOKEN', $names);
        foreach ($cookies as $cookie) {
            $this->assertTrue($cookie->isHttpOnly(), 'Cookie '.$cookie->getName().' harus HttpOnly');
        }
    }

    public function test_redirect_responses_have_empty_body(): void
    {
        $response = $this->get('/buat-laporan');
        $response->assertRedirect('/login');
        $this->assertSame('', $response->getContent());
    }

    public function test_layout_does_not_load_third_party_cdn_scripts(): void
    {
        $response = $this->get('/login');
        $response->assertOk();

        $response->assertDontSee('cdn.tailwindcss.com');
        $response->assertDontSee('unpkg.com');
        $response->assertDontSee('fonts.googleapis.com');
        $response->assertSee('css/tailwind.css');
        $response->assertSee('vendor/leaflet/leaflet.js');
    }
}
