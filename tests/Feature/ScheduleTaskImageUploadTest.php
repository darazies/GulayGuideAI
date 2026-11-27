<?php

use App\Models\Plant;
use App\Models\SavedSchedule;
use App\Models\SavedScheduleTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('task image uploads store a file path without saving base64 image data', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $plant = Plant::create([
        'category' => 'Leafy Vegetables',
        'plant_name' => 'Pechay',
    ]);
    $schedule = SavedSchedule::create([
        'user_id' => $user->id,
        'plant_id' => $plant->id,
        'plant_name' => $plant->plant_name,
        'planted_date' => now()->toDateString(),
        'expected_harvest_date' => now()->addDays(30)->toDateString(),
        'schedule_data' => ['tasks' => []],
        'status' => 'active',
    ]);
    $task = SavedScheduleTask::create([
        'saved_schedule_id' => $schedule->id,
        'task_date' => now()->toDateString(),
        'task_name' => 'Water seedlings',
        'task_type' => 'watering',
        'task_icon' => 'seedling',
        'is_completed' => false,
    ]);

    $imagePath = tempnam(sys_get_temp_dir(), 'task-image-');
    file_put_contents(
        $imagePath,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
    );

    $response = $this->actingAs($user)->postJson(
        route('schedule.task.upload-image', ['task' => $task]),
        ['task_image' => new UploadedFile($imagePath, 'task.png', 'image/png', null, true)]
    );

    $response
        ->assertOk()
        ->assertJson([
            'success' => true,
            'has_task_image' => true,
        ]);

    $task->refresh();

    expect($task->task_image_path)->toStartWith('storage/schedule-task-images/')
        ->and($task->task_image_data)->toBeNull();

    Storage::disk('public')->assertExists(str_replace('storage/', '', $task->task_image_path));
});

test('task image can be deleted from a completed task', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $plant = Plant::create([
        'category' => 'Leafy Vegetables',
        'plant_name' => 'Pechay',
    ]);
    $schedule = SavedSchedule::create([
        'user_id' => $user->id,
        'plant_id' => $plant->id,
        'plant_name' => $plant->plant_name,
        'planted_date' => now()->toDateString(),
        'expected_harvest_date' => now()->addDays(30)->toDateString(),
        'schedule_data' => ['tasks' => []],
        'status' => 'active',
    ]);

    Storage::disk('public')->put('schedule-task-images/task.png', 'image-data');

    $task = SavedScheduleTask::create([
        'saved_schedule_id' => $schedule->id,
        'task_date' => now()->toDateString(),
        'task_name' => 'Plant monitoring',
        'task_type' => 'care',
        'task_icon' => 'seedling',
        'is_completed' => true,
        'completed_at' => now(),
        'task_image_path' => 'storage/schedule-task-images/task.png',
    ]);

    $response = $this->actingAs($user)->deleteJson(
        route('schedule.task.remove-image', ['task' => $task])
    );

    $response
        ->assertOk()
        ->assertJson([
            'success' => true,
            'has_task_image' => false,
        ]);

    $task->refresh();

    expect($task->task_image_path)->toBeNull()
        ->and($task->task_image_data)->toBeNull();

    Storage::disk('public')->assertMissing('schedule-task-images/task.png');
});
