<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Exceptions;
use Tests\TestCase;

uses(TestCase::class);

it('shows the message of an exception the code throws on purpose', function () {
    expect(userFacingErrorMessage(new Exception('The data is invalid.')))->toBe('The data is invalid.');
});

it('reports any other error and shows a generic message instead', function (Throwable $error) {
    Exceptions::fake();

    expect(userFacingErrorMessage($error))->toBe(trans('core::core.messages.unexpected_error'));
    Exceptions::assertReported($error::class);
})->with([
    'a database error' => fn () => new QueryException('mysql', 'select * from `customer` where `secret` = ?', ['x'], new PDOException('SQLSTATE[42S22]')),
    'a PHP warning' => fn () => new ErrorException('file_get_contents(D:\\Apache24\\htdocs\\laravelcms\\.env): Failed'),
    'a type error' => fn () => new TypeError('Argument #1 must be of type string'),
]);
