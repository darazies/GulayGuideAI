<?php

namespace App\Services;

use App\Models\Plant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class PlantSpreadsheetImportService
{
    public function __construct(private readonly PlantDatasetService $dataset)
    {
    }

    /** @return array{created: int, updated: int, rows: int} */
    public function import(UploadedFile $file): array
    {
        $rows = $this->readRows($file);
        $validatedRows = $this->validateRows($rows);

        return DB::transaction(function () use ($validatedRows): array {
            $created = 0;
            $updated = 0;

            foreach ($validatedRows as $row) {
                $id = $row['id'] ?? null;
                $attributes = collect($row)->except('id')->all();
                $plant = $id ? Plant::find($id) : Plant::where('plant_name', $attributes['plant_name'])->first();

                if ($plant) {
                    $plant->update($attributes);
                    $updated++;
                } else {
                    $plant = new Plant($attributes);

                    if ($id) {
                        $plant->id = $id;
                    }

                    $plant->save();
                    $created++;
                }
            }

            $this->dataset->export();

            return [
                'created' => $created,
                'updated' => $updated,
                'rows' => count($validatedRows),
            ];
        });
    }

    /** @return array<int, array<string, mixed>> */
    private function readRows(UploadedFile $file): array
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
            $sheetRows = $spreadsheet->getActiveSheet()->toArray('', true, true, false);
            $spreadsheet->disconnectWorksheets();
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'dataset_file' => 'The spreadsheet could not be read. Please upload a valid XLSX, XLS, or CSV file.',
            ]);
        }

        if (count($sheetRows) < 2) {
            throw ValidationException::withMessages([
                'dataset_file' => 'The spreadsheet must contain a header row and at least one plant row.',
            ]);
        }

        $headers = array_map(fn ($header) => $this->normalizeHeader((string) $header), array_shift($sheetRows));
        $headers = array_map(fn ($header) => $header === 'plant_id' ? 'id' : $header, $headers);

        if (count($headers) !== count(array_unique($headers))) {
            throw ValidationException::withMessages([
                'dataset_file' => 'The spreadsheet contains duplicate column headers.',
            ]);
        }

        foreach (['category', 'plant_name'] as $requiredHeader) {
            if (! in_array($requiredHeader, $headers, true)) {
                throw ValidationException::withMessages([
                    'dataset_file' => "Missing required column: {$requiredHeader}.",
                ]);
            }
        }

        $allowedColumns = array_flip(PlantDatasetService::COLUMNS);
        $rows = [];

        foreach ($sheetRows as $index => $values) {
            if (! array_filter($values, fn ($value) => trim((string) $value) !== '')) {
                continue;
            }

            $row = [];

            foreach ($headers as $columnIndex => $header) {
                if ($header !== '' && isset($allowedColumns[$header])) {
                    $value = $values[$columnIndex] ?? null;
                    $row[$header] = is_string($value) ? trim($value) : $value;
                }
            }

            $row['_excel_row'] = $index + 2;
            $rows[] = $row;
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'dataset_file' => 'No plant records were found in the spreadsheet.',
            ]);
        }

        if (count($rows) > 5000) {
            throw ValidationException::withMessages([
                'dataset_file' => 'A single import may contain at most 5,000 plant rows.',
            ]);
        }

        return $rows;
    }

    /** @param array<int, array<string, mixed>> $rows
     *  @return array<int, array<string, mixed>>
     */
    private function validateRows(array $rows): array
    {
        $validated = [];
        $errors = [];
        $seenIds = [];

        foreach ($rows as $row) {
            $excelRow = $row['_excel_row'];
            unset($row['_excel_row']);

            foreach ($row as $column => $value) {
                if ($column !== 'id' && $value !== null && $value !== '') {
                    $row[$column] = (string) $value;
                }
            }

            $validator = Validator::make($row, [
                'id' => ['nullable', 'integer', 'min:1'],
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

            if ($validator->fails()) {
                $errors["dataset_row_{$excelRow}"] = "Row {$excelRow}: ".$validator->errors()->first();
                continue;
            }

            $data = $validator->validated();

            if (! empty($data['id']) && isset($seenIds[$data['id']])) {
                $errors["dataset_row_{$excelRow}"] = "Row {$excelRow}: plant ID {$data['id']} appears more than once.";
                continue;
            }

            if (! empty($data['id'])) {
                $seenIds[$data['id']] = true;
            }

            $validated[] = array_map(fn ($value) => $value === '' ? null : $value, $data);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $validated;
    }

    private function normalizeHeader(string $header): string
    {
        return Str::of($header)
            ->replace("\xEF\xBB\xBF", '')
            ->trim()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->toString();
    }
}
