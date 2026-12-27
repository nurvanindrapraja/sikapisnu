<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Memeriksa otorisasi: hanya Admin PC ISNU dan Bendahara PC ISNU yang dapat mengelola produk toko.
     */
    protected function checkAccess(): void
    {
        if (! auth()->check() || ! auth()->user()->canManageProducts()) {
            abort(403, 'Hanya Admin PC ISNU dan Bendahara PC ISNU yang berhak mengelola master barang / produk toko.');
        }
    }

    /**
     * Menampilkan daftar produk merchandise ISNU.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->checkAccess();

        $query = Product::withCount(['orderItems', 'reviews']);

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('description', 'like', "%{$s}%");
            });
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        $categories = [
            'all' => 'Semua Kategori',
            'seragam' => 'Seragam Resmi',
            'batik' => 'Batik ISNU',
            'kaos' => 'Kaos & Polo',
            'pin' => 'Pin & Lencana',
            'buku' => 'Buku & Literatur',
            'aksesoris' => 'Aksesoris & Cinderamata',
            'lainnya' => 'Lainnya',
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'html' => view('admin.products.partials.table', compact('products'))->render(),
                'total' => $products->total(),
            ]);
        }

        return view('admin.products.index', compact('products', 'categories'));
    }

    /**
     * Menampilkan form tambah produk baru.
     */
    public function create(): View
    {
        $this->checkAccess();

        $categories = [
            'seragam' => 'Seragam Resmi',
            'batik' => 'Batik ISNU',
            'kaos' => 'Kaos & Polo',
            'pin' => 'Pin & Lencana',
            'buku' => 'Buku & Literatur',
            'aksesoris' => 'Aksesoris & Cinderamata',
            'lainnya' => 'Lainnya',
        ];

        return view('admin.products.create', compact('categories'));
    }

    /**
     * Membersihkan HTML deskripsi produk dari tag/atribut berbahaya sambil mempertahankan format kaya (TinyMCE).
     */
    protected function sanitizeDescriptionHtml(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $trimmed = trim($html);
        if ($trimmed === '') {
            return null;
        }

        // Hapus blok script/style/iframe beserta isinya
        $clean = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $trimmed) ?? $trimmed;

        $allowedTags = '<p><br><strong><b><em><i><u><s><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><table><thead><tbody><tfoot><tr><th><td><a><span><div><hr><sub><sup>';
        $clean = strip_tags($clean, $allowedTags);

        // Hapus atribut event handler (onclick, onerror, dll.)
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;

        // Netralkan skema berbahaya pada href/src (javascript:, vbscript:, data:text/html)
        $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data\s*:\s*text\/html):.*?\2/i', '$1=$2#$2', $clean) ?? $clean;

        $plainText = trim(str_replace("\xc2\xa0", ' ', html_entity_decode(strip_tags($clean), ENT_QUOTES, 'UTF-8')));
        if ($plainText === '' && stripos($clean, '<table') === false) {
            return null;
        }

        return trim($clean);
    }

    /**
     * Menyimpan produk baru.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->checkAccess();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:seragam,batik,kaos,pin,buku,aksesoris,lainnya'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight_grams' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'images.max' => 'Maksimal 10 foto produk yang dapat diunggah.',
            'images.*.image' => 'Semua file yang diunggah harus berupa gambar (JPG, PNG, WEBP).',
            'images.*.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        $storedPaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                if ($file && $file->isValid()) {
                    $storedPaths[] = $file->store('products', 'public');
                }
            }
        } elseif ($request->hasFile('image')) {
            $storedPaths[] = $request->file('image')->store('products', 'public');
        }

        $slug = Str::slug($validated['name']).'-'.strtolower(Str::random(5));

        $product = Product::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'category' => $validated['category'],
            'description' => $this->sanitizeDescriptionHtml($validated['description'] ?? null),
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'weight_grams' => $validated['weight_grams'] ?? 250,
            'image_path' => $storedPaths[0] ?? null,
            'images' => count($storedPaths) > 0 ? $storedPaths : null,
            'is_active' => $request->boolean('is_active', true),
            'created_by' => auth()->id(),
        ]);

        AuditLog::record(
            auth()->id(),
            'Tambah Produk Merchandise',
            "Menambahkan produk baru '{$product->name}' dengan harga Rp ".number_format($product->price, 0, ',', '.')
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Produk merchandise berhasil ditambahkan ke katalog.',
                'product' => $product,
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk merchandise berhasil ditambahkan ke katalog.');
    }

    /**
     * Menampilkan form edit produk (atau return JSON untuk modal AJAX).
     */
    public function edit(int $id): View|JsonResponse
    {
        $this->checkAccess();

        $product = Product::findOrFail($id);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category,
                    'price' => (float) $product->price,
                    'stock' => $product->stock,
                    'weight_grams' => $product->weight_grams,
                    'image_url' => $product->image_url,
                    'gallery_images' => $product->gallery_images,
                    'description' => $product->description,
                    'is_active' => (bool) $product->is_active,
                ],
            ]);
        }

        $categories = [
            'seragam' => 'Seragam Resmi',
            'batik' => 'Batik ISNU',
            'kaos' => 'Kaos & Polo',
            'pin' => 'Pin & Lencana',
            'buku' => 'Buku & Literatur',
            'aksesoris' => 'Aksesoris & Cinderamata',
            'lainnya' => 'Lainnya',
        ];

        return view('admin.products.edit', compact('product', 'categories'));
    }

    /**
     * Memperbarui data produk.
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $this->checkAccess();

        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:seragam,batik,kaos,pin,buku,aksesoris,lainnya'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight_grams' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'removed_images' => ['nullable', 'array'],
            'removed_images.*' => ['string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'images.max' => 'Maksimal 10 foto produk yang dapat diunggah sekaligus.',
            'images.*.image' => 'Semua file yang diunggah harus berupa gambar (JPG, PNG, WEBP).',
            'images.*.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        $currentPaths = $product->all_image_paths;
        $removedPaths = array_values(array_filter(array_map('strval', $request->input('removed_images', []))));

        if (! empty($removedPaths)) {
            $keptPaths = [];
            foreach ($currentPaths as $existingPath) {
                if (in_array($existingPath, $removedPaths, true)) {
                    if (Storage::disk('public')->exists($existingPath)) {
                        Storage::disk('public')->delete($existingPath);
                    }
                } else {
                    $keptPaths[] = $existingPath;
                }
            }
            $currentPaths = $keptPaths;
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                if (count($currentPaths) >= 10) {
                    break;
                }
                if ($file && $file->isValid()) {
                    $currentPaths[] = $file->store('products', 'public');
                }
            }
        } elseif ($request->hasFile('image')) {
            // Backward compatibility: single image replaces old primary photo
            if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
                Storage::disk('public')->delete($product->image_path);
            }
            $newPrimary = $request->file('image')->store('products', 'public');
            $currentPaths = array_values(array_filter($currentPaths, fn ($p) => $p !== $product->image_path));
            array_unshift($currentPaths, $newPrimary);
        }

        // Batasi maksimal 10 foto tersimpan per produk
        $finalPaths = array_slice(array_values(array_unique($currentPaths)), 0, 10);

        $product->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $this->sanitizeDescriptionHtml($validated['description'] ?? null),
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'weight_grams' => $validated['weight_grams'] ?? 250,
            'image_path' => $finalPaths[0] ?? null,
            'images' => count($finalPaths) > 0 ? $finalPaths : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record(
            auth()->id(),
            'Ubah Produk Merchandise',
            "Memperbarui data produk '{$product->name}'."
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data produk berhasil diperbarui.',
                'product' => $product,
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Data produk berhasil diperbarui.');
    }

    /**
     * Menghapus produk (soft delete).
     */
    public function destroy(int $id): RedirectResponse|JsonResponse
    {
        $this->checkAccess();

        $product = Product::findOrFail($id);
        $name = $product->name;
        $product->delete();

        AuditLog::record(
            auth()->id(),
            'Hapus Produk Merchandise',
            "Menghapus produk '{$name}' dari katalog aktif."
        );

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Produk '{$name}' berhasil dihapus dari katalog.",
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', "Produk '{$name}' berhasil dihapus.");
    }

    /**
     * Toggle status aktif produk.
     */
    public function toggleStatus(int $id): RedirectResponse|JsonResponse
    {
        $this->checkAccess();

        $product = Product::findOrFail($id);
        $product->is_active = ! $product->is_active;
        $product->save();

        $statusStr = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Status produk '{$product->name}' berhasil {$statusStr}.",
                'is_active' => (bool) $product->is_active,
                'badge_class' => $product->is_active ? 'btn-success' : 'btn-secondary',
                'label' => $product->is_active ? 'Aktif' : 'Nonaktif',
            ]);
        }

        return back()->with('success', "Status produk '{$product->name}' berhasil {$statusStr}.");
    }
}
