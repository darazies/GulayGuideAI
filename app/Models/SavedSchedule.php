<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavedSchedule extends Model
{
    protected $table = 'saved_schedules';

    protected $fillable = [
        'user_id',
        'plant_id',
        'plant_name',
        'planted_date',
        'expected_harvest_date',
        'schedule_data',
        'ai_insights',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'schedule_data' => 'json',
        'ai_insights' => 'json',
        'planted_date' => 'date',
        'expected_harvest_date' => 'date',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user that owns this saved schedule
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the plant this schedule is for
     */
    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    /**
     * Get all tasks for this schedule
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(SavedScheduleTask::class);
    }

    /**
     * Get all incomplete tasks
     */
    public function incompleteTasks(): HasMany
    {
        return $this->hasMany(SavedScheduleTask::class)
            ->where(function ($query) {
                $query->where('is_completed', false)
                      ->orWhereNull('is_completed');
            });
    }

    /**
     * Get all completed tasks
     */
    public function completedTasks(): HasMany
    {
        return $this->hasMany(SavedScheduleTask::class)
            ->where('is_completed', true);
    }

    /**
     * Check if all tasks are completed
     */
    public function isFullyCompleted(): bool
    {
        $totalTasks = $this->tasks()->count();
        $completedTasks = $this->completedTasks()->count();
        
        return $totalTasks > 0 && $totalTasks === $completedTasks;
    }

    /**
     * Get completion percentage
     */
    public function getCompletionPercentage(): float
    {
        $totalTasks = $this->tasks()->count();
        if ($totalTasks === 0) {
            return 0.0;
        }
        
        $completedTasks = $this->completedTasks()->count();
        return ($completedTasks / $totalTasks) * 100;
    }

    /**
     * Mark as completed
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }
}
