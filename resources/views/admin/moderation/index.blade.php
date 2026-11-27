@extends('admin.layout')

@section('title', 'Plant Data')
@section('heading', 'Plant Data')
@section('subtitle', 'Use the plant data tools to add, import, edit, and remove vegetable records.')

@section('content')
    <div class="admin-actions">
        <div class="admin-actions-group">
            <a class="btn btn-primary" href="{{ route('admin.plants.index') }}">Manage Plant Data</a>
        </div>
    </div>
@endsection
