<?php

use App\Models\User;
use App\Notifications\LinxoImportFailed;
use Illuminate\Support\Facades\Notification;

test('a mail is sent to the user when the Linxo import fails', function () {
    Notification::fake();
    // A program that does not exist: the export fails
    config(['services.linxo.node' => 'linxo-node-that-does-not-exist']);

    $user = (new User())->forceFill([
        'name' => 'Test', 'email' => 'linxo-fail@example.com', 'password' => 'secret', 'token' => 'token',
        'linxo_login' => 'me@example.com', 'linxo_password' => 'secret',
    ]);
    $user->save();

    $this->artisan('linxo:import', ['--user' => $user->id])->assertFailed();

    expect($user->refresh()->linxo_error)->not->toBeNull();
    Notification::assertSentTo($user, LinxoImportFailed::class, function ($notification, $channels) use ($user) {
        $mail = $notification->toMail($user);
        return $channels === ['mail'] && str_contains($mail->subject, 'Linxo');
    });
});
