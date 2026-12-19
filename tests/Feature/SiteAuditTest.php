<?php

use Illuminate\Support\Facades\Http;

test('site audit demo renders, analyzes public html, and blocks ssrf private targets', function () {
    $this->get(route('demos.site-audit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('demos/site-audit')
            ->has('initialAudit.findings')
            ->has('quickTargets', 3)
        );

    Http::fake([
        'https://demo-agency.example.com*' => Http::response(
            '<!DOCTYPE html><html><head><title>Demo Agency US</title><meta name="description" content="Custom WordPress and Laravel agency site for testing."><link rel="canonical" href="https://demo-agency.example.com"><script src="/blocking.js"></script></head><body><h1>Demo Agency</h1><img src="/a.jpg"></body></html>',
            200,
            ['Strict-Transport-Security' => 'max-age=31536000', 'X-Content-Type-Options' => 'nosniff']
        ),
    ]);

    $auditRes = $this->postJson(route('demos.site-audit.run'), [
        'url' => 'https://demo-agency.example.com',
    ]);

    $auditRes->assertOk()
        ->assertJsonPath('http_status', 200)
        ->assertJsonPath('metrics.blocking_scripts', 1)
        ->assertJsonPath('metrics.missing_alt_images', 1)
        ->assertJsonStructure(['overall_score', 'scores', 'metrics', 'seo_tags', 'security_headers', 'findings', 'markdown_report']);

    // SSRF protection checks
    $this->postJson(route('demos.site-audit.run'), ['url' => 'http://127.0.0.1/admin'])->assertStatus(422);
    $this->postJson(route('demos.site-audit.run'), ['url' => 'http://localhost:8080'])->assertStatus(422);
    $this->postJson(route('demos.site-audit.run'), ['url' => 'http://169.254.169.254/latest/meta-data/'])->assertStatus(422);
});
