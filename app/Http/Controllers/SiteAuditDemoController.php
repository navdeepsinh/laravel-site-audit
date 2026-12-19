<?php

namespace App\Http\Controllers;

use App\Services\SiteAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SiteAuditDemoController extends Controller
{
    public function __construct(
        protected SiteAuditService $auditor
    ) {}

    public function index(): Response
    {
        $appUrl = rtrim(config('app.url', 'https://navdeepjethwa.com'), '/');
        $canonical = $appUrl . '/demos/site-audit';

        return Inertia::render('demos/site-audit', [
            'initialAudit' => $this->auditor->sampleBenchmark(),
            'quickTargets' => [
                ['label' => 'navdeepjethwa.com (Live Benchmark)', 'url' => 'https://navdeepjethwa.com'],
                ['label' => 'laravel.com', 'url' => 'https://laravel.com'],
                ['label' => 'wordpress.org', 'url' => 'https://wordpress.org'],
            ],
        ])->withViewData([
            'seo' => [
                'title' => 'Live Website Speed, Core Web Vitals & SEO Audit Tool | Navdeep Jethwa',
                'description' => 'Free technical site audit tool for US agencies: inspect live TTFB, render-blocking scripts, caching headers, schema, and SEO gaps with a copyable client report.',
                'canonical' => $canonical,
                'image' => asset('images/navdeepsinh-jethwa.jpg'),
            ],
        ]);
    }

    public function run(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:500'],
        ]);

        try {
            $result = $this->auditor->audit($validated['url']);

            return response()->json($result);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable) {
            return response()->json([
                'message' => 'Could not reach the target URL within 8 seconds. Please verify the site is publicly accessible.',
            ], 422);
        }
    }
}
