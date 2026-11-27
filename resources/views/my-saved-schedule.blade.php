<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'My Saved Schedules') - GulayGuideAI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-my-plants.css') }}">
    <link rel="stylesheet" href="{{ asset('css/my-saved-schedule-v2.css') }}">

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body>
    <div class="wrapper" id="dashboardApp">
        @include('components.sidebar')

        <main class="right-panel">
            <div class="page-header">
                <div>
                    <h1>📅 My Saved Schedules</h1>
                    <p>Monitor your plant care schedules and track your progress.</p>
                </div>
            </div>

            @if(session('success'))
                <div class="notification success">{{ session('success') }}</div>
            @endif

            @if($activeSchedules->isEmpty() && $completedSchedules->isEmpty())
                <div class="no-results">
                    <p>📋 You haven't created any schedules yet.</p>
                    <p><a href="{{ route('my-plants') }}">Go to My Plants</a> to create your first schedule.</p>
                </div>
            @else
                <div class="plant-grid">
                    @foreach($activeSchedules->merge($completedSchedules) as $schedule)
                        <div class="plant-card schedule-card" data-schedule-id="{{ $schedule->id }}" onclick="window.location.href='{{ route('schedule.detail', $schedule->id) }}';" style="cursor: pointer;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                <span class="cat-badge" style="background: {{ $schedule->status === 'completed' ? '#d4edda' : '#fff3cd' }}; color: {{ $schedule->status === 'completed' ? '#155724' : '#856404' }};">
                                    {{ $schedule->status === 'completed' ? '✅ Completed' : '⏳ Active' }}
                                </span>
                            </div>
                            
                            <div class="plant-name">{{ $schedule->plant_name }}</div>
                            @if($schedule->plant->scientific_name)
                                <div class="plant-local">{{ $schedule->plant->scientific_name }}</div>
                            @endif
                            
                            <div class="meta-row">
                                <span>🌱</span>
                                <span>Planted: {{ $schedule->planted_date->format('M d, Y') }}</span>
                            </div>

                            <div class="progress-container" style="margin-bottom: 12px; margin-top: 12px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: #1a2e1f;">
                                    <span>Progress</span>
                                    <span style="background: #e8f5e9; padding: 2px 8px; border-radius: 4px; color: #2d6a4f;">{{ $schedule->getCompletionPercentage() }}%</span>
                                </div>
                                <div style="width: 100%; height: 8px; background: #e8f5e9; border-radius: 4px; overflow: hidden;">
                                    <div style="height: 100%; background: linear-gradient(90deg, #2d6a4f 0%, #52b788 100%); width: {{ $schedule->getCompletionPercentage() }}%;"></div>
                                </div>
                                <div style="font-size: 11px; color: #6b7f6e; margin-top: 4px;">{{ $schedule->completedTasks()->count() }} of {{ $schedule->tasks()->count() }} tasks</div>
                            </div>

                            <div class="plant-card-actions">
                                <button type="button" class="schedule-btn" onclick="window.location.href='{{ route('schedule.detail', $schedule->id) }}'; event.stopPropagation();">View Details</button>
                                <button type="button" class="view-btn" onclick="openDeleteModal({{ $schedule->id }}); event.stopPropagation();">Remove</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </main>

        {{-- Delete confirmation modal (moved inside #dashboardApp so scoped styles apply) --}}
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

    </div>

    {{-- Toast --}}
    <div class="toast" id="toast">
        <span>✅</span> <span id="toastMsg">Success!</span>
    </div>

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
    <script>
        const API_BASE = '{{ url('/api') }}';
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        let scheduleToDelete = null;

        function openDeleteModal(scheduleId) {
            scheduleToDelete = scheduleId;
            toggleDeleteModal(true);
        }

        function toggleDeleteModal(show) {
            const modal = document.getElementById('deleteModal');
            if (!modal) return;
            modal.classList.toggle('hidden', !show);
        }

        function removeSchedule() {
            if (!scheduleToDelete) return;

            const deleteButton = document.getElementById('confirmDeleteBtn');
            deleteButton.disabled = true;
            deleteButton.textContent = 'Deleting...';

            fetch(`${API_BASE}/schedule/${scheduleToDelete}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                }
            })
            .then(res => res.json())
            .then(data => {
                deleteButton.disabled = false;
                deleteButton.textContent = 'Delete';
                if (data.success) {
                    toggleDeleteModal(false);
                    showNotification('Schedule removed');
                    setTimeout(() => {
                        window.location.reload();
                    }, 800);
                } else {
                    showNotification('Error removing schedule: ' + (data.error || 'Unknown'));
                }
            })
            .catch(err => {
                console.error(err);
                deleteButton.disabled = false;
                deleteButton.textContent = 'Delete';
                showNotification('Failed to remove schedule');
            });
        }

        /**
         * Show notification
         */
        function showNotification(message) {
            const toast = document.getElementById('toast');
            const toastMsg = document.getElementById('toastMsg');
            toastMsg.textContent = message;
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
    </script>

    {{-- Setup sidebar toggle for this page --}}
    <script>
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
                    e.preventDefault();
                    e.stopPropagation();
                    const sidebar = document.getElementById('sidebar');
                    const wrapper = document.querySelector('.wrapper');
                    if (sidebar) {
                        sidebar.classList.toggle('visible');
                        if (wrapper) wrapper.classList.toggle('sidebar-open');
                    }
                    return false;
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
</body>
</html>
