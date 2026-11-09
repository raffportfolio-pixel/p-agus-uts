<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipment';

    // Kondisi fisik
    public const CONDITION_GOOD = 'baik';
    public const CONDITION_MINOR_DAMAGE = 'rusak_ringan';
    public const CONDITION_MAJOR_DAMAGE = 'rusak_berat';

    // Status operasional
    public const STATUS_AVAILABLE = 'tersedia';
    public const STATUS_RESERVED = 'direservasi';
    public const STATUS_BORROWED = 'dipinjam';
    public const STATUS_MAINTENANCE = 'perawatan';
    public const STATUS_INACTIVE = 'nonaktif';

    protected $fillable = [
        'category_id',
        'inventory_code',
        'name',
        'brand',
        'specifications',
        'location',
        'description',
        'image_path',
        'condition',
        'operational_status',
        'notes',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class, 'equipment_id');
    }

    public function activeLoanItem()
    {
        return $this->hasOne(LoanItem::class, 'equipment_id')->where('active_lock', 1);
    }

    public function isAvailableForLoan(): bool
    {
        return $this->operational_status === self::STATUS_AVAILABLE
            && $this->condition !== self::CONDITION_MAJOR_DAMAGE
            && ! $this->loanItems()->where('active_lock', 1)->exists();
    }

    public function hasTransactionHistory(): bool
    {
        return $this->loanItems()->exists();
    }

    public function conditionLabel(): string
    {
        return match ($this->condition) {
            self::CONDITION_GOOD => 'Baik',
            self::CONDITION_MINOR_DAMAGE => 'Rusak Ringan',
            self::CONDITION_MAJOR_DAMAGE => 'Rusak Berat',
            default => ucfirst((string) $this->condition),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->operational_status) {
            self::STATUS_AVAILABLE => 'Tersedia',
            self::STATUS_RESERVED => 'Direservasi',
            self::STATUS_BORROWED => 'Sedang Dipinjam',
            self::STATUS_MAINTENANCE => 'Dalam Perawatan',
            self::STATUS_INACTIVE => 'Nonaktif',
            default => ucfirst((string) $this->operational_status),
        };
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }
        if (str_starts_with($this->image_path, 'http') || str_starts_with($this->image_path, '/')) {
            return $this->image_path;
        }
        return Storage::disk('public')->url($this->image_path);
    }
}

