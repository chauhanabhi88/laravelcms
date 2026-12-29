<?php

namespace Modules\Customer\Emails;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Modules\Mail\Support\TemplatedMail;

class ResetPasswordMail extends ResetPassword
{
    /**
     * Build the message from the `customer-reset-password` template.
     */
    public function toMail($notifiable): MailMessage
    {
        $token = $this->token;
        $mail = TemplatedMail::resolve('customer-reset-password', [
            'email' => $notifiable->email,
            'token' => $token,
            'reset_url' => route('customer.reset', updateUrlParams(['type' => config('core.route_type'), ['token' => $token, 'email' => $notifiable->email]])),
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
