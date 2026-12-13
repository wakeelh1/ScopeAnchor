<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClientLinkService
{
    /** How many days a new link works. */
    public const VALID_DAYS = 14;

    /**
     * Create a new secure link and stop all older links of this project.
     * Only the hash of the token is saved. The real token is returned once.
     *
     * @return array{link: \App\Models\ClientLink, token: string, url: string}
     */
    public function generate(Project $project): array
    {
        return DB::transaction(function () use ($project) {
            $project->clientLinks()
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $token = Str::random(48);

            $link = $project->clientLinks()->create([
                'token_hash' => self::hash($token),
                'expires_at' => now()->addDays(self::VALID_DAYS),
            ]);

            return [
                'link' => $link,
                'token' => $token,
                'url' => route('client.scope', ['token' => $token]),
            ];
        });
    }

    /** Stop every link of this project that still works. Returns how many were stopped. */
    public function revokeActive(Project $project): int
    {
        return $project->clientLinks()
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
