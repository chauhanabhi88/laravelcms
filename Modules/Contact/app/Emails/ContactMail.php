<?php

namespace Modules\Contact\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Contact\Models\Contact;
use Modules\Mail\Support\TemplatedMail;

class ContactMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(protected Contact $contactEntity) {}

    /**
     * Build the message from the `contact-us-inquiry` template.
     */
    public function build(): static
    {
        $contact = $this->contactEntity;

        return TemplatedMail::apply($this, 'contact-us-inquiry', (string) settings('mail', 'recipient_admin_email'), [
            'name' => $contact->name,
            'email' => $contact->email,
            'phone' => $contact->contact_number,
            'question' => $contact->content,
        ]);
    }
}
