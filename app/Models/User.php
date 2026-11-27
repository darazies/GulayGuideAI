<?php

namespace App\Models;

use App\Models\Plant;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'login_attempts',
        'lockout_until',
        'avatar',
        'gender',
        'region',
        'city',
        'email_verified_at',
        'email_verification_otp',
        'email_verification_otp_expires_at',
        'mfa_enabled',
        'mfa_otp_code',
        'mfa_otp_expires_at',
        'location',
        'latitude',
        'longitude',
        'use_weather_for_recommendations',
        'receive_weather_alerts',
        'timezone',
        'weather_last_checked',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email_verification_otp',
        'mfa_otp_code',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'mfa_enabled' => 'boolean',
            'mfa_otp_expires_at' => 'datetime',
            'password' => 'hashed',
            'lockout_until' => 'datetime',
            'login_attempts' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function survey()
    {
        return $this->hasOne(Survey::class);
    }

    public function myPlants()
    {
        return $this->belongsToMany(Plant::class, 'user_plants')
            ->withPivot(['planted_date', 'expected_harvest_date'])
            ->withCasts(['planted_date' => 'datetime', 'expected_harvest_date' => 'datetime'])
            ->withTimestamps();
    }

    public function savedSchedules()
    {
        return $this->hasMany(SavedSchedule::class);
    }

    public function activeSavedSchedules()
    {
        return $this->hasMany(SavedSchedule::class)->where('status', 'active');
    }

    public function completedSavedSchedules()
    {
        return $this->hasMany(SavedSchedule::class)->where('status', 'completed');
    }

    public function hasCompletedSurvey(): bool
    {
        return $this->survey()->exists();
    }
}
