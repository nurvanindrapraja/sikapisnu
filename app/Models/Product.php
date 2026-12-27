<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'price',
        'weight_grams',
        'stock',
        'image_path',
        'images',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'weight_grams' => 'integer',
        'stock' => 'integer',
        'images' => 'array',
        'is_active' => 'boolean',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name).'-'.strtolower(Str::random(5));
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(ProductOrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->where('is_approved', true)->latest();
    }

    public function allReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->latest();
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    public function resolveImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Storage::disk('public')->exists($path)) {
            return asset('storage/'.ltrim($path, '/'));
        }

        if (file_exists(public_path('images/'.$path))) {
            return asset('images/'.ltrim($path, '/'));
        }

        return null;
    }

    /**
     * Metadata dimensi & MIME foto utama produk untuk Open Graph (WhatsApp / Media Sosial).
     *
     * @return array{url: string, mime: string, width: int, height: int}|null
     */
    public function getPrimaryImageMetaAttribute(): ?array
    {
        $paths = $this->all_image_paths;
        if (empty($paths)) {
            return null;
        }

        $primaryPath = $paths[0];
        $absolutePath = null;
        $url = null;

        if (Storage::disk('public')->exists($primaryPath)) {
            $absolutePath = Storage::disk('public')->path($primaryPath);
            $url = asset('storage/'.ltrim($primaryPath, '/'));
        } elseif (file_exists(public_path('images/'.$primaryPath))) {
            $absolutePath = public_path('images/'.$primaryPath);
            $url = asset('images/'.ltrim($primaryPath, '/'));
        }

        if ($absolutePath === null || $url === null || ! is_file($absolutePath)) {
            return null;
        }

        $info = @getimagesize($absolutePath);
        if (! is_array($info) || empty($info[0]) || empty($info[1]) || empty($info['mime'])) {
            return null;
        }

        return [
            'url' => $url,
            'mime' => (string) $info['mime'],
            'width' => (int) $info[0],
            'height' => (int) $info[1],
        ];
    }

    /**
     * Daftar seluruh path foto produk (menggabungkan image_path & images tanpa duplikasi).
     *
     * @return array<int, string>
     */
    public function getAllImagePathsAttribute(): array
    {
        $paths = [];

        if (is_array($this->images)) {
            foreach ($this->images as $img) {
                if (is_string($img) && trim($img) !== '' && ! in_array($img, $paths, true)) {
                    $paths[] = $img;
                }
            }
        }

        if (! empty($this->image_path) && ! in_array($this->image_path, $paths, true)) {
            array_unshift($paths, $this->image_path);
        }

        return $paths;
    }

    /**
     * Galeri foto produk siap tampil (path & URL) untuk admin maupun halaman toko publik.
     *
     * @return array<int, array{path: string, url: string}>
     */
    public function getGalleryImagesAttribute(): array
    {
        $gallery = [];

        foreach ($this->all_image_paths as $path) {
            $url = $this->resolveImageUrl($path);
            if ($url !== null) {
                $gallery[] = [
                    'path' => $path,
                    'url' => $url,
                ];
            }
        }

        return $gallery;
    }

    public function getImageUrlAttribute(): string
    {
        $gallery = $this->gallery_images;
        if (! empty($gallery)) {
            return $gallery[0]['url'];
        }

        return asset('images/logo_isnu.png');
    }

    public function hasRealImage(): bool
    {
        return count($this->gallery_images) > 0;
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'seragam' => 'Seragam Resmi',
            'batik' => 'Batik ISNU',
            'kaos' => 'Kaos & Polo',
            'pin' => 'Pin & Lencana',
            'buku' => 'Buku & Literatur',
            'aksesoris' => 'Aksesoris & Cinderamata',
            default => 'Lainnya',
        };
    }

    public function getCategoryBadgeClassAttribute(): string
    {
        return match ($this->category) {
            'seragam' => 'bg-success text-white',
            'batik' => 'bg-primary text-white',
            'kaos' => 'bg-info text-dark',
            'pin' => 'bg-warning text-dark',
            'buku' => 'bg-secondary text-white',
            default => 'bg-dark text-white',
        };
    }

    public function getAverageRatingAttribute(): float
    {
        $avg = $this->reviews()->avg('rating');

        return $avg ? round((float) $avg, 1) : 5.0;
    }

    public function getReviewsCountAttribute(): int
    {
        return $this->reviews()->count();
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCategory($query, ?string $category)
    {
        if ($category && $category !== 'all') {
            return $query->where('category', $category);
        }

        return $query;
    }
}
