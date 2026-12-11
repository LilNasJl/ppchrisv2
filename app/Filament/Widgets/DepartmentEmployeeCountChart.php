<?php

namespace App\Filament\Widgets;

use App\Models\Department;
use App\Models\Employee;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DepartmentEmployeeCountChart extends ChartWidget
{
    protected ?string $heading = 'Employees by Department';

    protected ?string $description = null;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '235px';

    protected function getData(): array
    {
        $departments = Department::query()
            ->withCount([
                'employees as employee_count' => fn (Builder $query): Builder => $query
                    ->whereHas('user', fn (Builder $userQuery): Builder => $userQuery->where('role', 'employee'))
                    ->where(fn (Builder $employeeQuery): Builder => $employeeQuery
                        ->whereNull('employment_type')
                        ->orWhereNotIn(
                            DB::raw('UPPER(TRIM(employment_type))'),
                            array_map('strtoupper', [...Employee::ENDED_EMPLOYMENT_TYPES, 'Contract Ended']),
                        )),
            ])
            ->orderBy('name')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Employees',
                    'data' => $departments->pluck('employee_count')->all(),
                    'backgroundColor' => '#3b82f6',
                    'borderColor' => '#2563eb',
                    'borderWidth' => 0,
                    'borderRadius' => 5,
                    'maxBarThickness' => 18,
                ],
            ],
            'labels' => $departments->map(function (Department $department): string {
                $name = trim((string) ($department->name ?: 'Unnamed'));

                return trim((string) preg_replace('/\s+Department$/i', '', $name)) ?: $name;
            })->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0, 'color' => '#94a3b8', 'font' => ['size' => 11]],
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
