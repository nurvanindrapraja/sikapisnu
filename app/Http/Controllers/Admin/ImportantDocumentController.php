<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ImportantDocument;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportantDocumentController extends Controller
{
    /**
     * Memastikan user memiliki hak akses melihat menu Dokumen Penting ISNU.
     */
    protected function authorizeView(Request $request): void
    {
        if (! auth()->user()?->canAccessImportantDocuments()) {
            if ($request->ajax() || $request->wantsJson()) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Menu Dokumen Penting ISNU hanya dapat diakses oleh Admin, Ketua, Wakil Ketua, Sekretaris, Wakil Sekretaris, Bendahara, dan Wakil Bendahara PC.',
                ], 403));
            }
            abort(403, 'Menu Dokumen Penting ISNU hanya dapat diakses oleh Admin, Ketua, Wakil Ketua, Sekretaris, Wakil Sekretaris, Bendahara, dan Wakil Bendahara PC.');
        }
    }

    /**
     * Memastikan user memiliki hak akses entri, upload, edit, dan hapus Dokumen Penting ISNU.
     */
    protected function authorizeManage(Request $request): void
    {
        if (! auth()->user()?->canManageImportantDocuments()) {
            if ($request->ajax() || $request->wantsJson()) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Entri dan unggah dokumen penting hanya dapat dilakukan oleh Admin, Ketua, Sekretaris, dan Bendahara PC.',
                ], 403));
            }
            abort(403, 'Entri dan unggah dokumen penting hanya dapat dilakukan oleh Admin, Ketua, Sekretaris, dan Bendahara PC.');
        }
    }

    /**
     * Membangun query daftar dokumen penting dengan pencarian & pengurutan kolom tervalidasi.
     *
     * @return array{0: LengthAwarePaginator, 1: string, 2: string, 3: string, 4: string}
     */
    protected function queryDocuments(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));

        $allowedSorts = ['title', 'document_number', 'category', 'issued_date', 'uploaded_at'];
        $sort = trim((string) $request->query('sort', 'uploaded_at'));
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'uploaded_at';
        }

        $dir = strtolower(trim((string) $request->query('dir', 'desc')));
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = 'desc';
        }

        $query = ImportantDocument::with('uploader');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhereHas('uploader', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        $documents = $query->orderBy($sort, $dir)
            ->orderBy('id', $dir)
            ->paginate(15)
            ->appends($request->except(['_t']));

        return [$documents, $search, $category, $sort, $dir];
    }

    public function index(Request $request)
    {
        $this->authorizeView($request);

        [$documents, $search, $category, $sort, $dir] = $this->queryDocuments($request);
        $canManage = auth()->user()->canManageImportantDocuments();
        $categories = ImportantDocument::CATEGORIES;

        if ($request->ajax()) {
            return view('admin.important_documents.partials.table', compact(
                'documents',
                'search',
                'category',
                'sort',
                'dir',
                'canManage'
            ));
        }

        $stats = [
            'total' => ImportantDocument::count(),
            'this_month' => ImportantDocument::whereMonth('uploaded_at', now()->month)
                ->whereYear('uploaded_at', now()->year)
                ->count(),
            'mou_pks' => ImportantDocument::whereIn('category', [
                'Nota Kesepahaman (MoU)',
                'Perjanjian Kerjasama (PKS)',
                'MoU / PKS',
            ])->count(),
        ];

        return view('admin.important_documents.index', compact(
            'documents',
            'search',
            'category',
            'sort',
            'dir',
            'canManage',
            'categories',
            'stats'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeManage($request);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'document_number' => 'required|string|max:150',
            'category' => 'nullable|string|max:100',
            'issued_date' => 'required|date',
            'document_file' => 'required|file|mimes:pdf|max:20480',
        ], [
            'title.required' => 'Judul dokumen wajib diisi.',
            'document_number.required' => 'Nomor dokumen wajib diisi.',
            'issued_date.required' => 'Tanggal penerbitan dokumen wajib diisi.',
            'document_file.required' => 'File dokumen (PDF) wajib diunggah.',
            'document_file.mimes' => 'File yang diunggah harus berformat PDF.',
            'document_file.max' => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        $file = $request->file('document_file');
        $storedPath = $file->store('important_documents', 'public');
        $uploadedAt = now();

        $document = ImportantDocument::create([
            'title' => trim($validated['title']),
            'document_number' => trim($validated['document_number']),
            'category' => ! empty($validated['category']) ? trim($validated['category']) : 'Nota Kesepahaman (MoU)',
            'issued_date' => $validated['issued_date'],
            'file_path' => $storedPath,
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'uploaded_by' => auth()->id(),
            'uploaded_at' => $uploadedAt,
        ]);

        $document->load('uploader');

        AuditLog::record(
            auth()->id(),
            'Upload Dokumen Penting',
            "Mengunggah dokumen penting '{$document->title}' (No: {$document->document_number})"
        );

        if ($request->ajax() || $request->wantsJson()) {
            [$documents, $search, $category, $sort, $dir] = $this->queryDocuments($request);
            $canManage = true;
            $tableHtml = view('admin.important_documents.partials.table', compact(
                'documents',
                'search',
                'category',
                'sort',
                'dir',
                'canManage'
            ))->render();

            return response()->json([
                'success' => true,
                'message' => "Dokumen \"{$document->title}\" (No. {$document->document_number}) berhasil diunggah oleh {$document->uploader?->name} pada {$uploadedAt->translatedFormat('d M Y, H:i')} WIB.",
                'document' => [
                    'id' => $document->id,
                    'title' => $document->title,
                    'document_number' => $document->document_number,
                    'uploaded_by_name' => $document->uploader?->name,
                    'uploaded_at_label' => $uploadedAt->translatedFormat('d M Y, H:i').' WIB',
                ],
                'table_html' => $tableHtml,
                'stats' => [
                    'total' => ImportantDocument::count(),
                    'this_month' => ImportantDocument::whereMonth('uploaded_at', now()->month)
                        ->whereYear('uploaded_at', now()->year)
                        ->count(),
                    'mou_pks' => ImportantDocument::whereIn('category', [
                        'Nota Kesepahaman (MoU)',
                        'Perjanjian Kerjasama (PKS)',
                        'MoU / PKS',
                    ])->count(),
                ],
            ], 201);
        }

        return redirect()->route('admin.important_documents.index')
            ->with('success', "Dokumen \"{$document->title}\" berhasil diunggah.");
    }

    public function update(Request $request, int $id)
    {
        $this->authorizeManage($request);

        $document = ImportantDocument::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'document_number' => 'required|string|max:150',
            'category' => 'nullable|string|max:100',
            'issued_date' => 'required|date',
            'document_file' => 'nullable|file|mimes:pdf|max:20480',
        ], [
            'title.required' => 'Judul dokumen wajib diisi.',
            'document_number.required' => 'Nomor dokumen wajib diisi.',
            'issued_date.required' => 'Tanggal penerbitan dokumen wajib diisi.',
            'document_file.mimes' => 'File yang diunggah harus berformat PDF.',
            'document_file.max' => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        $payload = [
            'title' => trim($validated['title']),
            'document_number' => trim($validated['document_number']),
            'category' => ! empty($validated['category']) ? trim($validated['category']) : ($document->category ?: 'Nota Kesepahaman (MoU)'),
            'issued_date' => $validated['issued_date'],
        ];

        if ($request->hasFile('document_file')) {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            $file = $request->file('document_file');
            $payload['file_path'] = $file->store('important_documents', 'public');
            $payload['original_filename'] = $file->getClientOriginalName();
            $payload['file_size'] = $file->getSize();
            $payload['uploaded_by'] = auth()->id();
            $payload['uploaded_at'] = now();
        }

        $document->update($payload);

        AuditLog::record(
            auth()->id(),
            'Edit Dokumen Penting',
            "Memperbarui dokumen penting '{$document->title}' (No: {$document->document_number})"
        );

        if ($request->ajax() || $request->wantsJson()) {
            [$documents, $search, $category, $sort, $dir] = $this->queryDocuments($request);
            $canManage = true;
            $tableHtml = view('admin.important_documents.partials.table', compact(
                'documents',
                'search',
                'category',
                'sort',
                'dir',
                'canManage'
            ))->render();

            return response()->json([
                'success' => true,
                'message' => "Dokumen \"{$document->title}\" berhasil diperbarui.",
                'table_html' => $tableHtml,
                'stats' => [
                    'total' => ImportantDocument::count(),
                    'this_month' => ImportantDocument::whereMonth('uploaded_at', now()->month)
                        ->whereYear('uploaded_at', now()->year)
                        ->count(),
                    'mou_pks' => ImportantDocument::whereIn('category', [
                        'Nota Kesepahaman (MoU)',
                        'Perjanjian Kerjasama (PKS)',
                        'MoU / PKS',
                    ])->count(),
                ],
            ]);
        }

        return redirect()->route('admin.important_documents.index')
            ->with('success', "Dokumen \"{$document->title}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, int $id)
    {
        $this->authorizeManage($request);

        $document = ImportantDocument::findOrFail($id);
        $title = $document->title;
        $number = $document->document_number;

        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        AuditLog::record(
            auth()->id(),
            'Hapus Dokumen Penting',
            "Menghapus dokumen penting '{$title}' (No: {$number})"
        );

        if ($request->ajax() || $request->wantsJson()) {
            [$documents, $search, $category, $sort, $dir] = $this->queryDocuments($request);
            $canManage = true;
            $tableHtml = view('admin.important_documents.partials.table', compact(
                'documents',
                'search',
                'category',
                'sort',
                'dir',
                'canManage'
            ))->render();

            return response()->json([
                'success' => true,
                'message' => "Dokumen \"{$title}\" berhasil dihapus dari arsip.",
                'table_html' => $tableHtml,
                'stats' => [
                    'total' => ImportantDocument::count(),
                    'this_month' => ImportantDocument::whereMonth('uploaded_at', now()->month)
                        ->whereYear('uploaded_at', now()->year)
                        ->count(),
                    'mou_pks' => ImportantDocument::whereIn('category', [
                        'Nota Kesepahaman (MoU)',
                        'Perjanjian Kerjasama (PKS)',
                        'MoU / PKS',
                    ])->count(),
                ],
            ]);
        }

        return redirect()->route('admin.important_documents.index')
            ->with('success', "Dokumen \"{$title}\" berhasil dihapus.");
    }

    public function preview(Request $request, int $id)
    {
        $this->authorizeView($request);

        $document = ImportantDocument::findOrFail($id);
        if (! $document->file_path || ! Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File dokumen PDF tidak ditemukan di server.');
        }

        $bytes = Storage::disk('public')->get($document->file_path);
        $filename = $this->buildFriendlyFilename($document);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function download(Request $request, int $id)
    {
        $this->authorizeView($request);

        $document = ImportantDocument::findOrFail($id);
        if (! $document->file_path || ! Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File dokumen PDF tidak ditemukan di server.');
        }

        $filename = $this->buildFriendlyFilename($document);

        return Storage::disk('public')->download($document->file_path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    protected function buildFriendlyFilename(ImportantDocument $document): string
    {
        $numSlug = Str::slug(Str::limit($document->document_number, 30, ''));
        $titleSlug = Str::slug(Str::limit($document->title, 50, ''));
        $base = trim($numSlug.'-'.$titleSlug, '-');

        return ($base !== '' ? $base : 'dokumen-penting-isnu').'.pdf';
    }
}
