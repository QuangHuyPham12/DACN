<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$accounts = [
    'admin@sole.vn' => 'admin',
    'staff@sole.vn' => 'staff',
];

foreach ($accounts as $email => $role) {
    $user = User::where('email', $email)->firstOrFail();
    $user->update([
        'role' => $role,
        'is_active' => true,
        'password' => Hash::make('Demo@12345'),
    ]);
    echo $email.' reset successfully'.PHP_EOL;
}
