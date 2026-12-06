<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Auto-retry ringan untuk koneksi TiDB Cloud yang sempat terputus saat idle/handshake
        DB::connection('mysql')->setReconnector(function ($connection): void {
            $attempts = 0;
            while (true) {
                try {
                    DB::purge('mysql');
                    $connection->reconnect();

                    return;
                } catch (\Throwable $e) {
                    $attempts++;
                    $msg = $e->getMessage();
                    $isTransient = str_contains($msg, 'forcibly closed')
                        || str_contains($msg, 'server has gone away')
                        || str_contains($msg, 'Lost connection');

                    if (!$isTransient || $attempts >= 2) {
                        throw $e;
                    }

                    usleep(100000);
                }
            }
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            $username = Str::lower((string) $request->input('username', 'guest'));

            return Limit::perMinute(5)
                ->by($username . '|' . $request->ip())
                ->response(function (Request $request, array $headers) {
                    $message = 'Terlalu banyak percobaan login. Silakan tunggu 1 menit sebelum mencoba masuk kembali.';

                    if ($request->expectsJson()) {
                        return response()->json(['message' => $message], 429, $headers);
                    }

                    return back()
                        ->withInput($request->only('username', 'role'))
                        ->withErrors(['username' => $message]);
                });
        });

        RateLimiter::for('public-tracking', function (Request $request) {
            return Limit::perMinute(30)
                ->by($request->ip())
                ->response(function (Request $request, array $headers) {
                    $message = 'Terlalu banyak permintaan pelacakan resi dari alamat IP Anda. Silakan tunggu 1 menit sebelum mencoba kembali.';

                    if ($request->expectsJson()) {
                        return response()->json(['message' => $message], 429, $headers);
                    }

                    $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Batas Permintaan - TrackingDTS</title></head><body style="font-family:sans-serif;background:#f8fafc;color:#1e293b;margin:0;padding:32px;display:flex;align-items:center;justify-content:center;min-height:100vh;"><div style="max-width:480px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;text-align:center;"><h1 style="font-size:18px;margin:0 0 10px;">Terlalu Banyak Permintaan</h1><p style="font-size:14px;color:#475569;line-height:1.6;margin:0 0 20px;">' . e($message) . '</p><a href="/" style="display:inline-block;padding:10px 16px;background:#2563eb;color:#fff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:600;">Kembali ke Beranda</a></div></body></html>';

                    return response($html, 429, array_merge($headers, [
                        'Content-Type' => 'text/html; charset=UTF-8',
                    ]));
                });
        });

        RateLimiter::for('route-cache', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('password-update', function (Request $request) {
            return Limit::perMinute(5)->by((string) ($request->user()?->id ?: $request->ip()));
        });
    }
}
