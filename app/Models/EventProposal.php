<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventProposal extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'title',
        'objective',
        'description',
        'planned_date',
        'planned_schedule',
        'planned_location',
        'collaborating_parties',
        'section_id',
        'workgroup_id',
        'category_label',
        'user_id',
        'member_id',
        'proposer_name',
        'proposer_member_number',
        'proposer_nik',
        'proposer_phone',
        'proposer_status',
        'proposer_origin',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'event_id',
    ];

    protected function casts(): array
    {
        return [
            'planned_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function workgroup(): BelongsTo
    {
        return $this->belongsTo(Workgroup::class, 'workgroup_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function getOwnerKeyAttribute(): string
    {
        if ($this->workgroup_id) {
            return 'workgroup:'.$this->workgroup_id;
        }

        if ($this->section_id) {
            return 'section:'.$this->section_id;
        }

        return '';
    }

    public function getOwnerLabelAttribute(): string
    {
        if ($this->workgroup) {
            return 'Pokja: '.$this->workgroup->name;
        }

        if ($this->section) {
            return $this->section->name;
        }

        return $this->category_label ?: 'Umum / Lintas Bidang PC ISNU';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'Disetujui (Kegiatan Resmi)',
            self::STATUS_DITOLAK => 'Ditolak',
            default => 'Menunggu Tinjauan',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_DITOLAK => 'bg-danger-subtle text-danger border border-danger-subtle',
            default => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        };
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_DISETUJUI;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }
}
