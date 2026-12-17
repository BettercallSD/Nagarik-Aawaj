<?php

declare(strict_types=1);

// Creates an administrator. There is no web page for this, so nobody can
// make themselves an administrator through the API.
//   php backend/bin/create-admin.php

use App\Core\HttpException;
use App\Core\Validator;
use App\Models\User;

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

require dirname(__DIR__) . '/config/bootstrap.php';

function ask(string $question): string
{
    echo $question;

    return rtrim((string) fgets(STDIN), "\r\n");
}

$input = new Validator([
    'full_name' => ask('Full name: '),
    'email'     => ask('Email: '),
    'password'  => ask('Password (at least 8 characters, shown as you type): '),
]);

try {
    $fullName = $input->string('full_name', max: 120, min: 2);
    $email = $input->email('email');
    $password = $input->newPassword('password');
    $input->check();

    User::create($fullName, $email, null, $password, 'admin');
    echo "Administrator created. You can now log in.\n";
} catch (HttpException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    foreach ($e->fields as $field => $message) {
        fwrite(STDERR, "  $field: $message\n");
    }
    exit(1);
}
