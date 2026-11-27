<?php

namespace App\Models;

use App\Models\User;
use App\Services\PlantEnvironmentClassifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plant extends Model
{
    protected $table = 'vegetable_plants';

    protected $fillable = [
        'category',
        'plant_name',
        'scientific_name',
        'spacing',
        'sowing_depth',
        'soil_type_ph',
        'season_ph',
        'watering_tasks',
        'fertilization_tasks',
        'pruning_tasks',
        'harvesting_guide',
        'pest_control',
        'planting_timeline_ph',
        'nutritional_content',
        'health_benefits',
        'indoor_growth_tips',
        'outdoor_growth_tips',
        'image_path',
    ];

    protected $appends = [
        'environment_class',
        'environment_note',
    ];

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /**
     * Filter by category (e.g. "Leafy Vegetables").
     */
    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Search by plant name or scientific name.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $q) use ($term) {
            $q->where('plant_name', 'like', "%{$term}%")
              ->orWhere('scientific_name', 'like', "%{$term}%");
        });
    }

    /**
     * Filter by season keyword (e.g. "Dry Season", "Year-round").
     */
    public function scopeBySeason(Builder $query, string $season): Builder
    {
        return $query->where('season_ph', 'like', "%{$season}%");
    }

    /**
     * Filter by soil type keyword (e.g. "Well-drained", "Sandy").
     */
    public function scopeBySoilType(Builder $query, string $soilType): Builder
    {
        return $query->where('soil_type_ph', 'like', "%{$soilType}%");
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Split pipe-separated watering tasks into an array.
     */
    public function getWateringTasksArrayAttribute(): array
    {
        return $this->splitToArray($this->watering_tasks);
    }

    /**
     * Split pipe-separated fertilization tasks into an array.
     */
    public function getFertilizationTasksArrayAttribute(): array
    {
        return $this->splitToArray($this->fertilization_tasks);
    }

    /**
     * Split pipe-separated pruning tasks into an array.
     */
    public function getPruningTasksArrayAttribute(): array
    {
        return $this->splitToArray($this->pruning_tasks);
    }

    /**
     * Split pipe-separated harvesting guide into an array.
     */
    public function getHarvestingGuideArrayAttribute(): array
    {
        return $this->splitToArray($this->harvesting_guide);
    }

    /**
     * Split pipe-separated pest control steps into an array.
     */
    public function getPestControlArrayAttribute(): array
    {
        return $this->splitToArray($this->pest_control);
    }

    /**
     * Split pipe-separated planting timeline into an array.
     */
    public function getPlantingTimelinePhArrayAttribute(): array
    {
        return $this->splitToArray($this->planting_timeline_ph);
    }

    /**
     * Split pipe-separated nutritional content into an array.
     */
    public function getNutritionalContentArrayAttribute(): array
    {
        return $this->splitToArray($this->nutritional_content);
    }

    /**
     * Split pipe-separated health benefits into an array.
     */
    public function getHealthBenefitsArrayAttribute(): array
    {
        return $this->splitToArray($this->health_benefits);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Split a " | " delimited string into a trimmed array, stripping leading dashes.
     */
    private function splitToArray(?string $value): array
    {
        if (empty($value)) {
            return [];
        }

        return array_values(
            array_filter(
                array_map(
                    fn (string $item) => ltrim(trim($item), '-').'' === '' ? null : trim(ltrim(trim($item), '- ')),
                    explode('|', $value)
                )
            )
        );
    }

    public function getEnvironmentClassAttribute(): string
    {
        return $this->resolveEnvironmentClassification()['environment'];
    }

    public function getEnvironmentNoteAttribute(): string
    {
        return $this->resolveEnvironmentClassification()['note'];
    }

    private function resolveEnvironmentClassification(): array
    {
        return PlantEnvironmentClassifier::classify($this);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_plants')
            ->withPivot(['planted_date', 'expected_harvest_date'])
            ->withTimestamps();
    }

    public function savedSchedules(): HasMany
    {
        return $this->hasMany(SavedSchedule::class, 'plant_id');
    }

    // ─── Helpers (static) ─────────────────────────────────────────────────────

    /**
     * Get all unique categories.
     */
    public static function categories(): array
    {
        return static::query()
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->toArray();
    }
}
