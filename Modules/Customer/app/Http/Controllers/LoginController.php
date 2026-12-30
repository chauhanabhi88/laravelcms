<?php

namespace Modules\Customer\Http\Controllers;

use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Core\Handler\Log;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Http\Requests\LoginRequest;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerLoginLogRepository;

class LoginController extends FrontendController
{
    protected $redirectTo = '';

    protected $maxAttempts = 5;

    protected $decayMinutes = 5;

    private $log;

    public function __construct(Log $log)
    {
        $this->log = $log;
        $this->redirectTo = route(config('customer.redirect_route_after_login'), updateUrlParams(['type' => config('core.route_type')]));
    }

    public function index()
    {
        $bodyClassName = 'header-br';

        return view('customer::frontend.auth.login', compact('bodyClassName'));
    }

    public function postLogin(LoginRequest $request)
    {
        try {
            $identifier = (string) $request->input($this->username());
            $throttleKey = $this->throttleKey($request);

            if (RateLimiter::tooManyAttempts($throttleKey, $this->maxAttempts)) {
                return $this->backToLogin(trans('customer::customer.messages.too_many_attempts', [
                    'minutes' => max(1, (int) ceil(RateLimiter::availableIn($throttleKey) / 60)),
                ]));
            }

            $customer = Customer::where($this->username(), $identifier)->first()
                ?? Customer::onlyTrashed()->where($this->username(), $identifier)->latest('id')->first();

            /* unknown account and wrong password give the same message, so nothing is disclosed */
            if (! $customer || ! $customer->passwordMatches((string) $request->password)) {
                RateLimiter::hit($throttleKey, $this->decayMinutes * 60);

                return $this->backToLogin(trans('customer::customer.messages.wrong_credentials'));
            }

            /* only the owner of a soft-deleted account learns that it is waiting to be restored */
            if ($customer->trashed()) {
                return $this->backToLogin(trans('customer::customer.messages.soft_delete_email_msg'));
            }

            if ((int) $customer->status !== (int) config('core.enabled')) {
                return $this->refuseDisabledCustomer($customer);
            }

            RateLimiter::clear($throttleKey);
            $this->guard()->login($customer, $request->boolean('remember'));
            $request->session()->regenerate();

            app(CustomerLoginLogRepository::class)->create([
                'ip_address' => $request->ip(),
                'action' => config('customer.customerLoginLogArr.login.action'),
                'customer_id' => $customer->id,
            ]);

            return $this->authenticated($request, $customer)
                ?: redirect()->intended(route(config('customer.redirect_route_after_login'), updateUrlParams(['type' => config('core.route_type')])));
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'LoginController_postLogin: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));

            return $this->backToLogin(userFacingErrorMessage($e));
        }
    }

    /**
     * The Customer has been authenticated.
     *
     * @param  mixed  $customer
     * @return mixed
     */
    protected function authenticated(LoginRequest $request, $customer)
    {
        //
    }

    public function logout(Request $request)
    {
        $customerId = $this->guard()->id();
        $this->guard()->logout();

        if ($customerId) {
            app(CustomerLoginLogRepository::class)->create([
                'ip_address' => $request->ip(),
                'action' => config('customer.customerLoginLogArr.logout.action'),
                'customer_id' => $customerId,
            ]);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route(config('customer.redirect_route_not_logged_in'), updateUrlParams(['type' => config('core.route_type')]));
    }

    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    public function username()
    {
        return config('customer.login_column');
    }

    /**
     * Get the guard to be used during authentication.
     *
     * @return StatefulGuard
     */
    protected function guard()
    {
        return Auth::guard('customer');
    }

    /**
     * An account that still has to verify its email gets the link again; any other disabled
     * account is refused.
     */
    private function refuseDisabledCustomer(Customer $customer): RedirectResponse
    {
        $verificationOn = (int) settings('customer', 'email_verification') !== (int) config('customer.email_verification.no');

        if (! $verificationOn || $customer->email_verified_at !== null) {
            return $this->backToLogin(trans('customer::customer.messages.customer_disabled'));
        }

        try {
            Mail::send(new CustomerEmailVerifyMail($customer));
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'LoginController_resendVerification: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));
        }

        return $this->backToLogin(trans('customer::customer.messages.customer_email_verification'));
    }

    private function backToLogin(string $message): RedirectResponse
    {
        return redirect()
            ->route('customer.login', updateUrlParams(['type' => config('core.route_type')]))
            ->withInput(request()->only($this->username()))
            ->with('error', $message);
    }

    private function throttleKey(Request $request): string
    {
        return 'customer-login|'.strtolower((string) $request->input($this->username())).'|'.$request->ip();
    }
}
