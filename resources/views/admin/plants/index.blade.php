@extends('admin.layout')

@section('title', 'Plant Data')
@section('heading', 'Plant Data')
@section('subtitle', 'Create, edit, and remove the vegetable records used across recommendations, catalogs, and schedules.')

@section('content')
    <div class="admin-actions">
        <div class="admin-actions-group">
            <a class="btn btn-primary" href="{{ route('admin.plants.create') }}">Add Plant</a>
        </div>
    </div>

    <section class="section-card">
        <div class="section-header">
            <div>
                <h2>Filter plant data</h2>
                <p>Search the vegetable catalog by name, scientific name, or category.</p>
            </div>
        </div>

        <form class="admin-filter" method="GET" action="{{ route('admin.plants.index') }}">
            <div class="admin-field">
                <label for="search">Search plants</label>
                <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name or scientific name">
            </div>
            <div class="admin-field">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
        </form>
    </section>

    <section class="section-card table-section">
        <div class="section-header">
            <div>
                <h2>Plant records</h2>
                <p>These records power the catalog, recommendations, and care schedule generation.</p>
            </div>
        </div>

        <x-data-table label="Plant data records">
            <thead>
                <tr>
                    <th>Plant</th>
                    <th>Category</th>
                    <th>Season</th>
                    <th>Usage</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($plants as $plant)
                    <tr>
                        <td>
                            <strong>{{ $plant->plant_name }}</strong>
                            <div class="admin-muted">{{ $plant->scientific_name ?: 'No scientific name' }}</div>
                        </td>
                        <td>{{ $plant->category }}</td>
                        <td>{{ $plant->season_ph ?: 'Not set' }}</td>
                        <td>
                            {{ $plant->users_count }} users
                            <div class="admin-muted">{{ $plant->saved_schedules_count }} schedules</div>
                        </td>
                        <td>
                            <details class="admin-action-menu">
                                <summary class="admin-action-menu__trigger" aria-label="Actions for {{ $plant->plant_name }}" title="Actions">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor">
                                        <circle cx="5" cy="12" r="2"/>
                                        <circle cx="12" cy="12" r="2"/>
                                        <circle cx="19" cy="12" r="2"/>
                                    </svg>
                                </summary>
                                <div class="admin-action-menu__panel">
                                    <a href="{{ route('admin.plants.edit', $plant) }}">Edit</a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.plants.destroy', $plant) }}"
                                        data-confirm-modal="true"
                                        data-confirm-title="Delete Plant?"
                                        data-confirm-message="Delete this plant record? Existing related schedules will also be removed."
                                        data-confirm-label="Delete"
                                        data-cancel-label="Cancel"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button class="admin-action-menu__danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="data-table__empty-cell" colspan="5">
                            <x-empty-state
                                title="No plant records found."
                                message="Try clearing the filters or add a new plant record."
                                :action-href="route('admin.plants.create')"
                                action-label="Add Plant"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-data-table>

        <div class="admin-pagination">
            @include('admin.partials.pagination', ['paginator' => $plants])
        </div>
    </section>
@endsection
