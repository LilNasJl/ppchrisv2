<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\HasDashboardHeadingIcon;
use App\Models\Employee;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AgeGroupSummary extends ChartWidget
{
    use HasDashboardHeadingIcon, HasWidgetShield;

    protected ?string $heading = 'Age Group Summary';

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 1,
    ];

    protected ?string $maxHeight = '300px';

    protected function getDashboardHeadingIcon(): Heroicon
    {
        return Heroicon::UserGroup;
    }

    protected function getData(): array
    {
        $groups = [
            '18-24' => 0,
            '25-30' => 0,
            '31-40' => 0,
            '41-50' => 0,
            '51-60' => 0,
            '61 Above' => 0,
        ];

        Employee::query()
            ->activeEmployment()
            ->whereHas('user', fn (Builder $query): Builder => $query->where('role', 'employee'))
            ->whereNotNull('birthdate')
            ->pluck('birthdate')
            ->each(function (mixed $birthdate) use (&$groups): void {
                $age = Carbon::parse($birthdate)->age;

                match (true) {
                    $age >= 18 && $age <= 24 => $groups['18-24']++,
                    $age >= 25 && $age <= 30 => $groups['25-30']++,
                    $age >= 31 && $age <= 40 => $groups['31-40']++,
                    $age >= 41 && $age <= 50 => $groups['41-50']++,
                    $age >= 51 && $age <= 60 => $groups['51-60']++,
                    $age >= 61 => $groups['61 Above']++,
                    default => null,
                };
            });

        return [
            'datasets' => [
                [
                    'label' => 'Employees',
                    'data' => array_values($groups),
                    'backgroundColor' => '#60a5fa',
                    'borderColor' => '#1d4ed8',
                    'borderWidth' => 1,
                    'borderRadius' => 4,
                ],
            ],
            'labels' => array_keys($groups),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0, 'color' => '#94a3b8'],
                    'grid' => ['color' => 'rgba(148, 163, 184, 0.12)'],
                    'border' => ['display' => false],
                ],
                'x' => [
                    'ticks' => ['color' => '#cbd5e1'],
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
