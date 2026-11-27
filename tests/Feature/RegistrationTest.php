<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('recaptcha is enabled automatically when keys are configured', function () {
    $siteKey = env('RECAPTCHA_SITE_KEY');
    $secretKey = env('RECAPTCHA_SECRET_KEY');

    expect(config('services.recaptcha.enabled'))->toBe(!empty($siteKey) && !empty($secretKey))
        ->and(config('services.recaptcha.site_key'))->toBe($siteKey)
        ->and(config('services.recaptcha.secret_key'))->toBe($secretKey);
});

test('a visitor can create an account when recaptcha is disabled', function () {
    config(['services.recaptcha.enabled' => false]);

    $response = $this->post(route('register'), [
        'name' => 'newgrower',
        'email' => 'newgrower@example.com',
        'password' => 'Garden#123',
        'password_confirmation' => 'Garden#123',
    ]);

    $response->assertRedirect(route('survey'));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'name' => 'newgrower',
        'email' => 'newgrower@example.com',
        'role' => 'user',
    ]);

    expect(User::where('email', 'newgrower@example.com')->first()->password)
        ->not->toBe('Garden#123');
});
