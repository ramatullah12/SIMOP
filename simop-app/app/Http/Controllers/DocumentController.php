<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use App\Services\CloudinaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $role = $user?->role?->slug;

        abort_unless(in_array($role, ['admin', 'direktur', 'petugas-lapangan', 'client'], true), 403);

        $documents = Document::with([
            'project.order',
            'uploader',
        ])
            ->when($role === 'petugas-lapangan', function ($query) use ($user) {
                $query->whereHas('project', function ($projectQuery) use ($user) {
                    $projectQuery->accessibleByOfficer($user->id);
                });
            })
            ->when($role === 'client', function ($query) use ($user) {
                $query->whereHas('project.order', function ($orderQuery) use ($user) {
                    $orderQuery->where('client_id', $user->id);
                });
            })
            ->latest()
            ->paginate(10);

        return view('documents.index', compact('documents'));
    }

    public function create(Request $request): View
    {
        $user = auth()->user();
        $role = $user?->role?->slug;

        abort_unless(in_array($role, ['admin', 'petugas-lapangan'], true), 403);

        $projects = Project::with(['order'])
            ->when($role === 'petugas-lapangan', function ($query) use ($user) {
                $query->accessibleByOfficer($user->id);
            })
            ->latest()
            ->get();

        $selectedProject = null;

        if ($request->filled('project_id')) {
            $selectedProject = Project::with(['order'])
                ->find($request->project_id);
        }

        return view('documents.create', compact('projects', 'selectedProject'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $role = $user?->role?->slug;

        abort_unless(in_array($role, ['admin', 'petugas-lapangan'], true), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'document_type' => ['required', 'in:contract,technical_drawing,other'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,zip', 'max:10240'],
            'notes' => ['nullable', 'string'],
        ]);

        $project = Project::findOrFail($validated['project_id']);

        if ($role === 'petugas-lapangan' && ! $project->isAccessibleByOfficer($user->id)) {
            abort(403);
        }

        $uploadedFile = $request->file('file');
        $storedPath = app(CloudinaryService::class)->uploadFile($uploadedFile, 'documents/' . $project->id, 'public');

        $document = Document::create([
            'project_id' => $project->id,
            'uploaded_by' => $user->id,
            'document_number' => $this->generateDocumentNumber(),
            'title' => $validated['title'],
            'document_type' => $validated['document_type'],
            'file_path' => $storedPath,
            'file_name' => $uploadedFile->getClientOriginalName(),
            'mime_type' => $uploadedFile->getClientMimeType(),
            'file_size' => $uploadedFile->getSize(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('documents.show', $document)
            ->with('success', 'Dokumen berhasil diunggah.');
    }

    public function show(Document $document): View
    {
        $user = auth()->user();
        $role = $user?->role?->slug;

        abort_unless(in_array($role, ['admin', 'direktur', 'petugas-lapangan', 'client'], true), 403);

        if ($role === 'petugas-lapangan' && ! $document->project->isAccessibleByOfficer($user->id)) {
            abort(403);
        }

        if ($role === 'client' && $document->project?->order?->client_id !== $user->id) {
            abort(403);
        }

        $document->load([
            'project.order',
            'uploader',
        ]);

        return view('documents.show', compact('document'));
    }

    public function download(Document $document): Response
    {
        $user = auth()->user();
        $role = $user?->role?->slug;

        abort_unless(in_array($role, ['admin', 'direktur', 'petugas-lapangan', 'client'], true), 403);

        if ($role === 'petugas-lapangan' && ! $document->project->isAccessibleByOfficer($user->id)) {
            abort(403);
        }

        if ($role === 'client' && $document->project?->order?->client_id !== $user->id) {
            abort(403);
        }

        return app(CloudinaryService::class)->serveResponse(
            $document->file_path,
            'public',
            $document->file_name,
            false
        );
    }

    public function destroy(Document $document): RedirectResponse
    {
        $user = auth()->user();
        $role = $user?->role?->slug;

        abort_unless(in_array($role, ['admin', 'petugas-lapangan'], true), 403);

        if ($role === 'petugas-lapangan' && $document->uploaded_by !== $user->id) {
            abort(403);
        }

        app(CloudinaryService::class)->delete($document->file_path, 'public');

        $document->delete();

        return redirect()
            ->route('documents.index')
            ->with('success', 'Dokumen berhasil dihapus.');
    }

    private function generateDocumentNumber(): string
    {
        $date = now()->format('Ymd');
        $count = Document::whereDate('created_at', today())->count() + 1;

        return 'DOC-' . $date . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
