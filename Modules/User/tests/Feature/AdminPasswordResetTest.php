<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Modules\User\Emails\CustomResetPasswordMail;
use Tests\TestCase;

uses(TestCase::class);

it('emails an admin a working reset link', function () {
    migrateModules('Modules/User/database/migrations/2020_01_28_093505_create_password_resets_table.php', 'Modules/Mail/database/migrations');
    $admin = moduleAdmin(['admin.dashboard.index']);
    Notification::fake();

    $this->post(route('reset.post'), ['email' => $admin->email])->assertSessionHasNoErrors();

    $token = null;
    Notification::assertSentTo($admin, CustomResetPasswordMail::class, function (CustomResetPasswordMail $mail) use ($admin, &$token) {
        $token = $mail->token;

        return str_contains($mail->toMail($admin)->viewData['body'], 'admin_reset/'.$token);
    });

    $form = fn (string $password) => ['token' => $token, 'email' => $admin->email, 'password' => $password, 'password_confirmation' => $password];

    $this->post(route('reset.complete.post'), $form('Aa1!aaaaa'))->assertSessionHasErrors('password');
    $this->post(route('reset.complete.post'), $form('N3w!Passw0rd'))->assertSessionHasNoErrors();

    expect(Hash::check('N3w!Passw0rd', $admin->fresh()->password))->toBeTrue();
});
