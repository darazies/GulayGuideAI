@extends('admin.layout')

@php($isEditing = $plant->exists)

@section('title', $isEditing ? 'Edit Plant' : 'Add Plant')
@section('heading', $isEditing ? 'Edit Plant' : 'Add Plant')
@section('subtitle', 'Keep plant information clear and consistent. Use pipes between care steps when you want them to appear as separate bullets.')

@section('content')
    <div class="admin-actions">
        <div class="admin-actions-group">
            @include('admin.partials.back-link', [
                'fallbackRoute' => 'admin.plants.index',
                'fallbackLabel' => 'Plant Data',
            ])
        </div>
    </div>

    @if(! $isEditing)
        <section class="section-card">
            <div class="section-header">
                <div>
                    <h2>Import spreadsheet</h2>
                    <p>Already have plant data? Upload an XLSX, XLS, or CSV file instead of entering each plant manually.</p>
                </div>
            </div>

            <form class="admin-import" method="POST" action="{{ route('admin.plants.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="admin-field">
                    <label for="dataset_file">Plant spreadsheet</label>
                    <input id="dataset_file" name="dataset_file" type="file" accept=".xlsx,.xls,.csv" required>
                    <small>Required columns: <code>category</code> and <code>plant_name</code>. Existing IDs are updated. Maximum size: 10 MB.</small>
                </div>
                <button class="btn btn-primary" type="submit">Upload and Import</button>
            </form>
        </section>
    @endif

    <form class="section-card" method="POST" action="{{ $isEditing ? route('admin.plants.update', $plant) : route('admin.plants.store') }}">
        @csrf
        @if($isEditing)
            @method('PUT')
        @endif

        <div class="section-header">
            <div>
                <h2>Basic details</h2>
                <p>Use concise plant names and categories so catalog filters and recommendations remain readable.</p>
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-field">
                <label for="plant_name">Plant name</label>
                <input id="plant_name" name="plant_name" value="{{ old('plant_name', $plant->plant_name) }}" required>
            </div>
            <div class="admin-field">
                <label for="scientific_name">Scientific name</label>
                <input id="scientific_name" name="scientific_name" value="{{ old('scientific_name', $plant->scientific_name) }}">
            </div>
            <div class="admin-field">
                <label for="category">Category</label>
                <input id="category" name="category" list="category-options" value="{{ old('category', $plant->category) }}" required>
                <datalist id="category-options">
                    @foreach($categories as $category)
                        <option value="{{ $category }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="admin-field">
                <label for="image_path">Image path</label>
                <input id="image_path" name="image_path" value="{{ old('image_path', $plant->image_path) }}" placeholder="images/plants/example.jpg">
            </div>
            <div class="admin-field">
                <label for="season_ph">Season</label>
                <input id="season_ph" name="season_ph" value="{{ old('season_ph', $plant->season_ph) }}">
            </div>
            <div class="admin-field">
                <label for="soil_type_ph">Soil type</label>
                <input id="soil_type_ph" name="soil_type_ph" value="{{ old('soil_type_ph', $plant->soil_type_ph) }}">
            </div>
            <div class="admin-field">
                <label for="spacing">Spacing</label>
                <input id="spacing" name="spacing" value="{{ old('spacing', $plant->spacing) }}">
            </div>
            <div class="admin-field">
                <label for="sowing_depth">Sowing depth</label>
                <input id="sowing_depth" name="sowing_depth" value="{{ old('sowing_depth', $plant->sowing_depth) }}">
            </div>
        </div>

        <div class="section-header" style="margin-top: 1.5rem;">
            <div>
                <h2>Care and guidance</h2>
                <p>Separate repeated care instructions with pipes when the frontend should display them as individual steps.</p>
            </div>
        </div>

        <div class="admin-form-grid">
            @foreach([
                'watering_tasks' => 'Watering tasks',
                'fertilization_tasks' => 'Fertilization tasks',
                'pruning_tasks' => 'Pruning tasks',
                'harvesting_guide' => 'Harvesting guide',
                'pest_control' => 'Pest control',
                'planting_timeline_ph' => 'Planting timeline',
                'nutritional_content' => 'Nutritional content',
                'health_benefits' => 'Health benefits',
                'indoor_growth_tips' => 'Indoor growth tips',
                'outdoor_growth_tips' => 'Outdoor growth tips',
            ] as $field => $label)
                <div class="admin-field full">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <textarea id="{{ $field }}" name="{{ $field }}">{{ old($field, $plant->{$field}) }}</textarea>
                </div>
            @endforeach
        </div>

        <div class="admin-actions">
            <div class="admin-actions-group">
                <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save Changes' : 'Create Plant' }}</button>
                @include('admin.partials.back-link', [
                    'fallbackRoute' => 'admin.plants.index',
                    'fallbackLabel' => 'Plant Data',
                ])
            </div>
        </div>
    </form>
@endsection
