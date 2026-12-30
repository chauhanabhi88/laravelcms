<?php

use Tests\TestCase;

uses(TestCase::class);

it('round-trips an id with the configured key', function () {
    expect(decrypt_It(encrypt_It(42)))->toBe('42');
});

it('no longer accepts an id encrypted with the key that used to ship in the code', function () {
    $oldIv = '9572483695724836';
    $forged = base64_encode(openssl_encrypt('42', 'aes-128-cbc', 'sc3R7469', 0, $oldIv));

    expect(decrypt_It($forged))->not->toBe('42');
});

it('derives the key from APP_KEY when .env does not set one', function () {
    $config = require base_path('Modules/Core/config/config.php');

    expect($config['encrypt']['password'])->not->toBe('sc3R7469')->toHaveLength(32)
        ->and($config['encrypt']['iv'])->not->toBe('9572483695724836')->toHaveLength(16);
});
