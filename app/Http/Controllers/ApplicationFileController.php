<?php

namespace App\Http\Controllers;

use App\Models\ApplicationFile;
use App\Models\Call;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files attached to an application. They live on the private disk and are only served to the call's owner.
 */
class ApplicationFileController extends Controller
{
    /**
     * File types that make sense for grant paperwork.
     *
     * @var list<string>
     */
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'md',
        'xls', 'xlsx', 'ods', 'csv',
        'png', 'jpg', 'jpeg', 'webp',
    ];

    private const MAX_KILOBYTES = 20 * 1024;

    public function store(Request $request, Call $call): RedirectResponse
    {
        Gate::authorize('update', $call);

        if (config('app.demo_mode')) {
            return redirect()->route('calls.show', $call)->withErrors(['file' => 'File uploads are turned off in the demo.']);
        }

        $request->validate([
            'file' => ['required', File::types(self::ALLOWED_EXTENSIONS)->max(self::MAX_KILOBYTES)],
        ]);

        $application = $call->application;

        if ($application === null) {
            return redirect()->route('calls.show', $call)->withErrors(['file' => 'Save the application first, then attach files.']);
        }

        $upload = $request->file('file');

        $application->files()->create([
            'original_name' => $upload->getClientOriginalName(),
            'path' => $upload->store($application->storageDirectory(), 'local'),
            'mime_type' => $upload->getMimeType(),
            'size_bytes' => $upload->getSize(),
        ]);

        return redirect()->route('calls.show', $call)->with('status', 'File attached.');
    }

    public function show(ApplicationFile $applicationFile): StreamedResponse
    {
        Gate::authorize('view', $applicationFile->application->call);

        return Storage::disk('local')->download($applicationFile->path, $applicationFile->original_name);
    }

    public function destroy(ApplicationFile $applicationFile): RedirectResponse
    {
        $call = $applicationFile->application->call;
        Gate::authorize('update', $call);

        $applicationFile->delete();

        return redirect()->route('calls.show', $call)->with('status', 'File removed.');
    }
}
