<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::find(14);
if (! $user) {
    echo "NO_USER\n";
    exit(1);
}

$tasks = [
    [
        'task_id' => 0,
        'task_name' => 'Water your plant',
        'task_date' => '2026-06-01',
        'plant_name' => 'Cauliflower',
    ],
];

$user->notify(new App\Notifications\TaskDueReminderNotification($tasks));
echo "NOTIFIED\n";
