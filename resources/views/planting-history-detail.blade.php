<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $schedule->plant_name }} - Planting History Details</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-my-plants.css') }}">
    <link rel="stylesheet" href="{{ asset('css/schedule-detail.css') }}?v={{ filemtime(public_path('css/schedule-detail.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/schedule-calendar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/search-filter-ui.css') }}?v={{ filemtime(public_path('css/search-filter-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body class="dark-app-page schedule-detail-page planting-history-detail-page">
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
                        <button class="back-btn" onclick="window.location.href='{{ route('planting-history') }}';">← Back to History</button>
                        <div class="title-wrap">
                            <h1>{{ $schedule->plant_name }}</h1>
                            <p>{{ $schedule->plant->scientific_name ?? 'Plant Schedule' }}</p>
                            <p class="title-note">Only completed tasks are shown here.</p>
                        </div>
                        <div class="generate-pdf">
                            <button class="btn btn-secondary" onclick="window.print();">Generate PDF</button>
                        </div>
                    </div>

                    <div class="schedule-info-grid">
                        <div class="info-card">
                            <div class="info-label">Status</div>
                            <div class="info-value" style="display: flex; align-items: center; gap: 8px; justify-content: center;">
                                @php
                                    $statusKey = $schedule->status === 'dormant' ? 'inactive' : $schedule->status;
                                    $statusLabel = ucfirst($statusKey);
                                @endphp
                                <div class="status-pill status-{{ $statusKey }}">{{ $statusLabel }}</div>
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
                                <div class="stat-value">{{ $totalTasksCount }}</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Completed</div>
                                <div class="stat-value completed" id="scheduleCompletedCount">{{ $completedTasksCount }}</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label">Remaining</div>
                                <div class="stat-value remaining" id="scheduleRemainingCount">{{ max(0, $totalTasksCount - $completedTasksCount) }}</div>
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
                    <div id="detailSearchEmpty">No matching tasks found.</div>

                    <!-- Store schedule data for calendar in script tag -->
                    <script>
                        // Global variable to store schedule data for calendar view
                        window.scheduleDetailData = {
                            plant_name: @json($schedule->plant_name),
                            tasks_grouped_by_date: @json($tasksGroupedByDate),
                            harvest_date: @json($harvestDate->format('Y-m-d')),
                        };

                        window.PLANTING_HISTORY_URL = '{{ route('planting-history') }}';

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
                            @php
                                $total = $totalTasksCount ?? 0;
                                $completed = $completedTasksCount ?? 0;
                                $completionPercent = $total > 0 ? round(($completed / $total) * 100, 1) : 0;
                            @endphp
                            <span class="progress-meta" id="scheduleProgressMeta">{{ $completed }} of {{ $total }} tasks completed</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill" id="scheduleProgressFill" style="width: {{ $completionPercent }}%;"></div>
                        </div>
                    </div>

                    <div class="completed-tasks-summary">
                        <div style="padding: 20px 0;">
                            <h3 style="font-size: 1.1rem; margin-bottom: 20px; color: #1a2e1f; font-weight: 600;">✓ Completed Tasks</h3>
                            @if(count($tasksGroupedByDate) > 0)
                                <div style="display: grid; gap: 24px;">
                                    @foreach($tasksGroupedByDate as $dateStr => $tasks)
                                        @php
                                            $taskDate = \Carbon\Carbon::parse($dateStr);
                                            $displayDate = $taskDate->format('M d, Y');
                                            $dayOfWeek = $taskDate->format('l');
                                        @endphp
                                        <div>
                                            <div style="font-size: 0.95rem; color: #2d5a3d; margin-bottom: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
                                                {{ $displayDate }} • {{ $dayOfWeek }}
                                            </div>
                                            <div style="display: grid; gap: 10px;">
                                                @foreach($tasks as $task)
                                                    <div style="display: flex; align-items: center; gap: 14px; padding: 14px 16px; background: linear-gradient(135deg, #f8faf7 0%, #f0f3ed 100%); border-radius: 12px; border-left: 4px solid #2d6a4f; transition: all 0.2s ease;">
                                                        <span style="font-size: 1.8rem; flex-shrink: 0; line-height: 1; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: rgba(45, 106, 79, 0.08); border-radius: 8px;">{{ $task['task_icon'] ?? '✓' }}</span>
                                                        <x-task-image
                                                            :src="$task['task_image_src'] ?? ($task['task_image_url'] ?? (!empty($task['task_image_path']) ? asset($task['task_image_path']) : null))"
                                                            :fallback="!empty($task['task_image_data']) ? 'data:image/png;base64,' . $task['task_image_data'] : null"
                                                            :href="$task['task_image_url'] ?? (!empty($task['task_image_path']) ? asset($task['task_image_path']) : null)"
                                                            :alt="$task['task_name'] . ' completed task image'"
                                                            empty-label="No image"
                                                            class="task-history-thumb"
                                                        />
                                                        <div style="flex: 1; min-width: 0;">
                                                            <div style="font-weight: 600; color: #1a2e1f; text-decoration: line-through; opacity: 0.9; font-size: 0.95rem;">
                                                                {{ $task['task_name'] }}
                                                            </div>
                                                            <div style="font-size: 0.75rem; color: #6b8076; margin-top: 4px; text-transform: capitalize;">
                                                                {{ ucfirst($task['task_type'] ?? 'Task') }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="padding: 28px; text-align: center; color: #6c757d; font-size: 0.95rem; background: #f8faf7; border-radius: 12px; border: 1px solid #e8ede6;">
                                    No completed tasks yet.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{-- Toast --}}
    <div class="toast" id="toast">
        <span></span> <span id="toastMsg">Success!</span>
    </div>

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
    <script src="{{ asset('js/schedule-calendar.js') }}?v={{ filemtime(public_path('js/schedule-calendar.js')) }}"></script>
    <script>
        window.API_BASE = '{{ url('/api') }}';
        window.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        window.MY_SAVED_SCHEDULE_URL = '{{ route('my-saved-schedule') }}';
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
