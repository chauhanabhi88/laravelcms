<?php

namespace Modules\Customer\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Customer\Models\Customer;
use Modules\Mail\Support\TemplatedMail;

class CustomerRegistrationAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(protected Customer $customerEntity) {}

    /**
     * Build the message from the `admin-notification-customer-registartion` template
     * (the misspelled slug is kept on purpose).
     */
    public function build(): static
    {
        $customer = $this->customerEntity;

        return TemplatedMail::apply(
            $this,
            'admin-notification-customer-registartion',
            (string) settings('mail', 'recipient_admin_email'),
            [
                'customer_id' => $customer->id,
                'customer_name' => trim($customer->first_name.' '.$customer->last_name),
                'customer_email' => $customer->email,
                'customer_contact' => $customer->contact_number,
                'review_url' => route('admin.customer.edit', updateUrlParams([$customer->id])),
            ]
        );
    }
}
