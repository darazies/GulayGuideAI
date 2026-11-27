<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'My Plants') - GulayGuideAI</title>
    <meta name="theme-color" content="#1a3a2a">
    <meta name="description" content="GulayGuideAI - Your AI-powered vegetable gardening companion">
    
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-my-plants.css') }}">
    <link rel="stylesheet" href="{{ asset('css/schedule-calendar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/search-filter-ui.css') }}?v={{ filemtime(public_path('css/search-filter-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">

    <script src="{{ asset('js/sidebar.js') }}" defer></script>
</head>
<body class="app-canvas-page dark-app-page">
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
                title="My Plants"
                subtitle="Plants you added from the database are saved here."
            />

            <div class="page-container">
            <div class="search-bar">
                <input id="plantSearchInput" type="text" placeholder="Search your plants by name, category, or scientific name" autocomplete="off" />
            </div>

            <!-- Filters & Sort Section -->
            @php
                $hasFiltersApplied = $currentFilters['category'];
            @endphp
            @if(!$plants->isEmpty() || $hasFiltersApplied)
                <div class="filters-section">
                    <form id="filterForm" method="GET" action="{{ route('my-plants') }}" class="filters-container">
                        <!-- Category Filter -->
                        <div class="filter-group">
                            <label for="categoryFilter">Category</label>
                            <select id="categoryFilter" name="category" onchange="document.getElementById('filterForm').submit()">
                                <option value="">All Categories</option>
                                @foreach($allCategories as $cat)
                                    <option value="{{ $cat }}" {{ $currentFilters['category'] === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Sort Dropdown -->
                        <div class="filter-group">
                            <label for="sortBy">Sort By</label>
                            <select id="sortBy" name="sort_by" onchange="document.getElementById('filterForm').submit()">
                                <option value="name_asc" {{ $currentFilters['sort_by'] === 'name_asc' ? 'selected' : '' }}>Name (A-Z)</option>
                                <option value="name_desc" {{ $currentFilters['sort_by'] === 'name_desc' ? 'selected' : '' }}>Name (Z-A)</option>
                                <option value="date_added_newest" {{ $currentFilters['sort_by'] === 'date_added_newest' ? 'selected' : '' }}>Date Added (Newest)</option>
                                <option value="date_added_oldest" {{ $currentFilters['sort_by'] === 'date_added_oldest' ? 'selected' : '' }}>Date Added (Oldest)</option>
                                <option value="harvest_date_soonest" {{ $currentFilters['sort_by'] === 'harvest_date_soonest' ? 'selected' : '' }}>Harvest Date (Soonest)</option>
                                <option value="harvest_date_latest" {{ $currentFilters['sort_by'] === 'harvest_date_latest' ? 'selected' : '' }}>Harvest Date (Latest)</option>
                            </select>
                        </div>

                        <!-- Reset Filters Button -->
                        <div class="filter-group">
                            @if($hasFiltersApplied)
                                <a href="{{ route('my-plants') }}" class="btn-reset">Reset Filters</a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Bulk Actions Bar -->
                <div id="bulkActionsBar" class="bulk-actions-bar hidden">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <label>
                            <input type="checkbox" id="selectAllCheckbox">
                            <span>Select All</span>
                        </label>
                        <span id="selectedCount"></span>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button id="cancelBulkBtn" type="button" class="btn-secondary">Cancel</button>
                        <button id="bulkDeleteBtn" type="button" class="btn-danger">Delete Selected</button>
                    </div>
                </div>
            @endif

            @if(session('success'))
                <div class="notification success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="notification error">{{ session('error') }}</div>
            @endif

            @if($plants->isEmpty())
                <div class="no-results" role="status">
                    @if($hasFiltersApplied)
                        <p>No plants match your filters.</p>
                        <p>Try adjusting your filters or <a href="{{ route('my-plants') }}">reset filters</a> to see all plants.</p>
                    @else
                        <p>You haven't added any plants yet.</p>
                        <p><a href="{{ route('plant-information') }}">Browse the Plant Catalog</a> to add your first plant.</p>
                    @endif
                </div>
            @else
                <div class="plant-grid">
                    @foreach($plants as $plant)
                        <div class="plant-card" style="position: relative; cursor:pointer; transition: all 0.2s ease;">
                            <div class="plant-card-checkbox" style="position: absolute; top: 10px; left: 10px; z-index: 10;">
                                <input type="checkbox" class="plant-select-checkbox" value="{{ $plant->id }}" style="width: 20px; height: 20px; cursor: pointer;" onclick="event.stopPropagation(); updateBulkActionsBar();">
                            </div>
                            <div class="plant-card-inner" onclick="window.location.href='{{ route('plant-gallery', ['plant' => $plant->id]) }}'" style="cursor:pointer;">
                                @php
                                    $categoryEmojis = [
                                        'Leafy Vegetables' => '🌿',
                                        'Root Vegetables' => '🥕',
                                        'Legumes & Pods' => '🫘',
                                        'Fruit Vegetables' => '🍅',
                                        'Tubers & Starches' => '🥔',
                                        'Cabbage Family' => '🥦',
                                        'Herbs & Spices' => '🌱',
                                    ];
                                    $categoryClasses = [
                                        'Leafy Vegetables' => 'b-leafy',
                                        'Root Vegetables' => 'b-root',
                                        'Legumes & Pods' => 'b-legume',
                                        'Fruit Vegetables' => 'b-fruit',
                                        'Tubers & Starches' => 'b-tuber',
                                        'Cabbage Family' => 'b-cabbage',
                                        'Herbs & Spices' => 'b-herb',
                                    ];
                                    $displayCategory = str_replace('Fruity Vegetables', 'Fruit Vegetables', $plant->category);
                                    $badgeClass = $categoryClasses[$displayCategory] ?? 'b-leafy';
                                    $badgeEmoji = $categoryEmojis[$displayCategory] ?? '🌱';
                                @endphp
                                <div class="cat-badge {{ $badgeClass }}">{{ $badgeEmoji }} {{ $displayCategory }}</div>
                                <div class="plant-name">{{ $plant->plant_name }}</div>
                                @if($plant->scientific_name)
                                    <div class="plant-local" style="font-style:italic;">{{ $plant->scientific_name }}</div>
                                @endif
                                <div class="meta-row"><span>🌱</span><span>{{ $plant->season_ph ?? 'No season info' }}</span></div>
                                <div class="meta-row"><span>🌿</span><span>{{ $plant->soil_type_ph ?? 'No soil info' }}</span></div>
                                
                                <div class="plant-card-actions">
                                    @if(in_array($plant->id, $activeSchedules))
                                        <button type="button" class="schedule-btn" style="opacity: 0.6; cursor: default;" disabled>✓ Already Scheduled</button>
                                    @else
                                        <button type="button" class="schedule-btn" data-plant-id="{{ $plant->id }}" data-plant-name="{{ addslashes($plant->plant_name) }}" onclick="openScheduleCalendarFromPlant(this); event.stopPropagation();">Set Schedule</button>
                                    @endif
                                    <form method="POST" action="{{ route('my-plants.remove', ['plant' => $plant->id]) }}" style="margin: 0; width: 100%;" data-plant-id="{{ $plant->id }}">
                                        @csrf
                                        <button type="button" class="view-btn" onclick="confirmRemovePlant(this.closest('form'), event); event.stopPropagation();">Remove</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            </div>
        </main>
    </div>

    <!-- Schedule Calendar Modal -->
    @include('components.schedule-calendar-modal')
    
    <!-- Plant Date Picker Modal -->
    @include('components.plant-date-picker-modal')

    <!-- Schedule Error Modal -->
    <div id="scheduleErrorModal" class="modal-overlay hidden" onclick="closeScheduleErrorModal(event)">
        <div class="modal-content" onclick="event.stopPropagation()">
            <div class="modal-header">
                <h2>⚠️ Scheduling Error</h2>
                <button class="modal-close" type="button" onclick="closeScheduleErrorModal()">✕</button>
            </div>
            <div class="modal-body">
                <p id="scheduleErrorMessage">Unable to load the AI schedule builder right now.</p>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" type="button" onclick="closeScheduleErrorModal()">Close</button>
            </div>
        </div>
    </div>

    {{-- Toast --}}
    <div class="toast" id="toast">
        <span>✅</span> <span id="toastMsg">Success!</span>
    </div>

    <div class="modal-overlay hidden" id="removePlantModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirm remove plant</h2>
                <button class="modal-close" type="button" onclick="closeRemovePlantModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>Removing this plant will:</p>
                <ul style="margin: 12px 0; padding-left: 20px;">
                    <li>Delete it from your saved plants list</li>
                    <li>Remove any active schedules associated with it</li>
                    <li>Delete all related data from the database</li>
                </ul>
                <p style="margin-top: 12px; color: #d32f2f; font-weight: 500;">This action cannot be undone. Are you sure?</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" onclick="closeRemovePlantModal()">Cancel</button>
                <button class="btn btn-primary" type="button" id="confirmPlantRemoveBtn" onclick="removePlant()">Remove</button>
            </div>
        </div>
    </div>

    <!-- Bulk Delete Confirmation Modal -->
    <div class="modal-overlay hidden" id="bulkDeleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirm Bulk Delete</h2>
                <button class="modal-close" type="button" onclick="closeBulkDeleteModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>You are about to delete <strong id="bulkDeleteCount">0</strong> plant(s). This will:</p>
                <ul style="margin: 12px 0; padding-left: 20px;">
                    <li>Delete them from your saved plants list</li>
                    <li>Remove any active schedules associated with them</li>
                    <li>Delete all related data from the database</li>
                </ul>
                <p style="margin-top: 12px; color: #d32f2f; font-weight: 500;">This action cannot be undone. Are you sure?</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" onclick="closeBulkDeleteModal()">Cancel</button>
                <button class="btn btn-primary" type="button" id="confirmBulkDeleteBtn" onclick="performBulkDelete()">Delete All</button>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
    <script src="{{ asset('js/gulayguide-my-plants.js') }}" defer></script>
    <script>
        // API endpoints for schedule calendar
        window.API_GENERATE_SCHEDULE = '{{ route("schedule.generate") }}';
        window.API_SAVE_SCHEDULE = '{{ route("schedule.save") }}';
        window.API_SAVE_COMPLETION = '{{ route("schedule.save-completion") }}';
        window.CSRF_TOKEN = '{{ csrf_token() }}';

        // Helper function to show notifications with fallback for early loading
        function safeShowNotification(message) {
            if (typeof showNotification === 'function') {
                showNotification(message);
            } else if (typeof showScheduleErrorModal === 'function') {
                showScheduleErrorModal(message);
            } else {
                appAlert(message);
            }
        }

        function showScheduleErrorModal(message) {
            const modal = document.getElementById('scheduleErrorModal');
            const messageElement = document.getElementById('scheduleErrorMessage');
            if (!modal || !messageElement) return;

            messageElement.textContent = message;
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeScheduleErrorModal(event) {
            if (event && event.target.id !== 'scheduleErrorModal') return;

            const modal = document.getElementById('scheduleErrorModal');
            if (!modal) return;

            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        // Helper function to decode plant data from data attributes
        function openScheduleCalendarFromPlant(button) {
            try {
                console.log('🔍 openScheduleCalendarFromPlant called');
                
                const plantId = button.dataset.plantId;
                const plantName = button.dataset.plantName;
                
                console.log('📦 Plant to open schedule for:', { plantId, plantName });
                
                // Check if openScheduleCalendar function exists
                if (typeof openScheduleCalendar !== 'function') {
                    throw new Error('openScheduleCalendar function not loaded yet. schedule-calendar.js may not have loaded.');
                }
                console.log('✅ openScheduleCalendar function is available');
                
                // Fetch plant data from server to get planted_date and expected_harvest_date
                // For now, pass minimal data and let the generate API fetch full details
                const plantData = {
                    id: parseInt(plantId),
                    plant_name: plantName,
                    planted_date: null,
                    expected_harvest_date: null
                };
                
                console.log('🚀 Calling openScheduleCalendar with:', plantData);
                
                // Call the main function with plant data
                openScheduleCalendar(parseInt(plantId), plantName, plantData);
                console.log('✅ openScheduleCalendar call completed successfully');
            } catch (error) {
                console.error('❌ DETAILED ERROR INFO:');
                console.error('Error type:', error.constructor.name);
                console.error('Error message:', error.message);
                console.error('Error stack:', error.stack);
                console.error('Full error object:', error);
                safeShowNotification('⚠️ ' + error.message);
            }
        }

        // ─── BULK OPERATIONS ───────────────────────────────────────────

        function getSelectedPlants() {
            const checkboxes = document.querySelectorAll('.plant-select-checkbox:checked');
            return Array.from(checkboxes).map(cb => parseInt(cb.value));
        }

        function updateBulkActionsBar() {
            const selectedPlants = getSelectedPlants();
            const bulkActionsBar = document.getElementById('bulkActionsBar');
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');
            const selectedCount = document.getElementById('selectedCount');
            const allCheckboxes = document.querySelectorAll('.plant-select-checkbox');

            if (selectedPlants.length > 0) {
                bulkActionsBar.classList.remove('hidden');
                bulkActionsBar.style.display = 'flex';
                selectedCount.textContent = `${selectedPlants.length} plant(s) selected`;
                
                // Update select all checkbox state
                selectAllCheckbox.checked = selectedPlants.length === allCheckboxes.length;
                selectAllCheckbox.indeterminate = selectedPlants.length > 0 && selectedPlants.length < allCheckboxes.length;
            } else {
                bulkActionsBar.classList.add('hidden');
                bulkActionsBar.style.display = 'none';
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
            }
        }

        function toggleSelectAll() {
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');
            const checkboxes = document.querySelectorAll('.plant-select-checkbox');
            
            checkboxes.forEach(cb => {
                cb.checked = selectAllCheckbox.checked;
            });
            
            updateBulkActionsBar();
        }

        function openBulkDeleteModal() {
            const selectedPlants = getSelectedPlants();
            if (selectedPlants.length === 0) {
                appAlert('Please select at least one plant to delete');
                return;
            }

            document.getElementById('bulkDeleteCount').textContent = selectedPlants.length;
            document.getElementById('bulkDeleteModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeBulkDeleteModal() {
            document.getElementById('bulkDeleteModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function performBulkDelete() {
            const selectedPlants = getSelectedPlants();
            if (selectedPlants.length === 0) {
                appAlert('No plants selected');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("my-plants.bulk-delete") }}';

            // Add CSRF token
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.querySelector('meta[name="csrf-token"]').content;
            form.appendChild(csrfInput);

            // Add plant IDs
            selectedPlants.forEach(plantId => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'plant_ids[]';
                input.value = plantId;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        }

        // Event listeners for bulk operations
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');
            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            const cancelBulkBtn = document.getElementById('cancelBulkBtn');

            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', toggleSelectAll);
            }

            if (bulkDeleteBtn) {
                bulkDeleteBtn.addEventListener('click', openBulkDeleteModal);
            }

            if (cancelBulkBtn) {
                cancelBulkBtn.addEventListener('click', function() {
                    document.querySelectorAll('.plant-select-checkbox').forEach(cb => cb.checked = false);
                    updateBulkActionsBar();
                });
            }
        });

        // Close modal on background click
        document.getElementById('bulkDeleteModal')?.addEventListener('click', function(e) {
            if (e.target.id === 'bulkDeleteModal') {
                closeBulkDeleteModal();
            }
        });
    </script>
    <script src="{{ asset('js/schedule-calendar.js') }}" defer></script>
    <script src="{{ asset('js/my-plants-page.js') }}" defer></script>
</body>
</html>
