<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'period_month',
        'period_year',
        'planned_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'planned_amount' => 'decimal:2',
        'period_month' => 'integer',
        'period_year' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getActualAmountAttribute(): float
    {
        return (float) Transaction::expense()
            ->where('category_id', $this->category_id)
            ->whereMonth('transaction_date', $this->period_month)
            ->whereYear('transaction_date', $this->period_year)
            ->sum('amount');
    }

    public function getProgressPercentAttribute(): float
    {
        if ($this->planned_amount == 0) return 0;
        return min(100, round(($this->actual_amount / $this->planned_amount) * 100, 1));
    }

    public function getRemainingAttribute(): float
    {
        return (float) $this->planned_amount - $this->actual_amount;
    }

    public function scopePeriod($query, int $month, int $year)
    {
        return $query->where('period_month', $month)->where('period_year', $year);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeApproved($query)
    {
        return $query->whereIn('status', ['approved', 'active']);
    }
}
