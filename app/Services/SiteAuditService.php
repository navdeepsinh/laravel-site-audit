<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class SiteAuditService
{
    /**
     * Audit a public website URL for speed signals, asset hygiene, headers, and technical SEO.
     *
     * @return array<string, mixed>
     */
    public function audit(string $rawUrl): array
    {
        $url = $this->normalizeAndValidateUrl($rawUrl);

        $startedAt = hrtime(true);
        $response = Http::withOptions([
            'allow_redirects' => ['max' => 3, 'strict' => true],
            'verify' => true,
        ])
            ->withHeaders([
                'User-Agent' => 'NavdeepJethwa-SiteAudit/1.0 (+https://navdeepjethwa.com/demos/site-audit)',
                'Accept' => 'text/html,application/xhtml+xml',
                'Accept-Encoding' => 'gzip, deflate, br',
            ])
            ->timeout(8)
            ->get($url);

        $ttfbMs = (int) max(1, round((hrtime(true) - $startedAt) / 1_000_000));
        $status = $response->status();
        $html = substr($response->body(), 0, 2_000_000); // cap at 2MB
        $headers = $this->normalizeHeaders($response->headers());

        return $this->analyzeHtmlAndHeaders($url, $status, $ttfbMs, $html, $headers);
    }

    /**
     * Provide an instant pre-computed benchmark for initial page load (zero external latency).
     *
     * @return array<string, mixed>
     */
    public function sampleBenchmark(): array
    {
        $sampleHtml = <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Apex Legal Partners | Corporate Law Firm Austin TX</title>
  <meta name="description" content="Trusted business and SaaS legal counsel in Austin, Texas.">
  <link rel="stylesheet" href="/wp-content/themes/custom/style.css">
  <link rel="stylesheet" href="/wp-content/plugins/elementor/assets/css/frontend.min.css">
  <link rel="stylesheet" href="/wp-content/plugins/woocommerce/assets/css/woocommerce.css">
  <script src="/wp-includes/js/jquery/jquery.min.js"></script>
  <script src="/wp-content/plugins/revslider/public/assets/js/rbtools.min.js"></script>
  <script src="/wp-content/plugins/contact-form-7/includes/js/index.js"></script>
  <script src="https://www.googletagmanager.com/gtag/js?id=G-DEMO123"></script>
</head>
<body>
  <h1>Austin Corporate &amp; Tech Attorneys</h1>
  <h2>Practice Areas</h2>
  <h2>Why Choose Our Firm</h2>
  <img src="/wp-content/uploads/hero.jpg" alt="Austin skyline">
  <img src="/wp-content/uploads/team.jpg">
  <img src="/wp-content/uploads/badge.png">
</body>
</html>
HTML;

        return $this->analyzeHtmlAndHeaders(
            url: 'https://sample-client-wordpress-site.example.com',
            status: 200,
            ttfbMs: 840,
            html: $sampleHtml,
            headers: [
                'content-encoding' => '',
                'cache-control' => 'no-cache, must-revalidate',
                'server' => 'Apache',
                'x-powered-by' => 'PHP/8.1',
                'strict-transport-security' => '',
                'x-frame-options' => '',
                'x-content-type-options' => '',
                'content-security-policy' => '',
            ],
            isSample: true
        );
    }

    /**
     * Validate URL scheme and block private/loopback/link-local SSRF targets.
     */
    public function normalizeAndValidateUrl(string $rawUrl): string
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Please enter a valid website URL.');
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://' . $trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            throw new InvalidArgumentException('Invalid URL format.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Only HTTP and HTTPS URLs are allowed.');
        }

        $host = strtolower($parts['host']);
        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            throw new InvalidArgumentException('Private or local hostnames cannot be audited.');
        }

        // If host is an IP literal, validate immediately
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $this->assertPublicIp($host);

            return $trimmed;
        }

        // Resolve DNS A/AAAA records and block any private/reserved targets
        $ips = @gethostbynamel($host);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                $this->assertPublicIp($ip);
            }
        }

        return $trimmed;
    }

    protected function assertPublicIp(string $ip): void
    {
        $isPublic = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($isPublic === false) {
            throw new InvalidArgumentException('Target IP resolves to a private or reserved network range.');
        }
    }

    /**
     * @param  array<int|string, array<int, string>|string>  $rawHeaders
     * @return array<string, string>
     */
    protected function normalizeHeaders(array $rawHeaders): array
    {
        $normalized = [];
        foreach ($rawHeaders as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $normalized[$lowerKey] = is_array($value) ? implode(', ', $value) : (string) $value;
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    protected function analyzeHtmlAndHeaders(
        string $url,
        int $status,
        int $ttfbMs,
        string $html,
        array $headers,
        bool $isSample = false
    ): array {
        $htmlKb = round(strlen($html) / 1024, 1);
        $isHttps = str_starts_with(strtolower($url), 'https://');

        // Parse DOM safely
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        if (trim($html) !== '') {
            @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        }
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        // SEO tags
        $titleNodes = $xpath->query('//title');
        $title = $titleNodes && $titleNodes->length > 0 ? trim((string) $titleNodes->item(0)?->textContent) : '';
        $titleLen = mb_strlen($title);

        $descNodes = $xpath->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"]/@content');
        $metaDesc = $descNodes && $descNodes->length > 0 ? trim((string) $descNodes->item(0)?->nodeValue) : '';
        $metaDescLen = mb_strlen($metaDesc);

        $canonicalNodes = $xpath->query('//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="canonical"]/@href');
        $canonical = $canonicalNodes && $canonicalNodes->length > 0 ? trim((string) $canonicalNodes->item(0)?->nodeValue) : '';

        $ogTitle = $xpath->query('//meta[@property="og:title"]/@content')?->length > 0;
        $ogDesc = $xpath->query('//meta[@property="og:description"]/@content')?->length > 0;
        $ogImage = $xpath->query('//meta[@property="og:image"]/@content')?->length > 0;
        $jsonLdCount = $xpath->query('//script[@type="application/ld+json"]')?->length ?? 0;

        $h1Count = $xpath->query('//h1')?->length ?? 0;
        $h2Count = $xpath->query('//h2')?->length ?? 0;

        // Asset hygiene
        $blockingScripts = 0;
        $headScripts = $xpath->query('//head//script[@src]');
        if ($headScripts) {
            foreach ($headScripts as $script) {
                $hasDefer = $script->attributes?->getNamedItem('defer') !== null;
                $hasAsync = $script->attributes?->getNamedItem('async') !== null;
                $typeAttr = strtolower((string) $script->attributes?->getNamedItem('type')?->nodeValue);
                if (! $hasDefer && ! $hasAsync && $typeAttr !== 'module') {
                    $blockingScripts++;
                }
            }
        }

        $stylesheetsCount = $xpath->query('//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="stylesheet"]')?->length ?? 0;

        $imgNodes = $xpath->query('//img');
        $totalImages = $imgNodes ? $imgNodes->length : 0;
        $missingAltCount = 0;
        $missingLazyCount = 0;
        if ($imgNodes) {
            foreach ($imgNodes as $idx => $img) {
                $alt = $img->attributes?->getNamedItem('alt');
                if ($alt === null || trim((string) $alt->nodeValue) === '') {
                    $missingAltCount++;
                }
                $loading = strtolower((string) $img->attributes?->getNamedItem('loading')?->nodeValue);
                if ($idx > 0 && $loading !== 'lazy') {
                    $missingLazyCount++;
                }
            }
        }

        // Tech stack detection
        $lowerHtml = strtolower($html);
        $detectedStack = [];
        if (str_contains($lowerHtml, 'wp-content') || str_contains($lowerHtml, 'wp-includes')) {
            $detectedStack[] = 'WordPress';
        }
        if (str_contains($lowerHtml, 'woocommerce')) {
            $detectedStack[] = 'WooCommerce';
        }
        if (str_contains($lowerHtml, 'elementor')) {
            $detectedStack[] = 'Elementor';
        }
        if (str_contains($lowerHtml, 'data-page=') && str_contains($lowerHtml, 'inertia')) {
            $detectedStack[] = 'Laravel + Inertia + React';
        } elseif (str_contains($headers['x-powered-by'] ?? '', 'PHP')) {
            $detectedStack[] = 'PHP';
        }
        if (str_contains($lowerHtml, '__next_data__')) {
            $detectedStack[] = 'Next.js';
        }
        if (str_contains($lowerHtml, 'cdn.shopify.com')) {
            $detectedStack[] = 'Shopify';
        }
        if (str_contains($lowerHtml, 'googletagmanager.com') || str_contains($lowerHtml, 'gtag(')) {
            $detectedStack[] = 'GA4 / Google Tag';
        }
        if (str_contains($headers['server'] ?? '', 'cloudflare') || ! empty($headers['cf-ray'])) {
            $detectedStack[] = 'Cloudflare CDN';
        }
        if (empty($detectedStack)) {
            $detectedStack[] = 'Custom HTML / Web Stack';
        }

        // Security & caching headers
        $hasHsts = ! empty($headers['strict-transport-security']);
        $hasXcto = ! empty($headers['x-content-type-options']);
        $hasFrameGuard = ! empty($headers['x-frame-options']) || str_contains(strtolower($headers['content-security-policy'] ?? ''), 'frame-ancestors');
        $cacheControl = $headers['cache-control'] ?? '';
        $hasPageCaching = str_contains($cacheControl, 'max-age') && ! str_contains($cacheControl, 'max-age=0');
        $compression = $headers['content-encoding'] ?? '';

        // Scoring (0 - 100)
        $perfScore = 100;
        if ($ttfbMs > 800) {
            $perfScore -= 25;
        } elseif ($ttfbMs > 450) {
            $perfScore -= 12;
        }
        if ($blockingScripts > 0) {
            $perfScore -= min(25, $blockingScripts * 8);
        }
        if ($stylesheetsCount > 5) {
            $perfScore -= 10;
        }
        if ($htmlKb > 150) {
            $perfScore -= 10;
        }
        if (! $hasPageCaching) {
            $perfScore -= 10;
        }
        if ($missingLazyCount > 0) {
            $perfScore -= min(10, $missingLazyCount * 3);
        }
        $perfScore = max(15, $perfScore);

        $seoScore = 100;
        if ($titleLen === 0) {
            $seoScore -= 25;
        } elseif ($titleLen < 25 || $titleLen > 65) {
            $seoScore -= 8;
        }
        if ($metaDescLen === 0) {
            $seoScore -= 20;
        } elseif ($metaDescLen < 60 || $metaDescLen > 165) {
            $seoScore -= 8;
        }
        if ($canonical === '') {
            $seoScore -= 15;
        }
        if ($h1Count !== 1) {
            $seoScore -= 12;
        }
        if (! $ogTitle || ! $ogDesc || ! $ogImage) {
            $seoScore -= 10;
        }
        if ($jsonLdCount === 0) {
            $seoScore -= 12;
        }
        if ($missingAltCount > 0) {
            $seoScore -= min(10, $missingAltCount * 4);
        }
        $seoScore = max(15, $seoScore);

        $secScore = 100;
        if (! $isHttps) {
            $secScore -= 35;
        }
        if (! $hasHsts) {
            $secScore -= 20;
        }
        if (! $hasXcto) {
            $secScore -= 15;
        }
        if (! $hasFrameGuard) {
            $secScore -= 15;
        }
        if (! empty($headers['x-powered-by'])) {
            $secScore -= 10;
        }
        $secScore = max(15, $secScore);

        $overallScore = (int) round(($perfScore * 0.45) + ($seoScore * 0.35) + ($secScore * 0.20));

        // Build actionable findings + Pilot Sprint opportunities
        $findings = [];
        if ($ttfbMs > 600) {
            $findings[] = [
                'severity' => 'high',
                'category' => 'Speed / TTFB',
                'title' => "Slow Server Response ({$ttfbMs}ms TTFB)",
                'detail' => 'Google recommends under 200–400ms TTFB. Indicates missing full-page/Redis caching, slow database queries, or unoptimized PHP/WordPress plugins.',
            ];
        }
        if ($blockingScripts > 0) {
            $findings[] = [
                'severity' => 'high',
                'category' => 'Core Web Vitals',
                'title' => "{$blockingScripts} Render-Blocking Script(s) in <head>",
                'detail' => 'Scripts without defer/async pause HTML parsing and hurt First Contentful Paint (FCP) & Largest Contentful Paint (LCP).',
            ];
        }
        if ($canonical === '') {
            $findings[] = [
                'severity' => 'medium',
                'category' => 'Technical SEO',
                'title' => 'Missing Canonical Tag (<link rel="canonical">)',
                'detail' => 'Without a canonical tag, URL parameters and duplicate paths can dilute search rankings.',
            ];
        }
        if ($jsonLdCount === 0) {
            $findings[] = [
                'severity' => 'medium',
                'category' => 'AI & Rich Search',
                'title' => 'No JSON-LD Structured Data Detected',
                'detail' => 'Missing Schema.org JSON-LD hurts rich snippets in Google and visibility in AI answer engines.',
            ];
        }
        if ($missingAltCount > 0) {
            $findings[] = [
                'severity' => 'medium',
                'category' => 'Accessibility & SEO',
                'title' => "{$missingAltCount} of {$totalImages} Image(s) Missing Alt Text",
                'detail' => 'Missing alt attributes hurt WCAG accessibility compliance and Google Image search indexing.',
            ];
        }
        if (! $hasHsts || ! $hasFrameGuard || ! $hasXcto) {
            $findings[] = [
                'severity' => 'medium',
                'category' => 'Security Headers',
                'title' => 'Missing Recommended Security Headers',
                'detail' => 'HSTS, X-Content-Type-Options, or Clickjacking protection (X-Frame-Options/CSP) are absent.',
            ];
        }
        if (! empty($headers['x-powered-by'])) {
            $findings[] = [
                'severity' => 'low',
                'category' => 'Hardening',
                'title' => 'Server Exposes X-Powered-By Header (' . $headers['x-powered-by'] . ')',
                'detail' => 'Suppressing X-Powered-By removes unnecessary server stack fingerprinting.',
            ];
        }
        if (empty($findings)) {
            $findings[] = [
                'severity' => 'good',
                'category' => 'Healthy Baseline',
                'title' => 'Strong Core Technical Baseline',
                'detail' => 'TTFB, canonical tags, security headers, and render-blocking assets look solid.',
            ];
        }

        $markdownReport = $this->buildMarkdownReport($url, $overallScore, $perfScore, $seoScore, $secScore, $ttfbMs, $htmlKb, $detectedStack, $findings);

        return [
            'url' => $url,
            'is_sample' => $isSample,
            'http_status' => $status,
            'overall_score' => $overallScore,
            'scores' => [
                'performance' => $perfScore,
                'seo' => $seoScore,
                'security' => $secScore,
            ],
            'metrics' => [
                'ttfb_ms' => $ttfbMs,
                'html_kb' => $htmlKb,
                'blocking_scripts' => $blockingScripts,
                'stylesheets' => $stylesheetsCount,
                'total_images' => $totalImages,
                'missing_alt_images' => $missingAltCount,
                'missing_lazy_images' => $missingLazyCount,
                'h1_count' => $h1Count,
                'h2_count' => $h2Count,
                'json_ld_count' => $jsonLdCount,
                'compression' => $compression ?: 'Not reported',
            ],
            'seo_tags' => [
                'title' => $title,
                'title_length' => $titleLen,
                'meta_description' => $metaDesc,
                'meta_description_length' => $metaDescLen,
                'canonical' => $canonical,
                'has_og_complete' => $ogTitle && $ogDesc && $ogImage,
            ],
            'security_headers' => [
                'https' => $isHttps,
                'hsts' => $hasHsts,
                'x_content_type_options' => $hasXcto,
                'frame_protection' => $hasFrameGuard,
                'page_caching' => $hasPageCaching,
            ],
            'detected_stack' => $detectedStack,
            'findings' => $findings,
            'markdown_report' => $markdownReport,
        ];
    }

    /**
     * @param  array<int, string>  $stack
     * @param  array<int, array<string, string>>  $findings
     */
    protected function buildMarkdownReport(
        string $url,
        int $overall,
        int $perf,
        int $seo,
        int $sec,
        int $ttfbMs,
        float $htmlKb,
        array $stack,
        array $findings
    ): string {
        $lines = [
            "# Technical Speed & SEO Audit: {$url}",
            '',
            "- **Overall Score:** {$overall}/100 (Performance: {$perf}, SEO: {$seo}, Security: {$sec})",
            "- **TTFB:** {$ttfbMs}ms | **HTML Size:** {$htmlKb} KB",
            '- **Detected Stack:** ' . implode(', ', $stack),
            '',
            '## Priority Findings',
        ];

        foreach ($findings as $f) {
            $tag = strtoupper($f['severity']);
            $lines[] = "- **[{$tag}] {$f['title']}** — {$f['detail']}";
        }

        $lines[] = '';
        $lines[] = '---';
        $lines[] = 'Generated via https://navdeepjethwa.com/demos/site-audit';

        return implode("\n", $lines);
    }
}
