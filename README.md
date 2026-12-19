# Laravel + React Live Website Speed & Technical SEO Auditor

Production-pattern technical site auditor built with **Laravel**, **React**, **TypeScript**, and **Inertia.js**. Inspects live TTFB latency, render-blocking scripts, HTTP security headers, canonical/OpenGraph tags, JSON-LD structured data, and generates a copyable Markdown client report.

**Live Interactive Demo:** [navdeepjethwa.com/demos/site-audit](https://navdeepjethwa.com/demos/site-audit)  
**White-Label Agency Partner Info:** [navdeepjethwa.com/white-label-partner](https://navdeepjethwa.com/white-label-partner)

## Architecture & Security Highlights

- **SSRF Protection (`SiteAuditService::normalizeAndValidateUrl`):** Blocks `localhost`, loopback (`127.0.0.1`), link-local/cloud metadata (`169.254.169.254`), private IPv4/IPv6 ranges (`FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE`), non-HTTP(S) schemes, and embedded user/pass URLs.
- **Zero-Latency Initial Benchmark:** Serves a pre-computed sample audit on initial GET so the UI renders immediately without external network blocking.
- **HTML & Header Telemetry:** Measures server TTFB (`hrtime`), payload size, compression (`gzip`/`br`), HSTS, `X-Content-Type-Options`, clickjacking protection, blocking `<head>` scripts, image `alt`/lazy-loading coverage, and Schema.org JSON-LD presence.
- **Rate-Limited Endpoint:** Protected by Laravel `throttle:15,1` middleware and capped at 2 MB HTML reads with an 8-second timeout.
- **Pest Feature Tests:** Includes mocked HTTP assertions and SSRF validation coverage in `tests/Feature/SiteAuditTest.php`.

## Key Files

- `app/Services/SiteAuditService.php` — URL validation, SSRF IP filtering, DOMXPath parser, scoring engine, and Markdown report generator.
- `app/Http/Controllers/SiteAuditDemoController.php` — Inertia page + JSON `/run` endpoint.
- `resources/js/pages/demos/site-audit.tsx` — React + TypeScript results dashboard and one-click Markdown report copy.
- `tests/Feature/SiteAuditTest.php` — Automated Pest coverage.

## Author

**Navdeep Jethwa** — White-Label Laravel, React & AI Workflow Engineer for US Digital Agencies  
- Website: [https://navdeepjethwa.com](https://navdeepjethwa.com)
- LinkedIn: [https://www.linkedin.com/in/navdeepjethwa/](https://www.linkedin.com/in/navdeepjethwa/)
- Contact: `hello@navdeepjethwa.com`
