<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\HasDashboardDtrFilters;
use App\Services\OvertimeApprovalService;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class OvertimeLogHoursChart extends ChartWidget
{
    use HasDashboardDtrFilters;

    protected string $filterQueryKey = 'overtimeFilters';

    public ?array $filters = [];

    protected ?string $description = null;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '240px';

    public function getHeading(): string
    {
        return 'Overtime Log Hours - '.$this->selectedBranchLabel();
    }

    protected function getData(): array
    {
        $records = $this->filteredDtrRecords();

        $approvedOvertime = (int) (clone $records)
            ->where('overtime_approved', true)
            ->sum(DB::raw('CASE WHEN COALESCE(credited_overtime, 0) > COALESCE(credited_early_clock_in, 0) THEN COALESCE(credited_overtime, 0) - COALESCE(credited_early_clock_in, 0) ELSE 0 END'));

        $approvedEarlyTimeIn = (int) (clone $records)
            ->where('early_clock_in_approved', true)
            ->sum(DB::raw('CASE WHEN COALESCE(credited_early_clock_in, 0) > 0 THEN credited_early_clock_in ELSE COALESCE(early_clock_in, 0) END'));

        $minMinutes = OvertimeApprovalService::MINIMUM_MINUTES;

        $rejectedOvertime = (int) (clone $records)
            ->where('overtime_status', 'Rejected')
            ->where('overtime', '>=', $minMinutes)
            ->sum('overtime');

        $rejectedEarlyTimeIn = (int) (clone $records)
            ->where('overtime_status', 'Rejected')
            ->where('early_clock_in', '>=', $minMinutes)
            ->sum('early_clock_in');

        $pendingRecords = (clone $records)
            ->where(function (Builder $query): void {
                $query->whereNull('overtime_status')
                    ->orWhereRaw('LOWER(TRIM(overtime_status)) != ?', ['rejected']);
            });

        $pendingOvertime = (int) (clone $pendingRecords)
            ->where('overtime', '>=', $minMinutes)
            ->where(function (Builder $query): void {
                $query->where('overtime_approved', false)->orWhereNull('overtime_approved');
            })
            ->sum('overtime');

        $pendingEarlyTimeIn = (int) (clone $pendingRecords)
            ->where('early_clock_in', '>=', $minMinutes)
            ->where(function (Builder $query): void {
                $query->where('early_clock_in_approved', false)->orWhereNull('early_clock_in_approved');
            })
            ->sum('early_clock_in');

        return [
            'datasets' => [[
                'label' => 'Hours',
                'data' => array_map(
                    fn (int $minutes): float => round($minutes / 60, 2),
                    [$approvedOvertime, $approvedEarlyTimeIn, $rejectedOvertime, $rejectedEarlyTimeIn, $pendingOvertime, $pendingEarlyTimeIn],
                ),
                'backgroundColor' => ['#10b981', '#3b82f6', '#ef4444', '#f87171', '#f59e0b', '#60a5fa'],
                'borderWidth' => 0,
                'borderRadius' => 5,
                'maxBarThickness' => 16,
            ]],
            'labels' => [
                'Approved Overtime',
                'Approved Early Time-In',
                'Rejected Overtime',
                'Rejected Early Time-In',
                'Pending Overtime',
                'Pending Early Time-In',
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'ticks' => ['color' => '#94a3b8', 'font' => ['size' => 11]],
                    'grid' => ['color' => 'rgba(148, 163, 184, 0.12)'],
                    'border' => ['display' => false],
                ],
                'y' => [
                    'ticks' => ['color' => '#cbd5e1', 'font' => ['size' => 11, 'weight' => '500']],
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
