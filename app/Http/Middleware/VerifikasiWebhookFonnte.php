<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifikasiWebhookFonnte
{
    public function handle(Request $request, Closure $next): Response
    {
        $rahasia = (string) config('services.fonnte.webhook_secret');

        // Secret boleh lewat query (?secret=...) atau header X-Webhook-Secret
        $kiriman = $request->header('X-Webhook-Secret', $request->query('secret', ''));
        if (! is_string($kiriman)) {
            $kiriman = '';
        }

        if ($rahasia === '' || ! hash_equals($rahasia, $kiriman)) {
            Log::warning('Webhook Fonnte ditolak: secret tidak valid.', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['status' => 'ditolak'], 403);
        }

        return $next($request);
    }
}
