@extends('admin.layout')

@section('title', 'Admin Dashboard')
@section('heading', 'Admin Panel')
@section('subtitle', 'Manage the GulayGuideAI plant records used across catalogs, recommendations, and care schedules.')

@section('content')
    <section class="summary-grid" aria-label="Admin summary">
        <div class="summary-card green">
            <div class="label">Plant records</div>
            <div class="value">{{ number_format($plantCount) }}</div>
            <div class="task-meta">System crop data</div>
        </div>
    </section>

    <div class="admin-actions" aria-label="Admin actions">
        <div class="admin-actions-group">
            <a class="btn btn-primary" href="{{ route('admin.plants.index') }}">Manage Plant Data</a>
        </div>
    </div>
@endsection
