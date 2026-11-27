<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SavedScheduleTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ModerationController extends Controller
{
    public function index(Request $request)
    {
        $query = SavedScheduleTask::with(['savedSchedule.user', 'savedSchedule.plant'])
            ->where(function ($contentQuery) {
                $contentQuery->whereNotNull('task_image_path')
                    ->orWhereNotNull('task_image_data')
                    ->orWhere(function ($noteQuery) {
                        $noteQuery->whereNotNull('task_note')->where('task_note', '<>', '');
                    });
            })
            ->latest();

        if ($request->filled('search')) {
            $term = $request->string('search')->toString();
            $query->where(function ($searchQuery) use ($term) {
                $searchQuery->where('task_name', 'like', "%{$term}%")
                    ->orWhere('task_note', 'like', "%{$term}%")
                    ->orWhereHas('savedSchedule.user', function ($userQuery) use ($term) {
                        $userQuery->where('name', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%");
                    })
                    ->orWhereHas('savedSchedule.plant', function ($plantQuery) use ($term) {
                        $plantQuery->where('plant_name', 'like', "%{$term}%");
                    });
            });
        }

        return view('admin.moderation.index', [
            'tasks' => $query->paginate(10)->withQueryString(),
            'filters' => $request->only('search'),
        ]);
    }

    public function clearImage(SavedScheduleTask $task)
    {
        $this->deleteTaskImage($task);

        return back()->with('success', 'Task image removed.');
    }

    public function clearNote(SavedScheduleTask $task)
    {
        $task->update(['task_note' => null]);

        return back()->with('success', 'Task note removed.');
    }

    public function clearContent(SavedScheduleTask $task)
    {
        $this->deleteTaskImage($task);
        $task->update(['task_note' => null]);

        return back()->with('success', 'Task image and note removed.');
    }

    private function deleteTaskImage(SavedScheduleTask $task): void
    {
        if ($task->task_image_path) {
            $relativePath = str_replace('storage/', '', $task->task_image_path);

            if (Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }
        }

        $task->update([
            'task_image_path' => null,
            'task_image_data' => null,
        ]);
    }
}
