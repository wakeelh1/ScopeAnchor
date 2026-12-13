<?php

use App\Models\User;

it('registers a freelancer and ignores a posted role', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Ali Khan',
        'email' => 'Ali@Example.com',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'role' => 'admin',
    ]);

    $response->assertRedirect(route('dashboard'));

    $user = User::where('email', 'ali@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('freelancer')
        ->and($user->is_active)->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

it('rejects a weak password and a duplicate email', function () {
    makeFreelancer(['email' => 'taken@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Ali Khan',
        'email' => 'taken@example.com',
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
});

it('logs in with the right password', function () {
    $user = makeFreelancer(['email' => 'ali@example.com']);

    $this->post(route('login.store'), [
        'email' => 'ali@example.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('sends an admin to the users page after login', function () {
    User::factory()->admin()->create(['email' => 'boss@example.com']);

    $this->post(route('login.store'), [
        'email' => 'boss@example.com',
        'password' => 'password',
    ])->assertRedirect(route('admin.users.index'));
});

it('does not log in with a wrong password', function () {
    makeFreelancer(['email' => 'ali@example.com']);

    $this->post(route('login.store'), [
        'email' => 'ali@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not log in a deactivated account', function () {
    User::factory()->inactive()->create(['email' => 'off@example.com']);

    $this->post(route('login.store'), [
        'email' => 'off@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs out a user whose account was deactivated while logged in', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('blocks login after five wrong attempts', function () {
    makeFreelancer(['email' => 'ali@example.com']);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), [
            'email' => 'ali@example.com',
            'password' => 'wrong-password',
        ]);
    }

    // Even the right password is refused now.
    $this->post(route('login.store'), [
        'email' => 'ali@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs out', function () {
    $user = makeFreelancer();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
