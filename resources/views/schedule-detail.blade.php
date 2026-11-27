<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $schedule->plant_name }} - Schedule Details</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-my-plants.css') }}">
    <link rel="stylesheet" href="{{ asset('css/schedule-calendar.css') }}?v={{ filemtime(public_path('css/schedule-calendar.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/schedule-detail.css') }}?v={{ filemtime(public_path('css/schedule-detail.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/search-filter-ui.css') }}?v={{ filemtime(public_path('css/search-filter-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body class="schedule-detail-page">
    <div class="wrapper" id="dashboardApp">
        <svg class="leaf-deco tl" viewBox="0 0 100 100" width="120" height="120" aria-hidden="true">
            <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.15"/>
            <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.08"/>
        </svg>
        <svg class="leaf-deco br" viewBox="0 0 100 100" width="140" height="140" aria-hidden="true">
            <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.12"/>
            <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.06"/>
        </svg>
        @include('components.sidebar')

        <main class="right-panel">
            <div class="page-bg">
                <div class="schedule-card">
                    @if(session('success'))
                        <div class="notification success" style="margin: 0 0 16px;">{{ session('success') }}</div>
                    @endif
                    <div class="top-row">
                        <a class="back-btn" href="{{ route('my-saved-schedule') }}">&larr; Back to Schedules</a>
                        <div class="title-wrap">
                            <h1>{{ $schedule->plant_name }}</h1>
                            <p>{{ $schedule->plant->scientific_name ?? 'Plant Schedule' }}</p>
                        </div>
                        <div class="generate-pdf">
                            <a href="{{ route('plant-gallery', $schedule->plant->id) }}" class="btn btn-primary view-gallery-btn">View Photo Gallery</a>
                            <button class="btn btn-secondary" onclick="window.print();">Generate PDF</button>
                        </div>
                    </div>

                    <div class="schedule-info-grid">
                        <div class="info-card">
                            <div class="info-label">Status</div>
                            <div class="info-value" style="display: flex; flex-direction: column; align-items: center; gap: 8px; justify-content: center;">
                                @php
                                    $statusKey = $schedule->status === 'dormant' ? 'inactive' : $schedule->status;
                                @endphp
                                @if($schedule->status === 'completed')
                                    <div class="status-pill status-completed">Completed</div>
                                @else
                                    <select id="scheduleStatusSelect" class="status-select status-pill status-{{ $statusKey }}" onchange="updateScheduleStatus(this.value)">
                                        <option value="active" {{ $statusKey === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $statusKey === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                        <option value="archived" {{ $statusKey === 'archived' ? 'selected' : '' }}>Archived</option>
                                    </select>
                                    <input type="hidden" id="scheduleId" value="{{ $schedule->id }}" data-status="{{ $statusKey }}">
                                @endif
                            </div>
                        </div>

                        <div class="info-card">
                            <div class="info-label">Planted Date</div>
                            <div class="info-value">{{ $plantedDate->format('M d, Y') }}</div>
                        </div>

                        <div class="info-card">
                            <div class="info-label">Expected Harvest</div>
                            <div class="info-value">{{ $harvestDate->format('M d, Y') }}</div>
                        </div>

                        <div class="info-card">
                            <div class="info-label">Progress</div>
                            <div class="info-value" id="scheduleProgressPercent">{{ number_format($schedule->getCompletionPercentage(), 1) }}%</div>
                        </div>
                    </div>

                    {{-- External stats row --}}
                    <div class="external-stats-wrap">
                        <div class="summary-stats external-stats">
                            <div class="stat-card">
                                <div class="stat-label">Total Tasks</div>
                                <div class="stat-value">{{ $schedule->tasks()->count() }}</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Completed</div>
                                <div class="stat-value completed" id="scheduleCompletedCount">{{ $schedule->completedTasks()->count() }}</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Remaining</div>
                                <div class="stat-value remaining" id="scheduleRemainingCount">{{ $schedule->incompleteTasks()->count() }}</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Schedule Duration</div>
                                <div class="stat-value">{{ $totalDays }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Calendar Toggle Button -->
                    <div class="calendar-toggle-section">
                        <button type="button" class="btn btn-secondary" id="viewCalendarBtn" onclick="openScheduleCalendarFromDetail();">
                            📅 View Calendar Schedule
                        </button>
                        <p>Click to view tasks by date in a calendar format</p>
                    </div>

                    <div class="detail-search-bar">
                        <input id="detailSearchInput" type="search" placeholder="Search tasks by name, description, or type..." />
                    </div>
                    <div id="detailSearchEmpty" hidden>No matching tasks found.</div>

                    <!-- Store schedule data for calendar in script tag -->
                    <script>
                        // Global variable to store schedule data for calendar view
                        window.scheduleDetailData = {
                            plant_name: @json($schedule->plant_name),
                            tasks_grouped_by_date: @json($tasksGroupedByDate),
                            harvest_date: @json($harvestDate->format('Y-m-d')),
                        };

                        function openScheduleCalendarFromDetail() {
                            if (window.scheduleDetailData) {
                                openExistingScheduleCalendar(
                                    window.scheduleDetailData.plant_name,
                                    window.scheduleDetailData.tasks_grouped_by_date,
                                    window.scheduleDetailData.harvest_date
                                );
                            }
                        }
                    </script>

                    <div class="progress-section large">
                        <div class="progress-header">
                            <h3>Overall Progress</h3>
                            <span class="progress-meta" id="scheduleProgressMeta">{{ $schedule->completedTasks()->count() }} of {{ $schedule->tasks()->count() }} tasks completed</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill" id="scheduleProgressFill" style="width: {{ $schedule->getCompletionPercentage() }}%;"></div>
                        </div>
                    </div>

                    @php
                        $currentDate = $plantedDate->copy();
                        $totalDays = $currentDate->diffInDays($harvestDate) + 1;
                        $tasksArray = $tasksGroupedByDate;
                    @endphp

                    <div class="schedule-timeline">
                    @for ($i = 0; $i < $totalDays; $i++)
                        @php
                            $dateStr = $currentDate->format('Y-m-d');
                            $dayNumber = $i + 1;
                            $dayOfWeek = $currentDate->format('l');
                            $displayDate = $currentDate->format('M d');
                            $hasTasks = isset($tasksArray[$dateStr]) && count($tasksArray[$dateStr]) > 0;
                        @endphp

                        @if($hasTasks)
                        <div class="timeline-day has-tasks">
                            <div class="day-header">
                                <div class="day-info">
                                    <div class="day-number">Day {{ $dayNumber }}</div>
                                    <div class="day-date">{{ $displayDate }}</div>
                                    <div class="day-of-week">{{ $dayOfWeek }}</div>
                                </div>
                                <div class="tasks-count">
                                    <span class="badge">{{ count($tasksArray[$dateStr]) }} task{{ count($tasksArray[$dateStr]) !== 1 ? 's' : '' }}</span>
                                </div>
                            </div>

                            <div class="day-tasks">
                                @foreach($tasksArray[$dateStr] as $task)
                                    @php
                                        $taskDate = \Carbon\Carbon::parse($task['task_date']);
                                        $today = \Carbon\Carbon::today();
                                        $isDisabled = $today < $taskDate;
                                        $isOverdue = $taskDate->lt($today);
                                        $isDueToday = $taskDate->eq($today);
                                        $taskStatus = $isOverdue ? 'overdue' : ($isDueToday ? 'due' : '');
                                        $taskImageSrc = $task['task_image_src'] ?? ($task['task_image_url'] ?? (!empty($task['task_image_path']) ? asset($task['task_image_path']) : null));
                                        $taskImageFallback = !empty($task['task_image_data']) ? 'data:image/png;base64,' . $task['task_image_data'] : null;
                                        $taskImageHref = $task['task_image_url'] ?? (!empty($task['task_image_path']) ? asset($task['task_image_path']) : null);
                                        $taskHasImage = !empty($task['has_task_image']) || !empty($taskImageSrc) || !empty($taskImageFallback);
                                        $taskNote = $task['task_note'] ?? '';
                                        $canEditTaskContent = !$task['is_completed'] && $schedule->status === 'active';
                                        $taskTypeSlug = \Illuminate\Support\Str::slug($task['task_type'] ?? 'care', '-');
                                    @endphp
                                    <div
                                        class="task-item {{ $taskStatus }} task-type-{{ $taskTypeSlug }}"
                                        data-task-id="{{ $task['id'] }}"
                                        data-task-date="{{ $task['task_date'] }}"
                                        data-completed="{{ $task['is_completed'] ? 'true' : 'false' }}"
                                        data-status="{{ $taskStatus }}"
                                        data-task-type="{{ $taskTypeSlug }}"
                                        data-original-image="{{ $taskImageSrc ?: $taskImageFallback }}"
                                        data-original-image-href="{{ $taskImageHref ?: ($taskImageSrc ?: $taskImageFallback) }}"
                                        data-has-image="{{ $taskHasImage ? 'true' : 'false' }}"
                                        data-original-note="{{ $taskNote }}"
                                        data-upload-url="{{ route('schedule.task.upload-image', ['task' => $task['id']]) }}"
                                        data-remove-image-url="{{ route('schedule.task.remove-image', ['task' => $task['id']]) }}"
                                        data-note-url="{{ route('schedule.task-note', ['taskId' => $task['id']]) }}"
                                    >
                                        <div class="task-checkbox">
                                                <input type="checkbox" 
                                                class="task-check {{ $isDisabled ? 'date-disabled' : '' }}" 
                                                id="task-{{ $task['id'] }}"
                                                data-task-id="{{ $task['id'] }}"
                                                data-completed="{{ $task['is_completed'] ? 'true' : 'false' }}"
                                                {{ $task['is_completed'] ? 'checked' : '' }}
                                                {{ ($isDisabled || $schedule->status !== 'active' || $task['is_completed']) ? 'disabled' : '' }}
                                                onchange="updateTaskCompletion({{ $task['id'] }}, this.checked)">
                                            <label for="task-{{ $task['id'] }}" title="{{ $isDisabled ? 'Task date has not arrived yet' : '' }}"></label>
                                        </div>
                                        <div class="task-content">
                                            <div class="task-content-head">
                                            <div class="task-icon-name">
                                                <span class="task-icon">{{ $task['task_icon'] ?? '🌱' }}</span>
                                                <span class="task-name" style="{{ $task['is_completed'] ? 'text-decoration: line-through; opacity: 0.9;' : '' }}">
                                                    {{ $task['task_name'] }}
                                                </span>
                                            </div>
                                            </div>
                                            @if($task['task_description'])
                                                <div class="task-description">{{ $task['task_description'] }}</div>
                                            @endif
                                            <div class="task-type">{{ ucfirst($task['task_type']) }}</div>

                                            <div class="task-image-section">
                                                <div class="task-image-frame">
                                                    <div class="task-image-preview-slot">
                                                        <x-task-image
                                                            :src="$taskImageSrc"
                                                            :fallback="$taskImageFallback"
                                                            :href="$taskImageHref"
                                                            :alt="$task['task_name'] . ' task image'"
                                                            empty-label="No image uploaded"
                                                            class="task-image-thumb"
                                                        />
                                                    </div>
                                                    <div class="task-actions-menu image-actions-menu">
                                                        <button
                                                            type="button"
                                                            class="task-menu-toggle"
                                                            aria-label="Open image actions for {{ $task['task_name'] }}"
                                                            aria-haspopup="menu"
                                                            aria-expanded="false"
                                                            data-menu-scope="image"
                                                            {{ $canEditTaskContent ? '' : 'disabled' }}
                                                        >
                                                            <span aria-hidden="true">...</span>
                                                        </button>
                                                        <div class="task-menu image-menu" role="menu" hidden>
                                                            <button type="button" class="task-menu-item image-upload-action" role="menuitem" data-task-action="reupload-image">
                                                                {{ $taskHasImage ? 'Reupload Image' : 'Upload Image' }}
                                                            </button>
                                                            <button type="button" class="task-menu-item danger image-delete-action" role="menuitem" data-task-action="delete-image" {{ $taskHasImage ? '' : 'hidden disabled' }}>
                                                                Delete Image
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <input class="task-image-input" type="file" accept="image/jpeg,image/png" hidden {{ $canEditTaskContent ? '' : 'disabled' }}>
                                            </div>
                                            <div class="task-note-wrap">
                                                <div class="task-actions-menu note-actions-menu">
                                                    <button
                                                        type="button"
                                                        class="task-menu-toggle"
                                                        aria-label="Open note actions for {{ $task['task_name'] }}"
                                                        aria-haspopup="menu"
                                                        aria-expanded="false"
                                                        data-menu-scope="note"
                                                        {{ $canEditTaskContent ? '' : 'disabled' }}
                                                    >
                                                        <span aria-hidden="true">...</span>
                                                    </button>
                                                    <div class="task-menu note-menu" role="menu" hidden>
                                                        <button type="button" class="task-menu-item" role="menuitem" data-task-action="edit-note">
                                                            Add Note
                                                        </button>
                                                        <button type="button" class="task-menu-item danger" role="menuitem" data-task-action="delete-note" {{ trim($taskNote) !== '' ? '' : 'disabled' }}>
                                                            Delete Note
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="task-note-display {{ trim($taskNote) === '' ? 'is-empty' : '' }}">
                                                    {{ trim($taskNote) !== '' ? $taskNote : 'No note added yet.' }}
                                                </div>
                                                <textarea class="task-note" data-task-id="{{ $task['id'] ?? '' }}" placeholder="Add a note about this task..." hidden>{{ $taskNote }}</textarea>
                                            </div>
                                            <div class="task-inline-actions" hidden>
                                                <button type="button" class="btn btn-primary task-save-btn">Save</button>
                                                <button type="button" class="btn btn-secondary task-cancel-btn">Cancel</button>
                                            </div>
                                        </div>
                                        @if($task['is_completed'])
                                            <div class="task-status completed">✓</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        @php
                            $currentDate->addDay();
                        @endphp
                    @endfor
                </div>

                <!-- Action Buttons -->
            <div class="action-buttons">
                <a class="btn btn-primary" href="{{ route('my-saved-schedule') }}">&larr; Back to Schedules</a>
                @if($schedule->status === 'active')
                    <button class="btn btn-secondary" onclick="openDeleteModal({{ $schedule->id }});">Remove Schedule</button>
                @endif
            </div>
                </div>
            </div>
        </main>
    </div>

    {{-- Toast --}}
    <div class="toast" id="toast">
        <span></span> <span id="toastMsg">Success!</span>
    </div>

    <div class="modal-overlay hidden" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirm schedule removal</h2>
                <button class="modal-close" type="button" onclick="toggleDeleteModal(false)">&times;</button>
            </div>
            <div class="modal-body">
                <p>Warning: removing this schedule will permanently delete it and all associated tasks from your account and database. This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" onclick="toggleDeleteModal(false)">Cancel</button>
                <button class="btn btn-primary" type="button" id="confirmDeleteBtn" onclick="removeSchedule()">Delete</button>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
    <script src="{{ asset('js/schedule-calendar.js') }}?v={{ filemtime(public_path('js/schedule-calendar.js')) }}"></script>
    <script>
        window.API_BASE = '{{ url('/api') }}';
        window.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        window.MY_SAVED_SCHEDULE_URL = '{{ route('my-saved-schedule') }}';
        window.PLANTING_HISTORY_URL = '{{ route('planting-history') }}';
    </script>
    <script src="{{ asset('js/schedule-detail.js') }}?v={{ filemtime(public_path('js/schedule-detail.js')) }}" defer></script>

    {{-- Setup sidebar toggle for schedule detail page --}}
    <script>
        // Force button to be clickable with multiple approaches
        (function() {
            function setupButton() {
                const btn = document.getElementById('sidebarToggle');
                if (!btn) return;

                // Apply inline styles to ensure button works
                btn.style.position = 'fixed';
                btn.style.bottom = '2rem';
                btn.style.right = '2rem';
                btn.style.width = '56px';
                btn.style.height = '56px';
                btn.style.zIndex = '999999999';
                btn.style.cursor = 'pointer';
                btn.style.pointerEvents = 'auto';
                btn.style.display = 'flex';
                btn.style.alignItems = 'center';
                btn.style.justifyContent = 'center';

                // Attach click handler
                btn.onclick = function(e) {
                    return window.toggleSidebar ? window.toggleSidebar(e) : false;
                };
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', setupButton);
            } else {
                setupButton();
            }
            setTimeout(setupButton, 100);
            window.addEventListener('load', setupButton);
        })();
    </script>

    <button id="scheduleDetailSidebarToggle" class="btn-toggle" type="button" aria-label="Toggle menu" title="Menu">☰</button>

    <script>
        (function() {
            const btn = document.getElementById('scheduleDetailSidebarToggle');

            function toggleScheduleSidebar(event) {
                return window.toggleSidebar ? window.toggleSidebar(event) : false;
            }

            if (btn) {
                btn.addEventListener('click', toggleScheduleSidebar, true);
            }
        })();
    </script>

    @include('components.schedule-calendar-modal')
</body>
</html>
