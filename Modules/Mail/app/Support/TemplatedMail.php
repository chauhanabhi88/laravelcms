<?php

namespace Modules\Mail\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Modules\Mail\Models\MailTemplate;

/**
 * Resolves a mail template by slug and fills in its placeholders.
 *
 * Templates are edited in the admin, so a row can be missing, disabled or blank.
 * In that case the built-in default from {@see SiteMailTemplates} is used and a warning
 * is logged: a message never goes out with an empty body.
 *
 * Values are HTML-escaped (line breaks kept) before they go into the body, because they
 * come from website visitors. Subjects get plain values with line breaks removed.
 */
class TemplatedMail
{
    /**
     * @param  array<string, scalar|null>  $params
     * @return array{template: MailTemplate, subject: string, body: string, usedFallback: bool}
     */
    public static function resolve(string $slug, array $params): array
    {
        $template = MailTemplate::query()
            ->where('slug', $slug)
            ->where('status', config('core.enabled'))
            ->first();

        $usedFallback = false;
        if (! $template || preg_replace('/[\s\x{00A0}]+/u', '', strip_tags(html_entity_decode((string) $template->body))) === '') {
            Log::warning('Mail template missing, disabled or empty; sending the built-in default.', ['slug' => $slug]);
            $template = new MailTemplate(['slug' => $slug, 'status' => config('core.enabled')] + SiteMailTemplates::definition($slug));
            $usedFallback = true;
        }

        $rendered = $template->replicate();
        $rendered->body = html_entity_decode((string) $template->body);

        $escaped = array_map(fn ($value) => is_scalar($value) ? nl2br(e((string) $value)) : $value, $params);
        $plain = array_map(fn ($value) => is_scalar($value) ? trim(preg_replace('/\s+/', ' ', (string) $value)) : $value, $params);

        $body = '<html>'.$rendered->setMailParams($escaped ?: ['_' => ''])->getContent().'</html>';
        $subject = (string) $rendered->setMailParams($plain ?: ['_' => ''])->getSubject();

        return compact('template', 'subject', 'body', 'usedFallback');
    }

    /**
     * Fill a Mailable from the template: recipient, sender, cc/bcc, subject and body.
     *
     * @param  array<string, scalar|null>  $params
     */
    public static function apply(Mailable $mailable, string $slug, string $recipients, array $params): Mailable
    {
        $mail = self::resolve($slug, $params);
        $template = $mail['template'];

        $mailable->to(self::addresses($recipients))
            ->from($template->getSenderEmail(), $template->getSenderName())
            ->subject($mail['subject']);

        if ($cc = self::addresses((string) $template->cc)) {
            $mailable->cc($cc);
        }
        if ($bcc = self::addresses((string) $template->bcc)) {
            $mailable->bcc($bcc);
        }

        return $mailable->view('mail::body', ['body' => $mail['body']]);
    }

    /**
     * @return list<string>
     */
    public static function addresses(string $list): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $list)), fn ($address) => $address !== ''));
    }
}
