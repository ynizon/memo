<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Mail sent to the user when the automatic import of his Linxo history failed.
 */
class LinxoImportFailed extends Notification
{
    public function __construct(protected string $error)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject(config('app.name') . ' - ' . __('Linxo import failed'))
            ->line(__('The automatic import of your Linxo history failed.'))
            ->line(__('Error') . ' : ' . Str::limit($this->error, 1000))
            ->line(__('If Linxo asks for it, synchronize your bank again on linxo.com, and check your Linxo access in your profile.'))
            ->action(__('Open my profile'), route('profile.edit') . '#linxo');
    }
}
