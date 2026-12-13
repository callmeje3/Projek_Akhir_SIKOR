<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActivityDocumentRequest;
use App\Models\Activity;
use App\Models\ActivityDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ActivityDocumentController extends Controller
{
    public function store(StoreActivityDocumentRequest $request, Activity $activity): RedirectResponse
    {
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        $path = $file->store("activity-documents/{$activity->id}", 'public');

        if (! is_string($path)) {
            return back()->with('error', 'Dokumentasi kegiatan gagal diunggah.');
        }

        $document = $activity->documents()->create([
            'type' => $request->validated('type'),
            'title' => $request->validated('title'),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        $this->recordActivity(
            $request,
            'created',
            'activity',
            "Dokumentasi {$document->title} diunggah untuk kegiatan {$activity->name}.",
        );

        return redirect()
            ->route('activities.show', $activity)
            ->with('success', 'Dokumentasi kegiatan berhasil diunggah.');
    }

    public function destroy(Request $request, Activity $activity, ActivityDocument $document): RedirectResponse
    {
        abort_unless($document->activity_id === $activity->id, 404);

        $user = $request->user();
        abort_unless($user !== null && ($user->isAdmin() || $document->uploaded_by === $user->id), 403);

        Storage::disk('public')->delete($document->file_path);

        $title = $document->title;
        $document->delete();

        $this->recordActivity(
            $request,
            'deleted',
            'activity',
            "Dokumentasi {$title} pada kegiatan {$activity->name} dihapus.",
        );

        return redirect()
            ->route('activities.show', $activity)
            ->with('success', 'Dokumentasi kegiatan berhasil dihapus.');
    }
}
