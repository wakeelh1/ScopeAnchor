<?php

namespace App\Http\Middleware;

use App\Models\ClientLink;
use App\Services\ClientLinkService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveClientLink
{
    /**
     * Finds the project that belongs to the secret token in the URL.
     * A wrong, expired or revoked token always shows the same "not valid" page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->route('token');

        $link = null;

        // Our tokens are always 48 characters. Anything else is rejected early.
        if (strlen($token) === 48) {
            $link = ClientLink::with('project.user')
                ->where('token_hash', ClientLinkService::hash($token))
                ->first();
        }

        if (! $link || ! $link->isValid() || ! $link->project) {
            return $this->protect(response()->view('client.expired', [], 404));
        }

        // Save "last opened" at most once a minute.
        if ($link->last_used_at === null || $link->last_used_at->lt(now()->subMinute())) {
            $link->update(['last_used_at' => now()]);
        }

        $request->attributes->set('clientLink', $link);
        $request->attributes->set('clientProject', $link->project);

        return $this->protect($next($request));
    }

    /** The token is in the URL, so do not leak it through the Referer header or the cache. */
    private function protect(Response $response): Response
    {
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
