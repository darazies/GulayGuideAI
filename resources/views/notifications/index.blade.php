<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Notifications - GulayGuideAI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/notifications.css') }}">
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body class="dark-app-page">
    <div class="wrapper" id="notificationsApp">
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
            <x-page-header
                title="Notifications"
                subtitle="Recent updates about your plant schedules and tasks."
            />

            <div class="page-container">
                @if(session('success'))
                    <div class="notification success" style="margin-bottom: 16px;">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="notification error" style="margin-bottom: 16px;">{{ session('error') }}</div>
                @endif

                <form class="notification-filters" method="GET" action="{{ route('notifications') }}">
                    <label>
                        <span>Type</span>
                        <select name="type">
                            <option value="">All reminders</option>
                            @foreach($notificationTypes as $value => $label)
                                <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        <span>Status</span>
                        <select name="status">
                            <option value="">All statuses</option>
                            <option value="unread" @selected($selectedStatus === 'unread')>Unread</option>
                            <option value="read" @selected($selectedStatus === 'read')>Read</option>
                        </select>
                    </label>

                    <button class="btn btn-primary" type="submit">Filter</button>
                    @if($selectedType || $selectedStatus)
                        <a class="btn btn-secondary" href="{{ route('notifications') }}">Clear</a>
                    @endif
                </form>

                <section class="notification-page {{ $notifications->isEmpty() ? 'is-empty' : '' }}">
                    @if($notifications->isEmpty())
                        <p role="status">No notifications yet.</p>
                        <p>Task reminders will appear here after the daily notification job creates them.</p>
                    @else
                        <ul class="notification-list">
                            @foreach($notifications as $notification)
                                @php
                                    $data = $notification->data ?? [];
                                    $hasFlatTask = isset($data['task_id'], $data['task_name'], $data['task_date']);
                                    $tasks = $data['tasks'] ?? ($hasFlatTask ? [[
                                        'task_id' => $data['task_id'],
                                        'task_name' => $data['task_name'],
                                        'task_date' => $data['task_date'],
                                        'plant_name' => $data['plant_name'] ?? 'Plant',
                                        'saved_schedule_id' => $data['saved_schedule_id'] ?? null,
                                    ]] : []);
                                    $firstTask = count($tasks) ? $tasks[0] : null;
                                    $taskUrl = null;
                                    if ($firstTask && isset($firstTask['saved_schedule_id'], $firstTask['task_id'])) {
                                        $taskUrl = route('schedule.detail', $firstTask['saved_schedule_id']) . '#task-' . $firstTask['task_id'];
                                    }
                                    $title = $notification->title ?? $data['title'] ?? null;
                                    $message = $notification->message ?? $data['message'] ?? 'You have a new notification.';
                                    $stage = $notification->notification_type ?? $data['notification_type'] ?? null;
                                @endphp
                                <li class="notification-item {{ $notification->read_at ? 'read' : 'unread' }}">
                                    <div class="notification-content">
                                        @if($taskUrl)
                                            <a href="{{ $taskUrl }}" class="notification-link">
                                                @if($title)
                                                    <p class="notification-title">{{ $title }}</p>
                                                @endif
                                                <p class="notification-message">{{ $message }}</p>
                                            </a>
                                        @else
                                            @if($title)
                                                <p class="notification-title">{{ $title }}</p>
                                            @endif
                                            <p class="notification-message">{{ $message }}</p>
                                        @endif

                                        <p class="notification-meta">
                                            @if($stage && isset($notificationTypes[$stage]))
                                                {{ $notificationTypes[$stage] }} &bull;
                                            @endif
                                            @if($notification->read_at)
                                                Read on {{ $notification->read_at->format('F j, Y g:i A') }}
                                            @else
                                                Received on {{ $notification->created_at->format('F j, Y g:i A') }}
                                            @endif
                                        </p>

                                        @if(count($tasks))
                                            <ul class="notification-task-list">
                                                @foreach($tasks as $task)
                                                    @php
                                                        $taskDate = \Carbon\Carbon::parse($task['task_date']);
                                                        $today = \Carbon\Carbon::today();
                                                        $isOverdue = $taskDate->lt($today);
                                                        $isDueToday = $taskDate->eq($today);
                                                        $taskClass = $isOverdue ? 'overdue' : ($isDueToday ? 'due' : '');
                                                        $taskLink = null;
                                                        if (isset($task['saved_schedule_id'], $task['task_id'])) {
                                                            $taskLink = route('schedule.detail', $task['saved_schedule_id']) . '#task-' . $task['task_id'];
                                                        }
                                                    @endphp
                                                    <li class="notification-task {{ $taskClass }}">
                                                        @if($taskLink)
                                                            <a href="{{ $taskLink }}" class="task-link">
                                                                <span>{{ $task['plant_name'] ?? 'Plant' }} - {{ $task['task_name'] }}</span>
                                                                <span class="task-date">{{ $task['task_date'] }}</span>
                                                            </a>
                                                        @else
                                                            <div class="task-link">
                                                                <span>{{ $task['plant_name'] ?? 'Plant' }} - {{ $task['task_name'] }}</span>
                                                                <span class="task-date">{{ $task['task_date'] }}</span>
                                                            </div>
                                                        @endif
                                                        <span class="task-status">{{ $isOverdue ? 'Overdue' : ($isDueToday ? 'Due today' : 'Upcoming') }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>

                                    <div class="notification-actions">
                                        <form method="POST" action="{{ route('notifications.mark-read') }}">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $notification->id }}">
                                            <button class="btn btn-primary" type="submit" {{ $notification->read_at ? 'disabled' : '' }}>{{ $notification->read_at ? 'Read' : 'Mark as read' }}</button>
                                        </form>

                                        <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}" class="delete-notification-form">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-secondary" type="button" onclick="openDeleteConfirmation(event)">Delete</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        <form method="POST" action="{{ route('notifications.mark-all-read') }}" style="margin-top:1rem; display:inline-flex;">
                            @csrf
                            <button class="btn btn-secondary" type="submit">Mark all as read</button>
                        </form>
                    @endif
                </section>
            </div>
        </main>
    </div>

    <div class="modal-overlay hidden" id="deleteNotificationModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirm delete notification</h2>
                <button class="modal-close" type="button" onclick="closeDeleteConfirmation()">&times;</button>
            </div>
            <div class="modal-body">
                <p>Deleting this notification will:</p>
                <ul style="margin: 12px 0; padding-left: 20px;">
                    <li>Remove it from your notification inbox</li>
                    <li>Keep all your tasks and schedules unchanged</li>
                </ul>
                <p style="margin-top: 12px; color: #d32f2f; font-weight: 500;">This action cannot be undone. Are you sure?</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" onclick="closeDeleteConfirmation()">Cancel</button>
                <button class="btn btn-primary" type="button" id="confirmDeleteBtn" onclick="submitDeleteForm()">Delete</button>
            </div>
        </div>
    </div>

    <script>
        let pendingDeleteForm = null;

        function openDeleteConfirmation(event) {
            event.preventDefault();
            const form = event.target.closest('.delete-notification-form');
            if (!form) return;

            pendingDeleteForm = form;
            document.getElementById('deleteNotificationModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteConfirmation() {
            document.getElementById('deleteNotificationModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
            pendingDeleteForm = null;
        }

        function submitDeleteForm() {
            if (pendingDeleteForm) {
                pendingDeleteForm.submit();
            }
        }

        document.getElementById('deleteNotificationModal')?.addEventListener('click', function(e) {
            if (e.target.id === 'deleteNotificationModal') {
                closeDeleteConfirmation();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !document.getElementById('deleteNotificationModal').classList.contains('hidden')) {
                closeDeleteConfirmation();
            }
        });
    </script>
</body>
</html>
