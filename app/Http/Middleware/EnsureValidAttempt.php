<?php

namespace App\Http\Middleware;

use App\Models\TestAttempt;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidAttempt
{
    public const SESSION_KEY = 'participant_attempt_token';

    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) ($request->session()->get(self::SESSION_KEY) ?? $request->cookie(self::SESSION_KEY, ''));

        if ($token === '') {
            return redirect('/akses')->with('error', 'Sesi akses peserta tidak ditemukan. Silakan masukkan kode sesi atau buka link undangan Anda.');
        }

        $attempt = TestAttempt::query()
            ->with(['session.sessionModules.module', 'participant', 'moduleStates'])
            ->where('attempt_token', $token)
            ->first();

        if ($attempt === null || $attempt->session === null) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect('/akses')->with('error', 'Sesi akses tidak valid atau sudah tidak tersedia.');
        }

        $request->attributes->set('attempt', $attempt);

        return $next($request);
    }
}
