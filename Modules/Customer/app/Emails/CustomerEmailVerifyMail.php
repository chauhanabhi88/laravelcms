<?php

namespace Modules\Customer\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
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
            'link' => route('customer.email.verification', updateUrlParams(['type' => config('core.route_type'), encrypt_It($customer->id)])),
            'customer_name' => trim($customer->first_name.' '.$customer->last_name),
        ]);
    }
}
