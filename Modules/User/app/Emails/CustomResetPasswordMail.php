<?php

namespace Modules\User\Emails;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Modules\Mail\Support\TemplatedMail;

class CustomResetPasswordMail extends ResetPassword
{
    /**
     * Build the message from the `admin-reset-password` template.
     */
    public function toMail($notifiable): MailMessage
    {
        $token = $this->token;
        $mail = TemplatedMail::resolve('admin-reset-password', [
            'email' => $notifiable->email,
            'token' => $token,
            'reset_url' => route('password.reset', updateUrlParams([['token' => $token, 'email' => $notifiable->email]])),
        ]);
        $template = $mail['template'];

        return (new MailMessage)
            ->from($template->getSenderEmail(), $template->getSenderName())
            ->subject($mail['subject'])
            ->cc(TemplatedMail::addresses((string) $template->cc))
            ->bcc(TemplatedMail::addresses((string) $template->bcc))
            ->view('mail::body', ['body' => $mail['body'], 'token' => $token]);
    }
}
