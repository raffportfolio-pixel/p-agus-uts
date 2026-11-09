<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Loan extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'menunggu';
    public const STATUS_APPROVED = 'disetujui';
    public const STATUS_BORROWED = 'dipinjam';
    public const STATUS_RETURNED = 'dikembalikan';
    public const STATUS_REJECTED = 'ditolak';
    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'loan_code',
        'user_id',
        'purpose',
        'course_or_organization',
        'lecturer_or_pic',
        'requested_at',
        'planned_pickup_date',
        'due_date',
        'actual_handover_at',
        'completed_return_at',
        'status',
        'rejection_reason',
        'cancellation_reason',
        'admin_notes',
        'approved_by',
        'approved_at',
        'handed_over_by',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'planned_pickup_date' => 'date',
            'due_date' => 'date',
            'actual_handover_at' => 'datetime',
            'completed_return_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function handoverOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LoanItem::class, 'loan_id');
    }

    /**
     * Scope: Peminjaman aktif (Disetujui / sedang Dipinjam)
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_APPROVED, self::STATUS_BORROWED]);
    }

    /**
     * Scope: Peminjaman terlambat secara konsisten:
     * Status masih 'dipinjam', tanggal batas pengembalian < hari ini,
     * dan masih terdapat unit yang belum dikembalikan.
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BORROWED)
            ->whereDate('due_date', '<', Carbon::today()->toDateString())
            ->whereHas('items', function (Builder $itemQuery) {
                $itemQuery->doesntHave('returnRecord');
            });
    }

    public function isOverdue(): bool
    {
        if ($this->status !== self::STATUS_BORROWED || ! $this->due_date) {
            return false;
        }

        if (! $this->due_date->copy()->startOfDay()->lt(Carbon::today())) {
            return false;
        }

        if ($this->relationLoaded('items')) {
            return $this->items->contains(fn (LoanItem $item) => $item->returnRecord === null);
        }

        return $this->items()->doesntHave('returnRecord')->exists();
    }

    public function currentLateDays(): int
    {
        if ($this->isOverdue()) {
            return (int) $this->due_date->copy()->startOfDay()->diffInDays(Carbon::today());
        }

        if ($this->relationLoaded('items')) {
            return (int) $this->items->max(fn (LoanItem $item) => $item->returnRecord?->late_days ?? 0);
        }

        return 0;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Persetujuan',
            self::STATUS_APPROVED => 'Disetujui (Siap Diambil)',
            self::STATUS_BORROWED => 'Sedang Dipinjam',
            self::STATUS_RETURNED => 'Dikembalikan',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public static function generateCode(): string
    {
        $prefix = 'PMJ-' . now()->format('Ym') . '-';
        $latest = static::where('loan_code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('loan_code');

        if ($latest && preg_match('/-(\d{4})$/', $latest, $matches)) {
            $next = ((int) $matches[1]) + 1;
        } else {
            $next = (static::max('id') ?? 0) + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}

