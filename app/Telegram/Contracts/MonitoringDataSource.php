<?php

namespace App\Telegram\Contracts;

interface MonitoringDataSource
{
    public function liveSummary(): string;

    public function recentHistory(): string;

    public function tenMinuteReport(): string;

    public function hourlyReport(): string;

    public function parameterAnalysis(): string;

    public function parameterAnalysisChart(): ?string;

    public function deviceUptime(): string;

    public function dailyReport(?string $startDate = null, ?string $endDate = null): string;

    public function latestAnomaly(): ?string;

    public function latestAiAnalysis(): ?string;
}
