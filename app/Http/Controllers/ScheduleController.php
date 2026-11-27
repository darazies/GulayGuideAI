<?php

namespace App\Http\Controllers;

use App\Services\AIPlantScheduler;
use App\Models\Plant;
use App\Models\SavedSchedule;
use App\Models\SavedScheduleTask;
use App\Services\TaskReminderService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Notifications\PlantTaskNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ScheduleController extends Controller
{
    protected AIPlantScheduler $aiScheduler;

    public function __construct(AIPlantScheduler $aiScheduler)
    {
        $this->aiScheduler = $aiScheduler;
    }

    /**
     * Generate AI-powered schedule for a plant
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function generateSchedule(Request $request): JsonResponse
    {
        $plantId = $request->input('plant_id');
        $location = $request->input('location', 'Philippines');
        $plantedDate = $request->input('planted_date');
        $expectedHarvestDate = $request->input('expected_harvest_date');

        \Illuminate\Support\Facades\Log::info('=== Schedule Generation Request ===', [
            'plant_id' => $plantId,
            'location' => $location,
            'planted_date' => $plantedDate,
            'expected_harvest_date' => $expectedHarvestDate,
            'user_id' => Auth::id(),
            'timestamp' => now(),
        ]);

        try {
            // Verify plant exists
            $plant = Plant::findOrFail($plantId);

            \Illuminate\Support\Facades\Log::info('Plant found', [
                'plant_id' => $plant->id,
                'plant_name' => $plant->plant_name,
            ]);

            // Verify plant ownership - user must have this plant in their collection
            $userPlant = Auth::user()->myPlants()->wherePivot('plant_id', $plantId)->first();
            
            if (!$userPlant) {
                \Illuminate\Support\Facades\Log::warning('Unauthorized plant access attempt', [
                    'user_id' => Auth::id(),
                    'plant_id' => $plantId,
                ]);
                return response()->json([
                    'success' => false,
                    'error' => 'Unauthorized: Plant not found in your collection'
                ], 403);
            }

            // Use planted date from user_plants if not provided in request
            if (!$plantedDate && $userPlant->pivot->planted_date) {
                $plantedDate = $userPlant->pivot->planted_date;
                \Illuminate\Support\Facades\Log::info('Using planted date from user_plants', [
                    'planted_date' => $plantedDate,
                ]);
            }

            // Convert dates to string format (Y-m-d) for consistency
            $plantedDateStr = $plantedDate ? (is_string($plantedDate) ? $plantedDate : $plantedDate->format('Y-m-d')) : null;
            
            // Use expected_harvest_date from request if provided, otherwise use database value
            $harvestDate = $expectedHarvestDate ?? $userPlant->pivot->expected_harvest_date;
            $harvestDateStr = $harvestDate ? (is_string($harvestDate) ? $harvestDate : $harvestDate->format('Y-m-d')) : null;
            
            $plantData = array_merge($plant->toArray(), [
                'planted_date' => $plantedDateStr,
                'expected_harvest_date' => $harvestDateStr,
            ]);

            \Illuminate\Support\Facades\Log::info('Generating schedule with AIPlantScheduler', [
                'plant_name' => $plant->plant_name,
                'planted_date' => $plantedDateStr,
                'expected_harvest_date' => $harvestDateStr,
                'location' => $location,
            ]);

            // Generate schedule using AI
            $schedule = $this->aiScheduler->generateSchedule(
                $plantData,
                $location,
                $plantedDateStr,
                $harvestDateStr
            );

            // CRITICAL: Log actual date keys being returned
            $dateKeys = array_filter(array_keys($schedule), fn($k) => $k !== '_ai_insights');
            $dateKeyCount = count($dateKeys);
            
            \Illuminate\Support\Facades\Log::info('🔴 SCHEDULE GENERATED - DETAILED ANALYSIS', [
                'plant_name' => $plant->plant_name,
                'all_keys_count' => count($schedule),
                'date_keys_count' => $dateKeyCount,
                'first_date_key' => min($dateKeys) ?? 'NONE',
                'last_date_key' => max($dateKeys) ?? 'NONE',
                'all_date_keys' => $dateKeys,
                'has_ai_insights' => isset($schedule['_ai_insights']) ? 'YES' : 'NO'
            ]);

            \Illuminate\Support\Facades\Log::info('Schedule generated successfully', [
                'plant_name' => $plant->plant_name,
                'task_dates_count' => $dateKeyCount,
            ]);

            return response()->json([
                'success' => true,
                'data' => $schedule,
                'plant' => [
                    'id' => $plant->id,
                    'name' => $plant->plant_name,
                    'planted_date' => $userPlant->pivot->planted_date,
                    'expected_harvest_date' => $userPlant->pivot->expected_harvest_date,
                ]
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Schedule generation error: ' . $e->getMessage(), [
                'plant_id' => $plantId,
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Failed to generate schedule: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save task completion
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function saveTaskCompletion(Request $request): JsonResponse
    {
        try {
            $plantId = $request->input('plant_id');
            $taskName = $request->input('task_name');
            $completedDate = $request->input('date');

            // You can save this to a database table if needed
            // Example: UserTaskCompletion::create([...])

            return response()->json([
                'success' => true,
                'message' => 'Task marked as completed'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save the generated schedule to database
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function saveSchedule(Request $request): JsonResponse
    {
        try {
            \Illuminate\Support\Facades\Log::info('=== Schedule Save Request ===', [
                'timestamp' => now(),
                'user_id' => Auth::id(),
                'request_schedule_data_keys' => count($request->input('schedule_data', [])),
                'raw_key_mapping_count' => count($request->input('raw_key_mapping', [])),
            ]);

            // Log ALL schedule_data keys received from frontend
            $scheduleDataFromFrontend = $request->input('schedule_data', []);
            $receivedDateKeys = array_keys($scheduleDataFromFrontend);
            
            \Illuminate\Support\Facades\Log::info('Frontend schedule_data analysis', [
                'total_date_keys_received' => count($receivedDateKeys),
                'all_date_keys' => $receivedDateKeys,
                'first_date' => $receivedDateKeys[0] ?? null,
                'last_date' => $receivedDateKeys[count($receivedDateKeys) - 1] ?? null,
                'task_count_by_date' => array_map(fn($key) => ['date' => $key, 'task_count' => count($scheduleDataFromFrontend[$key] ?? [])], $receivedDateKeys)
            ]);

            $validated = $request->validate([
                'plant_id' => 'required|integer|exists:vegetable_plants,id',
                'plant_name' => 'required|string',
                'planted_date' => 'nullable|date',
                'expected_harvest_date' => 'nullable|date',
                'schedule_data' => 'required|array',
                'ai_insights' => 'nullable|array',
            ]);

            $user = Auth::user();
            $plantId = $validated['plant_id'];

            \Illuminate\Support\Facades\Log::info('Schedule validation passed', [
                'plant_id' => $plantId,
                'plant_name' => $validated['plant_name'],
                'schedule_dates' => count($validated['schedule_data']),
            ]);

            // Log raw key mapping from frontend if provided for debugging date mismatches
            if ($request->has('raw_key_mapping')) {
                Log::info('Received raw_key_mapping from frontend', [
                    'saved_by' => $user->id,
                    'plant_id' => $plantId,
                    'raw_key_mapping' => $request->input('raw_key_mapping'),
                ]);
            }

            // Verify plant ownership
            $userPlant = $user->myPlants()->wherePivot('plant_id', $plantId)->first();
            if (!$userPlant) {
                \Illuminate\Support\Facades\Log::warning('Unauthorized schedule save attempt', [
                    'user_id' => Auth::id(),
                    'plant_id' => $plantId,
                ]);
                return response()->json([
                    'success' => false,
                    'error' => 'Unauthorized: Plant not found in your collection'
                ], 403);
            }

            // Determine planted date for relative day normalization
            $plantedDateForNormalization = $validated['planted_date'] ?? null;
            
            // Ensure planted date is in strict Y-m-d format without timezone conversion
            if ($plantedDateForNormalization) {
                if (is_string($plantedDateForNormalization)) {
                    // Validate format and extract components
                    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $plantedDateForNormalization, $matches)) {
                        // Valid format, use as-is
                        $plantedDateForNormalization = $matches[0];
                    } else {
                        // Invalid format, clear it
                        $plantedDateForNormalization = null;
                    }
                } else {
                    // It's a Carbon/Date object, format it strictly as Y-m-d
                    $plantedDateForNormalization = $plantedDateForNormalization->format('Y-m-d');
                }
            }
            
            if (!$plantedDateForNormalization && $userPlant->pivot->planted_date) {
                $pivotDate = $userPlant->pivot->planted_date;
                if (is_string($pivotDate)) {
                    // Validate format
                    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $pivotDate)) {
                        $plantedDateForNormalization = $pivotDate;
                    }
                } else {
                    // Format the Carbon date
                    $plantedDateForNormalization = $pivotDate->format('Y-m-d');
                }
                
                Log::info('Using pivot planted_date for schedule normalization', [
                    'plant_id' => $plantId,
                    'planted_date' => $plantedDateForNormalization,
                ]);
            }

            // Delete existing schedule for this plant if exists
            $existingCount = SavedSchedule::where('user_id', $user->id)
                ->where('plant_id', $plantId)
                ->count();

            if ($existingCount > 0) {
                \Illuminate\Support\Facades\Log::info('Deleting existing schedule', [
                    'user_id' => $user->id,
                    'plant_id' => $plantId,
                    'existing_schedules' => $existingCount,
                ]);

                SavedSchedule::where('user_id', $user->id)
                    ->where('plant_id', $plantId)
                    ->delete();
            }

            // Ensure harvest task is persisted on the expected harvest date
            $scheduleData = $validated['schedule_data'];
            $expectedHarvestDate = $validated['expected_harvest_date'] ?? null;
            $savedPlantedDate = $validated['planted_date'] ?? null;
            
            // If expected_harvest_date is not provided, calculate it from the last date in schedule data
            $dateKeys = array_filter(array_keys($scheduleData), function($key) {
                return $key !== '_ai_insights';
            });
            if (!$expectedHarvestDate && !empty($dateKeys)) {
                // Get the latest date from the schedule
                usort($dateKeys, function($a, $b) {
                    $dateA = strtotime($a);
                    $dateB = strtotime($b);
                    if ($dateA === false || $dateB === false) {
                        return 0;
                    }
                    return $dateA - $dateB;
                });
                $expectedHarvestDate = end($dateKeys);
                Log::info('Calculated expected_harvest_date from schedule data', [
                    'plant_id' => $plantId,
                    'expected_harvest_date' => $expectedHarvestDate,
                    'schedule_date_count' => count($dateKeys),
                ]);
            }

            if (!$savedPlantedDate && !empty($dateKeys)) {
                usort($dateKeys, function($a, $b) {
                    $dateA = strtotime($a);
                    $dateB = strtotime($b);
                    if ($dateA === false || $dateB === false) {
                        return 0;
                    }
                    return $dateA - $dateB;
                });
                $savedPlantedDate = reset($dateKeys);
                Log::info('Derived planted_date from schedule data because frontend value was missing', [
                    'plant_id' => $plantId,
                    'planted_date' => $savedPlantedDate,
                    'schedule_date_count' => count($dateKeys),
                ]);
            }

            if (!$savedPlantedDate && $userPlant->pivot->planted_date) {
                $pivotDate = $userPlant->pivot->planted_date;
                if (is_string($pivotDate) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $pivotDate)) {
                    $savedPlantedDate = $pivotDate;
                } elseif ($pivotDate instanceof \DateTime) {
                    $savedPlantedDate = $pivotDate->format('Y-m-d');
                }
            }

            if (!$savedPlantedDate) {
                $savedPlantedDate = now()->toDateString();
            }

            if ($expectedHarvestDate) {
                if (!isset($scheduleData[$expectedHarvestDate]) || !is_array($scheduleData[$expectedHarvestDate])) {
                    $scheduleData[$expectedHarvestDate] = [];
                }

                $hasHarvestTask = collect($scheduleData[$expectedHarvestDate])->contains(function ($task) {
                    $name = strtolower($task['name'] ?? $task['task'] ?? '');
                    $type = strtolower($task['type'] ?? $task['task_type'] ?? '');
                    return str_contains($name, 'harvest') || $type === 'harvesting';
                });

                if (!$hasHarvestTask) {
                    $scheduleData[$expectedHarvestDate][] = [
                        'name' => 'Harvest',
                        'icon' => '🌾',
                        'type' => 'harvesting',
                        'description' => 'Harvest ripe produce at peak ripeness. Handle carefully to avoid damage.',
                    ];
                }
            }

            $normalizedScheduleData = [];
            $rawDateKeys = array_keys($scheduleData);
            $normalizationLog = [];
            
            Log::info('Normalizing schedule date keys before save', [
                'saved_schedule_id' => null,
                'raw_date_keys' => $rawDateKeys,
                'plant_id' => $plantId,
                'planted_date' => $plantedDateForNormalization,
            ]);

            foreach ($scheduleData as $dateKey => $tasks) {
                if ($dateKey === '_ai_insights') {
                    $normalizedScheduleData[$dateKey] = $tasks;
                    continue;
                }

                $normalizedDateKey = $this->normalizeTaskDateKey($dateKey, $plantedDateForNormalization);
                
                // Log the normalization result
                $normalizationLog[] = [
                    'raw_key' => $dateKey,
                    'normalized_key' => $normalizedDateKey,
                    'was_changed' => $dateKey !== $normalizedDateKey ? 'YES' : 'NO',
                ];
                
                if (!$normalizedDateKey) {
                    Log::warning('Skipping schedule date key because it could not be normalized', [
                        'raw_date_key' => $dateKey,
                        'plant_id' => $plantId,
                        'saved_schedule_id' => null,
                    ]);
                    continue;
                }

                if (!isset($normalizedScheduleData[$normalizedDateKey])) {
                    $normalizedScheduleData[$normalizedDateKey] = [];
                }

                if (is_array($tasks)) {
                    foreach ($tasks as $task) {
                        $normalizedScheduleData[$normalizedDateKey][] = $task;
                    }
                }
            }
            
            Log::info('Date key normalization completed', [
                'normalization_log' => $normalizationLog,
                'plant_id' => $plantId,
            ]);

            if ($expectedHarvestDate) {
                if (!isset($normalizedScheduleData[$expectedHarvestDate]) || !is_array($normalizedScheduleData[$expectedHarvestDate])) {
                    $normalizedScheduleData[$expectedHarvestDate] = [];
                }

                $hasHarvestTask = collect($normalizedScheduleData[$expectedHarvestDate])->contains(function ($task) {
                    $name = strtolower($task['name'] ?? $task['task'] ?? '');
                    $type = strtolower($task['type'] ?? $task['task_type'] ?? '');
                    return str_contains($name, 'harvest') || $type === 'harvesting';
                });

                if (!$hasHarvestTask) {
                    $normalizedScheduleData[$expectedHarvestDate][] = [
                        'name' => 'Harvest',
                        'icon' => '🌾',
                        'type' => 'harvesting',
                        'description' => 'Harvest ripe produce at peak ripeness. Handle carefully to avoid damage.',
                    ];
                }
            }

            // Create new saved schedule with normalized date keys
            $savedSchedule = SavedSchedule::create([
                'user_id' => $user->id,
                'plant_id' => $plantId,
                'plant_name' => $validated['plant_name'],
                'planted_date' => $savedPlantedDate,
                'expected_harvest_date' => $expectedHarvestDate,
                'schedule_data' => $normalizedScheduleData,
                'ai_insights' => $validated['ai_insights'] ?? [],
                'status' => 'active',
            ]);

            \Illuminate\Support\Facades\Log::info('Schedule record created in database', [
                'saved_schedule_id' => $savedSchedule->id,
                'user_id' => $user->id,
                'plant_id' => $plantId,
                'status' => 'active',
            ]);

            // Create individual tasks from normalized schedule data
            $tasksCreated = 0;
            $tasksDeduplicated = 0;
            $rawDateKeys = array_keys($normalizedScheduleData);
            Log::info('Saving schedule with normalized task date keys', [
                'saved_schedule_id' => $savedSchedule->id,
                'normalized_date_keys' => $rawDateKeys,
                'plant_id' => $plantId,
            ]);

            foreach ($normalizedScheduleData as $dateKey => $tasks) {
                // Skip AI insights key
                if ($dateKey === '_ai_insights' || !is_array($tasks)) {
                    continue;
                }

                // CRITICAL: Log each date key before saving
                Log::info('Saving tasks for date key', [
                    'saved_schedule_id' => $savedSchedule->id,
                    'dateKey_being_saved' => $dateKey,
                    'task_count' => count($tasks),
                    'is_valid_ymd_format' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey) ? 'YES' : 'NO',
                ]);

                // CRITICAL: Deduplicate tasks by (task_name, task_type) for each date
                $uniqueTasks = [];
                $taskSignatures = []; // Track unique (name, type) combinations
                
                foreach ($tasks as $task) {
                    $signature = ($task['name'] ?? $task['task'] ?? 'Care task') . '|' . ($task['type'] ?? $task['task_type'] ?? 'care');
                    
                    // If we've already seen this task name/type combo for this date, skip it
                    if (isset($taskSignatures[$signature])) {
                        $tasksDeduplicated++;
                        Log::info('Deduplicating task', [
                            'saved_schedule_id' => $savedSchedule->id,
                            'task_date' => $dateKey,
                            'task_name' => $task['name'] ?? 'Unknown',
                            'task_type' => $task['type'] ?? 'care',
                            'reason' => 'Duplicate within same date',
                        ]);
                        continue;
                    }
                    
                    $taskSignatures[$signature] = true;
                    $uniqueTasks[] = $task;
                }
                
                foreach ($uniqueTasks as $task) {
                    SavedScheduleTask::create([
                        'saved_schedule_id' => $savedSchedule->id,
                        'task_date' => $dateKey,
                        'task_name' => $task['name'] ?? $task['task'] ?? 'Care task',
                        'task_type' => $task['type'] ?? $task['task_type'] ?? 'care',
                        'task_description' => $task['description'] ?? $task['details'] ?? '',
                        'task_icon' => $task['icon'] ?? '🌱',
                        'is_completed' => false,
                    ]);
                    $tasksCreated++;
                }
            }

            $persistedTaskCount = SavedScheduleTask::where('saved_schedule_id', $savedSchedule->id)->count();
            if ($persistedTaskCount !== $tasksCreated) {
                \Illuminate\Support\Facades\Log::error('Task persistence mismatch after schedule save', [
                    'saved_schedule_id' => $savedSchedule->id,
                    'expected_tasks' => $tasksCreated,
                    'persisted_tasks' => $persistedTaskCount,
                ]);

                return response()->json([
                    'success' => false,
                    'error' => 'Task persistence mismatch. Please try again.'
                ], 500);
            }

            \Illuminate\Support\Facades\Log::info('Schedule tasks created successfully', [
                'saved_schedule_id' => $savedSchedule->id,
                'total_tasks_created' => $tasksCreated,
                'tasks_deduplicated' => $tasksDeduplicated,
                'schedule_days' => count(array_filter($normalizedScheduleData, function($key) { return $key !== '_ai_insights'; }, ARRAY_FILTER_USE_KEY)),
                'persisted_tasks_verified' => $persistedTaskCount,
            ]);

            try {
                $user->notify(new PlantTaskNotification($savedSchedule, $tasksCreated));
                Log::info('Plant task notification sent to user', [
                    'user_id' => $user->id,
                    'saved_schedule_id' => $savedSchedule->id,
                    'task_count' => $tasksCreated,
                ]);
            } catch (\Exception $notificationException) {
                Log::error('Failed to send plant task notification', [
                    'user_id' => $user->id,
                    'error' => $notificationException->getMessage(),
                ]);
            }

            try {
                $dueTodayNotifications = app(TaskReminderService::class)
                    ->generateTaskNotifications(Carbon::today(), $user->id);

                Log::info('Due task notifications generated after schedule save', [
                    'user_id' => $user->id,
                    'saved_schedule_id' => $savedSchedule->id,
                    'created' => $dueTodayNotifications,
                ]);
            } catch (\Throwable $notificationException) {
                Log::error('Failed to generate due task notifications after schedule save', [
                    'user_id' => $user->id,
                    'saved_schedule_id' => $savedSchedule->id,
                    'error' => $notificationException->getMessage(),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Schedule saved successfully!',
                'saved_schedule_id' => $savedSchedule->id,
                'data' => $savedSchedule->load('tasks')
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Schedule save error: ' . $e->getMessage(), [
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to save schedule: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Normalize a schedule task date key to Y-m-d before persisting.
     */
    private function normalizeTaskDateKey(string $dateKey, ?string $plantedDate): ?string
    {
        $dateKey = trim($dateKey);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey)) {
            return $dateKey;
        }

        if (preg_match('/^harvest_(\d{4}-\d{2}-\d{2})$/', $dateKey, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^task_(\d{4}-\d{2}-\d{2})$/', $dateKey, $matches)) {
            return $matches[1];
        }

        $taskKey = strtolower($dateKey);

        if ($plantedDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $plantedDate)) {
            if (preg_match('/^day[_\s-]?(\d+)$/', $taskKey, $matches)) {
                $dayNumber = max((int) $matches[1], 1);
                return Carbon::createFromFormat('Y-m-d', $plantedDate)
                    ->copy()
                    ->addDays($dayNumber - 1)
                    ->format('Y-m-d');
            }

            if (preg_match('/^(\d+)$/', $taskKey, $matches)) {
                $dayNumber = max((int) $matches[1], 1);
                return Carbon::createFromFormat('Y-m-d', $plantedDate)
                    ->copy()
                    ->addDays($dayNumber - 1)
                    ->format('Y-m-d');
            }

            if (preg_match('/^week[_\s-]?(\d+)$/', $taskKey, $matches)) {
                $weekNumber = max((int) $matches[1], 1);
                return Carbon::createFromFormat('Y-m-d', $plantedDate)
                    ->copy()
                    ->addDays(($weekNumber - 1) * 7)
                    ->format('Y-m-d');
            }

            if (preg_match('/week\s+(\d+)/', $taskKey, $matches)) {
                $weekNumber = max((int) $matches[1], 1);
                return Carbon::createFromFormat('Y-m-d', $plantedDate)
                    ->copy()
                    ->addDays(($weekNumber - 1) * 7)
                    ->format('Y-m-d');
            }
        }

        // If it's a plain date string, parse it carefully without timezone conversion
        try {
            // Try strict Y-m-d format first to avoid timezone interpretation issues
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateKey, $matches)) {
                $year = (int)$matches[1];
                $month = (int)$matches[2];
                $day = (int)$matches[3];
                
                // Validate the date components
                if ($month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
                    return sprintf('%04d-%02d-%02d', $year, $month, $day);
                }
            }
            
            // Fallback: only if above doesn't work
            return null;
        } catch (\Exception $e) {
            Log::warning('Unable to parse task date key', [
                'raw_date_key' => $dateKey,
                'planted_date' => $plantedDate,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Get user's saved schedules
     * 
     * @return JsonResponse
     */
    public function getSavedSchedules(): JsonResponse
    {
        try {
            $user = Auth::user();
            $schedules = $user->savedSchedules()
                ->with(['plant', 'tasks'])
                ->orderBy('created_at', 'desc')
                ->get();

            $schedulesWithProgress = $schedules->map(function ($schedule) {
                return [
                    'id' => $schedule->id,
                    'plant_id' => $schedule->plant_id,
                    'plant_name' => $schedule->plant_name,
                    'planted_date' => $schedule->planted_date,
                    'expected_harvest_date' => $schedule->expected_harvest_date,
                    'status' => $schedule->status,
                    'completion_percentage' => $schedule->getCompletionPercentage(),
                    'total_tasks' => $schedule->tasks()->count(),
                    'completed_tasks' => $schedule->completedTasks()->count(),
                    'created_at' => $schedule->created_at,
                    'completed_at' => $schedule->completed_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $schedulesWithProgress
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a single saved schedule with all tasks
     * 
     * @param int $scheduleId
     * @return JsonResponse
     */
    public function getSavedScheduleDetail($scheduleId): JsonResponse
    {
        try {
            $user = Auth::user();
            $schedule = SavedSchedule::where('user_id', $user->id)
                ->with(['plant', 'tasks'])
                ->findOrFail($scheduleId);

            $tasksGroupedByDate = $schedule->tasks()
                ->orderBy('task_date', 'asc')
                ->get()
                ->groupBy('task_date');

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $schedule->id,
                    'plant_id' => $schedule->plant_id,
                    'plant_name' => $schedule->plant_name,
                    'planted_date' => $schedule->planted_date,
                    'expected_harvest_date' => $schedule->expected_harvest_date,
                    'status' => $schedule->status,
                    'completion_percentage' => $schedule->getCompletionPercentage(),
                    'total_tasks' => $schedule->tasks()->count(),
                    'completed_tasks' => $schedule->completedTasks()->count(),
                    'ai_insights' => $schedule->ai_insights,
                    'tasks_by_date' => $tasksGroupedByDate->map(function ($tasks) {
                        return $tasks->toArray();
                    })->toArray(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update task completion status
     * 
     * @param Request $request
     * @param int $taskId
     * @return JsonResponse
     */
    public function updateTaskCompletion(Request $request, $taskId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'is_completed' => 'required|boolean',
            ]);

            $user = Auth::user();
            Log::info('Task completion request', [
                'user_id' => $user->id,
                'task_id' => $taskId,
                'is_completed' => $validated['is_completed'],
            ]);

            $task = SavedScheduleTask::findOrFail($taskId);

            // Verify ownership through saved schedule
            if ($task->savedSchedule->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => 'Unauthorized'
                ], 403);
            }

            // Date validation: can only check on or after task date, cannot check if missed
            $today = \Carbon\Carbon::today();
            $taskDate = \Carbon\Carbon::parse($task->task_date)->startOfDay();
            // Do not allow marking completed when schedule is not active
            if ($validated['is_completed'] && $task->savedSchedule->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'error' => 'Cannot mark tasks as completed while schedule is inactive or archived.'
                ], 422);
            }

            if ($validated['is_completed']) {
                // Allow marking as completed on or after the task date
                // This allows users to catch up on past tasks
                $task->markAsCompleted();
            } else {
                // Allow unmarking at any time
                $task->markAsIncomplete();
            }

            $savedSchedule = $task->savedSchedule;
            $completionPercentage = $savedSchedule->getCompletionPercentage();
            $completedCount = $savedSchedule->completedTasks()->count();
            $totalCount = $savedSchedule->tasks()->count();

            // If all tasks are completed, mark schedule as completed
            if ($savedSchedule->isFullyCompleted()) {
                $savedSchedule->markAsCompleted();
            }

            Log::info('Task completion updated successfully', [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'is_completed' => $task->is_completed,
                'schedule_id' => $savedSchedule->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Task updated successfully',
                'is_completed' => $task->is_completed,
                'completion_percentage' => $completionPercentage,
                'completed_tasks' => $completedCount,
                'total_tasks' => $totalCount,
                'schedule_status' => $savedSchedule->status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk update task completion status for multiple checked tasks.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateSavedScheduleStatus(Request $request, $scheduleId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'status' => ['required', \Illuminate\Validation\Rule::in(['active', 'inactive', 'archived'])],
            ]);

            $user = Auth::user();
            $schedule = SavedSchedule::where('user_id', $user->id)->findOrFail($scheduleId);

            $requestedStatus = $validated['status'];

            // Check whether the DB enum accepts 'inactive' to avoid SQL warnings
            $columns = DB::select("SHOW COLUMNS FROM `saved_schedules` LIKE 'status'");
            $columnType = $columns[0]->Type ?? '';
            $dbAcceptsInactive = strpos($columnType, "'inactive'") !== false;

            $dbStatus = $requestedStatus;
            if ($requestedStatus === 'inactive' && !$dbAcceptsInactive) {
                // fallback to legacy value 'dormant'
                $dbStatus = 'dormant';
            }

            $schedule->update([
                'status' => $dbStatus,
            ]);

            // Normalize status in response so callers always see 'inactive' instead of 'dormant'
            $responseStatus = $schedule->status === 'dormant' ? 'inactive' : $schedule->status;

            $response = [
                'success' => true,
                'message' => 'Schedule status updated successfully',
                'status' => $responseStatus,
                'status_label' => ucfirst(str_replace('_', ' ', $responseStatus)),
            ];

            // If the schedule was archived, inform the frontend it should move the item
            if ($responseStatus === 'archived') {
                $response['redirect_url'] = route('planting-history');
            }

            return response()->json($response);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function bulkUpdateTaskCompletion(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'task_updates' => 'required|array|min:1',
                'task_updates.*.task_id' => 'required|integer|exists:saved_schedule_tasks,id',
                'task_updates.*.is_completed' => 'required|boolean',
            ]);

            $user = Auth::user();
            $taskUpdates = collect($validated['task_updates']);
            $taskIds = $taskUpdates->pluck('task_id')->unique()->toArray();

            $tasks = SavedScheduleTask::whereIn('id', $taskIds)
                ->whereHas('savedSchedule', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->get();

            if ($tasks->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'error' => 'No valid tasks found for update.'
                ], 404);
            }

            $tasks->each(function (SavedScheduleTask $task) use ($taskUpdates) {
                $update = $taskUpdates->firstWhere('task_id', $task->id);
                if (!$update) {
                    return;
                }

                if ($update['is_completed']) {
                    $task->markAsCompleted();
                } else {
                    $task->markAsIncomplete();
                }
            });

            $scheduleIds = $tasks->pluck('saved_schedule_id')->unique();
            foreach ($scheduleIds as $scheduleId) {
                $savedSchedule = SavedSchedule::find($scheduleId);
                if (!$savedSchedule) {
                    continue;
                }

                if ($savedSchedule->isFullyCompleted()) {
                    $savedSchedule->markAsCompleted();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Tasks updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a saved schedule and its tasks (ownership verified)
     *
     * @param Request $request
     * @param int $scheduleId
     * @return JsonResponse
     */
    public function deleteSavedSchedule(Request $request, $scheduleId): JsonResponse
    {
        try {
            $user = Auth::user();
            $schedule = SavedSchedule::where('user_id', $user->id)->findOrFail($scheduleId);

            // Remove related tasks first
            $schedule->tasks()->delete();

            // Delete the schedule
            $schedule->delete();

            return response()->json([
                'success' => true,
                'message' => 'Schedule removed successfully'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Schedule delete error: ' . $e->getMessage(), [
                'user_id' => Auth::id(),
                'schedule_id' => $scheduleId,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display "My Save Schedule" page with all user's saved schedules
     * 
     * @return \Illuminate\View\View
     */
    public function mySchedules(Request $request)
    {
        $user = Auth::user();
        
        // ─── FILTERING ───────────────────────────────────────────
        $query = $user->savedSchedules()->whereIn('status', ['active', 'inactive'])->with('plant');
        
        if ($request->filled('category')) {
            $query->whereHas('plant', function ($q) use ($request) {
                $q->where('category', $request->get('category'));
            });
        }

        // ─── SORTING ─────────────────────────────────────────────
        $sortBy = $request->get('sort_by', 'name_asc');
        switch ($sortBy) {
            case 'name_desc':
                $query->orderByDesc('plant_name');
                break;
            default: // name_asc
                $query->orderBy('plant_name');
                break;
        }

        $activeSchedules = $query->get();
        $completedSchedules = $user->completedSavedSchedules()->with('plant')->orderBy('completed_at', 'desc')->get();

        // Get unique categories for filter dropdowns
        $allCategories = Plant::distinct()->pluck('category')->filter()->sort();

        $currentFilters = [
            'category' => $request->get('category'),
            'sort_by' => $sortBy,
        ];

        return view('my-saved-schedule', compact('activeSchedules', 'completedSchedules', 'allCategories', 'currentFilters'));
    }

    /**
     * Display detailed schedule view with calendar
     * 
     * @param int $scheduleId
     * @return \Illuminate\View\View
     */
    public function showScheduleDetail($scheduleId)
    {
        $user = Auth::user();
        $schedule = SavedSchedule::where('user_id', $user->id)
            ->with(['plant', 'tasks'])
            ->findOrFail($scheduleId);

        $tasksGroupedByDate = $schedule->tasks()
            ->orderBy('task_date', 'asc')
            ->get()
            ->groupBy(function ($task) {
                return $task->task_date->format('Y-m-d');
            })
            ->map(function ($tasks) {
                return $tasks->toArray();
            })
            ->toArray();

        // Get calendar data for the entire schedule period
        $plantedDate = $schedule->planted_date;
        $scheduleData = $schedule->schedule_data ?? [];
        $dateKeys = array_filter(array_keys($scheduleData), function($key) {
            return $key !== '_ai_insights';
        });

        if (!empty($dateKeys)) {
            usort($dateKeys, function($a, $b) {
                $dateA = strtotime($a);
                $dateB = strtotime($b);
                if ($dateA === false || $dateB === false) {
                    return 0;
                }
                return $dateA - $dateB;
            });
            $firstDateStr = reset($dateKeys);
            $lastDateStr = end($dateKeys);

            if (!$plantedDate || Carbon::parse($firstDateStr)->lt($plantedDate)) {
                $plantedDate = Carbon::parse($firstDateStr);
            }
        }

        // If expected_harvest_date is not set, calculate it from the schedule data
        if ($schedule->expected_harvest_date) {
            $harvestDate = $schedule->expected_harvest_date->copy();
        } elseif (!empty($dateKeys)) {
            $harvestDate = Carbon::parse($lastDateStr);
        } else {
            // Fallback: default to 90 days if no schedule data found
            $harvestDate = $plantedDate->copy()->addDays(90);
        }

        if (!empty($dateKeys)) {
            $actualLastDate = Carbon::parse($lastDateStr);
            if ($actualLastDate->gt($harvestDate)) {
                $harvestDate = $actualLastDate;
            }
        }
        
        // Calculate total days
        $totalDays = $plantedDate->copy()->diffInDays($harvestDate);
        
        // Ensure harvest task is on the expected harvest date
        $harvestDateStr = $harvestDate->format('Y-m-d');
        if (!isset($tasksGroupedByDate[$harvestDateStr])) {
            $tasksGroupedByDate[$harvestDateStr] = [];
        }
        
        // Check if harvest date already has a harvesting task
        $hasHarvestTask = collect($tasksGroupedByDate[$harvestDateStr])->some(function ($task) {
            return strtolower($task['task_type'] ?? '') === 'harvesting' || 
                   stripos($task['task_name'] ?? '', 'harvest') !== false;
        });
        
        // If no harvest task, add one
        if (!$hasHarvestTask) {
            $tasksGroupedByDate[$harvestDateStr][] = [
                'id' => 'harvest_' . $harvestDateStr,
                'task_name' => 'Harvest',
                'task_icon' => '🌾',
                'task_type' => 'harvesting',
                'task_description' => 'Harvest ripe produce at peak ripeness. Handle carefully to avoid damage.',
                'task_date' => $harvestDateStr,
                'is_completed' => 0
            ];
        }
        
        $visibleTaskCount = collect($tasksGroupedByDate)->flatten(1)->count();

        return view('schedule-detail', [
            'schedule' => $schedule,
            'tasksGroupedByDate' => $tasksGroupedByDate,
            'plantedDate' => $plantedDate,
            'harvestDate' => $harvestDate,
            'totalDays' => $totalDays,
            'dbTaskCount' => $schedule->tasks()->count(),
            'visibleTaskCount' => $visibleTaskCount,
        ]);
    }

    public function showPlantGallery(Plant $plant)
    {
        $user = Auth::user();
        $schedule = SavedSchedule::where('user_id', $user->id)
            ->where('plant_id', $plant->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$schedule) {
            return redirect()->route('my-plants')
                ->with('error', 'No schedule found for this plant. Create a schedule first to use the gallery.');
        }

        $tasksGroupedByDate = $schedule->tasks()
            ->orderBy('task_date', 'asc')
            ->get()
            ->groupBy(function ($task) {
                return $task->task_date->format('Y-m-d');
            })
            ->map(function ($tasks) {
                return $tasks->toArray();
            })
            ->toArray();

        return view('plant-gallery', [
            'plant' => $plant,
            'schedule' => $schedule,
            'tasksGroupedByDate' => $tasksGroupedByDate,
        ]);
    }

    public function uploadTaskImage(Request $request, SavedScheduleTask $task)
    {
        $user = Auth::user();

        if ($task->savedSchedule->user_id !== $user->id) {
            abort(403);
        }

        if ($task->is_completed) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Cannot upload image for a completed task.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Cannot upload image for a completed task.');
        }

        $validated = $request->validate([
            'task_image' => 'required|image|mimes:jpeg,png|file|max:5120',
        ]);

        $file = $validated['task_image'];
        $filename = sprintf('%s-%s.%s', $task->id, now()->format('YmdHis'), $file->extension());
        $path = Storage::disk('public')->putFileAs('schedule-task-images', $file, $filename);
        $previousPath = $task->task_image_path ? str_replace('storage/', '', $task->task_image_path) : null;

        $task->update([
            'task_image_path' => 'storage/' . $path,
            'task_image_data' => null,
        ]);

        if ($previousPath && $previousPath !== $path && Storage::disk('public')->exists($previousPath)) {
            Storage::disk('public')->delete($previousPath);
        }

        $task->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Image uploaded successfully.',
                'task_image_url' => $task->task_image_url,
                'task_image_src' => $task->task_image_src,
                'has_task_image' => true,
            ]);
        }

        return redirect()->back()->with('success', 'Image uploaded successfully.');
    }

    public function removeTaskImage(SavedScheduleTask $task)
    {
        $user = Auth::user();

        if ($task->savedSchedule->user_id !== $user->id) {
            abort(403);
        }

        if ($task->task_image_path) {
            $relativePath = str_replace('storage/', '', $task->task_image_path);
            if (Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }
        }

        $task->update([
            'task_image_path' => null,
            'task_image_data' => null,
        ]);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Image deleted successfully.',
                'task_image_url' => null,
                'task_image_src' => null,
                'has_task_image' => false,
            ]);
        }

        return redirect()->back()->with('success', 'Image deleted successfully.');
    }

    public function history(Request $request)
    {
        $user = Auth::user();
        
        // ─── FILTERING ───────────────────────────────────────────
        $query = $user->savedSchedules()
            ->whereHas('tasks', function ($q) {
                $q->where('is_completed', true);
            })
            ->with('plant');
        
        if ($request->filled('category')) {
            $query->whereHas('plant', function ($q) use ($request) {
                $q->where('category', $request->get('category'));
            });
        }

        // ─── SORTING ─────────────────────────────────────────────
        $sortBy = $request->get('sort_by', 'name_asc');
        switch ($sortBy) {
            case 'name_desc':
                $query->orderByDesc('plant_name');
                break;
            default: // name_asc
                $query->orderBy('plant_name');
                break;
        }

        $completedSchedules = $query
            ->withCount(['completedTasks', 'tasks'])
            ->orderByDesc('updated_at')
            ->get();

        // Get unique categories for filter dropdowns
        $allCategories = Plant::distinct()->pluck('category')->filter()->sort();

        $currentFilters = [
            'category' => $request->get('category'),
            'sort_by' => $sortBy,
        ];

        return view('planting-history', compact('completedSchedules', 'allCategories', 'currentFilters'));
    }

    public function updateTaskNote(Request $request, $taskId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'task_note' => 'nullable|string|max:2000',
            ]);

            $user = Auth::user();
            $task = SavedScheduleTask::findOrFail($taskId);

            if ($task->savedSchedule->user_id !== $user->id) {
                return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
            }

            // Do not allow notes for completed tasks or when schedule is not active
            if ($task->is_completed || $task->savedSchedule->status !== 'active') {
                return response()->json(['success' => false, 'error' => 'Cannot edit note for a completed or inactive task.'], 422);
            }

            $note = trim((string) ($validated['task_note'] ?? ''));

            $task->update([
                'task_note' => $note !== '' ? $note : null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Note saved.',
                'task_note' => $task->task_note,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'error' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display detail view for a completed schedule showing only completed tasks
     *
     * @param int $scheduleId
     * @return \Illuminate\View\View
     */
    public function historyDetail($scheduleId)
    {
        $user = Auth::user();
        $schedule = SavedSchedule::where('user_id', $user->id)
            ->withCount(['tasks', 'completedTasks'])
            ->with(['plant', 'tasks' => function ($q) {
                $q->where('is_completed', true);
            }])
            ->findOrFail($scheduleId);

        $tasksGroupedByDate = $schedule->tasks()
            ->where('is_completed', true)
            ->orderBy('task_date', 'asc')
            ->get()
            ->groupBy(function ($task) {
                return $task->task_date->format('Y-m-d');
            })
            ->map(function ($tasks) {
                return $tasks->toArray();
            })
            ->toArray();

        // Get calendar context similar to showScheduleDetail
        $plantedDate = $schedule->planted_date;
        $scheduleData = $schedule->schedule_data ?? [];
        $dateKeys = array_filter(array_keys($scheduleData), function($key) {
            return $key !== '_ai_insights';
        });

        if (!empty($dateKeys)) {
            usort($dateKeys, function($a, $b) {
                $dateA = strtotime($a);
                $dateB = strtotime($b);
                if ($dateA === false || $dateB === false) {
                    return 0;
                }
                return $dateA - $dateB;
            });
            $firstDateStr = reset($dateKeys);
            $lastDateStr = end($dateKeys);

            if (!$plantedDate || Carbon::parse($firstDateStr)->lt($plantedDate)) {
                $plantedDate = Carbon::parse($firstDateStr);
            }
        }

        if ($schedule->expected_harvest_date) {
            $harvestDate = $schedule->expected_harvest_date->copy();
        } elseif (!empty($dateKeys)) {
            $harvestDate = Carbon::parse($lastDateStr);
        } else {
            $harvestDate = $plantedDate->copy()->addDays(90);
        }

        if (!empty($dateKeys)) {
            $actualLastDate = Carbon::parse($lastDateStr);
            if ($actualLastDate->gt($harvestDate)) {
                $harvestDate = $actualLastDate;
            }
        }

        $totalDays = $plantedDate->copy()->diffInDays($harvestDate) + 1;

        $visibleTaskCount = collect($tasksGroupedByDate)->flatten(1)->count();

        return view('planting-history-detail', [
            'schedule' => $schedule,
            'tasksGroupedByDate' => $tasksGroupedByDate,
            'plantedDate' => $plantedDate,
            'harvestDate' => $harvestDate,
            'totalDays' => $totalDays,
            'totalTasksCount' => $schedule->tasks_count ?? $schedule->tasks()->count(),
            'completedTasksCount' => $schedule->completed_tasks_count ?? $schedule->completedTasks()->count(),
            'visibleTaskCount' => $visibleTaskCount,
        ]);
    }
}
