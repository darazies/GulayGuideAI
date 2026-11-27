<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SavedScheduleTask extends Model
{
    protected $table = 'saved_schedule_tasks';

    protected $fillable = [
        'saved_schedule_id',
        'task_date',
        'task_name',
        'task_type',
        'task_description',
        'task_icon',
        'is_completed',
        'completed_at',
        'task_image_path',
        'task_image_data',
        'task_note',
    ];

    protected $casts = [
        'task_date' => 'date',
        'completed_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'is_completed' => 'boolean',
        'task_image_path' => 'string',
        'task_image_data' => 'string',
        'task_note' => 'string',
    ];

    protected $appends = [
        'task_image_url',
        'task_image_data_uri',
        'task_image_src',
        'has_task_image',
    ];

    public function getTaskImageUrlAttribute(): ?string
    {
        if (empty($this->task_image_path)) {
            return null;
        }

        if (Str::startsWith($this->task_image_path, ['http://', 'https://', 'data:'])) {
            return $this->task_image_path;
        }

        return asset(ltrim($this->task_image_path, '/'));
    }

    public function getTaskImageDataUriAttribute(): ?string
    {
        if (empty($this->task_image_data)) {
            return null;
        }

        $mime = match (strtolower(pathinfo((string) $this->task_image_path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return "data:{$mime};base64,{$this->task_image_data}";
    }

    public function getTaskImageSrcAttribute(): ?string
    {
        return $this->task_image_url ?: $this->task_image_data_uri;
    }

    public function getHasTaskImageAttribute(): bool
    {
        return ! empty($this->task_image_path) || ! empty($this->task_image_data);
    }

    /**
     * Get the saved schedule this task belongs to
     */
    public function savedSchedule(): BelongsTo
    {
        return $this->belongsTo(SavedSchedule::class);
    }

    /**
     * Mark this task as completed
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'is_completed' => true,
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark this task as incomplete
     */
    public function markAsIncomplete(): void
    {
        $this->update([
            'is_completed' => false,
            'completed_at' => null,
            'reminder_sent_at' => null,
        ]);
    }
}
