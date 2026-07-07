<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_health_scores', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('period_month');
            $table->smallInteger('period_year');
            $table->decimal('cash_flow_ratio', 8, 4)->default(0);
            $table->decimal('savings_rate', 8, 4)->default(0);
            $table->decimal('debt_to_income_ratio', 8, 4)->default(0);
            $table->decimal('total_score', 5, 2)->default(0);
            $table->string('status_label')->default('Tidak Tersedia');
            $table->decimal('total_income', 15, 2)->default(0);
            $table->decimal('total_expense', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['period_month', 'period_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_health_scores');
    }
};
