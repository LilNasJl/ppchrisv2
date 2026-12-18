<?php

namespace App\Filament\Widgets;

use App\Models\Branch;
use App\Models\Dtr as ModelsDtr;
use App\Models\Employee;
use App\Models\EmployeeVisibleDtr;
use App\Models\PayrollPeriod;
use App\Services\AutomaticAbsenceService;
use App\Services\DtrAttendanceUnitService;
use App\Services\DtrCalculator;
use App\Services\DtrDayPartService;
use App\Services\DtrEntryConflictService;
use App\Services\DtrRecordService;
use App\Services\DtrSynchronizationService;
use App\Services\HolidayEntitlementService;
use App\Services\OnFieldDtrService;
use App\Services\OvertimeApprovalService;
use App\Services\SaturdayWfhDtrService;
use App\Services\Shift3PremiumService;
use App\Support\HrDatabaseNotification;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class DtrManageTable extends BaseWidget
{
    use HasWidgetShield;

    protected int|string|array $columnSpan = 'full';

    public ?int $employeeId = null;

    public ?int $branchId = null;

    public ?int $periodId = null;

    protected ?\Illuminate\Support\Collection $cachedContextRecords = null;

    protected function getContextRecords(): \Illuminate\Support\Collection
    {
        return $this->cachedContextRecords ??= $this->getDtrQuery()->get();
    }

    protected function formatCompactTime(?string $time): ?string
    {
        if (blank($time)) {
            return null;
        }

        try {
            return Carbon::parse($time)->format('h:i A');
        } catch (\Throwable) {
            return (string) $time;
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Daily Time Record Entries')
            ->query(fn (): Builder => $this->getDtrQuery())
            ->recordClasses(function (ModelsDtr $record): string {
                if ((bool) $record->is_absent || strcasecmp((string) $record->schedule_type, 'Absent') === 0) {
                    return 'text-xs dtr-row-absent';
                }
                if ($record->requiresAttendanceApproval() || str_contains(strtolower((string) $record->schedule_type), 'forgot')) {
                    return 'text-xs dtr-row-attention';
                }
                if ($record->entry_source === SaturdayWfhDtrService::SOURCE || strcasecmp((string) $record->schedule_type, 'Holiday') === 0) {
                    return 'text-xs dtr-row-special';
                }

                return 'text-xs';
            })
            ->columns([
                TextColumn::make('index')
                    ->label('#')
                    ->rowIndex()
                    ->alignCenter(),

                TextColumn::make('date_in')
                    ->label('Date')
                    ->formatStateUsing(function ($state, ModelsDtr $record): \Illuminate\Support\HtmlString {
                        if (blank($state)) {
                            return new \Illuminate\Support\HtmlString('-');
                        }
                        $date = Carbon::parse($state);
                        $day = e($date->format('D'));
                        $formatted = e($date->format('M d, Y'));
                        $dayClass = $date->isWeekend() ? 'dtr-day-chip is-weekend' : 'dtr-day-chip';

                        return new \Illuminate\Support\HtmlString(
                            "<span class=\"dtr-date-wrap\"><span class=\"dtr-date-main\">{$formatted}</span><span class=\"{$dayClass}\">{$day}</span></span>"
                        );
                    })
                    ->description(function (ModelsDtr $record): ?string {
                        if (blank($record->date_in) || blank($record->date_out)) {
                            return null;
                        }
                        $inDate = Carbon::parse($record->date_in)->startOfDay();
                        $outDate = Carbon::parse($record->date_out)->startOfDay();

                        return ! $inDate->isSameDay($outDate)
                            ? '→ '.$outDate->format('M d, Y')
                            : null;
                    })
                    ->sortable(),

                TextColumn::make('attendance_status')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(function (ModelsDtr $record): string {
                        if ($record->entry_source === SaturdayWfhDtrService::SOURCE) {
                            return 'WFH';
                        }

                        if (strcasecmp((string) $record->schedule_type, 'Holiday') === 0) {
                            return 'Holiday';
                        }

                        if ($record->requiresAttendanceApproval()) {
                            return 'For Approval';
                        }

                        if (str_contains(strtolower((string) $record->schedule_type), 'forgot')) {
                            return 'Forgot to Punch';
                        }

                        if ($record->leave_id || $record->schedule_type === 'Leave') {
                            $part = app(DtrDayPartService::class)->normalize($record->day_part);

                            return match ($part) {
                                DtrDayPartService::MORNING => 'Leave • Morning',
                                DtrDayPartService::AFTERNOON => 'Leave • Afternoon',
                                default => 'Leave',
                            };
                        }

                        if ($record->is_absent || strcasecmp((string) $record->schedule_type, 'Absent') === 0) {
                            $part = app(DtrDayPartService::class)->normalize($record->day_part);

                            return match ($part) {
                                DtrDayPartService::MORNING => 'Absent • Morning',
                                DtrDayPartService::AFTERNOON => 'Absent • Afternoon',
                                default => 'Absent',
                            };
                        }

                        if (strcasecmp((string) $record->schedule_type, 'Overtime') === 0) {
                            return 'Overtime';
                        }

                        return match (app(DtrAttendanceUnitService::class)->dayPartForRecord($record)) {
                            DtrDayPartService::MORNING => 'Morning',
                            DtrDayPartService::AFTERNOON => 'Afternoon',
                            DtrDayPartService::UNCLASSIFIED => 'Review Required',
                            default => 'Present',
                        };
                    })
                    ->description(function (ModelsDtr $record): ?string {
                        $notes = [];
                        if ($record->leave_id || $record->schedule_type === 'Leave') {
                            $approval = app(DtrDayPartService::class)->leaveApprovalLabel($record);
                            if ($approval !== '-') {
                                $notes[] = $approval;
                            }
                        }
                        if ((bool) $record->is_holiday && ! (bool) $record->holiday_excluded && filled($record->holiday_type)) {
                            $notes[] = $record->holiday_type;
                        }

                        return $notes !== [] ? implode(' • ', $notes) : null;
                    })
                    ->color(fn (string $state): string => match (true) {
                        str_starts_with($state, 'Absent'), $state === 'Forgot to Punch' => 'danger',
                        str_starts_with($state, 'Leave'), in_array($state, ['WFH', 'Holiday', 'Morning', 'Afternoon'], true) => 'info',
                        in_array($state, ['For Approval', 'Review Required', 'Overtime'], true) => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('punch_window')
                    ->label('Time In / Out')
                    ->getStateUsing(function (ModelsDtr $record): \Illuminate\Support\HtmlString {
                        $in = $this->formatCompactTime($record->time_in);
                        $out = $this->formatCompactTime($record->time_out);

                        if ($in && $out) {
                            return new \Illuminate\Support\HtmlString(
                                '<span class="dtr-time-main">'.e($in).' – '.e($out).'</span>'
                            );
                        }
                        if ($in && ! $out) {
                            return new \Illuminate\Support\HtmlString(
                                '<span class="dtr-time-main">'.e($in).'</span> <span class="dtr-time-sep">–</span> <span class="dtr-time-missing">Missing</span>'
                            );
                        }
                        if (! $in && $out) {
                            return new \Illuminate\Support\HtmlString(
                                '<span class="dtr-time-missing">Missing</span> <span class="dtr-time-sep">–</span> <span class="dtr-time-main">'.e($out).'</span>'
                            );
                        }

                        return new \Illuminate\Support\HtmlString('<span class="dtr-muted-dash">—</span>');
                    })
                    ->alignCenter()
                    ->extraAttributes(['class' => 'font-mono tabular-nums whitespace-nowrap']),

                TextColumn::make('schedule_window')
                    ->label('Schedule')
                    ->getStateUsing(function (ModelsDtr $record): string {
                        $startRaw = trim((string) ($record->schedule_start ?? ''));
                        $endRaw = trim((string) ($record->schedule_end ?? ''));
                        if ($startRaw === '' || $endRaw === '' || ($startRaw === '00:00:00' && $endRaw === '00:00:00')) {
                            if (str_contains(strtolower((string) $record->schedule_type), 'forgot')) {
                                return 'No Timeout';
                            }

                            return 'Open Schedule';
                        }

                        $start = $this->formatCompactTime($startRaw);
                        $end = $this->formatCompactTime($endRaw);

                        return ($start && $end) ? "{$start} – {$end}" : ($record->schedule_type ?: '—');
                    })
                    ->description(function (ModelsDtr $record): ?string {
                        $tags = [];
                        if (filled($record->schedule_type)) {
                            $tags[] = $record->schedule_type;
                        }
                        if (app(Shift3PremiumService::class)->qualifies($record)) {
                            $tags[] = '+10% ND';
                        }

                        return $tags !== [] ? implode(' • ', $tags) : null;
                    })
                    ->alignCenter()
                    ->extraAttributes(['class' => 'dtr-sched-cell font-mono tabular-nums whitespace-nowrap']),

                TextColumn::make('days_or_absence')
                    ->label('Days / Absent')
                    ->badge(function (ModelsDtr $record): bool {
                        return app(DtrAttendanceUnitService::class)->recordAbsenceMinutes($record) > 0;
                    })
                    ->getStateUsing(function (ModelsDtr $record): string {
                        $unitService = app(DtrAttendanceUnitService::class);
                        $absMin = $unitService->recordAbsenceMinutes($record);
                        if ($absMin > 0) {
                            if (filled($record->date_in) && Carbon::parse($record->date_in)->isSaturday()) {
                                return number_format($absMin / 60, 1).'h Absent';
                            }

                            return number_format($absMin / 480, 1).' d Absent';
                        }

                        if ($unitService->isMergedContinuationSegment($record, $this->getContextRecords())) {
                            return 'Merged';
                        }

                        $units = $unitService->recordAttendanceUnits($record);

                        return $units > 0 ? number_format($units, 1).' d' : '—';
                    })
                    ->description(function (ModelsDtr $record): ?string {
                        $unitService = app(DtrAttendanceUnitService::class);
                        $absMin = $unitService->recordAbsenceMinutes($record);
                        if ($absMin > 0 && (! filled($record->date_in) || ! Carbon::parse($record->date_in)->isSaturday())) {
                            return number_format($absMin / 60, 1).' hrs';
                        }

                        if ($unitService->isMergedContinuationSegment($record, $this->getContextRecords())) {
                            $span = $unitService->rawPunchSpanMinutes($record);

                            return $span > 0 ? number_format($span / 60, 1).'h segment' : null;
                        }

                        return null;
                    })
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'Absent') => 'danger',
                        $state === 'Merged', $state === '—' => 'gray',
                        str_starts_with($state, '0.5') => 'info',
                        default => 'gray',
                    })
                    ->extraAttributes(function (ModelsDtr $record): array {
                        $unitService = app(DtrAttendanceUnitService::class);
                        if ($unitService->recordAbsenceMinutes($record) > 0) {
                            return ['class' => 'tabular-nums'];
                        }
                        if ($unitService->isMergedContinuationSegment($record, $this->getContextRecords())) {
                            return ['class' => 'dtr-day-merged tabular-nums'];
                        }
                        $units = $unitService->recordAttendanceUnits($record);
                        if ($units >= 1.0) {
                            return ['class' => 'dtr-day-full tabular-nums'];
                        }
                        if ($units > 0) {
                            return ['class' => 'dtr-day-half tabular-nums'];
                        }

                        return ['class' => 'dtr-muted-dash tabular-nums'];
                    })
                    ->alignCenter(),

                TextColumn::make('late_undertime')
                    ->label('Late / UT')
                    ->badge(fn (string $state): bool => $state !== '—')
                    ->getStateUsing(function (ModelsDtr $record): string {
                        $service = app(DtrDayPartService::class);
                        $isDaily = $service->isDailyRateEmployee($this->getEmployee());
                        $late = $service->effectiveLate($record, $this->getContextRecords(), $isDaily);
                        $ut = $service->effectiveUndertime($record, $this->getContextRecords(), $isDaily);

                        $parts = [];
                        if ($late > 0) {
                            $parts[] = "L: {$late}m";
                        }
                        if ($ut > 0) {
                            $parts[] = "UT: {$ut}m";
                        }

                        return $parts !== [] ? implode(' • ', $parts) : '—';
                    })
                    ->color(function (ModelsDtr $record, string $state): string {
                        if ($state === '—') {
                            return 'gray';
                        }
                        $service = app(DtrDayPartService::class);
                        $isDaily = $service->isDailyRateEmployee($this->getEmployee());
                        $late = $service->effectiveLate($record, $this->getContextRecords(), $isDaily);

                        return $late >= 15 ? 'danger' : 'warning';
                    })
                    ->extraAttributes(fn (string $state): array => $state === '—' ? ['class' => 'dtr-muted-dash tabular-nums'] : ['class' => 'tabular-nums'])
                    ->alignCenter(),

                TextColumn::make('credited_work_hrs')
                    ->label('Work Hrs')
                    ->getStateUsing(function (ModelsDtr $record): string {
                        $unitService = app(DtrAttendanceUnitService::class);
                        if ($unitService->isMergedContinuationSegment($record, $this->getContextRecords())) {
                            $span = $unitService->rawPunchSpanMinutes($record);

                            return $span > 0 ? number_format($span / 60, 1).' hrs' : '—';
                        }

                        $cred = (int) ($record->credited_work_hrs ?? 0);
                        if ($cred > 0) {
                            return number_format($cred / 60, 1).' hrs';
                        }

                        $raw = (int) ($record->work_hrs ?? 0);

                        return $raw > 0 ? number_format($raw / 60, 1).'h (Raw)' : '—';
                    })
                    ->description(function (ModelsDtr $record): ?string {
                        $unitService = app(DtrAttendanceUnitService::class);
                        if ($unitService->isMergedContinuationSegment($record, $this->getContextRecords())) {
                            return 'Included in total';
                        }

                        $cred = (int) ($record->credited_work_hrs ?? 0);
                        $raw = (int) ($record->work_hrs ?? 0);
                        if ($cred > 0 && $raw > 0 && abs($raw - $cred) >= 30) {
                            return 'Raw: '.number_format($raw / 60, 1).'h';
                        }

                        return null;
                    })
                    ->extraAttributes(function (ModelsDtr $record): array {
                        $unitService = app(DtrAttendanceUnitService::class);
                        if ($unitService->isMergedContinuationSegment($record, $this->getContextRecords())) {
                            return ['class' => 'dtr-hrs-merged font-mono tabular-nums'];
                        }
                        if ((int) ($record->credited_work_hrs ?? 0) > 0) {
                            return ['class' => 'dtr-hrs-credited font-mono tabular-nums'];
                        }
                        if ((int) ($record->work_hrs ?? 0) > 0) {
                            return ['class' => 'dtr-hrs-raw font-mono tabular-nums'];
                        }

                        return ['class' => 'dtr-muted-dash font-mono tabular-nums'];
                    })
                    ->alignCenter(),

                TextColumn::make('overtime_compact')
                    ->label('Overtime')
                    ->badge(fn (string $state): bool => $state !== '—')
                    ->getStateUsing(function (ModelsDtr $record): string {
                        $credited = (int) ($record->credited_overtime ?? 0);
                        $earlyRaw = (int) ($record->early_clock_in ?? 0);
                        $afterRaw = (int) ($record->overtime ?? 0);
                        $eligibleEarly = $earlyRaw >= OvertimeApprovalService::MINIMUM_MINUTES ? $earlyRaw : 0;
                        $eligibleAfter = $afterRaw >= OvertimeApprovalService::MINIMUM_MINUTES ? $afterRaw : 0;
                        $eligibleTotal = $eligibleEarly + $eligibleAfter;
                        $status = trim((string) ($record->overtime_status ?? 'n/a'));

                        if ($status === 'Approved' || $credited > 0) {
                            $mins = $credited > 0 ? $credited : $eligibleTotal;

                            return '+'.number_format($mins / 60, 1).'h • Approved';
                        }

                        if ($status === 'Rejected' && $eligibleTotal > 0) {
                            return number_format($eligibleTotal / 60, 1).'h • Rejected';
                        }

                        if ($eligibleTotal > 0) {
                            return '+'.number_format($eligibleTotal / 60, 1).'h • Pending';
                        }

                        return '—';
                    })
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'Approved') => 'success',
                        str_contains($state, 'Pending') => 'warning',
                        str_contains($state, 'Rejected') => 'danger',
                        default => 'gray',
                    })
                    ->extraAttributes(fn (string $state): array => $state === '—' ? ['class' => 'dtr-muted-dash tabular-nums'] : ['class' => 'tabular-nums'])
                    ->alignCenter(),

                TextColumn::make('day_part')
                    ->label('Day Part')
                    ->badge()
                    ->getStateUsing(fn (ModelsDtr $record): string => app(DtrAttendanceUnitService::class)->dayPartForRecord($record))
                    ->formatStateUsing(fn (?string $state): string => app(DtrDayPartService::class)->label($state))
                    ->color(fn (?string $state): string => match (app(DtrDayPartService::class)->normalize($state)) {
                        DtrDayPartService::MORNING => 'info',
                        DtrDayPartService::AFTERNOON => 'purple',
                        DtrDayPartService::UNCLASSIFIED => 'warning',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('schedule_type')
                    ->label('Sched. Type')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('shift3_premium_eligible')
                    ->label('10% ND')
                    ->getStateUsing(fn (ModelsDtr $record): string => app(Shift3PremiumService::class)->qualifies($record) ? 'Yes' : '-')
                    ->badge(fn (string $state): bool => $state === 'Yes')
                    ->color('success')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('early_clock_in')
                    ->label('Early OT (Raw)')
                    ->formatStateUsing(fn ($state): string => (int) $state > 0 ? ((int) $state).'m' : '-')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('overtime')
                    ->label('After OT (Raw)')
                    ->formatStateUsing(fn ($state): string => (int) $state > 0 ? ((int) $state).'m' : '-')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('holiday_type')
                    ->label('Holiday')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('holiday_rate')
                    ->label('Hol. Rate')
                    ->placeholder('-')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('holiday_excluded')
                    ->label('Hol. Excl.')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'gray')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('comment')
                    ->label('Comment')
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                ActionGroup::make([
                    Action::make('dtrOverview')
                        ->label('D.T.R Overview')
                        ->icon('heroicon-m-chart-bar')
                        ->modalHeading('D.T.R Overview')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close')
                        ->modalWidth('3xl')
                        ->modalContent(fn () => view('filament.widgets.dtr-overview-modal', [
                            'overview' => $this->getDtrOverview(),
                        ])),

                    Action::make('viewComments')
                        ->label('View Comments')
                        ->icon('heroicon-m-chat-bubble-left-right')
                        ->modalHeading('D.T.R Comments')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close')
                        ->modalWidth('4xl')
                        ->modalContent(fn () => view('filament.widgets.dtr-comments-modal', [
                            'comments' => $this->getDtrComments(),
                        ])),

                    Action::make('addDtr')
                        ->label('Add D.T.R')
                        ->icon('heroicon-m-plus-circle')
                        ->schema($this->getDtrFormSchema())
                        ->modalHeading('Add D.T.R')
                        ->modalSubmitActionLabel('Save')
                        ->disabled(fn (): bool => $this->isSelectedPayrollPeriodLocked())
                        ->action(fn (array $data): mixed => $this->addDtr($data)),

                    Action::make('addAbsence')
                        ->label('Add Absence')
                        ->icon('heroicon-m-no-symbol')
                        ->visible(fn (): bool => $this->isRegularScheduleEmployee())
                        ->schema([
                            DatePicker::make('absence_date')
                                ->label('Absence Date')
                                ->live()
                                ->required(),

                            Select::make('absence_type')
                                ->label('Absence Type')
                                ->options(fn (): array => $this->getAbsenceTypeOptions())
                                ->default('whole_day')
                                ->live()
                                ->required(),

                            Select::make('day_part')
                                ->label('Half Day Period')
                                ->options(app(DtrDayPartService::class)->dayPartOptions())
                                ->visible(fn (Get $get): bool => $get('absence_type') === 'half_day')
                                ->required(fn (Get $get): bool => $get('absence_type') === 'half_day')
                                ->dehydrated(true),

                            Textarea::make('comment')
                                ->label('Comment')
                                ->rows(3)
                                ->maxLength(1000)
                                ->columnSpanFull(),
                        ])
                        ->modalHeading('Add Absence')
                        ->modalSubmitActionLabel('Save')
                        ->disabled(fn (): bool => $this->isSelectedPayrollPeriodLocked())
                        ->action(fn (array $data): mixed => $this->addAbsence($data)),

                    Action::make('fillDtr')
                        ->label('Fill D.T.R')
                        ->icon('heroicon-m-calendar-days')
                        ->requiresConfirmation()
                        ->modalHeading('Fill D.T.R for this payroll period?')
                        ->modalDescription('This will create regular schedule D.T.R entries from the payroll period start date to end date, excluding Sundays.')
                        ->visible(fn (): bool => $this->canUseRegularFill())
                        ->disabled(fn (): bool => $this->isSelectedPayrollPeriodLocked())
                        ->action(fn (): mixed => $this->fillDtr()),

                    Action::make('clearDtr')
                        ->label('Clear D.T.R')
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Clear D.T.R entries?')
                        ->modalDescription('This clears ordinary D.T.R entries for this employee, branch, and payroll period. Approved On Field DTR records are kept and must be deleted individually by HR.')
                        ->disabled(fn (): bool => $this->isSelectedPayrollPeriodLocked())
                        ->action(fn (): mixed => $this->clearDtr()),
                ])
                    ->label('D.T.R Actions')
                    ->icon('heroicon-m-chevron-down')
                    ->button(),
            ])
            ->recordActionsColumnLabel('Actions')
            ->recordActionsAlignment('end')
            ->recordActions([
                Action::make('approveOvertime')
                    ->label('Approve OT')
                    ->icon('heroicon-m-check')
                    ->color('success')
                    ->extraAttributes(['class' => 'dtr-ot-pill-btn dtr-ot-approve'])
                    ->modalHeading('Approve overtime')
                    ->modalDescription(fn (ModelsDtr $record): string => sprintf(
                        'Calculated early overtime: %d minutes. Calculated after-schedule overtime: %d minutes. Enter the credited minutes for each eligible type.',
                        (int) $record->early_clock_in,
                        (int) $record->overtime,
                    ))
                    ->schema([
                        TextInput::make('credited_early_minutes')
                            ->label('Credited Early Overtime (Minutes)')
                            ->numeric()
                            ->integer()
                            ->required(fn (ModelsDtr $record): bool => app(OvertimeApprovalService::class)
                                ->hasEligibleEarlyOvertime($record))
                            ->visible(fn (ModelsDtr $record): bool => app(OvertimeApprovalService::class)
                                ->hasEligibleEarlyOvertime($record))
                            ->minValue(0)
                            ->maxValue(fn (ModelsDtr $record): int => (int) $record->early_clock_in)
                            ->default(fn (ModelsDtr $record): int => app(OvertimeApprovalService::class)
                                ->defaultCreditedEarlyOvertime($record))
                            ->helperText(fn (ModelsDtr $record): string => sprintf(
                                'Enter 0 for no credit, or a whole number from %d to %d minutes.',
                                OvertimeApprovalService::MINIMUM_MINUTES,
                                (int) $record->early_clock_in,
                            )),

                        TextInput::make('credited_overtime_minutes')
                            ->label('Credited After-Schedule Overtime (Minutes)')
                            ->numeric()
                            ->integer()
                            ->required(fn (ModelsDtr $record): bool => app(OvertimeApprovalService::class)
                                ->hasEligibleOvertime($record))
                            ->visible(fn (ModelsDtr $record): bool => app(OvertimeApprovalService::class)
                                ->hasEligibleOvertime($record))
                            ->minValue(0)
                            ->maxValue(fn (ModelsDtr $record): int => (int) $record->overtime)
                            ->default(fn (ModelsDtr $record): int => app(OvertimeApprovalService::class)
                                ->defaultCreditedOvertime($record))
                            ->helperText(fn (ModelsDtr $record): string => sprintf(
                                'Enter 0 for no credit, or a whole number from %d to %d minutes.',
                                OvertimeApprovalService::MINIMUM_MINUTES,
                                (int) $record->overtime,
                            )),
                    ])
                    ->modalSubmitActionLabel('Approve Overtime')
                    ->visible(fn (ModelsDtr $record): bool => $this->shouldShowOvertimeApproval($record))
                    ->action(fn (ModelsDtr $record, array $data): mixed => $this->approveOvertimeRecord(
                        $record,
                        isset($data['credited_overtime_minutes'])
                            ? (int) $data['credited_overtime_minutes']
                            : null,
                        isset($data['credited_early_minutes'])
                            ? (int) $data['credited_early_minutes']
                            : null,
                    )),

                Action::make('rejectOvertime')
                    ->label('Reject OT')
                    ->icon('heroicon-m-x-mark')
                    ->color('danger')
                    ->extraAttributes(['class' => 'dtr-ot-pill-btn dtr-ot-reject'])
                    ->requiresConfirmation()
                    ->modalHeading('Reject overtime?')
                    ->modalDescription(fn (ModelsDtr $record): string => sprintf(
                        'The eligible early overtime (%d minutes) and after-schedule overtime (%d minutes) on this D.T.R entry will not be credited.',
                        (int) $record->early_clock_in,
                        (int) $record->overtime,
                    ))
                    ->modalSubmitActionLabel('Reject Overtime')
                    ->visible(fn (ModelsDtr $record): bool => $this->shouldShowOvertimeApproval($record))
                    ->action(fn (ModelsDtr $record): mixed => $this->rejectOvertimeRecord($record)),

                ActionGroup::make([
                    Action::make('undoOvertimeApproval')
                        ->label('Undo OT Approval')
                        ->icon('heroicon-m-arrow-path')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Undo overtime approval?')
                        ->modalDescription('The credited early and after-schedule overtime will be removed and returned to pending review.')
                        ->visible(fn (ModelsDtr $record): bool => ! $this->isRecordLocked($record)
                            && app(OvertimeApprovalService::class)->isApproved($record))
                        ->action(fn (ModelsDtr $record): mixed => $this->undoOvertimeRecord($record)),

                    Action::make('reopenRejectedOvertime')
                        ->label('Reopen Rejected OT')
                        ->icon('heroicon-m-arrow-path')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('Return overtime to pending?')
                        ->modalDescription('The rejected early and after-schedule overtime will be available for review again.')
                        ->visible(fn (ModelsDtr $record): bool => ! $this->isRecordLocked($record)
                            && app(OvertimeApprovalService::class)->isRejected($record))
                        ->action(fn (ModelsDtr $record): mixed => $this->undoOvertimeRecord($record)),

                    EditAction::make('editDtr')
                        ->label('Edit')
                        ->schema($this->getDtrFormSchema())
                        ->modalHeading('Edit D.T.R')
                        ->modalSubmitActionLabel('Save')
                        ->visible(fn (ModelsDtr $record): bool => $this->canEditDtrRecord($record))
                        ->fillForm(fn (ModelsDtr $record): array => $this->getEditFormData($record))
                        ->successNotification(null)
                        ->action(function (EditAction $action, ModelsDtr $record, array $data): void {
                            if (! $this->updateDtr($record, $data)) {
                                $action->failure();
                            }
                        }),

                    DeleteAction::make('deleteDtr')
                        ->label('Delete')
                        ->visible(fn (ModelsDtr $record): bool => $this->canDeleteDtrRecord($record))
                        ->using(fn (ModelsDtr $record): bool => $this->deleteDtrRecord($record)),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->tooltip('Actions')
                    ->color('primary'),
            ]);
    }

    protected function getDtrFormSchema(): array
    {
        return [
            Group::make()
                ->schema([
                    Select::make('dtr_type')
                        ->label('D.T.R Type')
                        ->options(fn (Get $get): array => $this->getDtrTypeOptions($get('date_in')))
                        ->default('regular')
                        ->live()
                        ->required(),

                    Select::make('day_part')
                        ->label('Half Day Period')
                        ->options(app(DtrDayPartService::class)->dayPartOptions())
                        ->visible(fn (Get $get): bool => $get('dtr_type') === 'half_day')
                        ->required(fn (Get $get): bool => $get('dtr_type') === 'half_day')
                        ->dehydrated(true),

                    DatePicker::make('date_in')
                        ->label('Date In')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, $state): void {
                            if (filled($state) && $this->isRegularScheduleEmployee()) {
                                $holidayData = $this->getHolidayData(Carbon::parse($state)->toDateString());
                                if (! empty($holidayData['is_holiday']) && empty($holidayData['holiday_excluded'])) {
                                    $set('dtr_type', 'overtime');
                                    $set('day_part', null);

                                    return;
                                }
                            }

                            if ($this->usesSaturdaySchedule($state)) {
                                $set('dtr_type', 'regular');
                                $set('day_part', null);
                                $set('saturday_schedule_start', '08:00:00');
                                $set('saturday_schedule_end', '11:00:00');
                            }

                            if (! $this->usesSaturdaySchedule($state) && $this->isMonthlyRateEmployee() && ($suggestedDayPart = $this->suggestOpenDayPart($state))) {
                                $set('dtr_type', 'half_day');
                                $set('day_part', $suggestedDayPart);
                            }
                        }),

                    TimePicker::make('time_in')
                        ->label('Time In')
                        ->required(),

                    DatePicker::make('date_out')
                        ->label('Date Out')
                        ->required(),

                    TimePicker::make('time_out')
                        ->label('Time Out')
                        ->required(),

                    Select::make('schedule_start')
                        ->label('Schedule Start')
                        ->options(fn (?ModelsDtr $record): array => $this->getScheduleStartOptions($record))
                        ->searchable()
                        ->disabled(fn (Get $get): bool => $get('dtr_type') === 'overtime' || $this->usesSaturdaySchedule($get('date_in')))
                        ->required(fn (Get $get): bool => $get('dtr_type') !== 'overtime' && ! $this->usesSaturdaySchedule($get('date_in'))),

                    Select::make('schedule_end')
                        ->label('Schedule End')
                        ->options(fn (?ModelsDtr $record): array => $this->getScheduleEndOptions($record))
                        ->searchable()
                        ->disabled(fn (Get $get): bool => $get('dtr_type') === 'overtime' || $this->usesSaturdaySchedule($get('date_in')))
                        ->required(fn (Get $get): bool => $get('dtr_type') !== 'overtime' && ! $this->usesSaturdaySchedule($get('date_in'))),

                    Select::make('saturday_schedule_start')
                        ->label('Saturday Schedule Start')
                        ->options(['08:00:00' => '08:00 AM'])
                        ->default('08:00:00')
                        ->disabled()
                        ->dehydrated(true)
                        ->visible(fn (Get $get): bool => $get('dtr_type') !== 'overtime' && $this->usesSaturdaySchedule($get('date_in'))),

                    Select::make('saturday_schedule_end')
                        ->label('Saturday Schedule End')
                        ->options(['11:00:00' => '11:00 AM'])
                        ->default('11:00:00')
                        ->disabled()
                        ->dehydrated(true)
                        ->visible(fn (Get $get): bool => $get('dtr_type') !== 'overtime' && $this->usesSaturdaySchedule($get('date_in'))),

                    Textarea::make('comment')
                        ->label('Comment')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ];
    }

    protected function addDtr(array $data): void
    {
        if (! $this->canMutateDtr()) {
            return;
        }

        if (! $this->ensureDtrDatesWithinSelectedPayrollPeriod($data, 'Unable to add D.T.R record')) {
            return;
        }

        if (! $this->validateDtrTypeForDate($data, 'Unable to add D.T.R record')) {
            return;
        }

        if (! $this->validateSchedulePair($data, 'Unable to add D.T.R record')) {
            return;
        }

        $dtrData = $this->buildDtrData($data);

        if ($this->hasConflictingDtrEntry($dtrData)) {
            Notification::make()
                ->title('Unable to add D.T.R record')
                ->body('This time range overlaps another D.T.R entry, an unresolved punch, or a conflicting leave or absence.')
                ->danger()
                ->send();

            return;
        }

        $record = ModelsDtr::create([
            ...$dtrData,
            ...$this->getDtrScopeData(),
            'is_imported' => 0,
            'is_locked' => 0,
            'is_absent' => 0,
        ]);

        app(AutomaticAbsenceService::class)->supersede($record);

        app(DtrSynchronizationService::class)->syncOfficialToVisible(
            $record,
            'hr_manual_add',
            auth()->user()?->employee,
        );

        app(AutomaticAbsenceService::class)->reconcileCounterpartHalfDayAbsences(
            $this->getSelectedPayrollPeriodId(),
            $this->getBranchId(),
            $this->getEmployee()?->id,
        );

        $this->cachedContextRecords = null;
        $this->flushCachedTableRecords();

        Notification::make()
            ->title('D.T.R record added')
            ->success()
            ->send();
    }

    protected function updateDtr(ModelsDtr $record, array $data): bool
    {
        if ($this->isRecordLocked($record)) {
            $this->sendLockedNotification();

            return false;
        }

        if (! $this->ensureDtrDatesWithinSelectedPayrollPeriod($data, 'Unable to update D.T.R record')) {
            return false;
        }

        if (! $this->validateDtrTypeForDate($data, 'Unable to update D.T.R record')) {
            return false;
        }

        if (! $this->validateSchedulePair($data, 'Unable to update D.T.R record')) {
            return false;
        }

        $dtrData = $this->buildDtrData($data);

        if ($record->entry_source === SaturdayWfhDtrService::SOURCE) {
            if ($dtrData['date_in'] !== $record->date_in || ($data['dtr_type'] ?? 'regular') !== 'regular') {
                Notification::make()->title('Unable to update WFH entry')
                    ->body('Keep the assigned Saturday and regular D.T.R type. The time in and out may be edited.')
                    ->danger()->send();

                return false;
            }

            $dtrData['schedule_type'] = 'WFH';
            $dtrData['entry_source'] = SaturdayWfhDtrService::SOURCE;
            $dtrData['day_part'] = DtrDayPartService::WHOLE_DAY;
        }

        if ($this->hasConflictingDtrEntry($dtrData, $record->id)) {
            Notification::make()
                ->title('Unable to update D.T.R record')
                ->body('This time range overlaps another D.T.R entry, an unresolved punch, or a conflicting leave or absence.')
                ->danger()
                ->send();

            return false;
        }

        $originalAnchor = [
            'date_in' => $record->date_in,
            'schedule_type' => $record->schedule_type,
            'day_part' => $record->day_part,
            'time_in' => $record->time_in,
        ];

        $record->forceFill([
            ...$dtrData,
            'is_absent' => false,
            'absence_minutes' => 0,
        ])->save();

        if (! ($record instanceof EmployeeVisibleDtr)) {
            app(AutomaticAbsenceService::class)->supersede($record);
            app(DtrSynchronizationService::class)->syncOfficialToVisible(
                $record->refresh(),
                'hr_manual_update',
                auth()->user()?->employee,
                $originalAnchor,
            );
            app(AutomaticAbsenceService::class)->reconcileCounterpartHalfDayAbsences(
                $this->getSelectedPayrollPeriodId(),
                $this->getBranchId(),
                $this->getEmployee()?->id,
            );
        }

        $this->cachedContextRecords = null;
        $this->flushCachedTableRecords();

        Notification::make()
            ->title('D.T.R record updated')
            ->success()
            ->send();

        return true;
    }

    protected function addAbsence(array $data): void
    {
        if (! $this->canMutateDtr()) {
            return;
        }

        $absenceDate = Carbon::parse($data['absence_date'])->toDateString();
        $absenceType = $data['absence_type'] ?? 'whole_day';
        $dayPart = $absenceType === 'half_day'
            ? app(DtrDayPartService::class)->normalize($data['day_part'] ?? null)
            : DtrDayPartService::WHOLE_DAY;

        if (! $this->ensureDatesWithinSelectedPayrollPeriod([$absenceDate], 'Unable to add absence')) {
            return;
        }

        if (Carbon::parse($absenceDate)->isSunday()) {
            Notification::make()
                ->title('Unable to add absence')
                ->body('Sunday absence is not allowed.')
                ->danger()
                ->send();

            return;
        }

        if ($dayPart !== DtrDayPartService::WHOLE_DAY && ! $this->isMonthlyRateEmployee()) {
            Notification::make()
                ->title('Unable to add absence')
                ->body('Half-day absence is only available for monthly-rate employees.')
                ->danger()
                ->send();

            return;
        }

        if (Carbon::parse($absenceDate)->isSaturday() && $dayPart !== DtrDayPartService::WHOLE_DAY) {
            Notification::make()
                ->title('Unable to add absence')
                ->body('Saturday only allows whole-day absence with a 3-hour deduction.')
                ->danger()
                ->send();

            return;
        }

        if ($this->hasConflictingDtrOnDate($absenceDate, $dayPart)) {
            Notification::make()
                ->title('Unable to add absence')
                ->body('A conflicting D.T.R, leave, or absence entry already exists for this date and day part.')
                ->danger()
                ->send();

            return;
        }

        $scheduleStart = null;
        $scheduleEnd = null;

        if ($branch = $this->getBranch()) {
            $scheduleStart = Carbon::parse($absenceDate)->isSaturday()
                ? '08:00:00'
                : (filled($branch->reg_sched_start) ? $this->normalizeTime($branch->reg_sched_start) : null);
            $scheduleEnd = Carbon::parse($absenceDate)->isSaturday()
                ? '11:00:00'
                : (filled($branch->reg_sched_end) ? $this->normalizeTime($branch->reg_sched_end) : null);

            if ($dayPart !== DtrDayPartService::WHOLE_DAY) {
                [$scheduleStart, $scheduleEnd] = app(DtrDayPartService::class)
                    ->scheduleWindow($absenceDate, $scheduleStart, $scheduleEnd, $dayPart);
            }
        }

        $record = ModelsDtr::create([
            ...$this->getDtrScopeData(),
            ...$this->getHolidayData($absenceDate),
            'date_in' => $absenceDate,
            'date_out' => $absenceDate,
            'time_in' => null,
            'time_out' => null,
            'schedule_type' => 'Absent',
            'day_part' => $dayPart,
            'entry_source' => DtrDayPartService::SOURCE_ABSENCE,
            'schedule_start' => $scheduleStart,
            'schedule_end' => $scheduleEnd,
            'late' => 0,
            'undertime' => 0,
            'overtime' => 0,
            'early_clock_in' => 0,
            'credited_overtime' => 0,
            'work_hrs' => 0,
            'credited_work_hrs' => 0,
            'overtime_status' => 'n/a',
            'early_clock_in_approved' => false,
            'overtime_approved' => false,
            'daily_rate' => $this->getDailyRate(),
            'comment' => $this->normalizeComment($data['comment'] ?? null),
            'is_absent' => true,
            'absence_minutes' => app(DtrDayPartService::class)->absenceMinutes($absenceDate, $dayPart),
            'is_imported' => 0,
            'is_locked' => 0,
        ]);

        app(AutomaticAbsenceService::class)->supersede($record);

        app(DtrSynchronizationService::class)->syncOfficialToVisible(
            $record,
            'hr_manual_absence',
            auth()->user()?->employee,
        );

        app(AutomaticAbsenceService::class)->reconcileCounterpartHalfDayAbsences(
            $this->getSelectedPayrollPeriodId(),
            $this->getBranchId(),
            $this->getEmployee()?->id,
        );

        $this->cachedContextRecords = null;
        $this->flushCachedTableRecords();

        Notification::make()
            ->title('Absence added')
            ->success()
            ->send();
    }

    protected function fillDtr(): void
    {
        if (! $this->canMutateDtr()) {
            return;
        }

        if (! $this->canUseRegularFill()) {
            Notification::make()
                ->title('Fill D.T.R is unavailable')
                ->body('This employee must use a regular branch schedule.')
                ->danger()
                ->send();

            return;
        }

        $payrollPeriod = $this->getSelectedPayrollPeriod();
        $branch = $this->getBranch();

        if (! $payrollPeriod || ! $branch) {
            Notification::make()
                ->title('Unable to fill D.T.R')
                ->body('Payroll period or branch details are missing.')
                ->danger()
                ->send();

            return;
        }

        if ($this->getScopedDtrQuery()->exists()) {
            Notification::make()
                ->title('Unable to fill D.T.R')
                ->body('This employee already has D.T.R entries for this payroll period. Clear the entries first.')
                ->danger()
                ->send();

            return;
        }

        $created = 0;
        $createdRecords = collect();

        foreach (CarbonPeriod::create($payrollPeriod->date_start, $payrollPeriod->date_end) as $date) {
            if ($date->isSunday()) {
                continue;
            }

            $dateString = $date->toDateString();
            $isSaturday = $date->isSaturday();

            $data = [
                'date_in' => $dateString,
                'time_in' => $isSaturday ? '08:00:00' : $branch->reg_sched_start,
                'date_out' => $dateString,
                'time_out' => $isSaturday ? '11:00:00' : $branch->reg_sched_end,
                'schedule_start' => 'reg_sched_start',
                'schedule_end' => 'reg_sched_end',
                'saturday_schedule_start' => '08:00:00',
                'saturday_schedule_end' => '11:00:00',
                'overtime_only' => false,
            ];

            $record = ModelsDtr::create([
                ...$this->buildDtrData($data),
                ...$this->getDtrScopeData(),
                'is_imported' => 0,
                'is_locked' => 0,
                'is_absent' => 0,
            ]);

            $createdRecords->push($record);
            $created++;
        }

        app(DtrSynchronizationService::class)->syncOfficialBatchToVisible(
            $createdRecords,
            'hr_fill_dtr',
            auth()->user()?->employee,
        );

        $this->flushCachedTableRecords();

        Notification::make()
            ->title('D.T.R filled')
            ->body("Created {$created} D.T.R entries.")
            ->success()
            ->send();
    }

    protected function clearDtr(): void
    {
        if (! $this->canMutateDtr()) {
            return;
        }

        $deleted = $this->getScopedDtrQuery()
            ->whereNull('on_field_dtr_submission_id')
            ->delete();

        $employee = $this->getEmployee();
        if ($employee && filled($this->getSelectedPayrollPeriodId())) {
            EmployeeVisibleDtr::query()
                ->where('payroll_period_id', $this->getSelectedPayrollPeriodId())
                ->where('branch_id', $this->getBranchId())
                ->forEmployee($employee)
                ->whereNull('on_field_dtr_submission_id')
                ->forceDelete();
        }

        if ($deleted > 0) {
            HrDatabaseNotification::send(
                title: 'D.T.R entries deleted',
                body: "Cleared {$deleted} D.T.R entries",
                status: 'danger',
                icon: Heroicon::Trash,
            );
        }

        $this->flushCachedTableRecords();

        Notification::make()
            ->title('D.T.R entries cleared')
            ->body("Cleared {$deleted} D.T.R entries.")
            ->success()
            ->send();
    }

    public function deleteDtrComment(int $dtrId): void
    {
        $record = $this->getScopedDtrQuery()
            ->with('payrollPeriod')
            ->whereKey($dtrId)
            ->first();

        if (! $record) {
            Notification::make()
                ->title('Comment not found')
                ->danger()
                ->send();

            return;
        }

        if ($this->isRecordLocked($record)) {
            $this->sendLockedNotification();

            return;
        }

        if ($record->isControlledOnFieldDtr()) {
            Notification::make()
                ->title('Controlled On Field DTR')
                ->body('The comment is part of an approved On Field DTR record and cannot be changed separately.')
                ->warning()
                ->send();

            return;
        }

        $record->forceFill(['comment' => null])->save();

        if (! ($record instanceof EmployeeVisibleDtr)) {
            app(DtrSynchronizationService::class)->syncOfficialToVisible(
                $record->refresh(),
                'hr_delete_comment',
                auth()->user()?->employee,
            );
        }

        $this->flushCachedTableRecords();

        Notification::make()
            ->title('Comment deleted')
            ->success()
            ->send();
    }

    protected function getDtrComments()
    {
        if (blank($this->getSelectedPayrollPeriodId()) || blank($this->getBranchId()) || blank($this->getFingerprintId())) {
            return collect();
        }

        return $this->getScopedDtrQuery()
            ->with('payrollPeriod')
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->orderBy('date_in')
            ->orderBy('time_in')
            ->get();
    }

    protected function getDtrOverview(): array
    {
        if (blank($this->getSelectedPayrollPeriodId()) || blank($this->getBranchId()) || blank($this->getFingerprintId())) {
            return [
                'employee' => $this->getEmployee()?->full_name ?? 'No employee selected',
                'period' => $this->getSelectedPayrollPeriod()?->title ?? 'No payroll period selected',
                'total_days_work' => 0,
                'absent_days' => 0,
                'saturday_absent_hours' => 0,
                'late' => 0,
                'undertime' => 0,
                'credited_overtime' => 0,
                'credited_work_hrs' => 0,
            ];
        }

        $records = $this->getScopedDtrQuery()->get();
        $finalizedRecords = $records
            ->reject(fn (ModelsDtr $record): bool => $record->requiresAttendanceApproval())
            ->values();
        $workRecords = $finalizedRecords
            ->filter(fn (ModelsDtr $record): bool => ! (bool) $record->is_absent
                && blank($record->leave_id)
                && ! in_array($record->schedule_type, ['Absent', 'Leave', 'Overtime'], true)
                && filled($record->date_in))
            ->values();
        $attendanceUnits = app(DtrAttendanceUnitService::class);
        $workDayUnits = $attendanceUnits->attendanceDays($workRecords);
        $absence = $attendanceUnits->absenceBreakdown($finalizedRecords);
        $leaveDayCount = $finalizedRecords
            ->filter(fn (ModelsDtr $record): bool => filled($record->leave_id)
                || $record->entry_source === DtrDayPartService::SOURCE_LEAVE
                || $record->schedule_type === 'Leave')
            ->sum(fn (ModelsDtr $record): float => $this->leaveDayCountForOverview($record));

        $dayPartService = app(DtrDayPartService::class);
        $isDaily = $dayPartService->isDailyRateEmployee($this->getEmployee());

        return [
            'employee' => $this->getEmployee()?->full_name ?? 'No employee selected',
            'period' => $this->getSelectedPayrollPeriod()?->title ?? 'No payroll period selected',
            'total_days_work' => $workDayUnits + $leaveDayCount,
            'absent_days' => $absence['weekday_days'],
            'saturday_absent_hours' => $absence['saturday_hours'],
            'late' => (int) $finalizedRecords->sum(fn (ModelsDtr $record): int => $dayPartService->effectiveLate($record, $finalizedRecords, $isDaily)),
            'undertime' => (int) $finalizedRecords->sum(fn (ModelsDtr $record): int => $dayPartService->effectiveUndertime($record, $finalizedRecords, $isDaily)),
            'credited_overtime' => (int) $finalizedRecords->sum(fn (ModelsDtr $record): int => (int) ($record->credited_overtime ?? 0)),
            'credited_work_hrs' => (int) $finalizedRecords->sum(fn (ModelsDtr $record): int => (int) ($record->credited_work_hrs ?? 0)),
        ];
    }

    protected function getEditFormData(ModelsDtr $record): array
    {
        $usesSaturdaySchedule = in_array($record->schedule_type, ['Saturday', 'Regular Saturday', 'WFH'], true)
            && $this->usesSaturdaySchedule($record->date_in);
        $dayPart = app(DtrAttendanceUnitService::class)->dayPartForRecord($record);

        return [
            'dtr_type' => $record->schedule_type === 'Overtime'
                ? 'overtime'
                : ($this->isBrokenScheduleType($record->schedule_type)
                    || $dayPart === DtrDayPartService::WHOLE_DAY
                        ? 'regular'
                        : 'half_day'),
            'day_part' => $dayPart === DtrDayPartService::UNCLASSIFIED ? null : $dayPart,
            'date_in' => $record->date_in,
            'time_in' => $record->time_in,
            'date_out' => $record->date_out,
            'time_out' => $record->time_out,
            'schedule_start' => $usesSaturdaySchedule
                ? null
                : $this->getScheduleColumnForRecord($record, isStart: true),
            'schedule_end' => $usesSaturdaySchedule
                ? null
                : $this->getScheduleColumnForRecord($record, isStart: false),
            'saturday_schedule_start' => '08:00:00',
            'saturday_schedule_end' => '11:00:00',
            'comment' => $record->comment,
        ];
    }

    protected function getDtrQuery(): Builder
    {
        $employee = $this->getEmployee();
        $branchId = $this->getBranchId();
        $payrollPeriodId = $this->getSelectedPayrollPeriodId();

        if (! $employee || blank($branchId) || blank($payrollPeriodId)) {
            return ModelsDtr::query()->whereRaw('1 = 0');
        }

        return app(DtrRecordService::class)
            ->query($employee, (int) $branchId, (int) $payrollPeriodId)
            ->with(['payrollPeriod', 'holiday'])
            ->orderByDesc('date_in')
            ->orderByRaw('COALESCE(time_in, schedule_start) ASC')
            ->orderBy('id');
    }

    protected function getPrintUrl(): string
    {
        $employee = $this->getEmployee();
        $branch = Branch::query()->find($this->getBranchId());
        $period = $this->getSelectedPayrollPeriod();

        if (! $employee || ! $branch || ! $period) {
            return '#';
        }

        return route('dtr.print', [
            'period' => $period->publicKey(),
            'branch' => $branch->publicKey(),
            'employee' => $employee->publicKey(),
        ]);
    }

    protected function buildDtrData(array $data): array
    {
        $dateIn = Carbon::parse($data['date_in'])->toDateString();
        $dateOut = Carbon::parse($data['date_out'])->toDateString();
        $holidayData = $this->getHolidayData($dateIn);
        $dtrType = $data['dtr_type'] ?? ((bool) ($data['overtime_only'] ?? false) ? 'overtime' : 'regular');
        $selectedScheduleStartColumn = $data['schedule_start'] ?? null;
        $isBrokenSchedule = $this->isBrokenScheduleColumn($selectedScheduleStartColumn);

        if (
            $this->isRegularScheduleEmployee()
            && ! $isBrokenSchedule
            && ! empty($holidayData['is_holiday'])
            && empty($holidayData['holiday_excluded'])
        ) {
            $dtrType = 'overtime';
        }

        $overtimeOnly = $dtrType === 'overtime';
        $usesSaturdaySchedule = ! $overtimeOnly && $this->usesSaturdaySchedule($dateIn);
        $isBrokenSchedule = ! $usesSaturdaySchedule && $isBrokenSchedule;
        $dayPart = $overtimeOnly
            ? DtrDayPartService::WHOLE_DAY
            : ($isBrokenSchedule
                ? $this->brokenScheduleDayPart($selectedScheduleStartColumn)
                : ($dtrType === 'half_day'
                    ? app(DtrDayPartService::class)->normalize($data['day_part'] ?? null)
                    : DtrDayPartService::WHOLE_DAY));

        if ($overtimeOnly) {
            $scheduleStart = '00:00:00';
            $scheduleEnd = '00:00:00';
            $scheduleStartColumn = null;
        } elseif ($usesSaturdaySchedule) {
            $scheduleStart = '08:00:00';
            $scheduleEnd = '11:00:00';
            $scheduleStartColumn = 'saturday_schedule_start';
        } else {
            $scheduleStart = $this->getScheduleTime($data['schedule_start'] ?? null);
            $scheduleEnd = $this->getScheduleTime($data['schedule_end'] ?? null);
            $scheduleStartColumn = $selectedScheduleStartColumn;
        }

        $timeIn = $this->normalizeTime($data['time_in']);
        $timeOut = $this->normalizeTime($data['time_out']);
        $scheduleType = $this->getScheduleTypeLabel($scheduleStartColumn, $overtimeOnly, $usesSaturdaySchedule);

        if (! $overtimeOnly && ! $usesSaturdaySchedule && ! $isBrokenSchedule && $dtrType !== 'half_day') {
            $dayPart = app(DtrDayPartService::class)->classifyRegularPunch(
                dateIn: $dateIn,
                timeIn: $timeIn,
                dateOut: $dateOut,
                timeOut: $timeOut,
                scheduleStart: $scheduleStart,
                scheduleEnd: $scheduleEnd,
                scheduleType: $scheduleType,
            );
        }

        if (! $overtimeOnly && ! $isBrokenSchedule && $dayPart !== DtrDayPartService::WHOLE_DAY) {
            [$scheduleStart, $scheduleEnd] = app(DtrDayPartService::class)
                ->scheduleWindow($dateIn, $scheduleStart, $scheduleEnd, $dayPart);
        }

        $calculationData = [
            ...$data,
            'date_in' => $dateIn,
            'date_out' => $dateOut,
            'time_in' => $timeIn,
            'time_out' => $timeOut,
            'schedule_start' => $scheduleStart,
            'schedule_end' => $scheduleEnd,
            'schedule_start_column' => $scheduleStartColumn,
            'overtime_only' => $overtimeOnly,
            'day_part' => $dayPart,
        ];

        return [
            'date_in' => $dateIn,
            'time_in' => $calculationData['time_in'],
            'date_out' => $dateOut,
            'time_out' => $calculationData['time_out'],
            'schedule_type' => $scheduleType,
            'day_part' => $dayPart,
            'entry_source' => DtrDayPartService::SOURCE_MANUAL,
            'schedule_start' => $scheduleStart,
            'schedule_end' => $scheduleEnd,
            'absence_minutes' => 0,
            'daily_rate' => $this->getDailyRate(),
            'comment' => $this->normalizeComment($data['comment'] ?? null),
            ...$this->getHolidayData($dateIn),
            ...$this->calculateDtr($calculationData),
        ];
    }

    protected function calculateDtr(array $data): array
    {
        if (app(DtrDayPartService::class)->normalize($data['day_part'] ?? null) === DtrDayPartService::UNCLASSIFIED) {
            return app(DtrCalculator::class)->emptyCalculationData();
        }

        return app(DtrCalculator::class)->calculate(
            dateIn: $data['date_in'],
            timeIn: $data['time_in'],
            dateOut: $data['date_out'],
            timeOut: $data['time_out'],
            scheduleStart: $data['schedule_start'] ?? null,
            scheduleEnd: $data['schedule_end'] ?? null,
            scheduleStartColumn: $data['schedule_start_column'] ?? null,
            scheduleType: $this->getScheduleTypeLabel(
                $data['schedule_start_column'] ?? null,
                (bool) ($data['overtime_only'] ?? false),
                $this->usesSaturdaySchedule($data['date_in'] ?? null),
            ),
            overtimeOnly: (bool) ($data['overtime_only'] ?? false),
            dayPart: $data['day_part'] ?? null,
        );
    }

    protected function getBreakDeductionMinutes(?string $scheduleStartColumn, Carbon $scheduleStart, Carbon $scheduleEnd): int
    {
        if ($scheduleStartColumn !== 'reg_sched_start') {
            return 0;
        }

        $breakStart = $scheduleStart->copy()->setTime(12, 0);
        $breakEnd = $scheduleStart->copy()->setTime(13, 0);

        return $scheduleStart->lessThan($breakEnd) && $scheduleEnd->greaterThan($breakStart)
            ? 60
            : 0;
    }

    protected function shouldShowOvertimeApproval(ModelsDtr $record): bool
    {
        return ! $this->isRecordLocked($record)
            && app(OvertimeApprovalService::class)->isPending($record);
    }

    protected function approveOvertimeRecord(
        ModelsDtr $record,
        ?int $creditedOvertimeMinutes,
        ?int $creditedEarlyMinutes,
    ): void {
        $this->runOvertimeTransition(
            fn (): int => app(OvertimeApprovalService::class)->approve(
                $record,
                $creditedOvertimeMinutes,
                $creditedEarlyMinutes,
            ),
            'Overtime approved',
        );
    }

    protected function rejectOvertimeRecord(ModelsDtr $record): void
    {
        $this->runOvertimeTransition(
            fn (): int => app(OvertimeApprovalService::class)->reject($record),
            'Overtime rejected',
        );
    }

    protected function undoOvertimeRecord(ModelsDtr $record): void
    {
        $this->runOvertimeTransition(
            fn (): int => app(OvertimeApprovalService::class)->undo($record),
            'Overtime returned to pending',
        );
    }

    protected function runOvertimeTransition(callable $transition, string $successTitle): void
    {
        try {
            $transition();
            $this->flushCachedTableRecords();

            Notification::make()
                ->title($successTitle)
                ->success()
                ->send();
        } catch (\DomainException $exception) {
            Notification::make()
                ->title('Overtime was not updated')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    protected function getScheduleStartOptions(?ModelsDtr $record = null): array
    {
        return $this->getScheduleOptions($this->getScheduleStartColumns(), $record?->schedule_start);
    }

    protected function getDtrTypeOptions(mixed $date = null): array
    {
        $options = [
            'regular' => 'Regular D.T.R',
        ];

        if ($this->isMonthlyRateEmployee() && ! $this->usesSaturdaySchedule($date)) {
            $options['half_day'] = 'Half Day D.T.R';
        }

        $options['overtime'] = 'Overtime Only';

        return $options;
    }

    protected function leaveDayCountForOverview(ModelsDtr $record): float
    {
        $dayPart = app(DtrDayPartService::class)->normalize($record->day_part);

        return in_array($dayPart, [DtrDayPartService::MORNING, DtrDayPartService::AFTERNOON], true)
            ? 0.5
            : 1.0;
    }

    protected function getAbsenceTypeOptions(): array
    {
        $options = [
            'whole_day' => 'Whole Day',
        ];

        if ($this->isMonthlyRateEmployee()) {
            $options['half_day'] = 'Half Day';
        }

        return $options;
    }

    protected function validateDtrTypeForDate(array $data, string $title): bool
    {
        if (($data['dtr_type'] ?? 'regular') !== 'half_day') {
            return true;
        }

        if (! $this->isMonthlyRateEmployee()) {
            Notification::make()
                ->title($title)
                ->body('Half-day D.T.R is only available for monthly-rate employees.')
                ->danger()
                ->send();

            return false;
        }

        if (filled($data['date_in'] ?? null) && Carbon::parse($data['date_in'])->isSaturday()) {
            Notification::make()
                ->title($title)
                ->body('Saturday does not allow half-day D.T.R. Use the whole Saturday schedule.')
                ->danger()
                ->send();

            return false;
        }

        return true;
    }

    protected function validateSchedulePair(array $data, string $title): bool
    {
        if (($data['dtr_type'] ?? 'regular') === 'overtime' || $this->usesSaturdaySchedule($data['date_in'] ?? null)) {
            return true;
        }

        $scheduleStartColumn = $data['schedule_start'] ?? null;
        $scheduleEndColumn = $data['schedule_end'] ?? null;
        $expectedEndColumn = filled($scheduleStartColumn)
            ? str($scheduleStartColumn)->replaceEnd('_start', '_end')->toString()
            : null;

        if ($this->isLiteralTime($scheduleStartColumn) && $this->isLiteralTime($scheduleEndColumn)) {
            return true;
        }

        if (filled($expectedEndColumn) && $scheduleEndColumn === $expectedEndColumn) {
            return true;
        }

        Notification::make()
            ->title($title)
            ->body('Schedule Start and Schedule End must belong to the same schedule.')
            ->danger()
            ->send();

        return false;
    }

    protected function getScheduleEndOptions(?ModelsDtr $record = null): array
    {
        return $this->getScheduleOptions($this->getScheduleEndColumns(), $record?->schedule_end);
    }

    protected function getScheduleStartColumns(): array
    {
        return [
            'reg_sched_start' => 'Regular Start',
            'shift1_start' => 'Shift 1 Start',
            'shift2_start' => 'Shift 2 Start',
            'shift3_start' => 'Shift 3 Start',
            'broken_shift1_start' => 'Broken Shift 1 Start',
            'broken_shift2_start' => 'Broken Shift 2 Start',
        ];
    }

    protected function getScheduleEndColumns(): array
    {
        return [
            'reg_sched_end' => 'Regular End',
            'shift1_end' => 'Shift 1 End',
            'shift2_end' => 'Shift 2 End',
            'shift3_end' => 'Shift 3 End',
            'broken_shift1_end' => 'Broken Shift 1 End',
            'broken_shift2_end' => 'Broken Shift 2 End',
        ];
    }

    protected function getScheduleOptions(array $columns, ?string $recordedTime = null): array
    {
        $branch = $this->getBranch();

        if (! $branch) {
            return [];
        }

        $options = [];

        foreach ($columns as $column => $label) {
            $value = $branch->{$column};

            if (blank($value)) {
                continue;
            }

            $options[$column] = "{$label} - ".Carbon::parse($value)->format('h:i A');
        }

        if (filled($recordedTime) && blank($this->getScheduleColumnByTime($recordedTime, $columns))) {
            $normalizedTime = $this->normalizeTime($recordedTime);
            $options[$normalizedTime] = 'Recorded Schedule - '.Carbon::parse($normalizedTime)->format('h:i A');
        }

        return $options;
    }

    protected function getScheduleColumnForRecord(ModelsDtr $record, bool $isStart): ?string
    {
        $time = $isStart ? $record->schedule_start : $record->schedule_end;
        $columns = $isStart ? $this->getScheduleStartColumns() : $this->getScheduleEndColumns();
        $matchedColumn = $this->getScheduleColumnByTime($time, $columns);

        if (filled($matchedColumn)) {
            return $matchedColumn;
        }

        return filled($time) ? $this->normalizeTime($time) : null;
    }

    protected function isLiteralTime(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $value) === 1;
    }

    protected function getScheduleTime(?string $scheduleColumn): ?string
    {
        $branch = $this->getBranch();

        if ($branch && filled($scheduleColumn) && filled($branch->{$scheduleColumn})) {
            return $this->normalizeTime($branch->{$scheduleColumn});
        }

        return filled($scheduleColumn) ? $this->normalizeTime($scheduleColumn) : null;
    }

    protected function getScheduleColumnByTime(?string $time, array $columns): ?string
    {
        $branch = $this->getBranch();

        if (! $branch || blank($time)) {
            return null;
        }

        $normalizedTime = Carbon::parse($time)->format('H:i:s');

        foreach ($columns as $column => $label) {
            if (blank($branch->{$column})) {
                continue;
            }

            if (Carbon::parse($branch->{$column})->format('H:i:s') === $normalizedTime) {
                return $column;
            }
        }

        return null;
    }

    protected function getScheduleTypeLabel(?string $scheduleStartColumn, bool $overtimeOnly, bool $usesSaturdaySchedule): string
    {
        if ($overtimeOnly) {
            return 'Overtime';
        }

        if ($usesSaturdaySchedule) {
            return 'Saturday';
        }

        return match ($scheduleStartColumn) {
            'reg_sched_start' => 'Regular',
            'shift1_start' => 'Shift1',
            'shift2_start' => 'Shift2',
            'shift3_start' => 'Shift3',
            'broken_shift1_start' => 'Brkn1',
            'broken_shift2_start' => 'Brkn2',
            default => 'Manual',
        };
    }

    protected function isBrokenScheduleColumn(?string $scheduleStartColumn): bool
    {
        return in_array($scheduleStartColumn, ['broken_shift1_start', 'broken_shift2_start'], true);
    }

    protected function brokenScheduleDayPart(?string $scheduleStartColumn): string
    {
        return $scheduleStartColumn === 'broken_shift2_start'
            ? DtrDayPartService::AFTERNOON
            : DtrDayPartService::MORNING;
    }

    protected function isBrokenScheduleType(?string $scheduleType): bool
    {
        $normalized = str($scheduleType ?? '')
            ->lower()
            ->replace([' ', '_', '-'], '')
            ->toString();

        return str_contains($normalized, 'broken') || str_contains($normalized, 'brkn');
    }

    protected function usesSaturdaySchedule(mixed $date): bool
    {
        if (blank($date)) {
            return false;
        }

        return $this->isMonthlyRateEmployee() && Carbon::parse($date)->isSaturday();
    }

    protected function canUseRegularFill(): bool
    {
        $employee = $this->getEmployee();
        $branch = $this->getBranch();

        return $employee
            && $this->isRegularScheduleEmployee()
            && $branch
            && filled($branch->reg_sched_start)
            && filled($branch->reg_sched_end);
    }

    protected function isRegularScheduleEmployee(): bool
    {
        return ($this->getEmployee()?->schedule_type ?: 'regular') === 'regular';
    }

    protected function isMonthlyRateEmployee(): bool
    {
        return str($this->getEmployee()?->rate_type ?: 'monthly')->lower()->contains('month');
    }

    protected function normalizeTime(mixed $time): string
    {
        return Carbon::parse($time)->second(0)->format('H:i:s');
    }

    protected function normalizeComment(mixed $comment): ?string
    {
        $comment = trim((string) ($comment ?? ''));

        return $comment === '' ? null : $comment;
    }

    protected function canEditDtrRecord(ModelsDtr $record): bool
    {
        return ! $record->isControlledOnFieldDtr()
            && (! $record->is_absent || $record->schedule_type === 'Forgot to Punch')
            && ! $this->isRecordLocked($record);
    }

    protected function canDeleteDtrRecord(ModelsDtr $record): bool
    {
        if ($this->isRecordLocked($record)) {
            return false;
        }

        if (! $record->isControlledOnFieldDtr()) {
            return true;
        }

        $user = auth()->user();

        return $user !== null && in_array($user->role, ['hr', 'admin'], true);
    }

    protected function deleteDtrRecord(ModelsDtr $record): bool
    {
        try {
            if ($record->isControlledOnFieldDtr()) {
                $user = auth()->user();

                if (! $user) {
                    throw new \DomainException('Only an authorized HR or admin account can delete this controlled D.T.R record.');
                }

                app(OnFieldDtrService::class)->deleteGeneratedDtr($record, $user);

                return true;
            }

            app(DtrSynchronizationService::class)->deleteCounterpart($record);
            $deleted = (bool) $record->forceDelete();

            if ($deleted) {
                app(AutomaticAbsenceService::class)->reconcileCounterpartHalfDayAbsences(
                    $this->getSelectedPayrollPeriodId(),
                    $this->getBranchId(),
                    $this->getEmployee()?->id,
                );
                $this->cachedContextRecords = null;
            }

            return $deleted;
        } catch (\DomainException $exception) {
            Notification::make()
                ->title('D.T.R was not deleted')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return false;
        }
    }

    protected function ensureDatesWithinSelectedPayrollPeriod(array $dates, string $title): bool
    {
        $payrollPeriod = $this->getSelectedPayrollPeriod();

        if (! $payrollPeriod || blank($payrollPeriod->date_start) || blank($payrollPeriod->date_end)) {
            Notification::make()
                ->title($title)
                ->body('Payroll period details are missing.')
                ->danger()
                ->send();

            return false;
        }

        $periodStart = Carbon::parse($payrollPeriod->date_start)->startOfDay();
        $periodEnd = Carbon::parse($payrollPeriod->date_end)->startOfDay();

        foreach ($dates as $date) {
            if (blank($date)) {
                continue;
            }

            $date = Carbon::parse($date)->startOfDay();

            if ($date->betweenIncluded($periodStart, $periodEnd)) {
                continue;
            }

            Notification::make()
                ->title($title)
                ->body('Selected dates must be within '.$periodStart->format('M d, Y').' to '.$periodEnd->format('M d, Y').'.')
                ->danger()
                ->send();

            return false;
        }

        return true;
    }

    protected function ensureDtrDatesWithinSelectedPayrollPeriod(array $data, string $title): bool
    {
        if (! $this->ensureDatesWithinSelectedPayrollPeriod([$data['date_in'] ?? null], $title)) {
            return false;
        }

        if (blank($data['date_in'] ?? null) || blank($data['date_out'] ?? null)) {
            return true;
        }

        $dateIn = Carbon::parse($data['date_in'])->startOfDay();
        $dateOut = Carbon::parse($data['date_out'])->startOfDay();

        if ($dateOut->lessThan($dateIn)) {
            Notification::make()
                ->title($title)
                ->body('Date out cannot be earlier than date in.')
                ->danger()
                ->send();

            return false;
        }

        if ($dateOut->greaterThan($dateIn->copy()->addDay())) {
            Notification::make()
                ->title($title)
                ->body('Date out can only be the same date or the next date for overnight schedules.')
                ->danger()
                ->send();

            return false;
        }

        return true;
    }

    protected function canMutateDtr(): bool
    {
        if ($this->isSelectedPayrollPeriodLocked()) {
            $this->sendLockedNotification();

            return false;
        }

        if (blank($this->getFingerprintId()) || blank($this->getBranchId()) || blank($this->getSelectedPayrollPeriodId())) {
            Notification::make()
                ->title('Unable to update D.T.R')
                ->body('Employee branch, fingerprint ID, or payroll period is missing.')
                ->danger()
                ->send();

            return false;
        }

        return true;
    }

    protected function isRecordLocked(ModelsDtr $record): bool
    {
        return (bool) $record->is_locked || (bool) $record->payrollPeriod?->is_locked;
    }

    protected function isSelectedPayrollPeriodLocked(): bool
    {
        return (bool) $this->getSelectedPayrollPeriod()?->is_locked;
    }

    protected function sendLockedNotification(): void
    {
        Notification::make()
            ->title('Payroll period is locked')
            ->body('Unlock the payroll period before changing D.T.R entries.')
            ->danger()
            ->send();
    }

    protected function suggestOpenDayPart(mixed $date, ?int $exceptRecordId = null): ?string
    {
        if (blank($date)) {
            return null;
        }

        $records = $this->getDayPartRecords($date, $exceptRecordId);

        return app(DtrDayPartService::class)->openHalfDayPart($records);
    }

    protected function hasConflictingDtrOnDate(mixed $date, ?string $dayPart, ?int $exceptRecordId = null): bool
    {
        if (blank($date)) {
            return false;
        }

        return app(DtrDayPartService::class)
            ->conflictsWith($this->getDayPartRecords($date, $exceptRecordId), $dayPart);
    }

    /** @param array<string, mixed> $data */
    protected function hasConflictingDtrEntry(array $data, ?int $exceptRecordId = null): bool
    {
        $dateIn = Carbon::parse($data['date_in']);
        $rangeStart = $dateIn->copy()->subDay()->toDateString();
        $dateOut = Carbon::parse($data['date_out'] ?? $data['date_in']);
        if (
            $dateOut->isSameDay($dateIn)
            && filled($data['time_in'] ?? null)
            && filled($data['time_out'] ?? null)
            && $data['time_out'] < $data['time_in']
        ) {
            $dateOut->addDay();
        }

        $rangeEnd = $dateOut->toDateString();
        $records = $this->getScopedDtrQuery()
            ->whereBetween('date_in', [$rangeStart, $rangeEnd])
            ->when($exceptRecordId, fn (Builder $query) => $query->whereKeyNot($exceptRecordId))
            ->get();

        return app(DtrEntryConflictService::class)
            ->conflictsWith($records, $data, $data['day_part'] ?? null);
    }

    protected function getDayPartRecords(mixed $date, ?int $exceptRecordId = null)
    {
        return $this->getScopedDtrQuery()
            ->whereDate('date_in', Carbon::parse($date)->toDateString())
            ->where(fn (Builder $query) => $query->whereNull('entry_source')->orWhere('entry_source', '!=', AutomaticAbsenceService::SOURCE))
            ->when($exceptRecordId, fn (Builder $query) => $query->whereKeyNot($exceptRecordId))
            ->get();
    }

    protected function getScopedDtrQuery(): Builder
    {
        return ModelsDtr::query()
            ->where('payroll_period_id', $this->getSelectedPayrollPeriodId())
            ->where('branch_id', $this->getBranchId())
            ->where('fingerprint_id', $this->getFingerprintId());
    }

    protected function getDtrScopeData(): array
    {
        return [
            'payroll_period_id' => $this->getSelectedPayrollPeriodId(),
            'branch_id' => $this->getBranchId(),
            'fingerprint_id' => $this->getFingerprintId(),
        ];
    }

    protected function getEmployee(): ?Employee
    {
        if (blank($this->employeeId)) {
            return null;
        }

        return Employee::query()
            ->activeEmployment()
            ->find($this->employeeId);
    }

    protected function getDailyRate(): ?float
    {
        $dailyRate = $this->getEmployee()?->daily_rate;

        return filled($dailyRate) ? (float) $dailyRate : null;
    }

    protected function getHolidayData(string $date): array
    {
        return app(HolidayEntitlementService::class)
            ->dtrHolidayData($this->getEmployee(), $date, $this->getBranchId());
    }

    protected function getBranch(): ?Branch
    {
        $branchId = $this->getBranchId();

        if (blank($branchId)) {
            return null;
        }

        return Branch::query()->find($branchId);
    }

    protected function getFingerprintId(): ?string
    {
        $employee = $this->getEmployee();
        $fingerprintId = $employee?->fingerprint_id ?: $employee?->uid;

        return filled($fingerprintId) ? (string) $fingerprintId : null;
    }

    protected function getBranchId(): ?int
    {
        $branchId = $this->branchId ?: $this->getEmployee()?->branch_id;

        return filled($branchId) ? (int) $branchId : null;
    }

    protected function getSelectedPayrollPeriodId(): ?int
    {
        $payrollPeriodId = $this->periodId ?: PayrollPeriod::query()->newestFirst()->value('id');

        return filled($payrollPeriodId) ? (int) $payrollPeriodId : null;
    }

    protected function getSelectedPayrollPeriod(): ?PayrollPeriod
    {
        $payrollPeriodId = $this->getSelectedPayrollPeriodId();

        return filled($payrollPeriodId) ? PayrollPeriod::query()->find($payrollPeriodId) : null;
    }
}
