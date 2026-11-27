<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Planting History - GulayGuideAI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gulayguide-my-plants.css') }}">
    <link rel="stylesheet" href="{{ asset('css/my-saved-schedule-v2.css') }}">
    <link rel="stylesheet" href="{{ asset('css/search-filter-ui.css') }}?v={{ filemtime(public_path('css/search-filter-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
    <style>
        body.planting-history-page {
            --history-panel: #fffdf7;
            --history-panel-soft: #f8f4ec;
            --history-text: #123322;
            --history-muted: #526755;
            --history-green: #0f5132;
            --history-green-mid: #1f6b45;
            --history-gold: #c9a84c;
            --history-gold-light: #e8c96f;
            --history-border: rgba(15, 81, 50, .18);
            --history-gold-border: rgba(201, 168, 76, .34);
            --history-shadow: 0 18px 38px rgba(6, 31, 22, .12);
            --history-hover-shadow: 0 24px 48px rgba(6, 31, 22, .18);
            background:
                radial-gradient(circle at 12% 6%, rgba(232, 201, 111, .2), transparent 26%),
                radial-gradient(circle at 88% 12%, rgba(82, 183, 136, .18), transparent 31%),
                radial-gradient(circle at 45% 100%, rgba(45, 138, 93, .3), transparent 38%),
                linear-gradient(150deg, #1f6b45 0%, #0f5132 34%, #0b3323 68%, #061f16 100%);
        }

        body.planting-history-page #dashboardApp .right-panel {
            background:
                url("data:image/svg+xml,%3Csvg width='140' height='140' viewBox='0 0 140 140' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%2395d5b2' stroke-opacity='.06' stroke-width='1.2'%3E%3Cpath d='M32 103C19 72 29 43 63 26c15 33 4 63-31 77Z'/%3E%3Cpath d='M39 91c9-24 21-43 24-65'/%3E%3Cpath d='M85 112c-13-28-5-53 26-70 14 31 4 58-26 70Z'/%3E%3Cpath d='M91 101c8-23 16-39 20-59'/%3E%3C/g%3E%3C/svg%3E") center top / 220px 220px repeat,
                radial-gradient(circle at 12% 6%, rgba(232, 201, 111, 0.2), transparent 26%),
                radial-gradient(circle at 88% 12%, rgba(82, 183, 136, 0.18), transparent 31%),
                radial-gradient(circle at 45% 100%, rgba(45, 138, 93, 0.3), transparent 38%),
                linear-gradient(150deg, #1f6b45 0%, #0f5132 34%, #0b3323 68%, #061f16 100%) !important;
        }

        body.planting-history-page #dashboardApp .page-header {
            width: min(100%, 980px);
            margin: 0 auto clamp(1.75rem, 3vw, 2.5rem) !important;
            padding: clamp(1.5rem, 3vw, 2.35rem) 1rem clamp(1.25rem, 2.4vw, 2rem) !important;
            border: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            backdrop-filter: none !important;
        }

        body.planting-history-page #dashboardApp .page-header::before {
            display: none !important;
        }

        body.planting-history-page #dashboardApp .page-header h1 {
            color: var(--history-gold-light) !important;
            font-size: clamp(2rem, 4vw, 3.2rem) !important;
            line-height: 1.05 !important;
            text-shadow: 0 14px 30px rgba(0, 0, 0, .26);
        }

        body.planting-history-page #dashboardApp .page-header p {
            max-width: 760px;
            margin-left: auto !important;
            margin-right: auto !important;
            color: #f2df9a !important;
            font-weight: 700;
            text-shadow: 0 10px 24px rgba(0, 0, 0, .24);
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">
    <style>
        body.planting-history-page #dashboardApp .page-container {
            width: min(100%, 1240px);
            margin: 0 auto;
            color: #f8f4ec;
        }

        body.planting-history-page #dashboardApp .filters-section,
        body.planting-history-page #dashboardApp .search-bar {
            color: #f8f4ec;
            width: 100% !important;
            max-width: none !important;
            margin-left: auto !important;
            margin-right: auto !important;
        }

        body.planting-history-page #dashboardApp .filter-group label,
        body.planting-history-page #dashboardApp .filters-section label {
            color: var(--search-filter-gold) !important;
            letter-spacing: 0.06em;
            text-shadow: 0 8px 18px rgba(0, 0, 0, 0.28);
        }

        body.planting-history-page #dashboardApp .search-bar input,
        body.planting-history-page #dashboardApp .filters-section select {
            min-height: 46px;
            border: 1px solid var(--search-filter-border) !important;
            border-radius: 13px !important;
            background-color: var(--search-filter-surface) !important;
            color: var(--search-filter-text) !important;
            box-shadow: 0 7px 18px rgba(6, 31, 22, 0.1) !important;
            font-size: 0.9rem !important;
            font-weight: 600 !important;
        }

        body.planting-history-page #dashboardApp .search-bar input::placeholder {
            color: var(--search-filter-placeholder) !important;
        }

        body.planting-history-page #dashboardApp .plant-grid {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)) !important;
            gap: clamp(1rem, 2.4vw, 1.35rem) !important;
            align-items: stretch;
        }

        body.planting-history-page #dashboardApp .plant-card.schedule-card {
            min-height: 245px;
            display: flex !important;
            flex-direction: column;
            gap: 0.85rem;
            padding: clamp(1.15rem, 2vw, 1.4rem) !important;
            border: 1px solid var(--history-border) !important;
            border-radius: 14px !important;
            background: linear-gradient(180deg, #ffffff 0%, var(--history-panel) 100%) !important;
            color: var(--history-text) !important;
            box-shadow: var(--history-shadow) !important;
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }

        body.planting-history-page #dashboardApp .plant-card.schedule-card:hover,
        body.planting-history-page #dashboardApp .plant-card.schedule-card:focus-within {
            transform: translateY(-3px);
            border-color: var(--history-gold-border) !important;
            box-shadow: var(--history-hover-shadow) !important;
        }

        body.planting-history-page #dashboardApp .plant-card.schedule-card .plant-name {
            color: var(--history-text) !important;
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.35rem, 2vw, 1.65rem) !important;
            line-height: 1.1;
            font-weight: 700;
        }

        body.planting-history-page #dashboardApp .plant-card.schedule-card .plant-local,
        body.planting-history-page #dashboardApp .plant-card.schedule-card .meta-row,
        body.planting-history-page #dashboardApp .plant-card.schedule-card .meta-row span,
        body.planting-history-page #dashboardApp .plant-card.schedule-card > div span:not(.cat-badge) {
            color: var(--history-muted) !important;
            font-weight: 700;
        }

        body.planting-history-page #dashboardApp .plant-card.schedule-card .meta-row {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            margin: 0 !important;
            font-size: 0.92rem;
        }

        body.planting-history-page #dashboardApp .plant-card-actions {
            margin-top: auto;
            padding-top: 0.4rem;
        }

        body.planting-history-page #dashboardApp .cat-badge {
            color: var(--history-text) !important;
            background: linear-gradient(135deg, #f0d982, #fff2b5) !important;
            border: 1px solid rgba(26, 58, 42, 0.12) !important;
            border-radius: 999px !important;
            font-size: 0.74rem !important;
            font-weight: 900 !important;
            letter-spacing: 0.04em;
            padding: 0.38rem 0.68rem !important;
            text-transform: uppercase;
        }

        body.planting-history-page #dashboardApp .schedule-btn {
            width: 100%;
            min-height: 42px;
            border: 1px solid rgba(231, 198, 107, 0.35) !important;
            border-radius: 12px !important;
            background: linear-gradient(135deg, #146C43, #0F5132) !important;
            color: #ffffff !important;
            box-shadow: 0 6px 14px rgba(0, 0, 0, 0.18) !important;
            font: 700 0.875rem/1.25 'DM Sans', sans-serif !important;
        }

        body.planting-history-page #dashboardApp .schedule-btn:hover,
        body.planting-history-page #dashboardApp .schedule-btn:focus-visible {
            background: linear-gradient(135deg, #198754, #0F5132) !important;
            color: #ffffff !important;
        }

        body.planting-history-page #dashboardApp .no-results {
            width: min(100%, 760px);
            margin: 0 auto;
            padding: clamp(1.5rem, 3vw, 2rem) !important;
            background: linear-gradient(180deg, #ffffff 0%, var(--history-panel) 100%) !important;
            color: var(--history-text) !important;
            border: 1px solid var(--history-border) !important;
            border-radius: 14px !important;
            box-shadow: var(--history-shadow);
        }

        body.planting-history-page #dashboardApp .no-results p {
            color: var(--history-text) !important;
        }

        @media (max-width: 768px) {
            body.planting-history-page #dashboardApp .right-panel {
                padding: 24px 14px calc(6.5rem + env(safe-area-inset-bottom, 0px)) !important;
            }

            body.planting-history-page #dashboardApp .page-header h1 {
                font-size: clamp(1.8rem, 11vw, 2.45rem) !important;
            }

            body.planting-history-page #dashboardApp .plant-grid {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
</head>
<body class="app-canvas-page planting-history-page dark-app-page">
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
                title="Planting Task History"
                subtitle="Tasks you marked as done for your plants are shown here. The plant schedule may still be active - this page only shows completed tasks."
            />

            <div class="page-container">
            @if(session('success'))
                <div class="notification success">{{ session('success') }}</div>
            @endif

            <div id="scheduleNotice" class="notification hidden" style="margin:12px 0; display:none;"></div>

            <div class="search-bar">
                <input id="scheduleSearchInput" type="search" placeholder="Search planting history by name..." style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid #e6e6e6;" autocomplete="off" />
            </div>

            <!-- Filters & Sort Section -->
            <div class="filters-section" style="margin: 12px 0 18px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                <form id="filterForm" method="GET" action="{{ route('planting-history') }}" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                    <!-- Category Filter -->
                    <div class="filter-group" style="display:flex; align-items:center; gap:8px;">
                        <label for="categoryFilter" style="font-size:13px; font-weight:500; color:#1a2e1f; white-space:nowrap;">CATEGORY</label>
                        <select id="categoryFilter" name="category" onchange="document.getElementById('filterForm').submit()" style="padding:10px 12px; border-radius:8px; border:1px solid #e6e6e6; min-width:160px; cursor:pointer;">
                            <option value="">All Categories</option>
                            @foreach($allCategories as $cat)
                                <option value="{{ $cat }}" {{ $currentFilters['category'] === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Sort Dropdown -->
                    <div class="filter-group" style="display:flex; align-items:center; gap:8px;">
                        <label for="sortBy" style="font-size:13px; font-weight:500; color:#1a2e1f; white-space:nowrap;">SORT BY</label>
                        <select id="sortBy" name="sort_by" onchange="document.getElementById('filterForm').submit()" style="padding:10px 12px; border-radius:8px; border:1px solid #e6e6e6; min-width:160px; cursor:pointer;">
                            <option value="name_asc" {{ $currentFilters['sort_by'] === 'name_asc' ? 'selected' : '' }}>Name (A-Z)</option>
                            <option value="name_desc" {{ $currentFilters['sort_by'] === 'name_desc' ? 'selected' : '' }}>Name (Z-A)</option>
                        </select>
                    </div>
                </form>
            </div>

            @if($completedSchedules->isEmpty())
                <div class="no-results" role="status">
                    <p>🎉 No completed tasks yet.</p>
                    <p>Mark at least one task as done on your saved plant schedules to see them here.</p>
                </div>
            @else
                <div class="plant-grid">
                    @foreach($completedSchedules as $schedule)
                        <div class="plant-card schedule-card" data-schedule-id="{{ $schedule->id }}" onclick="window.location.href='{{ route('planting-history.detail', ['scheduleId' => $schedule->id]) }}';" style="cursor: pointer;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                <span class="cat-badge status-{{ $schedule->status }}">
                                    {{ ucfirst(str_replace('_', ' ', $schedule->status)) }}
                                </span>
                                <span style="font-size: 12px; color: #4d5b4d;">{{ $schedule->completedTasks()->count() }} completed task{{ $schedule->completedTasks()->count() !== 1 ? 's' : '' }}</span>
                            </div>

                            <div class="plant-name">{{ $schedule->plant_name }}</div>
                            @if($schedule->plant && $schedule->plant->scientific_name)
                                <div class="plant-local">{{ $schedule->plant->scientific_name }}</div>
                            @endif

                            <div class="meta-row">
                                <span>🌱</span>
                                <span>Planted: {{ $schedule->planted_date ? $schedule->planted_date->format('M d, Y') : 'N/A' }}</span>
                            </div>

                            @if($schedule->expected_harvest_date)
                                <div class="meta-row">
                                    <span>🎯</span>
                                    <span>Harvested by: {{ $schedule->expected_harvest_date->format('M d, Y') }}</span>
                                </div>
                            @endif

                            {{-- summary stats removed from card to avoid duplication with detail view --}}

                            <div class="plant-card-actions">
                                <button type="button" class="schedule-btn" onclick="window.location.href='{{ route('planting-history.detail', ['scheduleId' => $schedule->id]) }}'; event.stopPropagation();">View Details</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            </div>
        </main>
    </div>

    {{-- Toast --}}
    <div class="toast" id="toast">
        <span>✅</span> <span id="toastMsg">Success!</span>
    </div>

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
    <script src="{{ asset('js/sidebar.js') }}" defer></script>
    <script src="{{ asset('js/my-saved-schedule.js') }}" defer></script>
</body>
</html>
