<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * AI Plant Care Scheduler Service
 * Uses Google Gemini API to generate personalized care schedules based on plant data
 */
class AIPlantScheduler
{
    private string $apiKey;
    private string $apiEndpoint = 'https://generativelanguage.googleapis.com/v1beta/models';
    private string $model = 'gemini-2.5-flash';

    public function __construct()
    {
        $this->apiKey = env('GEMINI_API_KEY', '');
    }

    /**
     * Generate AI-powered care schedule for a plant
     * 
     * @param array $plantData Plant model data including care instructions
     * @param string $userLocation User's location/climate zone
     * @param string|null $plantedDate The date the plant was planted (Y-m-d format)
     * @return array Generated schedule with daily tasks and tips
     */
    public function generateSchedule(array $plantData, string $userLocation = 'Philippines', ?string $plantedDate = null, ?string $expectedHarvestDate = null): array
    {
        Log::info('Starting schedule generation', [
            'plant_name' => $plantData['plant_name'] ?? 'Unknown',
            'location' => $userLocation,
            'planted_date' => $plantedDate,
            'expected_harvest_date' => $expectedHarvestDate,
        ]);

        try {
            $expectedHarvestDate = $this->deriveExpectedHarvestDate($plantData, $plantedDate, $expectedHarvestDate);
            $scheduleDays = $this->determineScheduleLength($plantData, $plantedDate, $expectedHarvestDate);

            Log::info('Schedule parameters determined', [
                'schedule_days' => $scheduleDays,
                'expected_harvest_date' => $expectedHarvestDate,
            ]);

            // First, generate dataset-driven schedule as the base
            $schedule = $this->generateDatasetDrivenSchedule($plantData, $plantedDate, $expectedHarvestDate, $scheduleDays, $userLocation);

            // Then enhance with Gemini AI insights if API key is available
            if (!empty($this->apiKey)) {
                Log::info('Calling Gemini AI to enhance schedule', [
                    'plant_name' => $plantData['plant_name'] ?? 'Unknown',
                ]);

                try {
                    $prompt = $this->buildPrompt($plantData, $userLocation, $plantedDate, $expectedHarvestDate, $scheduleDays);
                    $aiResponse = $this->callGemini($prompt);
                    $aiSchedule = json_decode($aiResponse, true);

                    if ($aiSchedule && is_array($aiSchedule)) {
                        Log::info('Gemini AI response received successfully', [
                            'plant_name' => $plantData['plant_name'] ?? 'Unknown',
                            'tasks_count' => count($aiSchedule),
                        ]);

                        // Merge AI insights with dataset schedule
                        if (isset($aiSchedule['_ai_insights'])) {
                            $schedule['_ai_insights'] = array_merge($schedule['_ai_insights'] ?? [], $aiSchedule['_ai_insights']);
                        }
                        
                        // Update schedule tasks with AI enhancements if available
                        if (isset($aiSchedule['tasks'])) {
                            foreach ($aiSchedule['tasks'] as $dateKey => $tasks) {
                                if (isset($schedule[$dateKey])) {
                                    // Merge AI tasks with dataset tasks
                                    $schedule[$dateKey] = array_merge($schedule[$dateKey], $tasks);
                                }
                            }
                        }

                        Log::info('Schedule enhanced with Gemini AI insights');
                    } else {
                        Log::warning('Gemini AI returned invalid response, using dataset schedule only');
                    }
                } catch (\Exception $e) {
                    Log::warning('Gemini AI enhancement failed, using dataset schedule', [
                        'error' => $e->getMessage(),
                    ]);
                    // Continue with dataset schedule if AI fails
                }
            } else {
                Log::info('Gemini API key not configured, using dataset schedule only');
            }

            Log::info('Schedule generation completed successfully', [
                'plant_name' => $plantData['plant_name'] ?? 'Unknown',
            ]);

            return $schedule;
        } catch (\Exception $e) {
            Log::error('Schedule generation failed', [
                'plant_name' => $plantData['plant_name'] ?? 'Unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Generate schedule based on actual dataset - planting timeline and care tasks
     */
    private function generateDatasetDrivenSchedule(array $plantData, ?string $plantedDate, ?string $expectedHarvestDate, int $scheduleDays, string $userLocation): array
    {
        // Normalize date formats
        $plantedDate = $this->normalizeDate($plantedDate);
        
        if (!$plantedDate || !$this->isValidDate($plantedDate)) {
            return $this->generateFallbackSchedule($plantData, $plantedDate, $scheduleDays, $expectedHarvestDate);
        }

        try {
            // Parse date string directly - treat 'Y-m-d' as-is without timezone conversion
            $startDate = Carbon::createFromFormat('Y-m-d', $plantedDate);
        } catch (\Exception $e) {
            return $this->generateFallbackSchedule($plantData, $plantedDate, $scheduleDays, $expectedHarvestDate);
        }

        // Parse timeline phases from the dataset
        $timelinePhases = $this->parseTimelinePhases($plantData['planting_timeline_ph'] ?? '');
        $tasksData = $this->extractTasksFromDataset($plantData);

        $schedule = [];

        // Distribute tasks across the lifecycle based on timeline phases
        if (!empty($timelinePhases)) {
            $schedule = $this->distributeTasksAcrossLifecycle($startDate, $scheduleDays, $timelinePhases, $tasksData);
        } else {
            // Fallback: distribute tasks evenly if no phases found
            $schedule = $this->distributeTasksEvenly($startDate, $scheduleDays, $tasksData);
        }

        // Ensure day 1 has a sowing/planting task
        $day1DateKey = $startDate->format('Y-m-d');
        if (!isset($schedule[$day1DateKey])) {
            $schedule[$day1DateKey] = [];
        }
        
        // Check if day 1 already has a planting/sowing task
        $hasPlantingTask = false;
        foreach ($schedule[$day1DateKey] as $task) {
            if (stripos($task['name'], 'sow') !== false || 
                stripos($task['name'], 'plant') !== false ||
                stripos($task['description'], 'sow') !== false) {
                $hasPlantingTask = true;
                break;
            }
        }
        
        // If no planting task, add one at the beginning
        if (!$hasPlantingTask) {
            array_unshift($schedule[$day1DateKey], [
                'type' => 'planting',
                'name' => 'Sow seeds',
                'icon' => '🌱',
                'frequency' => 'Once',
                'description' => 'Sow seeds at recommended depth. Keep soil moist during germination.',
                'time' => 'morning',
            ]);
        }

        // Ensure harvest task is on the expected harvest date
        if ($expectedHarvestDate) {
            $harvestDateKey = $expectedHarvestDate;
            if (!isset($schedule[$harvestDateKey])) {
                $schedule[$harvestDateKey] = [];
            }
            
            // Check if harvest date already has a harvesting task
            $hasHarvestTask = false;
            foreach ($schedule[$harvestDateKey] as $task) {
                if ($task['type'] === 'harvesting' || stripos($task['name'], 'harvest') !== false) {
                    $hasHarvestTask = true;
                    break;
                }
            }
            
            // If no harvest task, add one at the end
            if (!$hasHarvestTask) {
                $schedule[$harvestDateKey][] = [
                    'type' => 'harvesting',
                    'name' => 'Harvest',
                    'icon' => '🌾',
                    'frequency' => 'Once',
                    'description' => $tasksData['harvesting'][0] ?? 'Harvest ripe produce at peak ripeness. Handle carefully to avoid damage.',
                    'time' => 'morning',
                ];
            }
        }

        // Add metadata
        $schedule['_ai_insights'] = [
            'month_overview' => $this->generateOverview($plantData, $scheduleDays, $timelinePhases),
            'climate_notes' => "Optimal for {$userLocation}. Monitor local weather patterns and adjust watering accordingly.",
            'weekly_tips' => $this->generateWeeklyTips($timelinePhases, $scheduleDays),
            'pest_prevention' => $plantData['pest_control'] ?? 'Regular inspection and organic methods',
            'environment_optimization' => 'Maintain consistent moisture, provide adequate light, and monitor temperature.',
            'harvest_stage' => 'growing',
            'expected_harvest_date' => $expectedHarvestDate,
        ];

        return $schedule;
    }

    /**
     * Parse timeline phases from the planting_timeline_ph dataset field
     * Handles both "Week X-Y" and "X-Y days" formats, converting weeks to days
     */
    private function parseTimelinePhases(string $timelineText): array
    {
        if (empty($timelineText)) {
            return [];
        }

        $phases = [];
        $lines = explode('|', $timelineText);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Try to match "Week X-Y" or "Week X" format first (converts to days automatically)
            if (preg_match('/^(?:.*?)[\s:]*Weeks?\s+(\d+)(?:\s*-\s*(\d+))?(?:\s|:|$)/i', $line, $weekMatches)) {
                $phaseName = trim($line);
                // Remove the week portion from phase name
                $phaseName = preg_replace('/[\s:]*Week\s+\d+(?:\s*-\s*\d+)?/i', '', $phaseName);
                $phaseName = trim($phaseName, '() :|') ?: 'Week Phase';
                
                $startWeek = (int)$weekMatches[1];
                $endWeek = isset($weekMatches[2]) && !empty($weekMatches[2]) ? (int)$weekMatches[2] : $startWeek;
                
                // Convert weeks to days (7 days per week)
                $startDay = ($startWeek - 1) * 7 + 1;
                $endDay = $endWeek * 7;

                $phases[] = [
                    'name' => $phaseName,
                    'start_day' => $startDay,
                    'end_day' => max($endDay, $startDay),
                    'duration' => max($endDay, $startDay) - $startDay + 1,
                ];
            }
            // Fallback: try to match "Phase Name: XX-YY days" or "Phase Name (XX-YY days)" format
            elseif (preg_match('/^([^:()]+?)[\s:]*\(?(\d+)\s*-?\s*(\d+)?\s*days?\)?/i', $line, $matches)) {
                $phaseName = trim($matches[1]);
                $startDay = (int)$matches[2];
                $endDay = isset($matches[3]) && !empty($matches[3]) ? (int)$matches[3] : $startDay;

                $phases[] = [
                    'name' => $phaseName,
                    'start_day' => $startDay,
                    'end_day' => max($endDay, $startDay),
                    'duration' => max($endDay, $startDay) - $startDay + 1,
                ];
            }
        }

        return $phases;
    }

    /**
     * Extract all tasks from the plant dataset
     */
    private function extractTasksFromDataset(array $plantData): array
    {
        return [
            'watering' => $this->parseTaskString($plantData['watering_tasks'] ?? ''),
            'fertilization' => $this->parseTaskString($plantData['fertilization_tasks'] ?? ''),
            'pruning' => $this->parseTaskString($plantData['pruning_tasks'] ?? ''),
            'harvesting' => $this->parseTaskString($plantData['harvesting_guide'] ?? ''),
        ];
    }

    /**
     * Distribute tasks across the lifecycle based on timeline phases
     * Now distributes tasks MORE COMPREHENSIVELY to fill the entire timeline
     */
    private function distributeTasksAcrossLifecycle(Carbon $startDate, int $totalDays, array $timelinePhases, array $tasksData): array
    {
        $schedule = [];
        $maxTimelineDay = $totalDays;

        foreach ($timelinePhases as $phase) {
            $phaseStartDay = $phase['start_day'];
            $phaseEndDay = min($phase['end_day'], $totalDays);

            // For each day in this phase, add relevant tasks
            for ($day = $phaseStartDay; $day <= $phaseEndDay; $day++) {
                $dateKey = (clone $startDate)->addDays($day - 1)->format('Y-m-d');

                if (!isset($schedule[$dateKey])) {
                    $schedule[$dateKey] = [];
                }

                // Distribute tasks based on phase type
                $phaseName = strtolower($phase['name']);

                if (str_contains($phaseName, 'seedling') || str_contains($phaseName, 'establish') || str_contains($phaseName, 'germina')) {
                    // Seedling phase: light watering, establishment
                    // More frequent watering for seedlings - every 1-2 days
                    if ($day % 2 == 1 && !empty($tasksData['watering'])) {
                        $schedule[$dateKey][] = [
                            'type' => 'watering',
                            'name' => 'Water seedlings',
                            'icon' => '💧',
                            'frequency' => 'Daily/Every other day',
                            'description' => $tasksData['watering'][0] ?? 'Keep soil moist for germination',
                            'time' => 'morning',
                        ];
                    }
                    // Daily monitoring during seedling phase
                    if ($day % 3 == 1) {
                        $schedule[$dateKey][] = [
                            'type' => 'care',
                            'name' => 'Seedling check',
                            'icon' => '🌱',
                            'frequency' => 'Daily',
                            'description' => 'Check moisture levels and germination progress',
                            'time' => 'morning',
                        ];
                    }
                } elseif (str_contains($phaseName, 'growth') || str_contains($phaseName, 'veget')) {
                    // Growth phase: regular watering, fertilization, pruning
                    // Watering every 2-3 days
                    if (($day - 1) % 3 == 0 && !empty($tasksData['watering'])) {
                        $schedule[$dateKey][] = [
                            'type' => 'watering',
                            'name' => 'Water plant',
                            'icon' => '💧',
                            'frequency' => 'Every 2-3 days',
                            'description' => $tasksData['watering'][0] ?? 'Water when top inch is dry',
                            'time' => 'morning',
                        ];
                    }
                    // Fertilization every 10-14 days
                    if (($day - 7) % 14 == 0 && $day >= 7 && !empty($tasksData['fertilization'])) {
                        $schedule[$dateKey][] = [
                            'type' => 'fertilization',
                            'name' => 'Apply fertilizer',
                            'icon' => '🧪',
                            'frequency' => 'Every 10-14 days',
                            'description' => $tasksData['fertilization'][0] ?? 'Apply balanced fertilizer',
                            'time' => 'morning',
                        ];
                    }
                    // Pruning every 3 weeks
                    if (($day - 14) % 21 == 0 && $day >= 14 && !empty($tasksData['pruning'])) {
                        $schedule[$dateKey][] = [
                            'type' => 'pruning',
                            'name' => 'Prune plant',
                            'icon' => '✂️',
                            'frequency' => 'Every 3 weeks',
                            'description' => $tasksData['pruning'][0] ?? 'Maintain shape and remove dead growth',
                            'time' => 'morning',
                        ];
                    }
                    // Growth monitoring
                    if ($day % 5 == 0) {
                        $schedule[$dateKey][] = [
                            'type' => 'care',
                            'name' => 'Growth assessment',
                            'icon' => '🌱',
                            'frequency' => 'Every 5 days',
                            'description' => 'Measure plant height and assess leaf development',
                            'time' => 'morning',
                        ];
                    }
                } elseif (str_contains($phaseName, 'mature') || str_contains($phaseName, 'fruit') || str_contains($phaseName, 'flower')) {
                    // Maturity phase: focused on maintenance and harvest prep
                    // Regular watering every 2-3 days
                    if (($day - 1) % 3 == 0 && !empty($tasksData['watering'])) {
                        $schedule[$dateKey][] = [
                            'type' => 'watering',
                            'name' => 'Water plant',
                            'icon' => '💧',
                            'frequency' => 'Every 2-3 days',
                            'description' => $tasksData['watering'][0] ?? 'Maintain consistent moisture',
                            'time' => 'morning',
                        ];
                    }
                    // Harvest readiness check every 5 days
                    if ($day % 5 == 0) {
                        $schedule[$dateKey][] = [
                            'type' => 'care',
                            'name' => 'Check for harvest readiness',
                            'icon' => '🔍',
                            'frequency' => 'Every 5 days',
                            'description' => 'Monitor plant for signs of maturity and fruit ripeness',
                            'time' => 'morning',
                        ];
                    }
                    // Final fertilization boost if still in growth window
                    if (($day - 7) % 21 == 0 && $day >= 7 && !empty($tasksData['fertilization'])) {
                        $schedule[$dateKey][] = [
                            'type' => 'fertilization',
                            'name' => 'Final fertilizer application',
                            'icon' => '🧪',
                            'frequency' => 'Every 3 weeks',
                            'description' => $tasksData['fertilization'][0] ?? 'Apply maintenance fertilizer',
                            'time' => 'morning',
                        ];
                    }
                } elseif (str_contains($phaseName, 'harvest')) {
                    // Harvest phase: active harvesting tasks
                    if (!empty($tasksData['harvesting'])) {
                        $schedule[$dateKey][] = [
                            'type' => 'harvesting',
                            'name' => 'Harvest ripe produce',
                            'icon' => '🌾',
                            'frequency' => 'Daily during harvest',
                            'description' => $tasksData['harvesting'][0] ?? 'Harvest ripe produce daily for best quality',
                            'time' => 'morning',
                        ];
                    }
                    // Maintenance watering during harvest
                    if (($day - 1) % 2 == 0 && !empty($tasksData['watering'])) {
                        $schedule[$dateKey][] = [
                            'type' => 'watering',
                            'name' => 'Water plant',
                            'icon' => '💧',
                            'frequency' => 'Every other day',
                            'description' => 'Continue watering to maintain plant health during harvest',
                            'time' => 'morning',
                        ];
                    }
                }

                // Weekly or bi-weekly inspection for all phases
                if ($day % 7 == 0) {
                    $schedule[$dateKey][] = [
                        'type' => 'care',
                        'name' => 'Plant inspection',
                        'icon' => '🔍',
                        'frequency' => 'Weekly',
                        'description' => 'Check for pests, diseases, and overall health',
                        'time' => 'morning',
                    ];
                }
                
                // Fill days without tasks with light monitoring suggestions
                if (count($schedule[$dateKey]) == 0) {
                    $schedule[$dateKey][] = [
                        'type' => 'care',
                        'name' => 'Plant monitoring',
                        'icon' => '👀',
                        'frequency' => 'Daily check',
                        'description' => 'Observe plant condition, soil moisture, and general health. No action needed unless issues detected.',
                        'time' => 'morning',
                    ];
                }
            }
        }

        ksort($schedule);
        return $schedule;
    }

    /**
     * Fallback: distribute tasks evenly if no timeline phases available
     * Now generates DAILY tasks instead of sparse scheduling
     */
    private function distributeTasksEvenly(Carbon $startDate, int $scheduleDays, array $tasksData): array
    {
        $schedule = [];

        for ($day = 1; $day <= $scheduleDays; $day++) {
            $dateKey = (clone $startDate)->addDays($day - 1)->format('Y-m-d');
            $schedule[$dateKey] = [];

            // Phase estimation based on day progression
            $progressPercent = ($day / $scheduleDays) * 100;
            
            if ($progressPercent < 15) {
                // Early seedling phase (first 15%)
                if ($day % 2 == 1 && !empty($tasksData['watering'])) {
                    $schedule[$dateKey][] = [
                        'type' => 'watering',
                        'name' => 'Water seedlings',
                        'icon' => '💧',
                        'frequency' => 'Daily/Every other day',
                        'description' => $tasksData['watering'][0] ?? 'Keep soil consistently moist',
                        'time' => 'morning',
                    ];
                }
                if ($day % 3 == 1) {
                    $schedule[$dateKey][] = [
                        'type' => 'care',
                        'name' => 'Seedling check',
                        'icon' => '🌱',
                        'frequency' => 'Daily',
                        'description' => 'Check moisture and germination progress',
                        'time' => 'morning',
                    ];
                }
            } elseif ($progressPercent < 75) {
                // Growth/vegetative phase (middle 60%)
                if (($day - 1) % 2 == 0 && !empty($tasksData['watering'])) {
                    $schedule[$dateKey][] = [
                        'type' => 'watering',
                        'name' => 'Water plant',
                        'icon' => '💧',
                        'frequency' => 'Every 2-3 days',
                        'description' => $tasksData['watering'][0] ?? 'Water when top inch of soil is dry',
                        'time' => 'morning',
                    ];
                }
                
                if (($day - 7) % 14 == 0 && $day >= 7 && !empty($tasksData['fertilization'])) {
                    $schedule[$dateKey][] = [
                        'type' => 'fertilization',
                        'name' => 'Apply fertilizer',
                        'icon' => '🧪',
                        'frequency' => 'Every 10-14 days',
                        'description' => $tasksData['fertilization'][0] ?? 'Apply balanced fertilizer',
                        'time' => 'morning',
                    ];
                }
                
                if (($day - 14) % 21 == 0 && $day >= 14 && !empty($tasksData['pruning'])) {
                    $schedule[$dateKey][] = [
                        'type' => 'pruning',
                        'name' => 'Prune plant',
                        'icon' => '✂️',
                        'frequency' => 'Every 3 weeks',
                        'description' => $tasksData['pruning'][0] ?? 'Maintain plant shape and remove dead growth',
                        'time' => 'morning',
                    ];
                }
                
                if ($day % 5 == 0) {
                    $schedule[$dateKey][] = [
                        'type' => 'care',
                        'name' => 'Growth monitoring',
                        'icon' => '📏',
                        'frequency' => 'Every 5 days',
                        'description' => 'Measure plant height and assess development',
                        'time' => 'morning',
                    ];
                }
            } else {
                // Mature/harvest phase (final 25%)
                if (($day - 1) % 2 == 0 && !empty($tasksData['watering'])) {
                    $schedule[$dateKey][] = [
                        'type' => 'watering',
                        'name' => 'Water plant',
                        'icon' => '💧',
                        'frequency' => 'Every 2-3 days',
                        'description' => $tasksData['watering'][0] ?? 'Maintain consistent soil moisture',
                        'time' => 'morning',
                    ];
                }
                
                if ($day % 3 == 0 && !empty($tasksData['harvesting'])) {
                    $schedule[$dateKey][] = [
                        'type' => 'harvesting',
                        'name' => 'Check for harvest readiness',
                        'icon' => '🌾',
                        'frequency' => 'Every 3 days',
                        'description' => $tasksData['harvesting'][0] ?? 'Monitor for ripe produce ready to harvest',
                        'time' => 'morning',
                    ];
                }
                
                if ($day % 5 == 0) {
                    $schedule[$dateKey][] = [
                        'type' => 'care',
                        'name' => 'Harvest inspection',
                        'icon' => '🔍',
                        'frequency' => 'Every 5 days',
                        'description' => 'Check for ripe produce and plant condition',
                        'time' => 'morning',
                    ];
                }
            }

            // Weekly inspection throughout the entire schedule
            if ($day % 7 == 0) {
                $schedule[$dateKey][] = [
                    'type' => 'care',
                    'name' => 'Plant inspection',
                    'icon' => '🔍',
                    'frequency' => 'Weekly',
                    'description' => 'Check for pests, diseases, and overall health',
                    'time' => 'morning',
                ];
            }

            // Fill empty days with light monitoring suggestions
            if (count($schedule[$dateKey]) == 0) {
                $schedule[$dateKey][] = [
                    'type' => 'care',
                    'name' => 'Plant monitoring',
                    'icon' => '👀',
                    'frequency' => 'Daily check',
                    'description' => 'Observe plant condition and soil moisture. No action needed unless issues detected.',
                    'time' => 'morning',
                ];
            }
        }

        return $schedule;
    }

    /**
     * Generate overview from dataset
     */
    private function generateOverview(array $plantData, int $scheduleDays, array $timelinePhases): string
    {
        $plantName = $plantData['plant_name'] ?? 'Plant';
        $phaseList = implode(', ', array_column($timelinePhases, 'name'));
        $timeline = !empty($phaseList) ? "Phases: $phaseList" : "Full lifecycle schedule";
        
        return "{$plantName} care schedule spanning {$scheduleDays} days. {$timeline}. Follow all tasks from the dataset for optimal growth.";
    }

    /**
     * Generate weekly tips based on timeline phases
     */
    private function generateWeeklyTips(array $timelinePhases, int $scheduleDays): array
    {
        $tips = [];
        $weeksCount = ceil($scheduleDays / 7);

        for ($week = 1; $week <= min($weeksCount, 5); $week++) {
            $weekDays = ($week - 1) * 7 + 1;
            $currentPhase = 'growth';

            foreach ($timelinePhases as $phase) {
                if ($weekDays >= $phase['start_day'] && $weekDays <= $phase['end_day']) {
                    $currentPhase = strtolower($phase['name']);
                    break;
                }
            }

            $tips["week_{$week}"] = match ($currentPhase) {
                'seedling', 'establish', 'germina' => 'Maintain consistent moisture for germination and seedling development',
                'growth', 'veget' => 'Ensure regular watering and begin fertilization as plant establishes',
                'mature', 'fruit', 'flower' => 'Monitor plant regularly and prepare for harvest',
                'harvest' => 'Begin harvesting when plant reaches maturity',
                default => 'Continue regular care and monitoring',
            };
        }

        return $tips;
    }

    /**
     * Build the prompt for Gemini
     */
    private function buildPrompt(array $plantData, string $userLocation, ?string $plantedDate = null, ?string $expectedHarvestDate = null, int $scheduleDays = 30): string
    {
        // Extract and prepare all data before building the prompt
        $wateringTasks = $this->parseTaskString($plantData['watering_tasks'] ?? '');
        $fertilizationTasks = $this->parseTaskString($plantData['fertilization_tasks'] ?? '');
        $pruningTasks = $this->parseTaskString($plantData['pruning_tasks'] ?? '');
        $harvestingGuide = $this->parseTaskString($plantData['harvesting_guide'] ?? '');

        // Extract individual values for use in the string
        $plantName = $plantData['plant_name'] ?? 'Unknown Plant';
        $scientificName = $plantData['scientific_name'] ?? 'Unknown';
        $category = $plantData['category'] ?? 'General';
        $season = $plantData['season_ph'] ?? 'Year-round';
        $soilType = $plantData['soil_type_ph'] ?? 'Well-draining soil';
        $plantingTimeline = $plantData['planting_timeline_ph'] ?? 'Varies by season';
        $pestControl = $plantData['pest_control'] ?? 'Regular inspection and organic methods';

        // Format all tasks as a complete list
        $wateringTasksFormatted = !empty($wateringTasks) ? "- " . implode("\n- ", $wateringTasks) : "- Regular watering as needed";
        $fertilizationTasksFormatted = !empty($fertilizationTasks) ? "- " . implode("\n- ", $fertilizationTasks) : "- Fertilize as needed";
        $pruningTasksFormatted = !empty($pruningTasks) ? "- " . implode("\n- ", $pruningTasks) : "- Prune as needed";
        $harvestingGuideFormatted = !empty($harvestingGuide) ? "- " . implode("\n- ", $harvestingGuide) : "- Harvest when mature";

        // Format timeline details for the prompt
        $timelineDetails = '';
        if (!empty($plantData['planting_timeline_ph'])) {
            if (is_array($plantData['planting_timeline_ph'])) {
                $timelineDetails = "- " . implode("\n- ", $plantData['planting_timeline_ph']);
            } else {
                $timelineDetails = str_replace('|', "\n- ", $plantData['planting_timeline_ph']);
            }
        }

        // Date information for the prompt
        $dateInfo = '';
        if ($plantedDate) {
            $plantedDateTime = \DateTime::createFromFormat('Y-m-d', $plantedDate);
            if ($plantedDateTime) {
                $dateInfo = "- Planted Date: " . $plantedDateTime->format('F d, Y') . "\n";
                $dateInfo .= "- Today's Date: " . now()->format('F d, Y') . "\n";
                $daysPlanted = $plantedDateTime->diff(now())->days;
                $dateInfo .= "- Days Since Planting: {$daysPlanted}\n";
            }
        }

        if ($expectedHarvestDate) {
            $expectedHarvestDateTime = \DateTime::createFromFormat('Y-m-d', $expectedHarvestDate);
            if ($expectedHarvestDateTime) {
                $dateInfo .= "- Expected Harvest Date: " . $expectedHarvestDateTime->format('F d, Y') . "\n";
            }
        }

        return <<<PROMPT
You are an expert horticulturist AI creating a personalized plant care schedule. The schedule MUST span from the planted date through the estimated harvest date, mapping the plant's entire lifecycle.

**Plant Information:**
- Name: {$plantName}
- Scientific Name: {$scientificName}
- Category: {$category}
- Season: {$season}
- Soil Type: {$soilType}
- Location: {$userLocation}

{$dateInfo}

**Planting & Harvest Timeline (from plant dataset):**
{$timelineDetails}

**CRITICAL: Schedule Scope**
This schedule MUST cover the ENTIRE lifecycle from planted date to harvest date ({$scheduleDays} days total). 
- Start: Planted date ({$plantedDate})
- End: Expected harvest date ({$expectedHarvestDate})
- Total span: {$scheduleDays} days

Distribute tasks across the full lifecycle, not just the first 30 days. Early stages get seedling/establishment tasks. Middle stages get growth/maintenance tasks. Later stages get maturity checks and harvest preparation.

**Care Tasks from Plant Dataset (Use these exact tasks in your schedule):**

Watering:
{$wateringTasksFormatted}

Fertilization:
{$fertilizationTasksFormatted}

Pruning:
{$pruningTasksFormatted}

Harvesting Guidelines:
{$harvestingGuideFormatted}

Pest Control:
{$pestControl}

**SCHEDULE MAPPING RULES:**
1. The schedule SPANS FROM PLANTED DATE TO HARVEST DATE - this is the complete lifecycle
2. Map timeline phases to calendar dates: divide the {$scheduleDays}-day period among the timeline phases
3. Early phase (0-20% of days): Seedling prep and establishment tasks
4. Growth phase (20-70% of days): Regular watering, fertilization, pest checks per dataset
5. Maturity phase (70-90% of days): Growth monitoring and harvest preparation
6. Harvest phase (90-100% of days): Harvest tasks from dataset, then cleanup
7. ALL dates must fall between planted date and expected harvest date
8. Space tasks logically - don't cluster them at the beginning
9. Include maintenance tasks regularly per dataset throughout lifecycle

**Task:**
Generate a care schedule that spans {$scheduleDays} days (from {$plantedDate} to {$expectedHarvestDate}) in JSON format:

{
  "month_overview": "Overview of the {$scheduleDays}-day lifecycle from planting through harvest",
  "climate_notes": "Climate-specific care adjustments for {$userLocation}",
  "lifecycle_phases": {
    "establishment": "Days 1-{round($scheduleDays * 0.2)}: Seedling/establishment phase tasks",
    "growth": "Days {round($scheduleDays * 0.2)}-{round($scheduleDays * 0.7)}: Active growth and maintenance",
    "maturity": "Days {round($scheduleDays * 0.7)}-{round($scheduleDays * 0.9)}: Plant maturity and harvest prep",
    "harvest": "Days {round($scheduleDays * 0.9)}-{$scheduleDays}: Harvest and cleanup"
  },
  "expected_harvest_date": "{$expectedHarvestDate}",
  "tasks": {
    "DATE-YYYY-MM-DD": [{"task": "Task from dataset", "icon": "emoji", "details": "Description", "time": "morning|afternoon|evening", "phase": "establishment|growth|maturity|harvest"}],
    ...ALL DATES MUST BE WITHIN RANGE...
  },
  "weekly_tips": {
    "week_1-2": "Tips for establishment phase",
    "week_3-4": "Tips for early growth phase",
    "week_5-6": "Tips for mid growth phase",
    "week_7-8": "Tips for late growth/maturity phase",
    "week_9+": "Tips for harvest phase"
  },
  "pest_prevention": "Pest strategy adjusted for lifecycle stage",
  "environment_optimization": "Environment optimization for current phase",
  "harvest_stage": "Current status based on days elapsed",
  "lifecycle_summary": "How many days in each phase and what to expect"
}

CRITICAL REQUIREMENTS:
- Generate ONE task per day (or multiple if needed per dataset) across all {$scheduleDays} days
- ALL dates MUST be between {$plantedDate} and {$expectedHarvestDate}
- Tasks must follow timeline phases proportionally
- Reference dataset tasks directly
- Output only valid JSON
PROMPT;
    }

    /**
     * Call Gemini API with timeout and retry logic
     */
    private function callGemini(string $prompt): string
    {
        $url = sprintf('%s/%s:generateContent?key=%s', $this->apiEndpoint, $this->model, $this->apiKey);
        
        // Prepend system instruction to the prompt and request only JSON output
        $fullPrompt = "You are an expert plant care advisor. Respond only with valid JSON. Do not include markdown, code fences, or any extra text.\n\n" . $prompt;
        
        $maxRetries = 3;
        $retryDelay = 2; // seconds
        $lastException = null;
        
        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->timeout(60) // 60 second timeout for HTTP request
                ->post($url, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                [
                                    'text' => $fullPrompt
                                ]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.0,
                        'maxOutputTokens' => 8000,
                    ]
                ]);

                if ($response->failed()) {
                    $status = $response->status();
                    $body = $response->body();
                    
                    // Check if it's a rate limit or service unavailable error (retry-able)
                    if (in_array($status, [429, 503])) {
                        $lastException = new \Exception("Gemini API Error: {$status} - {$body}");
                        
                        if ($attempt < $maxRetries) {
                            Log::warning("API rate limited or unavailable. Retry {$attempt}/{$maxRetries}", ['status' => $status]);
                            sleep($retryDelay * $attempt); // Exponential backoff
                            continue;
                        }
                    }
                    
                    throw new \Exception("Gemini API Error: {$status} - {$body}");
                }

                $candidates = $response->json('candidates');
                if (!$candidates || !isset($candidates[0]['content']['parts'][0]['text'])) {
                    throw new \Exception('Invalid Gemini API response format');
                }
                
                $content = $candidates[0]['content']['parts'][0]['text'];
                Log::debug('Gemini API Response Content', ['content' => substr($content, 0, 500)]);
                
                // Extract JSON from response (handles markdown code blocks and plain JSON)
                $jsonString = $this->extractJsonFromContent($content);
                
                return $jsonString;
            } catch (\Exception $e) {
                $lastException = $e;
                
                // If it's not a timeout/rate-limit, don't retry
                if (strpos($e->getMessage(), 'timeout') === false && strpos($e->getMessage(), '503') === false && strpos($e->getMessage(), '429') === false) {
                    throw $e;
                }
                
                if ($attempt < $maxRetries) {
                    Log::warning("API request failed, retrying. Attempt {$attempt}/{$maxRetries}", ['error' => $e->getMessage()]);
                    sleep($retryDelay * $attempt);
                }
            }
        }
        
        // All retries failed
        throw $lastException ?? new \Exception('Failed to call Gemini API after multiple attempts');
    }

    /**
     * Determine how many days to generate a schedule for based on plant data.
     * It parses the `planting_timeline_ph` field for day numbers or ranges.
     */
    private function determineScheduleLength(array $plantData, ?string $plantedDate = null, ?string $expectedHarvestDate = null): int
    {
        $default = 30;
        $maxCap = 600;

        // Normalize date formats
        $plantedDate = $this->normalizeDate($plantedDate);
        $expectedHarvestDate = $this->normalizeDate($expectedHarvestDate);

        if ($expectedHarvestDate && $plantedDate) {
            try {
                $plantingDate = \Carbon\Carbon::createFromFormat('Y-m-d', $plantedDate);
                $harvestDate = \Carbon\Carbon::createFromFormat('Y-m-d', $expectedHarvestDate);
                if ($plantingDate && $harvestDate && $harvestDate->greaterThan($plantingDate)) {
                    $diff = $plantingDate->diffInDays($harvestDate);
                    return (int) min(max($diff, 7), $maxCap);
                }
            } catch (\Exception $e) {
                // Fallback to timeline parsing if dates are invalid
            }
        }

        $timeline = $this->getTimelineText($plantData);
        $timelineDays = $this->extractTimelineDays($timeline, $maxCap);

        if ($timelineDays !== null) {
            return (int) $timelineDays;
        }

        // Fallback: inspect harvesting_guide for day numbers
        if (!empty($plantData['harvesting_guide']) && is_string($plantData['harvesting_guide'])) {
            if (preg_match('/(\d{1,4})\s*days?/i', $plantData['harvesting_guide'], $m)) {
                $d = min((int)$m[1], $maxCap);
                return max($d, 7);
            }
        }

        return $default;
    }

    /**
     * Extract JSON from various content formats
     */
    private function deriveExpectedHarvestDate(array $plantData, ?string $plantedDate = null, ?string $expectedHarvestDate = null): ?string
    {
        // Normalize date formats
        $expectedHarvestDate = $this->normalizeDate($expectedHarvestDate);
        $plantedDate = $this->normalizeDate($plantedDate);
        
        // If we have a valid expected harvest date, use it
        if ($expectedHarvestDate && $this->isValidDate($expectedHarvestDate)) {
            return $expectedHarvestDate;
        }

        if (!$plantedDate || !$this->isValidDate($plantedDate)) {
            return null;
        }

        $timelineDays = $this->extractTimelineDays($this->getTimelineText($plantData), 600);
        if ($timelineDays !== null) {
            try {
                return Carbon::createFromFormat('Y-m-d', $plantedDate)
                    ->addDays($timelineDays)
                    ->format('Y-m-d');
            } catch (\Exception $e) {
                // Ignore invalid planting date and fallback
            }
        }

        if (!empty($plantData['harvesting_guide']) && is_string($plantData['harvesting_guide'])) {
            if (preg_match('/(\d{1,4})\s*days?/i', $plantData['harvesting_guide'], $m)) {
                $harvestDays = min((int)$m[1], 600);
                if ($harvestDays > 0) {
                    try {
                        return Carbon::createFromFormat('Y-m-d', $plantedDate)
                            ->addDays($harvestDays)
                            ->format('Y-m-d');
                    } catch (\Exception $e) {
                        // ignore
                    }
                }
            }
        }

        return null;
    }

    private function isValidDate(?string $date): bool
    {
        if (!$date) {
            return false;
        }

        try {
            // Try Y-m-d format first
            $dt = Carbon::createFromFormat('Y-m-d', $date);
            if ($dt && $dt->format('Y-m-d') === $date) {
                return true;
            }
            
            // Try parsing as any valid date format (ISO 8601, etc.)
            $dt = Carbon::parse($date);
            return $dt !== false;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Convert various date formats to Y-m-d string
     */
    private function normalizeDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        try {
            // Try Y-m-d format first
            $dt = Carbon::createFromFormat('Y-m-d', $date);
            if ($dt && $dt->format('Y-m-d') === $date) {
                return $date;
            }
            
            // Try parsing as any valid date format
            $dt = Carbon::parse($date);
            return $dt->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    private function getTimelineText(array $plantData): string
    {
        if (empty($plantData['planting_timeline_ph'])) {
            return '';
        }

        if (is_array($plantData['planting_timeline_ph'])) {
            return implode(' | ', $plantData['planting_timeline_ph']);
        }

        return (string) $plantData['planting_timeline_ph'];
    }

    private function extractTimelineDays(string $timeline, int $maxCap = 600): ?int
    {
        $timeline = trim(str_replace(['–', '—'], '-', $timeline));
        if ($timeline === '') {
            return null;
        }

        $found = [];
        
        // First, look for explicit "Week X" or "Week X-Y" patterns (most specific)
        if (preg_match_all('/weeks?\s*(\d{1,2})(?:\s*-\s*(\d{1,2}))?/i', $timeline, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $start = (int)$m[1];
                $end = isset($m[2]) && !empty($m[2]) ? (int)$m[2] : $start;
                // Use the max of the range and convert weeks to days
                $found[] = max($start, $end) * 7;
            }
        }
        
        // If no week patterns found, look for "number-number days" or "number days" patterns
        if (empty($found) && preg_match_all('/(\d{1,4})\s*(?:-\s*(\d{1,4}))?\s*(days?)/i', $timeline, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $a = (int)$m[1];
                $b = isset($m[2]) && !empty($m[2]) ? (int)$m[2] : null;
                if ($b !== null) {
                    $found[] = max($a, $b);
                } else {
                    $found[] = $a;
                }
            }
        }

        // Final fallback: extract any number pattern with units
        if (empty($found) && preg_match_all('/(\d{1,4})\s*(?:-\s*(\d{1,4}))?\s*(days?|day|weeks?|week)/i', $timeline, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $a = (int)$m[1];
                $b = isset($m[2]) && !empty($m[2]) ? (int)$m[2] : null;
                // Multiply by 7 if weeks
                if (stripos($m[3] ?? '', 'week') !== false) {
                    $a *= 7;
                    if ($b !== null) {
                        $b *= 7;
                    }
                }
                if ($b !== null) {
                    $found[] = max($a, $b);
                } else {
                    $found[] = $a;
                }
            }
        }

        if (empty($found)) {
            return null;
        }

        $days = max($found);
        return (int) min(max($days, 7), $maxCap);
    }

    private function extractJsonFromContent(string $content): string
    {
        $content = trim($content);
        $content = preg_replace('#/\*.*?\*/#s', '', $content);

        $candidates = [];

        // Preserve the inner contents of markdown code fences if present
        if (preg_match_all('/```(?:json)?\s*([\s\S]*?)\s*```/is', $content, $matches)) {
            foreach ($matches[1] as $match) {
                $candidates[] = trim($match);
            }
            $content = preg_replace_callback('/```(?:json)?\s*([\s\S]*?)\s*```/is', function ($matches) {
                return trim($matches[1]);
            }, $content);
        }

        $content = trim($content);

        // Prefer balanced JSON objects first
        if (preg_match_all('/\{(?:[^{}]|(?R))*\}/s', $content, $matches)) {
            $candidates = array_merge($candidates, $matches[0]);
        }

        // Fallback: take everything from the first open brace to the last close brace
        if (empty($candidates) && preg_match('/\{[\s\S]*\}/s', $content, $matches)) {
            $candidates[] = trim($matches[0]);
        }

        foreach ($candidates as $candidate) {
            $candidate = $this->extractBalancedJson($candidate);
            $validated = $this->validateOrFixJson($candidate);
            if ($validated !== null) {
                return $validated;
            }
        }

        // If the response is still partial, attempt a final fix from first brace onwards
        if (preg_match('/\{[\s\S]*$/s', $content, $matches)) {
            $rawCandidate = trim($matches[0]);
            $closedCandidate = $this->attemptToFixIncompleteJson($rawCandidate);
            $validated = $this->validateOrFixJson($closedCandidate);
            if ($validated !== null) {
                return $validated;
            }
        }

        Log::debug('Failed to extract JSON content', ['raw' => substr($content, 0, 1000)]);
        throw new \Exception('Could not extract valid JSON from response');
    }

    /**
     * Extract a balanced JSON object from raw content
     */
    private function extractBalancedJson(string $content): string
    {
        $start = strpos($content, '{');
        if ($start === false) {
            return $content;
        }

        $depth = 0;
        $inString = false;
        $escaped = false;
        $length = strlen($content);

        for ($i = $start; $i < $length; $i++) {
            $char = $content[$i];

            if ($char === '\\' && !$escaped) {
                $escaped = true;
                continue;
            }

            if ($char === '"' && !$escaped) {
                $inString = !$inString;
            }

            if (!$inString) {
                if ($char === '{') {
                    $depth++;
                } elseif ($char === '}') {
                    $depth--;
                    if ($depth === 0) {
                        return substr($content, $start, $i - $start + 1);
                    }
                }
            }

            $escaped = false;
        }

        return substr($content, $start);
    }

    /**
     * Validate candidate JSON, or attempt to fix and validate it
     */
    private function validateOrFixJson(string $candidate): ?string
    {
        json_decode($candidate, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $candidate;
        }

        $fixed = $this->attemptToFixIncompleteJson($candidate);
        if ($fixed !== null) {
            json_decode($fixed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $fixed;
            }
        }

        return null;
    }

    /**
     * Attempt to fix incomplete JSON by closing open structures
     */
    private function attemptToFixIncompleteJson(string $json): ?string
    {
        $json = trim($json);

        // Remove any markdown fence markers, but preserve inner JSON content
        $json = preg_replace('/```(?:json)?/is', '', $json);
        $json = preg_replace('/`+/', '', $json);
        $json = trim($json);
        // Remove incomplete trailing comments and raw noise
        $json = preg_replace('#/\*.*?\*/#s', '', $json);
        $json = trim($json);

        // If the text ends with a dangling escape, drop it before closing the string
        if (preg_match('/\\\\+$/', $json, $matches)) {
            $backslashCount = strlen($matches[0]);
            if ($backslashCount % 2 !== 0) {
                $json = substr($json, 0, -1);
            }
        }
        // Close unmatched string quotes
        $quoteCount = preg_match_all('/(?<!\\\\)"/', $json);
        if ($quoteCount % 2 !== 0) {
            $json .= '"';
        }

        // Remove trailing commas before closing braces/brackets
        $json = preg_replace('/,\s*([\]\}])/','\1', $json);

        // Close any unclosed arrays/objects
        $openBraces = substr_count($json, '{') - substr_count($json, '}');
        $openBrackets = substr_count($json, '[') - substr_count($json, ']');
        for ($i = 0; $i < $openBrackets; $i++) {
            $json .= ']';
        }
        for ($i = 0; $i < $openBraces; $i++) {
            $json .= '}';
        }

        // If it ends with an open colon, close it with null
        if (substr(rtrim($json), -1) === ':') {
            $json .= 'null';
        }

        // Remove trailing orphan string keys / incomplete tokens often caused by truncation
        $json = preg_replace('/,\s*"[^"]*"\s*$/', '', $json);
        $json = preg_replace('/"[^"]*"\s*$/', '', $json);

        // Final cleanup of any leftover trailing commas
        $json = preg_replace('/,\s*([\]\}])/','\1', $json);

        // Trim any trailing non-JSON text after the last closed object or array
        if (preg_match('/^(.+[\}\]])[^\}\]]*$/s', $json, $matches)) {
            $json = $matches[1];
        }

        // Escape any raw control characters inside JSON strings
        $json = $this->escapeControlCharactersInStrings($json);

        return $json;
    }

    /**
     * Escape control characters inside JSON string values
     */
    private function escapeControlCharactersInStrings(string $json): string
    {
        return preg_replace_callback('/"((?:\\\\.|[^"\\\\])*)"/s', function ($matches) {
            $inner = str_replace(["\r\n", "\r", "\n", "\t"], ['\\r\\n', '\\r', '\\n', '\\t'], $matches[1]);
            return '"' . $inner . '"';
        }, $json);
    }

    /**
     * Parse the AI response and convert to schedule format
     */
    private function parseScheduleResponse(string $response, array $plantData, ?string $plantedDate = null, ?string $expectedHarvestDate = null): array
    {
        try {
            $aiData = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON response from AI');
            }

            $schedule = [];
            
            // Convert AI schedule to our format, handling both date and day number keys
            if (isset($aiData['tasks']) && is_array($aiData['tasks'])) {
                foreach ($aiData['tasks'] as $day => $tasks) {
                    $dateKey = $day;
                    if (!$this->isValidDate($dateKey)) {
                        $dateKey = $this->convertTaskKeyToDate((string) $day, $plantedDate);
                    }

                    if (!$dateKey) {
                        continue;
                    }

                    $schedule[$dateKey] = array_map(function ($task) {
                        return [
                            'type' => $this->classifyTask($task['task'] ?? ''),
                            'name' => $task['task'] ?? 'Care task',
                            'icon' => $task['icon'] ?? '🌱',
                            'frequency' => $task['frequency'] ?? 'As scheduled',
                            'description' => $task['details'] ?? 'Follow care instructions',
                            'time' => $task['time'] ?? 'any time',
                        ];
                    }, $tasks);
                }
            }

            // Add AI insights
            $schedule['_ai_insights'] = [
                'month_overview' => $aiData['month_overview'] ?? '',
                'climate_notes' => $aiData['climate_notes'] ?? '',
                'weekly_tips' => $aiData['weekly_tips'] ?? [],
                'pest_prevention' => $aiData['pest_prevention'] ?? '',
                'environment_optimization' => $aiData['environment_optimization'] ?? '',
                'harvest_stage' => $aiData['harvest_stage'] ?? 'growing',
                'expected_harvest_date' => $aiData['expected_harvest_date'] ?? null,
            ];

            return $schedule;
        } catch (\Exception $e) {
            Log::error('Failed to parse AI response: ' . $e->getMessage());
            $scheduleDays = $this->determineScheduleLength($plantData, $plantedDate);
            return $this->generateFallbackSchedule($plantData, $plantedDate, $scheduleDays, $expectedHarvestDate);
        }
    }

    /**
     * Ensure the schedule includes coverage for the full lifecycle when AI output is sparse.
     */
    private function ensureScheduleCoverage(array $schedule, ?string $plantedDate, ?string $expectedHarvestDate, int $scheduleDays): array
    {
        if (!$plantedDate || !$this->isValidDate($plantedDate)) {
            return $schedule;
        }

        try {
            $startDate = Carbon::createFromFormat('Y-m-d', $plantedDate);
        } catch (\Exception $e) {
            return $schedule;
        }

        $scheduleEnd = null;
        if ($expectedHarvestDate && $this->isValidDate($expectedHarvestDate)) {
            try {
                $scheduleEnd = Carbon::createFromFormat('Y-m-d', $expectedHarvestDate);
            } catch (\Exception $e) {
                $scheduleEnd = null;
            }
        }

        if (!$scheduleEnd) {
            $scheduleEnd = (clone $startDate)->addDays($scheduleDays);
        }

        for ($day = 14; $day <= $scheduleDays; $day += 7) {
            $dateKey = (clone $startDate)->addDays($day)->format('Y-m-d');
            if (!isset($schedule[$dateKey]) || empty($schedule[$dateKey])) {
                $schedule[$dateKey] = [
                    [
                        'type' => 'care',
                        'name' => 'Inspect plant health',
                        'icon' => '🔍',
                        'frequency' => 'Weekly check',
                        'description' => 'Inspect plant health, soil moisture, and pest status as the plant moves into later growth stages.',
                        'time' => 'morning',
                    ]
                ];
            }
        }

        if ($scheduleEnd && $scheduleEnd->greaterThan($startDate->copy()->addDays($scheduleDays))) {
            $scheduleDays = $scheduleEnd->diffInDays($startDate);
            for ($day = 14; $day <= $scheduleDays; $day += 7) {
                $dateKey = (clone $startDate)->addDays($day)->format('Y-m-d');
                if (!isset($schedule[$dateKey]) || empty($schedule[$dateKey])) {
                    $schedule[$dateKey] = [
                        [
                            'type' => 'care',
                            'name' => 'Inspect plant health',
                            'icon' => '🔍',
                            'frequency' => 'Weekly check',
                            'description' => 'Inspect plant health, soil moisture, and pest status as the plant moves into later growth stages.',
                            'time' => 'morning',
                        ]
                    ];
                }
            }
        }

        ksort($schedule);
        return $schedule;
    }

    private function convertTaskKeyToDate(string $taskKey, ?string $plantedDate): ?string
    {
        if ($this->isValidDate($taskKey)) {
            return $taskKey;
        }

        if (!$plantedDate || !$this->isValidDate($plantedDate)) {
            return null;
        }

        try {
            $baseDate = Carbon::createFromFormat('Y-m-d', $plantedDate);
        } catch (\Exception $e) {
            return null;
        }

        $taskKey = strtolower(trim($taskKey));

        if (preg_match('/^day[_\s-]?(\d+)$/', $taskKey, $matches)) {
            $dayNumber = max((int) $matches[1], 1);
            return $baseDate->copy()->addDays($dayNumber - 1)->format('Y-m-d');
        }

        if (preg_match('/^(\d+)$/', $taskKey, $matches)) {
            $dayNumber = max((int) $matches[1], 1);
            return $baseDate->copy()->addDays($dayNumber - 1)->format('Y-m-d');
        }

        if (preg_match('/^week[_\s-]?(\d+)$/', $taskKey, $matches)) {
            $weekNumber = max((int) $matches[1], 1);
            return $baseDate->copy()->addDays(($weekNumber - 1) * 7)->format('Y-m-d');
        }

        if (preg_match('/week\s+(\d+)/', $taskKey, $matches)) {
            $weekNumber = max((int) $matches[1], 1);
            return $baseDate->copy()->addDays(($weekNumber - 1) * 7)->format('Y-m-d');
        }

        return null;
    }

    /**
     * Classify task type from task name
     */
    private function classifyTask(string $taskName): string
    {
        $taskName = strtolower($taskName);
        
        if (str_contains($taskName, 'water')) return 'watering';
        if (str_contains($taskName, 'fertiliz')) return 'fertilization';
        if (str_contains($taskName, 'prune') || str_contains($taskName, 'trim')) return 'pruning';
        if (str_contains($taskName, 'harvest')) return 'harvesting';
        if (str_contains($taskName, 'inspect') || str_contains($taskName, 'check')) return 'care';
        if (str_contains($taskName, 'pest') || str_contains($taskName, 'disease')) return 'pest_control';
        
        return 'care';
    }

    /**
     * Fallback to rule-based schedule if AI fails
     */
    private function generateFallbackSchedule(array $plantData, ?string $plantedDate = null, int $scheduleDays = 30, ?string $expectedHarvestDate = null): array
    {
        $schedule = [];

        // Determine the starting date for the schedule
        $startDate = now();
        if ($plantedDate) {
            try {
                $startDate = Carbon::createFromFormat('Y-m-d', $plantedDate);
            } catch (\Exception $e) {
                // If parsing fails, use current date
                $startDate = now();
            }
        }

        // Planting day / establishment task
        if ($plantedDate) {
            $schedule[$startDate->format('Y-m-d')][] = [
                'type' => 'care',
                'name' => 'Plant and establish',
                'icon' => '🌱',
                'frequency' => 'Planting day',
                'description' => 'Prepare the soil, plant the seedling or seed, and water gently to settle the root zone.',
                'time' => 'morning',
            ];
        }

        // Watering every 2-3 days
        for ($day = 2; $day <= $scheduleDays; $day += 3) {
            $taskDate = (clone $startDate)->addDays($day)->format('Y-m-d');
            $schedule[$taskDate][] = [
                'type' => 'watering',
                'name' => 'Water plant',
                'icon' => '💧',
                'frequency' => 'Every 2-3 days',
                'description' => 'Water thoroughly until soil is moist. Check soil moisture before watering.',
                'time' => 'morning',
            ];
        }

        // Fertilization every 2-3 weeks
        for ($day = 7; $day <= $scheduleDays; $day += 14) {
            $taskDate = (clone $startDate)->addDays($day)->format('Y-m-d');
            $schedule[$taskDate][] = [
                'type' => 'fertilization',
                'name' => 'Apply fertilizer',
                'icon' => '🧪',
                'frequency' => 'Every 2-3 weeks',
                'description' => 'Apply balanced fertilizer according to package instructions.',
                'time' => 'morning',
            ];
        }

        // Pruning
        if ($scheduleDays >= 10) {
            $taskDate1 = (clone $startDate)->addDays(10)->format('Y-m-d');
            $schedule[$taskDate1][] = [
                'type' => 'pruning',
                'name' => 'Prune plant',
                'icon' => '✂️',
                'frequency' => 'As needed',
                'description' => 'Remove dead leaves and promote bushier growth.',
                'time' => 'morning',
            ];
        }

        if ($scheduleDays >= 25) {
            $taskDate2 = (clone $startDate)->addDays(25)->format('Y-m-d');
            $schedule[$taskDate2][] = [
                'type' => 'pruning',
                'name' => 'Shape and maintain',
                'icon' => '✂️',
                'frequency' => 'As needed',
                'description' => 'Check growth and shape the plant as needed.',
                'time' => 'morning',
            ];
        }

        // Weekly inspection
        foreach ([1, 8, 15, 22, 29] as $day) {
            if ($day > $scheduleDays) continue;
            $taskDate = (clone $startDate)->addDays($day)->format('Y-m-d');
            $schedule[$taskDate][] = [
                'type' => 'care',
                'name' => 'Plant inspection',
                'icon' => '🔍',
                'frequency' => 'Weekly',
                'description' => 'Inspect for pests, diseases, and overall health.',
                'time' => 'morning',
            ];
        }

        // Harvesting - around day 20-25
        foreach ([20, 23] as $day) {
            if ($day > $scheduleDays) continue;
            $taskDate = (clone $startDate)->addDays($day)->format('Y-m-d');
            $schedule[$taskDate][] = [
                'type' => 'harvesting',
                'name' => 'Harvest plant',
                'icon' => '🌾',
                'frequency' => 'As plant matures',
                'description' => 'Check if plant is ready for harvest. Harvest when mature and ripe.',
                'time' => 'morning',
            ];
        }

        // Ensure at least some inspections exist within the window
        if (empty($schedule)) {
            for ($d = 1; $d <= $scheduleDays; $d += 7) {
                $taskDate = (clone $startDate)->addDays($d)->format('Y-m-d');
                $schedule[$taskDate][] = [
                    'type' => 'care',
                    'name' => 'Plant inspection',
                    'icon' => '🔍',
                    'frequency' => 'Weekly',
                    'description' => 'Inspect for pests, diseases, and overall health.',
                    'time' => 'morning',
                ];
            }
        }

        // Ensure harvest task is on the expected harvest date
        if ($expectedHarvestDate) {
            $harvestDateKey = $expectedHarvestDate;
            if (!isset($schedule[$harvestDateKey])) {
                $schedule[$harvestDateKey] = [];
            }
            
            // Check if harvest date already has a harvesting task
            $hasHarvestTask = false;
            foreach ($schedule[$harvestDateKey] as $task) {
                if ($task['type'] === 'harvesting' || stripos($task['name'], 'harvest') !== false) {
                    $hasHarvestTask = true;
                    break;
                }
            }
            
            // If no harvest task, add one
            if (!$hasHarvestTask) {
                $schedule[$harvestDateKey][] = [
                    'type' => 'harvesting',
                    'name' => 'Harvest',
                    'icon' => '🌾',
                    'frequency' => 'Once',
                    'description' => 'Harvest ripe produce at peak ripeness. Handle carefully to avoid damage.',
                    'time' => 'morning',
                ];
            }
        }

        // Add AI insights with fallback data
        $schedule['_ai_insights'] = [
            'month_overview' => 'Default care schedule. Adjust based on your plant\'s progress.',
            'climate_notes' => 'Monitor local weather and adjust watering accordingly.',
            'weekly_tips' => [
                'week_1' => 'Ensure proper watering and keep an eye on new growth.',
                'week_2' => 'Monitor for any signs of stress or pest activity.',
                'week_3' => 'Apply fertilizer as scheduled to promote healthy growth.',
                'week_4' => 'Review the plant\'s progress and adjust care as needed.',
            ],
            'pest_prevention' => 'Inspect regularly for pests. Use organic methods when possible.',
            'environment_optimization' => 'Maintain consistent moisture and provide adequate light.',
            'harvest_stage' => 'growing',
            'expected_harvest_date' => $expectedHarvestDate,
        ];

        return $schedule;
    }

    /**
     * Parse pipe-delimited task string
     */
    private function parseTaskString(?string $taskString): array
    {
        if (!$taskString || !is_string($taskString)) return [];
        return array_filter(array_map(function ($task) {
            return trim(preg_replace('/^-\s*/', '', $task));
        }, explode('|', $taskString)), fn($t) => strlen($t) > 0);
    }
}
