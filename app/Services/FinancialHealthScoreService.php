<?php

namespace App\Services;

use App\Models\FinancialHealthScore;
use App\Models\Transaction;

class FinancialHealthScoreService
{
    public function calculate(int $month, int $year): FinancialHealthScore
    {
        $totalIncome = Transaction::income()->period($month, $year)->sum('amount');
        $totalExpense = Transaction::expense()->period($month, $year)->sum('amount');

        // Hitung rasio-rasio keuangan
        $cashFlowRatio = $totalExpense > 0 ? $totalIncome / $totalExpense : ($totalIncome > 0 ? 2.0 : 0);
        $savingsRate = $totalIncome > 0 ? ($totalIncome - $totalExpense) / $totalIncome : 0;
        $debtToIncomeRatio = 0; // Bisa diisi jika ada modul utang

        // Hitung skor total (0-100)
        $totalScore = $this->computeScore($cashFlowRatio, $savingsRate, $debtToIncomeRatio);

        // Tentukan label status
        $statusLabel = $this->determineLabel($totalScore);

        return FinancialHealthScore::updateOrCreate(
            ['period_month' => $month, 'period_year' => $year],
            [
                'cash_flow_ratio'      => $cashFlowRatio,
                'savings_rate'         => $savingsRate,
                'debt_to_income_ratio' => $debtToIncomeRatio,
                'total_score'          => $totalScore,
                'status_label'         => $statusLabel,
                'total_income'         => $totalIncome,
                'total_expense'        => $totalExpense,
            ]
        );
    }

    private function computeScore(float $cashFlowRatio, float $savingsRate, float $dti): float
    {
        // Skor Cash Flow (40% bobot): ideal >= 1.2
        $cfScore = match(true) {
            $cashFlowRatio >= 1.5 => 40,
            $cashFlowRatio >= 1.2 => 35,
            $cashFlowRatio >= 1.0 => 25,
            $cashFlowRatio >= 0.8 => 15,
            default               => 5,
        };

        // Skor Savings Rate (40% bobot): ideal >= 0.20 (20%)
        $srScore = match(true) {
            $savingsRate >= 0.30 => 40,
            $savingsRate >= 0.20 => 35,
            $savingsRate >= 0.10 => 25,
            $savingsRate >= 0.0  => 10,
            default              => 0,
        };

        // Skor DTI (20% bobot): ideal < 0.30 (30%)
        $dtiScore = match(true) {
            $dti <= 0.10 => 20,
            $dti <= 0.20 => 15,
            $dti <= 0.30 => 10,
            $dti <= 0.40 => 5,
            default      => 0,
        };

        return min(100, $cfScore + $srScore + $dtiScore);
    }

    private function determineLabel(float $score): string
    {
        return match(true) {
            $score >= 70 => 'Sehat',
            $score >= 40 => 'Waspada',
            default      => 'Kritis',
        };
    }
}
