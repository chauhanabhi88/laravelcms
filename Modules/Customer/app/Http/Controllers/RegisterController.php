<?php

namespace Modules\Customer\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Handler\Log;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Emails\CustomerRegistrationAdminMail;
use Modules\Customer\Http\Requests\RegisterRequest;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerRepository;

class RegisterController extends FrontendController
{
    protected $customer = null;

    protected $customerEntity = null;

    protected $log;

    public function __construct(CustomerRepository $customer, Customer $customerEntity, Log $log)
    {
        parent::__construct();
        $this->customer = $customer;
        $this->customerEntity = $customerEntity;
        $this->log = $log;
    }

    /**
     * Show the registration page.
     */
    public function index()
    {
        $bodyClassName = 'header-br';

        return view('customer::frontend.auth.register', compact('bodyClassName'));
    }

    /**
     * Verify a customer's email address from the emailed link, which enables the account.
     */
    public function emailVerification(Request $request)
    {
        try {
            // The link is signed and expires (see CustomerEmailVerifyMail), so a changed, forged or old
            // link is refused like an unknown account. Logging in sends a fresh link.
            $id = $request->hasValidSignature() ? (int) $request->route('id') : 0;
            $customer = $id ? $this->customer->find($id) : null;

            if (! $customer) {
                return $this->toLogin('warning', trans('customer::customer.messages.email_verification_fail'));
            }

            if (! empty($customer->email_verified_at)) {
                return $this->toLogin('success', trans('customer::customer.messages.email_verification_already_reg'));
            }

            $this->customer->update($customer, [
                'status' => config('customer.enabled_status'),
                'email_verified_at' => now(),
            ]);

            return $this->toLogin('success', trans('customer::customer.messages.email_verification_success'));
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'RegisterController_emailVerification: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));

            return $this->toLogin('error', userFacingErrorMessage($e));
        }
    }

    /**
     * Store a registration. With email verification on, the account stays disabled until the
     * emailed link is opened; with it off, the customer can log in straight away.
     */
    public function postRegister(RegisterRequest $request)
    {
        try {
            $verificationOn = (int) settings('customer', 'email_verification') !== (int) config('customer.email_verification.no');

            if (Customer::onlyTrashed()->where('email', $request->input('email'))->exists()) {
                return redirect()->route('customer.signup', updateUrlParams(['type' => config('core.route_type')]))->with('error', trans('customer::customer.messages.soft_delete_email_msg'));
            }

            $customer = $this->customer->create([
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'email' => $request->input('email'),
                'contact_number' => $request->input('contact_number'),
                'password' => Hash::make((string) $request->input('password')),
                'status' => $verificationOn ? config('customer.disabled_status') : config('customer.enabled_status'),
            ]);

            if ($verificationOn) {
                $this->sendMail(new CustomerEmailVerifyMail($customer));
            }
            $this->sendMail(new CustomerRegistrationAdminMail($customer));

            return $this->toLogin('success', trans($verificationOn
                ? 'customer::customer.messages.registration_verify_email'
                : 'customer::customer.messages.registration_success'));
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'RegisterController_postRegister: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));

            return redirect()->route('customer.signup', updateUrlParams(['type' => config('core.route_type')]))->with('error', userFacingErrorMessage($e));
        }
    }

    private function toLogin(string $type, string $message)
    {
        return redirect()->route('customer.login', updateUrlParams(['type' => config('core.route_type')]))->with($type, $message);
    }

    /**
     * A mail problem must not undo a registration that has already been saved.
     */
    private function sendMail(CustomerEmailVerifyMail|CustomerRegistrationAdminMail $mail): void
    {
        try {
            Mail::send($mail);
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'RegisterController_sendMail: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));
        }
    }
}
