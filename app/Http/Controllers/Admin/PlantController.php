<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plant;
use App\Services\PlantDatasetService;
use App\Services\PlantSpreadsheetImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlantController extends Controller
{
    public function __construct(
        private readonly PlantDatasetService $dataset,
        private readonly PlantSpreadsheetImportService $spreadsheetImporter,
    ) {
    }

    public function index(Request $request)
    {
        $query = Plant::query()
            ->withCount(['users', 'savedSchedules'])
            ->orderBy('plant_name');

        if ($request->filled('search')) {
            $query->search($request->string('search')->toString());
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        return view('admin.plants.index', [
            'plants' => $query->paginate(12)->withQueryString(),
            'categories' => Plant::categories(),
            'filters' => $request->only(['search', 'category']),
        ]);
    }

    public function create()
    {
        return view('admin.plants.form', [
            'plant' => new Plant(),
            'categories' => Plant::categories(),
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'dataset_file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:10240'],
        ], [
            'dataset_file.extensions' => 'Upload an Excel (.xlsx or .xls) or CSV file.',
            'dataset_file.max' => 'The spreadsheet may not be larger than 10 MB.',
        ]);

        $result = $this->spreadsheetImporter->import($request->file('dataset_file'));

        return redirect()
            ->route('admin.plants.index')
            ->with('success', "Imported {$result['rows']} rows: {$result['created']} created and {$result['updated']} updated.");
    }

    public function store(Request $request)
    {
        DB::transaction(function () use ($request): void {
            Plant::create($this->validatedPlant($request));
            $this->dataset->export();
        });

        return redirect()
            ->route('admin.plants.index')
            ->with('success', 'Plant data created successfully.');
    }

    public function edit(Plant $plant)
    {
        return view('admin.plants.form', [
            'plant' => $plant,
            'categories' => Plant::categories(),
        ]);
    }

    public function update(Request $request, Plant $plant)
    {
        DB::transaction(function () use ($request, $plant): void {
            $plant->update($this->validatedPlant($request));
            $this->dataset->export();
        });

        return redirect()
            ->route('admin.plants.index')
            ->with('success', 'Plant data updated successfully.');
    }

    public function destroy(Plant $plant)
    {
        DB::transaction(function () use ($plant): void {
            $plant->delete();
            $this->dataset->export();
        });

        return redirect()
            ->route('admin.plants.index')
            ->with('success', 'Plant data deleted successfully.');
    }

    private function validatedPlant(Request $request): array
    {
        return $request->validate([
            'category' => ['required', 'string', 'max:255'],
            'plant_name' => ['required', 'string', 'max:255'],
            'scientific_name' => ['nullable', 'string', 'max:255'],
            'spacing' => ['nullable', 'string', 'max:255'],
            'sowing_depth' => ['nullable', 'string', 'max:255'],
            'soil_type_ph' => ['nullable', 'string', 'max:255'],
            'season_ph' => ['nullable', 'string', 'max:255'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'watering_tasks' => ['nullable', 'string', 'max:10000'],
            'fertilization_tasks' => ['nullable', 'string', 'max:10000'],
            'pruning_tasks' => ['nullable', 'string', 'max:10000'],
            'harvesting_guide' => ['nullable', 'string', 'max:10000'],
            'pest_control' => ['nullable', 'string', 'max:10000'],
            'planting_timeline_ph' => ['nullable', 'string', 'max:10000'],
            'nutritional_content' => ['nullable', 'string', 'max:10000'],
            'health_benefits' => ['nullable', 'string', 'max:10000'],
            'indoor_growth_tips' => ['nullable', 'string', 'max:10000'],
            'outdoor_growth_tips' => ['nullable', 'string', 'max:10000'],
        ]);
    }
}
