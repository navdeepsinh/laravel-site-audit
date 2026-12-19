import { Link } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    Calendar,
    Check,
    CheckCircle2,
    Copy,
    FileText,
    Gauge,
    Globe,
    Loader2,
    Search,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Zap,
} from 'lucide-react';
import React, { useState } from 'react';
import { toast } from 'sonner';
import { PublicLayout } from '@/layouts/public-layout';
import { trackEvent } from '@/lib/analytics';
import { getCsrfHeaders } from '@/lib/blog-content';

interface AuditFinding {
    severity: 'high' | 'medium' | 'low' | 'good';
    category: string;
    title: string;
    detail: string;
}

interface AuditResult {
    url: string;
    is_sample: boolean;
    http_status: number;
    overall_score: number;
    scores: {
        performance: number;
        seo: number;
        security: number;
    };
    metrics: {
        ttfb_ms: number;
        html_kb: number;
        blocking_scripts: number;
        stylesheets: number;
        total_images: number;
        missing_alt_images: number;
        missing_lazy_images: number;
        h1_count: number;
        h2_count: number;
        json_ld_count: number;
        compression: string;
    };
    seo_tags: {
        title: string;
        title_length: number;
        meta_description: string;
        meta_description_length: number;
        canonical: string;
        has_og_complete: boolean;
    };
    security_headers: {
        https: boolean;
        hsts: boolean;
        x_content_type_options: boolean;
        frame_protection: boolean;
        page_caching: boolean;
    };
    detected_stack: string[];
    findings: AuditFinding[];
    markdown_report: string;
}

interface QuickTarget {
    label: string;
    url: string;
}

interface SiteAuditProps {
    initialAudit: AuditResult;
    quickTargets: QuickTarget[];
}

function ScoreRing({ label, score }: { label: string; score: number }) {
    const color =
        score >= 85
            ? 'text-emerald-400 border-emerald-500/40 bg-emerald-500/10'
            : score >= 60
              ? 'text-amber-400 border-amber-500/40 bg-amber-500/10'
              : 'text-red-400 border-red-500/40 bg-red-500/10';

    return (
        <div className={`p-4 rounded-xl border ${color} text-center`}>
            <div className="text-2xl sm:text-3xl font-black leading-none">{score}</div>
            <div className="text-[11px] uppercase tracking-wider font-semibold mt-1.5 opacity-90">{label}</div>
        </div>
    );
}

export default function SiteAuditDemo({ initialAudit, quickTargets }: SiteAuditProps) {
    const [urlInput, setUrlInput] = useState('https://navdeepjethwa.com');
    const [audit, setAudit] = useState<AuditResult>(initialAudit);
    const [loading, setLoading] = useState(false);
    const [copied, setCopied] = useState(false);

    const runAudit = async (targetUrl: string) => {
        if (!targetUrl.trim()) {
            toast.error('Please enter a website URL.');
            return;
        }
        setLoading(true);
        try {
            const res = await fetch('/demos/site-audit/run', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    ...getCsrfHeaders(),
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ url: targetUrl.trim() }),
            });
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || 'Audit failed.');
            }
            setAudit(data);
            trackEvent('demo_run', { demo: 'site_audit', overall_score: data.overall_score });
            toast.success(`Audit complete: ${data.overall_score}/100 (${data.metrics.ttfb_ms}ms TTFB)`);
        } catch (err) {
            toast.error(err instanceof Error ? err.message : 'Unable to audit URL.');
        } finally {
            setLoading(false);
        }
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        void runAudit(urlInput);
    };

    const handleCopyReport = () => {
        navigator.clipboard?.writeText(audit.markdown_report);
        setCopied(true);
        toast.success('Markdown audit report copied — ready for Slack or client proposals!');
        setTimeout(() => setCopied(false), 2000);
    };

    const severityBadge = (severity: AuditFinding['severity']) => {
        switch (severity) {
            case 'high':
                return 'bg-red-500/15 text-red-400 border-red-500/30';
            case 'medium':
                return 'bg-amber-500/15 text-amber-400 border-amber-500/30';
            case 'low':
                return 'bg-sky-500/15 text-sky-400 border-sky-500/30';
            default:
                return 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
        }
    };

    return (
        <PublicLayout
            title="Live Website Speed, Core Web Vitals & SEO Audit Tool | Navdeep Jethwa"
            description="Free technical site audit tool for US agencies: inspect live TTFB, render-blocking scripts, caching headers, schema, and SEO gaps with a copyable client report."
            canonicalUrl="https://navdeepjethwa.com/demos/site-audit"
        >
            {/* Header */}
            <section className="py-12 lg:py-16 bg-[#0B0B0B] border-b border-[#262626] relative overflow-hidden">
                <div className="absolute top-0 left-1/2 -translate-x-1/2 w-[560px] h-[280px] bg-[#FFD400]/6 rounded-full blur-[130px] pointer-events-none" />
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                    <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                        <div className="max-w-3xl">
                            <span className="badge-yellow mb-4">Interactive Proof Demo #2 &bull; Speed &amp; Technical SEO</span>
                            <h1 className="text-3xl sm:text-5xl font-black text-white tracking-tight leading-tight">
                                Website Speed &amp;{' '}
                                <span className="text-[#FFD400]">Technical SEO Auditor</span>
                            </h1>
                            <p className="mt-4 text-sm sm:text-base text-[#A3A3A3] leading-relaxed">
                                Built for US digital agencies pitching WordPress, WooCommerce, or Laravel optimization: paste any public client URL to inspect live TTFB latency, render-blocking scripts, caching/security headers, and JSON-LD SEO readiness—then copy a clean Markdown audit for your client pitch.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-3 shrink-0">
                            <Link
                                href="/demos/ai-lead-qualifier"
                                className="btn-secondary py-2.5 px-4 text-xs font-semibold"
                            >
                                <Sparkles className="w-3.5 h-3.5 text-[#FFD400]" />
                                <span>Proof Demo #1: AI Lead Router</span>
                            </Link>
                            <a
                                href="https://cal.com/navdeep-jethwa/15min"
                                target="_blank"
                                rel="noopener noreferrer"
                                onClick={() => trackEvent('schedule_call_click', { location: 'site_audit_header' })}
                                className="btn-primary py-2.5 px-5 text-xs font-bold"
                            >
                                <Calendar className="w-3.5 h-3.5" />
                                <span>Fix My Client’s Site</span>
                            </a>
                        </div>
                    </div>

                    {/* URL Audit Input Bar */}
                    <form onSubmit={handleSubmit} className="mt-8 max-w-3xl">
                        <div className="flex flex-col sm:flex-row gap-3">
                            <div className="relative flex-1">
                                <Globe className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#777777]" />
                                <input
                                    type="text"
                                    value={urlInput}
                                    onChange={(e) => setUrlInput(e.target.value)}
                                    placeholder="https://example-client-site.com"
                                    aria-label="Website URL to audit"
                                    className="w-full pl-10 pr-4 py-3.5 bg-[#151515] border border-[#262626] focus:border-[#FFD400] rounded-xl text-sm text-white placeholder-[#777777] focus:outline-none focus:ring-1 focus:ring-[#FFD400]"
                                />
                            </div>
                            <button
                                type="submit"
                                disabled={loading}
                                className="btn-primary py-3.5 px-7 text-sm font-bold shrink-0 cursor-pointer disabled:opacity-50"
                            >
                                {loading ? (
                                    <>
                                        <Loader2 className="w-4 h-4 animate-spin" />
                                        <span>Auditing Live...</span>
                                    </>
                                ) : (
                                    <>
                                        <Search className="w-4 h-4" />
                                        <span>Run Live Audit</span>
                                    </>
                                )}
                            </button>
                        </div>

                        <div className="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            <span className="text-[#777777]">Quick test:</span>
                            {quickTargets.map((t) => (
                                <button
                                    key={t.url}
                                    type="button"
                                    onClick={() => {
                                        setUrlInput(t.url);
                                        void runAudit(t.url);
                                    }}
                                    className="px-2.5 py-1 rounded-md bg-[#151515] border border-[#262626] text-[#A3A3A3] hover:text-[#FFD400] hover:border-[#FFD400]/40 transition-colors cursor-pointer"
                                >
                                    {t.label}
                                </button>
                            ))}
                        </div>
                    </form>
                </div>
            </section>

            {/* Results Dashboard */}
            <section className="py-12 lg:py-16 bg-[#0F0F0F] border-b border-[#262626]">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                    {/* Top Summary Card */}
                    <div className="p-6 sm:p-8 bg-[#151515] border border-[#262626] rounded-2xl">
                        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-6 border-b border-[#262626]">
                            <div>
                                <div className="flex flex-wrap items-center gap-2 mb-2">
                                    {audit.is_sample ? (
                                        <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                            Sample Unoptimized WordPress Audit (Click "Run Live Audit" above to test any URL)
                                        </span>
                                    ) : (
                                        <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                            Live HTTP {audit.http_status} Scan
                                        </span>
                                    )}
                                </div>
                                <h2 className="text-xl sm:text-2xl font-bold text-white break-all">{audit.url}</h2>
                                <div className="mt-2 flex flex-wrap gap-1.5">
                                    {audit.detected_stack.map((s) => (
                                        <span
                                            key={s}
                                            className="px-2 py-0.5 rounded text-[11px] font-semibold bg-[#0B0B0B] text-[#FFD400] border border-[#262626]"
                                        >
                                            {s}
                                        </span>
                                    ))}
                                </div>
                            </div>

                            <button
                                type="button"
                                onClick={handleCopyReport}
                                className="btn-secondary py-2.5 px-4 text-xs font-semibold shrink-0 cursor-pointer"
                            >
                                {copied ? <Check className="w-4 h-4 text-[#FFD400]" /> : <Copy className="w-4 h-4 text-[#FFD400]" />}
                                <span>Copy Markdown Client Report</span>
                            </button>
                        </div>

                        {/* Score Grid */}
                        <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
                            <ScoreRing label="Overall Health" score={audit.overall_score} />
                            <ScoreRing label="Performance" score={audit.scores.performance} />
                            <ScoreRing label="Technical SEO" score={audit.scores.seo} />
                            <ScoreRing label="Security Headers" score={audit.scores.security} />
                        </div>

                        {/* Telemetry Strip */}
                        <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3 mt-6 pt-6 border-t border-[#262626] text-xs">
                            <div className="p-3 rounded-lg bg-[#0B0B0B] border border-[#262626]">
                                <span className="text-[#777777] block">TTFB Latency</span>
                                <strong className="text-white text-sm">{audit.metrics.ttfb_ms} ms</strong>
                            </div>
                            <div className="p-3 rounded-lg bg-[#0B0B0B] border border-[#262626]">
                                <span className="text-[#777777] block">HTML Payload</span>
                                <strong className="text-white text-sm">{audit.metrics.html_kb} KB</strong>
                            </div>
                            <div className="p-3 rounded-lg bg-[#0B0B0B] border border-[#262626]">
                                <span className="text-[#777777] block">Blocking Scripts</span>
                                <strong className="text-white text-sm">{audit.metrics.blocking_scripts}</strong>
                            </div>
                            <div className="p-3 rounded-lg bg-[#0B0B0B] border border-[#262626]">
                                <span className="text-[#777777] block">Missing Img Alt</span>
                                <strong className="text-white text-sm">
                                    {audit.metrics.missing_alt_images}/{audit.metrics.total_images}
                                </strong>
                            </div>
                            <div className="p-3 rounded-lg bg-[#0B0B0B] border border-[#262626]">
                                <span className="text-[#777777] block">JSON-LD Schemas</span>
                                <strong className="text-white text-sm">{audit.metrics.json_ld_count}</strong>
                            </div>
                            <div className="p-3 rounded-lg bg-[#0B0B0B] border border-[#262626]">
                                <span className="text-[#777777] block">Compression</span>
                                <strong className="text-white text-sm uppercase">{audit.metrics.compression}</strong>
                            </div>
                        </div>
                    </div>

                    {/* Two Columns: Findings + Technical Details */}
                    <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div className="lg:col-span-7 p-6 bg-[#151515] border border-[#262626] rounded-2xl space-y-4">
                            <div className="flex items-center gap-2 pb-3 border-b border-[#262626]">
                                <Gauge className="w-4 h-4 text-[#FFD400]" />
                                <h3 className="text-sm font-bold text-white uppercase tracking-wider">
                                    Priority Optimization Findings
                                </h3>
                            </div>

                            <div className="space-y-3">
                                {audit.findings.map((f, idx) => (
                                    <div key={idx} className="p-4 rounded-xl bg-[#0B0B0B] border border-[#262626]">
                                        <div className="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                            <span className="text-sm font-bold text-white">{f.title}</span>
                                            <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase border ${severityBadge(f.severity)}`}>
                                                {f.severity} &bull; {f.category}
                                            </span>
                                        </div>
                                        <p className="text-xs text-[#888888] leading-relaxed">{f.detail}</p>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="lg:col-span-5 space-y-6">
                            {/* SEO Signals */}
                            <div className="p-6 bg-[#151515] border border-[#262626] rounded-2xl space-y-3">
                                <div className="flex items-center gap-2 pb-3 border-b border-[#262626]">
                                    <FileText className="w-4 h-4 text-[#FFD400]" />
                                    <h3 className="text-sm font-bold text-white uppercase tracking-wider">
                                        On-Page SEO Snapshot
                                    </h3>
                                </div>
                                <div className="text-xs space-y-2.5">
                                    <div>
                                        <span className="text-[#777777] block">Title Tag ({audit.seo_tags.title_length} chars)</span>
                                        <span className="text-white font-medium">{audit.seo_tags.title || 'Missing <title>'}</span>
                                    </div>
                                    <div>
                                        <span className="text-[#777777] block">Meta Description ({audit.seo_tags.meta_description_length} chars)</span>
                                        <span className="text-[#D4D4D4]">{audit.seo_tags.meta_description || 'Missing meta description'}</span>
                                    </div>
                                    <div>
                                        <span className="text-[#777777] block">Canonical URL</span>
                                        <span className="text-[#FFD400] break-all">{audit.seo_tags.canonical || 'Missing canonical tag'}</span>
                                    </div>
                                    <div className="flex items-center justify-between pt-1">
                                        <span className="text-[#888888]">Headings (H1 / H2)</span>
                                        <span className="text-white font-mono">
                                            {audit.metrics.h1_count} H1 / {audit.metrics.h2_count} H2
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="text-[#888888]">Open Graph Complete</span>
                                        <span className={audit.seo_tags.has_og_complete ? 'text-emerald-400 font-semibold' : 'text-amber-400 font-semibold'}>
                                            {audit.seo_tags.has_og_complete ? 'Yes' : 'Incomplete'}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {/* Security & Cache Checklist */}
                            <div className="p-6 bg-[#151515] border border-[#262626] rounded-2xl space-y-3">
                                <div className="flex items-center gap-2 pb-3 border-b border-[#262626]">
                                    <ShieldCheck className="w-4 h-4 text-[#FFD400]" />
                                    <h3 className="text-sm font-bold text-white uppercase tracking-wider">
                                        Security &amp; Caching Checks
                                    </h3>
                                </div>
                                <ul className="space-y-2 text-xs">
                                    {[
                                        ['HTTPS Enforced', audit.security_headers.https],
                                        ['HSTS Header', audit.security_headers.hsts],
                                        ['X-Content-Type-Options', audit.security_headers.x_content_type_options],
                                        ['Clickjacking Guard (XFO/CSP)', audit.security_headers.frame_protection],
                                        ['Page Cache Control', audit.security_headers.page_caching],
                                    ].map(([label, ok]) => (
                                        <li key={String(label)} className="flex items-center justify-between py-1 border-b border-[#262626]/60 last:border-0">
                                            <span className="text-[#A3A3A3]">{label}</span>
                                            {ok ? (
                                                <span className="inline-flex items-center gap-1 text-emerald-400 font-semibold">
                                                    <CheckCircle2 className="w-3.5 h-3.5" /> Pass
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center gap-1 text-amber-400 font-semibold">
                                                    <ShieldAlert className="w-3.5 h-3.5" /> Missing
                                                </span>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Bottom CTA */}
            <section className="py-16 bg-[#0B0B0B]">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="p-8 bg-[#151515] border border-[#FFD400]/30 rounded-2xl flex flex-col md:flex-row items-center justify-between gap-6">
                        <div>
                            <h2 className="text-2xl font-extrabold text-white">
                                Want these WordPress, WooCommerce, or Laravel bottlenecks fixed white-label?
                            </h2>
                            <p className="mt-2 text-sm text-[#A3A3A3]">
                                Hand off a client’s slow site for a fixed 5–10 hour Paid Pilot Sprint (caching, render-blocking scripts, N+1 queries, and schema).
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-3 shrink-0">
                            <a
                                href="https://cal.com/navdeep-jethwa/15min"
                                target="_blank"
                                rel="noopener noreferrer"
                                onClick={() => trackEvent('schedule_call_click', { location: 'site_audit_bottom' })}
                                className="btn-primary py-3 px-6 text-sm"
                            >
                                <Calendar className="w-4 h-4" />
                                <span>Book 15-Min Call</span>
                            </a>
                            <Link href="/white-label-partner" className="btn-secondary py-3 px-6 text-sm">
                                <span>Agency Partner Model</span>
                                <ArrowRight className="w-4 h-4 text-[#FFD400]" />
                            </Link>
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
