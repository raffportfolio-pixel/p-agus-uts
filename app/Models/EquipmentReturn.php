<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentReturn extends Model
{
    use HasFactory;

    protected $table = 'returns';

    protected $fillable = [
        'loan_item_id',
        'processed_by',
        'returned_at',
        'condition_on_return',
        'late_days',
        'return_notes',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
            'late_days' => 'integer',
        ];
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class, 'loan_item_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function conditionLabel(): string
    {
        return match ($this->condition_on_return) {
            Equipment::CONDITION_GOOD => 'Baik',
            Equipment::CONDITION_MINOR_DAMAGE => 'Rusak Ringan',
            Equipment::CONDITION_MAJOR_DAMAGE => 'Rusak Berat',
            default => ucfirst((string) $this->condition_on_return),
        };
    }
}

