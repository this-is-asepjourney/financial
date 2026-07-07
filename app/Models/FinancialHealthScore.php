<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialHealthScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'period_month',
        'period_year',
        'cash_flow_ratio',
        'savings_rate',
        'debt_to_income_ratio',
        'total_score',
        'status_label',
        'total_income',
        'total_expense',
    ];

    protected $casts = [
        'cash_flow_ratio' => 'decimal:4',
        'savings_rate' => 'decimal:4',
        'debt_to_income_ratio' => 'decimal:4',
        'total_score' => 'decimal:2',
        'total_income' => 'decimal:2',
        'total_expense' => 'decimal:2',
    ];

    public function scopePeriod($query, int $month, int $year)
    {
        return $query->where('period_month', $month)->where('period_year', $year);
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status_label) {
            'Sehat' => 'green',
            'Waspada' => 'yellow',
            'Kritis' => 'red',
            default => 'gray',
        };
    }

    public function getStatusEmojiAttribute(): string
    {
        return match($this->status_label) {
            'Sehat' => '✅',
            'Waspada' => '⚠️',
            'Kritis' => '🚨',
            default => '❓',
        };
    }
}
