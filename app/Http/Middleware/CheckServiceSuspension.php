<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckServiceSuspension
{
    /**
     * Paths that remain accessible even when the system is suspended.
     *
     * @var array<int, string>
     */
    protected array $except = [
        'skillance-control*',
        'dokumen*',
        'build*',
        'css*',
        'js*',
        'images*',
        'storage*',
        'favicon.ico',
        'robots.txt',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isServiceSuspended()) {
            return $next($request);
        }

        foreach ($this->except as $pattern) {
            if ($request->is($pattern)) {
                return $next($request);
            }
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status' => false,
                'code' => 'SERVICE_MAINTENANCE',
                'message' => 'Sistem SIMS sedang dalam pemeliharaan (maintenance) berkala untuk peningkatan layanan. Silakan coba beberapa saat lagi.',
            ], 503);
        }

        return response()->view('billing.suspended', [
            'whatsapp' => '082291700778',
            'whatsappDisplay' => '0822-9170-0778',
            'whatsappUrl' => 'https://wa.me/6282291700778?text='.urlencode('Halo Skillance Digital Indonesia, saya ingin berkonsultasi mengenai layanan pembuatan website / sistem informasi sekolah (SIMS).'),
        ], 503);
    }

    /**
     * Check if service is currently suspended due to overdue billing.
     */
    protected function isServiceSuspended(): bool
    {
        if (config('app.billing_suspended', false)) {
            return true;
        }

        try {
            return Setting::query()->where('key', 'billing_suspended')->value('value') === '1';
        } catch (\Throwable $e) {
            return false;
        }
    }
}
