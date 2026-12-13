<?php

use App\Enums\ProjectStatus;
use App\Mail\ClientLinkMail;
use App\Models\ClientLink;
use App\Services\ClientLinkService;
use Illuminate\Support\Facades\Mail;

it('shows the "not valid" page for a wrong token', function () {
    $this->get(route('client.scope', str_repeat('a', 48)))
        ->assertNotFound()
        ->assertSee('This link is not valid');

    $this->get(route('client.scope', 'short'))
        ->assertNotFound()
        ->assertSee('This link is not valid');
});

it('opens the scope page with a valid token', function () {
    $project = makePendingProject(makeFreelancer(), ['title' => 'Bakery Website']);
    $token = makeClientToken($project);

    $this->get(route('client.scope', $token))
        ->assertOk()
        ->assertSee('Bakery Website')
        ->assertSee('Home page design');
});

it('rejects an expired link', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    ClientLink::query()->update(['expires_at' => now()->subMinute()]);

    $this->get(route('client.scope', $token))
        ->assertNotFound()
        ->assertSee('This link is not valid');
});

it('rejects a revoked link', function () {
    $user = makeFreelancer();
    $project = makePendingProject($user);
    $token = makeClientToken($project);

    $this->actingAs($user)
        ->delete(route('projects.client-link.revoke', $project))
        ->assertSessionHas('success');

    auth()->logout();

    $this->get(route('client.scope', $token))->assertNotFound();
});

it('stops the old link when a new one is created', function () {
    $project = makePendingProject(makeFreelancer());

    $old = makeClientToken($project);
    $new = makeClientToken($project);

    $this->get(route('client.scope', $old))->assertNotFound();
    $this->get(route('client.scope', $new))->assertOk();
});

it('stores only the hash of the token', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    $link = ClientLink::first();

    expect($link->token_hash)->toBe(hash('sha256', $token))
        ->and($link->token_hash)->not->toBe($token)
        ->and($link->toArray())->not->toHaveKey('token_hash');
});

it('saves when the link was last opened and hides the token from other sites', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    expect(ClientLink::first()->last_used_at)->toBeNull();

    $this->get(route('client.scope', $token))
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'no-referrer');

    expect(ClientLink::first()->last_used_at)->not->toBeNull();
});

it('shows a closed project without any decision form', function () {
    $project = makePendingProject(makeFreelancer(), ['status' => ProjectStatus::Completed]);
    $token = makeClientToken($project);

    $this->get(route('client.scope', $token))
        ->assertOk()
        ->assertSee('This project is closed')
        ->assertDontSee('Send decision');

    $this->post(route('client.scope.decide', $token), [
        'decision' => 'approve',
        'signed_name' => 'Sana Bakers',
        'confirm' => '1',
    ])->assertSessionHas('error');
});

it('creates a link only after the scope was submitted', function () {
    $user = makeFreelancer();
    $draft = makeDraftProject($user);

    $this->actingAs($user)
        ->post(route('projects.client-link.store', $draft))
        ->assertSessionHas('error');

    expect(ClientLink::count())->toBe(0);
});

it('shows the new link once after creating it', function () {
    $user = makeFreelancer();
    $project = makePendingProject($user);

    $this->actingAs($user)
        ->post(route('projects.client-link.store', $project))
        ->assertSessionHas('new_client_link');

    expect(ClientLink::count())->toBe(1);
});

it('emails the link to the client', function () {
    Mail::fake();

    $user = makeFreelancer();
    $project = makePendingProject($user, ['client_email' => 'sana@example.com']);

    $this->actingAs($user)
        ->post(route('projects.client-link.email', $project))
        ->assertSessionHas('success');

    Mail::assertSent(ClientLinkMail::class, fn ($mail) => $mail->hasTo('sana@example.com'));
});

it('does not email when the project has no client email', function () {
    Mail::fake();

    $user = makeFreelancer();
    $project = makePendingProject($user, ['client_email' => null]);

    $this->actingAs($user)
        ->post(route('projects.client-link.email', $project))
        ->assertSessionHas('error');

    Mail::assertNothingSent();
});

it('builds a url that contains the raw token', function () {
    $project = makePendingProject(makeFreelancer());

    $result = app(ClientLinkService::class)->generate($project);

    expect($result['url'])->toContain($result['token'])
        ->and(strlen($result['token']))->toBe(48);
});
