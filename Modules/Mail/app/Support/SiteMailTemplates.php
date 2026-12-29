<?php

namespace Modules\Mail\Support;

use InvalidArgumentException;

/**
 * Built-in default templates for the emails the CMS itself sends.
 *
 * {@see TemplatedMail} uses them when the `mail_templates` row with the same slug is
 * missing, disabled or blank, so a message never goes out with an empty body.
 */
class SiteMailTemplates
{
    /**
     * @return array<string, array{name: string, subject: string, body: string}>
     */
    public static function all(): array
    {
        return [
            'customer-register-verify-email' => [
                'name' => 'Customer: verify email',
                'subject' => 'Please verify your email',
                'body' => self::layout('Please verify your email', '
                    <p>Hello ##customer_name##,</p>
                    <p>Thank you for registering. Please confirm your email address to activate your account.</p>
                    '.self::button('##link##', 'Verify my email')),
            ],
            'admin-notification-customer-registartion' => [
                'name' => 'Admin: new customer registration',
                'subject' => 'New customer registration',
                'body' => self::layout('New customer registration', '
                    <p>A new customer has registered on the website.</p>
                    '.self::details(['Name' => '##customer_name##', 'Email' => '##customer_email##', 'Contact number' => '##customer_contact##', 'Customer id' => '##customer_id##']).'
                    '.self::button('##review_url##', 'Open the customer')),
            ],
            'customer-reset-password' => [
                'name' => 'Customer: reset password',
                'subject' => 'Reset your password',
                'body' => self::layout('Reset your password', '
                    <p>We received a request to reset the password for ##email##.</p>
                    '.self::button('##reset_url##', 'Choose a new password').'
                    <p>If you did not ask for this, you can ignore this email. Your password will not change.</p>'),
            ],
            'admin-reset-password' => [
                'name' => 'Admin: reset password',
                'subject' => 'Reset your admin password',
                'body' => self::layout('Reset your admin password', '
                    <p>We received a request to reset the admin password for ##email##.</p>
                    '.self::button('##reset_url##', 'Choose a new password').'
                    <p>If you did not ask for this, you can ignore this email.</p>'),
            ],
            'contact-us-inquiry' => [
                'name' => 'Admin: contact enquiry',
                'subject' => 'New enquiry from the website',
                'body' => self::layout('New enquiry', '
                    <p>Someone sent an enquiry through the website contact form.</p>
                    '.self::details(['Name' => '##name##', 'Email' => '##email##', 'Phone' => '##phone##', 'Message' => '##question##'])),
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return array{name: string, subject: string, body: string}
     */
    public static function definition(string $slug): array
    {
        return self::all()[$slug] ?? throw new InvalidArgumentException("No default mail template for [{$slug}].");
    }

    private static function layout(string $heading, string $inner): string
    {
        return '<div style="background:#F4F6F8;padding:24px 0;font-family:Arial,Helvetica,sans-serif;">'
            .'<table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border-radius:8px;overflow:hidden;">'
            .'<tr><td style="background:#0F2A44;color:#FFFFFF;padding:18px 28px;font-size:18px;font-weight:bold;">##app_name##</td></tr>'
            .'<tr><td style="padding:28px;color:#1F2937;font-size:15px;line-height:1.6;">'
            .'<h2 style="margin:0 0 16px;color:#0F2A44;font-size:20px;">'.$heading.'</h2>'
            .trim($inner)
            .'</td></tr>'
            .'<tr><td style="padding:16px 28px;background:#F4F6F8;color:#6B7280;font-size:12px;">This email was sent by ##app_name## &middot; <a href="##base_url##" style="color:#6B7280;">##base_url##</a></td></tr>'
            .'</table></div>';
    }

    private static function button(string $url, string $label): string
    {
        return '<p style="margin:24px 0;"><a href="'.$url.'" style="background:#C2410C;color:#FFFFFF;text-decoration:none;padding:12px 22px;border-radius:6px;display:inline-block;font-weight:bold;">'.$label.'</a></p>';
    }

    /**
     * @param  array<string, string>  $rows
     */
    private static function details(array $rows): string
    {
        $html = '<table role="presentation" cellpadding="6" cellspacing="0" style="margin:12px 0;border-collapse:collapse;">';
        foreach ($rows as $label => $value) {
            $html .= '<tr><td style="color:#6B7280;vertical-align:top;padding-right:16px;">'.$label.'</td><td style="font-weight:bold;">'.$value.'</td></tr>';
        }

        return $html.'</table>';
    }
}
