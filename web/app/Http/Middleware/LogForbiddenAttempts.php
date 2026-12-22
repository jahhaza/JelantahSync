<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * FR-03 minimal: catat percobaan 403 oleh pengguna login (mis. collector ke
 * URL admin). Audit log lengkap untuk aksi penting menyusul di W1.7.
 */
class LogForbiddenAttempts
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $response = $next($request);
        } catch (Throwable $e) {
            if ($this->isForbidden($e)) {
                $this->record($request);
            }

            throw $e;
        }

        if ($response->getStatusCode() === 403) {
            $this->record($request);
        }

        return $response;
    }

    private function isForbidden(Throwable $e): bool
    {
        return $e instanceof AuthorizationException
            || $e instanceof AccessDeniedHttpException
            || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 403);
    }

    private function record(Request $request): void
    {
        $user = $request->user();

        if (! $user) {
            return;
        }

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'access.denied',
            'subject_type' => null,
            'subject_id' => null,
            'detail' => [
                'method' => $request->method(),
                'path' => $request->path(),
                'role' => $user->role,
            ],
            'ip' => $request->ip(),
        ]);
    }
}
