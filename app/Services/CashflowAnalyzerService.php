<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Budget;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CashflowAnalyzerService
{
    public function getMonthlySummary(int $month, int $year): array
    {
        $totalIncome = Transaction::income()->period($month, $year)->sum('amount');
        $totalExpense = Transaction::expense()->period($month, $year)->sum('amount');
        $netCashflow = $totalIncome - $totalExpense;

        return [
            'total_income'  => $totalIncome,
            'total_expense' => $totalExpense,
            'net_cashflow'  => $netCashflow,
            'is_positive'   => $netCashflow >= 0,
        ];
    }

    public function getTopExpenseCategories(int $month, int $year, int $limit = 5): Collection
    {
        return Transaction::expense()
            ->period($month, $year)
            ->with('category')
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();
    }

    public function getMonthlyTrend(int $months = 6): Collection
    {
        $result = collect();
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $m = $date->month;
            $y = $date->year;

            $result->push([
                'month'         => $date->translatedFormat('M Y'),
                'month_num'     => $m,
                'year'          => $y,
                'total_income'  => (float) Transaction::income()->period($m, $y)->sum('amount'),
                'total_expense' => (float) Transaction::expense()->period($m, $y)->sum('amount'),
            ]);
        }
        return $result;
    }

    public function getDailyTransactions(int $month, int $year): Collection
    {
        return Transaction::period($month, $year)
            ->selectRaw('transaction_date, type, SUM(amount) as total')
            ->groupBy('transaction_date', 'type')
            ->orderBy('transaction_date')
            ->get();
    }
}
