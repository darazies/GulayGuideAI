<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $plant->plant_name }} Progress Gallery</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-my-plants.css') }}">
    <link rel="stylesheet" href="{{ asset('css/plant-gallery.css') }}">
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">
</head>
<body class="dark-app-page">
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
            <x-page-header
                title="{{ $plant->plant_name }} Progress Gallery"
                subtitle="Show progress photos grouped by task date. Upload new images from the schedule detail page."
            >
                <a class="back-btn" href="{{ route('schedule.detail', $schedule->id) }}" style="min-width: auto;">&larr; Back to Schedule</a>
            </x-page-header>

            <div class="page-container">
            @if(session('success'))
                <div class="notification success" data-auto-dismiss>{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="notification error" data-auto-dismiss>{{ session('error') }}</div>
            @endif

            @if(empty($tasksGroupedByDate) || count($tasksGroupedByDate) === 0)
                <div class="no-results" role="status">
                    <p>No task images have been uploaded yet.</p>
                    <p>Go to the <a href="{{ route('schedule.detail', $schedule->id) }}">schedule detail page</a> and upload a photo for a task.</p>
                </div>
            @else
                <div class="gallery-section">
                    @foreach($tasksGroupedByDate as $date => $tasks)
                        <div class="gallery-date-section">
                            <div class="gallery-date-header">{{ \Carbon\Carbon::parse($date)->format('F j, Y') }}</div>
                            <div class="gallery-grid">
                                @foreach($tasks as $task)
                                    <div class="gallery-card">
                                        <div>
                                            <div class="gallery-card-title">{{ $task['task_name'] }}</div>
                                            <div class="gallery-card-subtitle">{{ ucfirst($task['task_type'] ?? 'task') }}</div>
                                        </div>

                                        <x-task-image
                                            :src="$task['task_image_src'] ?? ($task['task_image_url'] ?? (!empty($task['task_image_path']) ? asset($task['task_image_path']) : null))"
                                            :fallback="!empty($task['task_image_data']) ? 'data:image/png;base64,' . $task['task_image_data'] : null"
                                            :href="$task['task_image_url'] ?? (!empty($task['task_image_path']) ? asset($task['task_image_path']) : null)"
                                            :alt="$task['task_name'] . ' task image'"
                                            empty-label="No image uploaded yet for this task."
                                            class="gallery-image"
                                        />

                                        @if(!empty($task['task_description']))
                                            <div class="gallery-card-description">{{ $task['task_description'] }}</div>
                                        @endif

                                        <div class="gallery-note">
                                            <div class="gallery-note-label">Your Note</div>
                                            <div class="gallery-note-text">
                                                @if(!empty(trim($task['task_note'] ?? '')))
                                                    {!! nl2br(e($task['task_note'])) !!}
                                                @else
                                                    <span class="gallery-note-empty">No notes added yet.</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="gallery-card-footer">
                                            @if(!empty($task['has_task_image']) || !empty($task['task_image_path']) || !empty($task['task_image_data']))
                                                <a class="btn btn-secondary" href="{{ $task['task_image_url'] ?? (!empty($task['task_image_path']) ? asset($task['task_image_path']) : '#') }}" target="_blank">View full image</a>
                                                <form method="POST" action="{{ route('schedule.task.remove-image', ['task' => $task['id']]) }}" class="delete-image-form" data-task-name="{{ $task['task_name'] }}" style="margin:0; display:inline;" onsubmit="return openDeleteImageConfirm(event, this);">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger">Delete image</button>
                                                </form>
                                            @endif
                                            <a class="btn btn-primary" href="{{ route('schedule.detail', $schedule->id) }}#task-{{ $task['id'] }}">Upload on schedule</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            </div>
        </main>
    </div>

    <div class="modal-overlay hidden" id="deleteImageModal" role="dialog" aria-modal="true" aria-labelledby="deleteImageModalTitle">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="deleteImageModalTitle">Delete this image?</h2>
                <button type="button" class="modal-close" onclick="closeDeleteImageModal()" aria-label="Close confirmation dialog">&times;</button>
            </div>
            <div class="modal-body">
                <p id="deleteImageModalText">Are you sure you want to delete the image for this task?</p>
                <p style="margin-top: 1rem; color: #5a5a5a;">This action is permanent and cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeDeleteImageModal()">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteImageBtn">Delete image</button>
            </div>
        </div>
    </div>

    <script>
        window._deleteImageForm = null;

        function openDeleteImageConfirm(event, form) {
            event.preventDefault();
            window._deleteImageForm = form;
            var taskName = form.dataset.taskName || 'this image';
            var modalText = document.getElementById('deleteImageModalText');
            modalText.textContent = 'Are you sure you want to delete the image for "' + taskName + '"?';
            document.getElementById('deleteImageModal').classList.remove('hidden');
            return false;
        }

        function closeDeleteImageModal() {
            document.getElementById('deleteImageModal').classList.add('hidden');
            window._deleteImageForm = null;
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-auto-dismiss]').forEach(function (notification) {
                setTimeout(function () {
                    notification.classList.add('is-dismissing');
                    setTimeout(function () {
                        notification.remove();
                    }, 260);
                }, 2800);
            });

            document.getElementById('confirmDeleteImageBtn').addEventListener('click', function () {
                if (window._deleteImageForm) {
                    window.ActionState?.lock(this, 'Deleting...');
                    window._deleteImageForm.submit();
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !document.getElementById('deleteImageModal').classList.contains('hidden')) {
                closeDeleteImageModal();
            }
        });
    </script>

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</body>
</html>
