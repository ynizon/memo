<?php

use App\Models\User;

function makeUser(string $email, bool $admin = false): User
{
    $user = (new User())->forceFill([
        'name' => $email, 'email' => $email, 'password' => 'secret', 'token' => 'token', 'admin' => $admin,
    ]);
    $user->save();
    return $user;
}

test('the user whose e-mail is ADMIN_EMAIL sees all the users, even with a cached config', function () {
    config(['app.admin_email' => 'boss@example.com']);
    $boss = makeUser('boss@example.com');
    makeUser('other@example.com');

    $this->actingAs($boss)->get('/users')->assertOk()->assertSee('other@example.com');
});

test('a user flagged admin sees all the users', function () {
    config(['app.admin_email' => '']);
    $admin = makeUser('admin@example.com', true);
    makeUser('other@example.com');

    $this->actingAs($admin)->get('/users')->assertOk()->assertSee('other@example.com');
});

test('a simple user can not see the users nor give himself the admin right', function () {
    config(['app.admin_email' => 'boss@example.com']);
    $user = makeUser('user@example.com');

    $this->actingAs($user)->get('/users')->assertForbidden();
    $this->actingAs($user)->get('/users/' . $user->id . '/toggleAdmin')->assertForbidden();
    $this->actingAs($user)->get('/users/' . $user->id . '/togglePremium')->assertForbidden();
    expect($user->refresh()->admin)->toBeFalsy();
});
