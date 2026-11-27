<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admins are redirected away from the survey page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('survey'))
        ->assertRedirect(route('admin.plants.index'));
});

test('admins cannot submit or skip the survey flow', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $payload = [
        'exp_years' => 'new',
        'goal_main' => 'food',
        'setup' => 'outdoor',
        'sunlight' => 'full',
        'watering' => 'daily',
        'plants' => ['Leafy'],
        'challenges' => ['Pests'],
    ];

    $this->actingAs($admin)
        ->postJson(route('survey.store'), $payload)
        ->assertRedirect(route('admin.plants.index'));

    $this->actingAs($admin)
        ->postJson(route('survey.skip'))
        ->assertRedirect(route('admin.plants.index'));
});

test('admins cannot retake the survey', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('survey.retake'))
        ->assertRedirect(route('admin.plants.index'));
});
