<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leaves\LeaveResource;
use App\Models\Leave;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LeaveRequestStatusSummary extends StatsOverviewWidget
{
    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array
    {
        return [
            'default' => 2,
            'sm' => 2,
            'md' => 4,
            'lg' => 4,
        ];
    }

    protected function getStats(): array
    {
        $counts = Leave::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->whereIn('status', ['Pending', 'Approved', 'Rejected', 'Cancelled'])
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $leaveUrl = class_exists(LeaveResource::class) ? LeaveResource::getUrl() : null;

        return [
            Stat::make('Pending', number_format((int) ($counts['Pending'] ?? 0)))
                ->icon(Heroicon::Clock)
                ->color('warning')
                ->url($leaveUrl)
                ->extraAttributes(['class' => 'ppc-stat-card ppc-stat-amber']),
            Stat::make('Approved', number_format((int) ($counts['Approved'] ?? 0)))
                ->icon(Heroicon::CheckCircle)
                ->color('success')
                ->url($leaveUrl)
                ->extraAttributes(['class' => 'ppc-stat-card ppc-stat-emerald']),
            Stat::make('Rejected', number_format((int) ($counts['Rejected'] ?? 0)))
                ->icon(Heroicon::XCircle)
                ->color('danger')
                ->url($leaveUrl)
                ->extraAttributes(['class' => 'ppc-stat-card ppc-stat-rose']),
            Stat::make('Cancelled', number_format((int) ($counts['Cancelled'] ?? 0)))
                ->icon(Heroicon::NoSymbol)
                ->color('gray')
                ->url($leaveUrl)
                ->extraAttributes(['class' => 'ppc-stat-card ppc-stat-slate']),
        ];
    }
}
