<?php

namespace Modules\Customer\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Modules\Customer\Models\Customer;
use Modules\Mail\Support\TemplatedMail;

class CustomerEmailVerifyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(protected Customer $customerEntity) {}

    /**
     * Build the message from the `customer-register-verify-email` template.
     */
    public function build(): static
    {
        $customer = $this->customerEntity;

        return TemplatedMail::apply($this, 'customer-register-verify-email', (string) $customer->email, [
            // A signed, expiring link: encrypt_It() uses a key that ships in the source code, so anyone
            // with the code could forge a link and verify an address they do not own.
            'link' => URL::temporarySignedRoute(
                'customer.email.verification',
                now()->addMinutes((int) config('customer.verification_link_expire_minutes')),
                updateUrlParams(['type' => config('core.route_type'), $customer->id]),
            ),
            'customer_name' => trim($customer->first_name.' '.$customer->last_name),
        ]);
    }
}
