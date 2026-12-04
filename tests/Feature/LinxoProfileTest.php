<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->user = (new User())->forceFill([
        'name' => 'Test', 'email' => 'linxo@example.com', 'password' => 'secret', 'token' => 'token',
    ]);
    $this->user->save();
    $this->actingAs($this->user);
});

test('the Linxo access is saved from the profile, with an encrypted password', function () {
    $this->get('/profile')->assertOk()->assertSee('linxo_login', false);

    $this->post('/users/linxo', ['linxo_login' => 'me@example.com', 'linxo_password' => 'my-secret'])
        ->assertRedirect(route('profile.edit') . '#linxo');

    $this->user->refresh();
    expect($this->user->linxo_login)->toBe('me@example.com')
        ->and($this->user->linxo_password)->toBe('my-secret')
        ->and(DB::table('users')->where('id', $this->user->id)->value('linxo_password'))->not->toContain('my-secret');

    // An empty password keeps the saved one
    $this->post('/users/linxo', ['linxo_login' => 'me@example.com', 'linxo_password' => '']);
    expect($this->user->refresh()->linxo_password)->toBe('my-secret');

    // Without login, the access is removed
    $this->post('/users/linxo', ['linxo_login' => '', 'linxo_password' => '']);
    $this->user->refresh();
    expect($this->user->linxo_login)->toBeNull()
        ->and($this->user->linxo_password)->toBeNull();
});
