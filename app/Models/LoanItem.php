<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LoanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'equipment_id',
        'condition_on_handover',
        'handover_notes',
        'active_lock',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'loan_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function returnRecord(): HasOne
    {
        return $this->hasOne(EquipmentReturn::class, 'loan_item_id');
    }

    public function isReturned(): bool
    {
        if ($this->relationLoaded('returnRecord')) {
            return $this->returnRecord !== null;
        }
        return $this->returnRecord()->exists();
    }

    public function conditionOnHandoverLabel(): string
    {
        if (! $this->condition_on_handover) {
            return '-';
        }
        return match ($this->condition_on_handover) {
            Equipment::CONDITION_GOOD => 'Baik',
            Equipment::CONDITION_MINOR_DAMAGE => 'Rusak Ringan',
            Equipment::CONDITION_MAJOR_DAMAGE => 'Rusak Berat',
            default => ucfirst($this->condition_on_handover),
        };
    }
}

