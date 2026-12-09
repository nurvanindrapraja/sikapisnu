<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportantDocument extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORIES = [
        'Nota Kesepahaman (MoU)',
        'Perjanjian Kerjasama (PKS)',
        'SK & Legalitas Organisasi',
        'Surat Keputusan / Pedoman',
        'Dokumen Penting Lainnya',
    ];

    protected $fillable = [
        'title',
        'document_number',
        'category',
        'issued_date',
        'file_path',
        'original_filename',
        'file_size',
        'uploaded_by',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'uploaded_at' => 'datetime',
            'file_size' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = (int) ($this->file_size ?? 0);
        if ($bytes <= 0) {
            return '-';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
