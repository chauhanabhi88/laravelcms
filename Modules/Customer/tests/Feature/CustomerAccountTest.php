<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Modules\Customer\Emails\ResetPasswordMail;
use Modules\Customer\Models\Customer;
use Modules\Customer\Models\CustomerLoginLog;
use Tests\TestCase;

uses(TestCase::class);

const CUSTOMER_PASSWORD = 'Str0ng!Pass';

beforeEach(function () {
    migrateModules(
        'Modules/Customer/database/migrations/2020_03_02_093505_create_customer_table.php',
        'Modules/Customer/database/migrations/2020_11_05_101604_customer_password_resets.php',
        'Modules/Customer/database/migrations/2021_07_05_053443_create_customer_login_log_table.php',
        'Modules/Mail/database/migrations',
    );
    customerSettings();
});

function customerSettings(int $emailVerification = 2): void
{
    moduleSettings('customer', ['min_password_length' => 8, 'max_password_length' => 20, 'email_verification' => $emailVerification]);
    moduleSettings('mail', ['recipient_admin_email' => 'office@example.com', 'sender_email' => 'cms@example.com', 'sender_name' => 'CMS']);
}

function customerAccount(array $attributes = []): Customer
{
    return Customer::create($attributes + [
        'first_name' => 'Asha', 'last_name' => 'Patel', 'email' => 'asha@example.com', 'contact_number' => '9876543210',
        'password' => Hash::make(CUSTOMER_PASSWORD), 'status' => 1, 'email_verified_at' => now(),
    ]);
}

function signupForm(array $overrides = []): array
{
    return $overrides + [
        'first_name' => 'Asha', 'last_name' => 'Patel', 'email' => 'asha@example.com', 'contact_number' => '9876543210',
        'password' => CUSTOMER_PASSWORD, 'password_confirmation' => CUSTOMER_PASSWORD,
        'website_url' => '', 'form_ts' => encrypt(now()->subSeconds(30)->getTimestamp()),
    ];
}

it('shows the public customer pages', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['customer.login', 'customer.signup', 'customer.forgot']);

it('sends each kind of guest to its own login page', function () {
    $this->get(route('customer.myaccount'))->assertRedirect(route('customer.login'));
    $this->get(route('admin.dashboard.index'))->assertRedirect(route('backend_login'));
});

it('does not treat an admin session as a customer session', function () {
    actingAsModuleAdmin(['admin.dashboard.index']);

    $this->get(route('customer.myaccount'))->assertRedirect(route('customer.login'));
});

it('registers a customer who can log in straight away when verification is off', function () {
    $this->post(route('customer.signuppost'), signupForm())
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', trans('customer::customer.messages.registration_success'))
        ->assertRedirect(route('customer.login'));

    expect((int) Customer::sole()->status)->toBe(1);
    $mail = sentMail()->sole();
    expect($mail->getTo()[0]->getAddress())->toBe('office@example.com')->and($mail->getHtmlBody())->toContain('Asha Patel');

    $this->post(route('customer.loginpost'), ['email' => 'asha@example.com', 'password' => CUSTOMER_PASSWORD]);
    $this->assertAuthenticatedAs(Customer::sole(), 'customer');
});

it('keeps a new account closed until its email is verified when verification is on', function () {
    customerSettings(emailVerification: 1);

    $this->post(route('customer.signuppost'), signupForm())
        ->assertSessionHas('success', trans('customer::customer.messages.registration_verify_email'));

    $customer = Customer::sole();
    expect((int) $customer->status)->toBe(2);
    $verification = sentMail()->first(fn ($mail) => $mail->getTo()[0]->getAddress() === 'asha@example.com');
    preg_match('~href="([^"]*/customer/verify/[^"]+)"~', $verification->getHtmlBody(), $link);

    $this->post(route('customer.loginpost'), ['email' => 'asha@example.com', 'password' => CUSTOMER_PASSWORD]);
    $this->assertGuest('customer');

    $this->get(html_entity_decode($link[1]))->assertRedirect(route('customer.login'));
    expect((int) $customer->fresh()->status)->toBe(1)->and($customer->fresh()->email_verified_at)->not->toBeNull();
});

it('refuses a verification link that is unsigned, changed or expired', function (Closure $link) {
    $customer = customerAccount(['status' => 2, 'email_verified_at' => null]);

    $this->get($link($customer))
        ->assertRedirect(route('customer.login'))
        ->assertSessionHas('warning', trans('customer::customer.messages.email_verification_fail'));

    expect((int) $customer->fresh()->status)->toBe(2)->and($customer->fresh()->email_verified_at)->toBeNull();
})->with([
    'unsigned' => fn (Customer $customer) => route('customer.email.verification', updateUrlParams(['type' => config('core.route_type'), $customer->id])),
    'the old encrypted id' => fn (Customer $customer) => route('customer.email.verification', updateUrlParams(['type' => config('core.route_type'), encrypt_It($customer->id)])),
    'signed for another account' => fn (Customer $customer) => str_replace(
        '/verify/'.($customer->id + 1).'?',
        '/verify/'.$customer->id.'?',
        URL::temporarySignedRoute('customer.email.verification', now()->addHour(), updateUrlParams(['type' => config('core.route_type'), $customer->id + 1])),
    ),
    'expired' => fn (Customer $customer) => URL::temporarySignedRoute('customer.email.verification', now()->subMinute(), updateUrlParams(['type' => config('core.route_type'), $customer->id])),
]);

it('rejects bad registrations', function (array $input, string $field) {
    customerAccount(['email' => 'taken@example.com']);

    $this->post(route('customer.signuppost'), signupForm($input))->assertSessionHasErrors($field);

    expect(Customer::count())->toBe(1);
})->with([
    'a weak password' => [['password' => 'password', 'password_confirmation' => 'password'], 'password'],
    'an unconfirmed password' => [['password_confirmation' => 'Other1!Pass'], 'password'],
    'an address in use' => [['email' => 'taken@example.com'], 'email'],
    'a filled-in spam trap' => [['website_url' => 'http://spam.test'], 'website_url'],
]);

it('logs a customer in and out and records both', function () {
    $customer = customerAccount();

    $this->post(route('customer.loginpost'), ['email' => $customer->email, 'password' => CUSTOMER_PASSWORD])
        ->assertRedirect(route(config('customer.redirect_route_after_login')));
    $this->assertAuthenticatedAs($customer, 'customer');
    $this->assertGuest('web');
    $this->get(route('customer.myaccount'))->assertOk();
    $this->get(route('customer.profile.edit'))->assertOk()->assertSee('asha@example.com');
    $this->get(route('customer.change-password'))->assertOk()->assertSee('name="password_confirmation"', false);

    $this->get(route('customer.logout'));
    $this->assertGuest('customer');

    expect(CustomerLoginLog::orderBy('id')->pluck('customer_id')->all())->toEqual([$customer->id, $customer->id]);
});

it('tells only the owner of a deleted account that it is waiting to be restored', function () {
    customerAccount()->delete();

    $this->post(route('customer.loginpost'), ['email' => 'asha@example.com', 'password' => 'Wrong1!pass'])
        ->assertSessionHas('error', trans('customer::customer.messages.wrong_credentials'));
    $this->post(route('customer.loginpost'), ['email' => 'asha@example.com', 'password' => CUSTOMER_PASSWORD])
        ->assertSessionHas('error', trans('customer::customer.messages.soft_delete_email_msg'));

    $this->assertGuest('customer');
});

it('logs in an account made by the old API sign-up and moves it to the plain password hash', function () {
    $customer = customerAccount(['password' => Hash::make(encryptPassword(CUSTOMER_PASSWORD))]);

    $this->post(route('customer.loginpost'), ['email' => $customer->email, 'password' => CUSTOMER_PASSWORD]);

    $this->assertAuthenticatedAs($customer, 'customer');
    expect(Hash::check(CUSTOMER_PASSWORD, $customer->fresh()->password))->toBeTrue();
});

it('gives the same answer for an unknown address and a wrong password', function () {
    customerAccount();

    foreach (['asha@example.com', 'nobody@example.com'] as $email) {
        $this->post(route('customer.loginpost'), ['email' => $email, 'password' => 'Wrong1!pass'])
            ->assertSessionHas('error', trans('customer::customer.messages.wrong_credentials'));
    }
    $this->assertGuest('customer');
});

it('locks an address after five wrong passwords', function () {
    customerAccount();

    foreach (range(1, 5) as $ignored) {
        $this->post(route('customer.loginpost'), ['email' => 'asha@example.com', 'password' => 'Wrong1!pass']);
    }

    $this->post(route('customer.loginpost'), ['email' => 'asha@example.com', 'password' => CUSTOMER_PASSWORD])
        ->assertSessionHas('error', trans('customer::customer.messages.too_many_attempts', ['minutes' => 5]));
    $this->assertGuest('customer');
});

it('refuses a disabled customer', function () {
    customerAccount(['status' => 2]);

    $this->post(route('customer.loginpost'), ['email' => 'asha@example.com', 'password' => CUSTOMER_PASSWORD])
        ->assertSessionHas('error', trans('customer::customer.messages.customer_disabled'));
    $this->assertGuest('customer');
});

it('emails a working reset link and never reveals who is registered', function () {
    Notification::fake();
    $customer = customerAccount();
    $answer = trans('customer::customer.messages.mail_sent_success');

    $this->post(route('customer.forgot.post'), ['email' => 'nobody@example.com'])->assertSessionHas('success', $answer);
    Notification::assertNothingSent();
    $this->post(route('customer.forgot.post'), ['email' => $customer->email])->assertSessionHas('success', $answer);

    $token = null;
    Notification::assertSentTo($customer, ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($customer, &$token) {
        $token = $mail->token;

        return str_contains($mail->toMail($customer)->viewData['body'], 'customer/reset/'.$token);
    });

    $this->get(route('customer.forgot'))->assertSee('name="email"', false);
    $this->get(route('customer.reset', ['token' => $token, 'email' => $customer->email]))->assertOk()
        ->assertSee('value="'.$token.'"', false)
        ->assertSee('value="'.$customer->email.'"', false);
    $this->post(route('customer.reset.post'), [
        'token' => $token, 'email' => $customer->email, 'password' => 'N3w!Password', 'password_confirmation' => 'N3w!Password',
    ])->assertSessionHasNoErrors()->assertRedirect(route('customer.login'));

    expect(Hash::check('N3w!Password', $customer->fresh()->password))->toBeTrue()
        ->and(Password::broker('customers')->tokenExists($customer->fresh(), $token))->toBeFalse();
});

it('changes the password only with the old one', function () {
    $customer = customerAccount();
    $this->actingAs($customer, 'customer');
    $form = ['password' => 'N3w!Password', 'password_confirmation' => 'N3w!Password', 'status' => 2];

    $this->post(route('customer.update-password'), $form + ['old_password' => 'Wrong1!pass'])->assertSessionHas('error');
    expect(Hash::check(CUSTOMER_PASSWORD, $customer->fresh()->password))->toBeTrue();

    $this->post(route('customer.update-password'), $form + ['old_password' => CUSTOMER_PASSWORD])->assertSessionHas('success');
    expect(Hash::check('N3w!Password', $customer->fresh()->password))->toBeTrue()
        ->and((int) $customer->fresh()->status)->toBe(1);
});

it('lets a customer edit the profile but not the account state', function () {
    $customer = customerAccount();
    $other = customerAccount(['email' => 'other@example.com']);
    $this->actingAs($customer, 'customer');

    $this->post(route('customer.update'), [
        'id' => encrypt_It($customer->id), 'first_name' => 'Usha', 'last_name' => 'Patel', 'email' => $customer->email,
        'contact_number' => '9876543210', 'status' => 2, 'password' => 'plain',
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    $customer->refresh();
    expect($customer->first_name)->toBe('Usha')
        ->and((int) $customer->status)->toBe(1)
        ->and(Hash::check(CUSTOMER_PASSWORD, $customer->password))->toBeTrue()
        ->and($other->fresh()->first_name)->toBe('Asha')
        ->and(Auth::guard('customer')->id())->toBe($customer->id);
});
