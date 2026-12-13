<?php

use App\Enums\AiVerdict;
use App\Models\Project;
use App\Services\ScopeCheckService;

function scopeVersion()
{
    $project = Project::factory()->withApprovedScope()->create();

    return $project->approvedVersion()->with('items')->first();
}

it('keeps a clean answer as it is', function () {
    $version = scopeVersion();
    $itemId = $version->items->first()->id;

    $result = app(ScopeCheckService::class)->normalize([
        'verdict' => 'included',
        'reason' => 'The home page is already in the scope.',
        'matched_item_id' => $itemId,
    ], $version);

    expect($result['verdict'])->toBe(AiVerdict::Included)
        ->and($result['reason'])->toBe('The home page is already in the scope.')
        ->and($result['matched_item_id'])->toBe($itemId)
        ->and($result['status'])->toBe('ok');
});

it('accepts a verdict in capital letters', function () {
    $result = app(ScopeCheckService::class)->normalize([
        'verdict' => ' EXTRA ',
        'reason' => 'New work.',
        'matched_item_id' => 0,
    ], scopeVersion());

    expect($result['verdict'])->toBe(AiVerdict::Extra)
        ->and($result['matched_item_id'])->toBeNull();
});

it('turns an unknown verdict into unclear', function () {
    $service = app(ScopeCheckService::class);
    $version = scopeVersion();

    foreach (['maybe', '', null, 123, ['included']] as $bad) {
        $result = $service->normalize(['verdict' => $bad, 'reason' => 'x'], $version);

        expect($result['verdict'])->toBe(AiVerdict::Unclear);
    }
});

it('drops a matched item that is not part of this version', function () {
    $version = scopeVersion();
    $foreignItemId = scopeVersion()->items->first()->id;

    $result = app(ScopeCheckService::class)->normalize([
        'verdict' => 'extra',
        'reason' => 'x',
        'matched_item_id' => $foreignItemId,
    ], $version);

    expect($result['matched_item_id'])->toBeNull();

    $result = app(ScopeCheckService::class)->normalize([
        'verdict' => 'extra',
        'reason' => 'x',
        'matched_item_id' => 999999,
    ], $version);

    expect($result['matched_item_id'])->toBeNull();
});

it('uses a default reason when the reason is empty', function () {
    $result = app(ScopeCheckService::class)->normalize([
        'verdict' => 'unclear',
        'reason' => '   ',
    ], scopeVersion());

    expect($result['reason'])->not->toBe('')
        ->and($result['reason'])->toContain('review');
});

it('cuts a very long reason to 500 characters', function () {
    $result = app(ScopeCheckService::class)->normalize([
        'verdict' => 'extra',
        'reason' => str_repeat('a', 900),
    ], scopeVersion());

    expect(strlen($result['reason']))->toBe(500);
});

it('returns a safe "failed" result and never throws when the AI cannot be reached', function () {
    config(['scopeanchor.ai_provider' => 'no-such-provider']);

    $result = app(ScopeCheckService::class)->check(scopeVersion(), 'Please add a blog section.');

    expect($result['status'])->toBe('failed')
        ->and($result['verdict'])->toBe(AiVerdict::Unclear)
        ->and($result['matched_item_id'])->toBeNull()
        ->and($result['reason'])->toBe(ScopeCheckService::FAILED_REASON);
});
