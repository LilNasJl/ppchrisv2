<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Dtr;
use App\Models\PayrollCalculationSetting;
use App\Models\PayrollPeriod;
use Carbon\Carbon;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class DtrDailyAggregationService
{
    private static int $suspensionDepth = 0;

    private bool $recalculating = false;

    public function __construct(protected DtrDayPartService $dayPartService) {}

    public static function automaticRecalculationEnabled(): bool
    {
        return self::$suspensionDepth === 0;
    }

    public function withoutAutomaticRecalculation(Closure $callback): mixed
    {
        self::$suspensionDepth++;

        try {
            return $callback();
        } finally {
            self::$suspensionDepth--;
        }
    }

    /**
     * @param  Collection<int, Dtr>  $records
     * @return array<string, mixed>|null
     */
    public function calculate(
        Collection $records,
        float $workHoursPerDay = 8,
        int $lateGraceMinutes = 2,
    ): ?array {
        $completed = $this->completedRegularRecords($records);

        if ($completed->isEmpty()) {
            return null;
        }

        $date = Carbon::parse($completed->first()->date_in)->toDateString();
        $bounds = $this->resolveRegularScheduleBounds($completed);

        if ($bounds === null) {
            return null;
        }

        [$scheduleStart, $scheduleEnd] = $bounds;

        $intervals = $completed
            ->map(function (Dtr $record): ?array {
                $start = $this->timeToSeconds($record->time_in);
                $end = $this->timeToSeconds($record->time_out);

                return $start !== null && $end !== null && $end > $start
                    ? [$start, $end]
                    : null;
            })
            ->filter()
            ->values();

        if ($intervals->isEmpty()) {
            return null;
        }

        $isSaturday = Carbon::parse($date)->isSaturday();
        $partition = $this->partitionRegularRecords($completed, $date, $scheduleStart, $scheduleEnd, $isSaturday);

        if (! $isSaturday && ! $partition['has_whole_day']) {
            $morningAgg = $partition['morning']->isNotEmpty()
                ? $this->calculateHalfDayWindow(
                    $partition['morning'],
                    DtrDayPartService::MORNING,
                    $date,
                    $scheduleStart,
                    min($scheduleEnd, 12 * 3600),
                )
                : null;

            $afternoonAgg = $partition['afternoon']->isNotEmpty()
                ? $this->calculateHalfDayWindow(
                    $partition['afternoon'],
                    DtrDayPartService::AFTERNOON,
                    $date,
                    max($scheduleStart, 13 * 3600),
                    $scheduleEnd,
                )
                : null;

            if ($morningAgg && ! $afternoonAgg) {
                return $morningAgg;
            }

            if ($afternoonAgg && ! $morningAgg) {
                return $afternoonAgg;
            }

            if ($morningAgg && $afternoonAgg) {
                $earlyClockIn = (int) $morningAgg['early_clock_in'];
                $overtime = (int) $afternoonAgg['overtime'];
                $representative = $completed
                    ->sortBy(fn (Dtr $record): string => sprintf('%s %s', $record->date_out, $record->time_out))
                    ->last();

                return [
                    'date' => $date,
                    'day_part' => DtrDayPartService::WHOLE_DAY,
                    'day_count' => 1.0,
                    'schedule_start' => $this->secondsToTime($scheduleStart),
                    'schedule_end' => $this->secondsToTime($scheduleEnd),
                    'first_time_in' => $morningAgg['first_time_in'],
                    'last_time_out' => $afternoonAgg['last_time_out'],
                    'required_minutes' => (int) $morningAgg['required_minutes'] + (int) $afternoonAgg['required_minutes'],
                    'worked_minutes' => (int) $morningAgg['worked_minutes'] + (int) $afternoonAgg['worked_minutes'],
                    'credited_work_minutes' => (int) $morningAgg['credited_work_minutes'] + (int) $afternoonAgg['credited_work_minutes'],
                    'late' => (int) $morningAgg['late'] + (int) $afternoonAgg['late'],
                    'undertime' => (int) $morningAgg['undertime'] + (int) $afternoonAgg['undertime'],
                    'early_clock_in' => $earlyClockIn,
                    'overtime' => $overtime,
                    'overtime_status' => ($overtime >= OvertimeApprovalService::MINIMUM_MINUTES || $earlyClockIn >= OvertimeApprovalService::MINIMUM_MINUTES) ? 'Pending' : 'n/a',
                    'representative' => $representative,
                    'completed_records' => $completed,
                    'half_day_aggregates' => [$morningAgg, $afternoonAgg],
                ];
            }
        }

        $morningSeconds = $this->mergedWindowSeconds(
            $intervals,
            $scheduleStart,
            min($scheduleEnd, 12 * 3600),
        );
        $afternoonSeconds = $this->mergedWindowSeconds(
            $intervals,
            max($scheduleStart, 13 * 3600),
            $scheduleEnd,
        );
        $hasMorning = $morningSeconds > 0;
        $hasAfternoon = $afternoonSeconds > 0;
        $dayPart = match (true) {
            $isSaturday, $hasMorning && $hasAfternoon => DtrDayPartService::WHOLE_DAY,
            $hasMorning => DtrDayPartService::MORNING,
            $hasAfternoon => DtrDayPartService::AFTERNOON,
            default => DtrDayPartService::UNCLASSIFIED,
        };
        $dayCount = match ($dayPart) {
            DtrDayPartService::WHOLE_DAY => 1.0,
            DtrDayPartService::MORNING, DtrDayPartService::AFTERNOON => 0.5,
            default => 0.0,
        };

        $capacitySeconds = $this->partCapacitySeconds(
            $dayPart,
            $scheduleStart,
            $scheduleEnd,
            $isSaturday,
        );
        $requiredMinutes = (int) floor($capacitySeconds / 60);
        $workedSeconds = $this->payableSeconds($intervals, $scheduleStart, $scheduleEnd, $isSaturday);
        $workedMinutes = (int) floor($workedSeconds / 60);
        $unworkedSeconds = max(0, $capacitySeconds - $workedSeconds);
        $earliest = (int) $intervals->min(fn (array $interval): int => $interval[0]);
        $latest = (int) $intervals->max(fn (array $interval): int => $interval[1]);
        $effectiveStart = $dayPart === DtrDayPartService::AFTERNOON
            ? max($scheduleStart, 13 * 3600)
            : $scheduleStart;
        $effectiveEnd = $dayPart === DtrDayPartService::MORNING
            ? min($scheduleEnd, 12 * 3600)
            : $scheduleEnd;
        $lateSeconds = $earliest > $effectiveStart
            ? $this->payableSeconds(
                collect([[$effectiveStart, min($earliest, $effectiveEnd)]]),
                $effectiveStart,
                $effectiveEnd,
                $isSaturday || $dayPart !== DtrDayPartService::WHOLE_DAY,
            )
            : 0;
        $late = (int) floor($lateSeconds / 60);
        $undertimeSeconds = max(0, $unworkedSeconds - $lateSeconds);
        $undertime = (int) floor($undertimeSeconds / 60);
        $creditedWorkMinutes = max(0, $requiredMinutes - $late - $undertime);
        $earlyClockIn = $dayPart === DtrDayPartService::AFTERNOON
            ? 0
            : (int) floor(max(0, $effectiveStart - $earliest) / 60);
        $overtime = $dayPart === DtrDayPartService::MORNING
            ? 0
            : (int) floor(max(0, $latest - $effectiveEnd) / 60);
        $representative = $completed
            ->sortBy(fn (Dtr $record): string => sprintf('%s %s', $record->date_out, $record->time_out))
            ->last();

        return [
            'date' => $date,
            'day_part' => $dayPart,
            'day_count' => $dayCount,
            'schedule_start' => $this->secondsToTime($scheduleStart),
            'schedule_end' => $this->secondsToTime($scheduleEnd),
            'first_time_in' => $this->secondsToTime($earliest),
            'last_time_out' => $this->secondsToTime($latest),
            'required_minutes' => $requiredMinutes,
            'worked_minutes' => $workedMinutes,
            'credited_work_minutes' => $creditedWorkMinutes,
            'late' => $late,
            'undertime' => $undertime,
            'early_clock_in' => $earlyClockIn,
            'overtime' => $overtime,
            'overtime_status' => ($overtime >= OvertimeApprovalService::MINIMUM_MINUTES || $earlyClockIn >= OvertimeApprovalService::MINIMUM_MINUTES) ? 'Pending' : 'n/a',
            'representative' => $representative,
            'completed_records' => $completed,
        ];
    }

    /**
     * Combine the actual intervals of one assigned shift or broken-time segment.
     * The caller groups records by duty date and scheduled window first.
     *
     * @param  Collection<int, Dtr>  $records
     * @return array<string, mixed>|null
     */
    public function calculateScheduled(Collection $records): ?array
    {
        $completed = $records->filter(fn (Dtr $record): bool => $this->isScheduledSegment($record)
            && filled($record->date_in) && filled($record->time_in)
            && filled($record->date_out) && filled($record->time_out))->values();
        if ($completed->isEmpty()) {
            return null;
        }

        $first = $completed->first();
        $dutyDate = $this->dutyDate($first);
        $start = $this->timeToSeconds($first->schedule_start);
        $end = $this->timeToSeconds($first->schedule_end);
        if ($start === null || $end === null || $start === $end) {
            return null;
        }
        if ($end < $start) {
            $end += 86400;
        }

        $intervals = $completed->map(function (Dtr $record) use ($dutyDate): ?array {
            $in = $this->timeToSeconds($record->time_in);
            $out = $this->timeToSeconds($record->time_out);
            if ($in === null || $out === null) {
                return null;
            }
            $in += Carbon::parse($dutyDate)->diffInDays(Carbon::parse($record->date_in), false) * 86400;
            $out += Carbon::parse($dutyDate)->diffInDays(Carbon::parse($record->date_out), false) * 86400;

            return $out > $in ? [$in, $out] : null;
        })->filter()->values();
        if ($intervals->isEmpty()) {
            return null;
        }

        $required = (int) floor(($end - $start) / 60);
        $worked = (int) floor($this->mergedWindowSeconds($intervals, $start, $end) / 60);
        $earliest = (int) $intervals->min(fn (array $interval): int => $interval[0]);
        $latest = (int) $intervals->max(fn (array $interval): int => $interval[1]);
        $late = (int) floor(max(0, min($earliest, $end) - $start) / 60);
        // Missing scheduled time, including an internal gap, is charged once.
        $undertime = max(0, $required - $worked - $late);
        $earlyClockIn = (int) floor(max(0, $start - $earliest) / 60);
        $overtime = (int) floor(max(0, $latest - $end) / 60);
        $representative = $completed->sortBy(fn (Dtr $record): string => sprintf('%s %s', $record->date_out, $record->time_out))->last();

        return [
            'date' => $dutyDate,
            'day_part' => $this->dayPartService->normalize($first->day_part),
            'day_count' => app(DtrAttendanceUnitService::class)->scheduledDutyWeight($first),
            'schedule_start' => $first->schedule_start,
            'schedule_end' => $first->schedule_end,
            'first_time_in' => $first->time_in,
            'last_time_out' => $representative->time_out,
            'required_minutes' => $required,
            'worked_minutes' => $worked,
            'credited_work_minutes' => max(0, $required - $late - $undertime),
            'late' => $late,
            'undertime' => $undertime,
            'early_clock_in' => $earlyClockIn,
            'overtime' => $overtime,
            'overtime_status' => ($overtime >= OvertimeApprovalService::MINIMUM_MINUTES || $earlyClockIn >= OvertimeApprovalService::MINIMUM_MINUTES) ? 'Pending' : 'n/a',
            'representative' => $representative,
            'completed_records' => $completed,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function recalculateRows(array $rows): int
    {
        $keys = collect($rows)
            ->map(fn (array $row): array => [
                'payroll_period_id' => $row['payroll_period_id'] ?? null,
                'branch_id' => $row['branch_id'] ?? null,
                'fingerprint_id' => $row['fingerprint_id'] ?? null,
                'date_in' => $this->dutyDateFromFields($row),
            ])
            ->filter(fn (array $key): bool => $this->validKey($key))
            ->unique(fn (array $key): string => $this->keyString($key))
            ->values();

        $keys->each(fn (array $key) => $this->recalculateKey($key));

        return $keys->count();
    }

    public function recalculateRecord(Dtr $record): void
    {
        $this->recalculateKey($this->recordKey($record));
    }

    public function recalculateChangedRecord(Dtr $record): void
    {
        $keys = collect([
            $this->recordKey($record),
            $this->recordKey($record, true),
        ])->filter(fn (array $key): bool => $this->validKey($key))
            ->unique(fn (array $key): string => $this->keyString($key));

        $keys->each(fn (array $key) => $this->recalculateKey($key));
    }

    public function recalculatePeriod(?int $payrollPeriodId = null): int
    {
        $keys = Dtr::query()
            ->when($payrollPeriodId, fn ($query) => $query->where('payroll_period_id', $payrollPeriodId))
            ->whereNotNull('payroll_period_id')
            ->whereNotNull('branch_id')
            ->whereNotNull('fingerprint_id')
            ->whereNotNull('date_in')
            ->get(['payroll_period_id', 'branch_id', 'fingerprint_id', 'date_in', 'time_in', 'schedule_type', 'schedule_start', 'schedule_end'])
            ->map(fn (Dtr $record): array => $this->recordKey($record))
            ->unique(fn (array $key): string => $this->keyString($key))
            ->values();

        $keys->each(fn (array $key) => $this->recalculateKey($key));

        return $keys->count();
    }

    /**
     * @param  array<string, mixed>  $key
     */
    public function recalculateKey(array $key): void
    {
        if ($this->recalculating || ! $this->validKey($key)) {
            return;
        }

        $this->recalculating = true;

        try {
            $dutyDate = Carbon::parse($key['date_in'])->toDateString();
            $nextDate = Carbon::parse($dutyDate)->addDay()->toDateString();
            $records = Dtr::query()
                ->where('payroll_period_id', $key['payroll_period_id'])
                ->where('branch_id', $key['branch_id'])
                ->where('fingerprint_id', (string) $key['fingerprint_id'])
                ->where(function ($query) use ($dutyDate, $nextDate): void {
                    $query->whereDate('date_in', $dutyDate)->orWhereDate('date_in', $nextDate);
                })
                ->get()
                ->filter(fn (Dtr $record): bool => $this->dutyDate($record) === $dutyDate)
                ->values();
            $period = PayrollPeriod::query()->find($key['payroll_period_id']);
            $settings = $period
                ? PayrollCalculationSetting::forPeriod($period)
                : new PayrollCalculationSetting(PayrollCalculationSetting::DEFAULTS);

            $this->apply(
                $records,
                $settings->divisor('work_hours_per_day'),
                (int) round($settings->value('late_grace_minutes')),
            );

            if ($records->isNotEmpty() && Schema::hasTable('employee_visible_dtrs')) {
                app(DtrSynchronizationService::class)->syncAggregatedOfficialGroupToVisible($records);
            }
        } finally {
            $this->recalculating = false;
        }
    }

    /**
     * @param  Collection<int, Dtr>  $records
     */
    protected function apply(Collection $records, float $workHoursPerDay, int $lateGraceMinutes): void
    {
        $forgotten = $records->filter(fn (Dtr $record): bool => $this->isForgotToPunch($record));
        $aggregate = $this->calculate($records, $workHoursPerDay, $lateGraceMinutes);

        if (! $aggregate) {
            $forgotten->each(function (Dtr $record): void {
                $record->forceFill([
                    'late' => 0,
                    'undertime' => 0,
                    'early_clock_in' => 0,
                    'overtime' => 0,
                    'credited_early_clock_in' => 0,
                    'credited_overtime' => 0,
                    'work_hrs' => 0,
                    'credited_work_hrs' => 0,
                    'overtime_status' => 'n/a',
                    'early_clock_in_approved' => false,
                    'overtime_approved' => false,
                    'is_absent' => false,
                    'absence_minutes' => 0,
                    'day_part' => DtrDayPartService::WHOLE_DAY,
                ])->saveQuietly();
            });

        } else {
            if (! empty($aggregate['half_day_aggregates']) && is_array($aggregate['half_day_aggregates'])) {
                foreach ($aggregate['half_day_aggregates'] as $halfDayAggregate) {
                    $this->applyAggregate($halfDayAggregate);
                }
            } else {
                $this->applyAggregate($aggregate);
            }

            $forgotten->each(function (Dtr $record): void {
                $record->forceFill([
                    'late' => 0,
                    'undertime' => 0,
                    'early_clock_in' => 0,
                    'overtime' => 0,
                    'credited_early_clock_in' => 0,
                    'credited_overtime' => 0,
                    'work_hrs' => 0,
                    'credited_work_hrs' => 0,
                    'overtime_status' => 'n/a',
                    'early_clock_in_approved' => false,
                    'overtime_approved' => false,
                    'is_absent' => false,
                    'absence_minutes' => 0,
                ])->saveQuietly();
            });
        }

        $records->filter(fn (Dtr $record): bool => $this->isScheduledSegment($record))
            ->groupBy(fn (Dtr $record): string => $this->scheduledGroupKey($record))
            ->each(function (Collection $group): void {
                $scheduledAggregate = $this->calculateScheduled($group);
                if ($scheduledAggregate) {
                    $this->applyAggregate($scheduledAggregate);
                }
            });
    }

    /** @param array<string, mixed> $aggregate */
    protected function applyAggregate(array $aggregate): void
    {
        /** @var Collection<int, Dtr> $completed */
        $completed = $aggregate['completed_records'];
        /** @var Dtr $representative */
        $representative = $aggregate['representative'];
        $overtimeApproved = $completed->contains(fn (Dtr $record): bool => (bool) $record->overtime_approved);
        $earlyApproved = $completed->contains(fn (Dtr $record): bool => (bool) $record->early_clock_in_approved);
        $storedCreditedEarlyMinutes = $completed
            ->filter(fn (Dtr $record): bool => (bool) $record->early_clock_in_approved)
            ->sum(fn (Dtr $record): int => max(0, (int) $record->credited_early_clock_in));
        $approvedEarlyMinutes = $earlyApproved
            ? min((int) $aggregate['early_clock_in'], $storedCreditedEarlyMinutes)
            : 0;

        $storedCreditedOvertimeMinutes = $completed
            ->filter(fn (Dtr $record): bool => (bool) $record->overtime_approved)
            ->sum(fn (Dtr $record): int => max(
                0,
                (int) $record->credited_overtime - (int) $record->credited_early_clock_in,
            ));
        $approvedOvertimeMinutes = $overtimeApproved
            ? min(
                (int) $aggregate['overtime'],
                $storedCreditedOvertimeMinutes,
            )
            : 0;

        $overtimeRejected = $completed->contains(
            fn (Dtr $record): bool => strtolower(trim((string) $record->overtime_status)) === 'rejected',
        );
        $totalCreditedOvertime = $approvedEarlyMinutes + $approvedOvertimeMinutes;
        $earlyEligible = (int) $aggregate['early_clock_in'] >= OvertimeApprovalService::MINIMUM_MINUTES;
        $overtimeEligible = (int) $aggregate['overtime'] >= OvertimeApprovalService::MINIMUM_MINUTES;
        $hasEligibleOvertime = $earlyEligible || $overtimeEligible;
        $allEligibleOvertimeApproved = (! $earlyEligible || $earlyApproved)
            && (! $overtimeEligible || $overtimeApproved);

        $regularBounds = $this->resolveRegularScheduleBounds($completed);

        $completed->each(function (Dtr $record) use ($regularBounds): void {
            $segmentAttributes = [];
            if (
                $regularBounds !== null
                && $this->dayPartService->isRegularScheduleType($record->schedule_type)
                && filled($record->date_in)
                && ! Carbon::parse($record->date_in)->isWeekend()
            ) {
                $dateStr = Carbon::parse($record->date_in)->toDateString();
                $fullStartStr = $this->secondsToTime($regularBounds[0]);
                $fullEndStr = $this->secondsToTime($regularBounds[1]);
                $segPart = $this->dayPartService->classifyRegularPunch(
                    dateIn: $dateStr,
                    timeIn: (string) $record->time_in,
                    dateOut: Carbon::parse($record->date_out)->toDateString(),
                    timeOut: (string) $record->time_out,
                    scheduleStart: $fullStartStr,
                    scheduleEnd: $fullEndStr,
                    scheduleType: (string) $record->schedule_type,
                );
                if (in_array($segPart, [DtrDayPartService::MORNING, DtrDayPartService::AFTERNOON, DtrDayPartService::WHOLE_DAY], true)) {
                    [$segStart, $segEnd] = $this->dayPartService->scheduleWindow($dateStr, $fullStartStr, $fullEndStr, $segPart);
                    $segmentAttributes = [
                        'day_part' => $segPart,
                        'schedule_start' => $segStart,
                        'schedule_end' => $segEnd,
                    ];
                }
            }

            $record->forceFill([
                ...$segmentAttributes,
                'late' => 0,
                'undertime' => 0,
                'early_clock_in' => 0,
                'overtime' => 0,
                'credited_early_clock_in' => 0,
                'credited_overtime' => 0,
                'work_hrs' => 0,
                'credited_work_hrs' => 0,
                'overtime_status' => 'n/a',
                'early_clock_in_approved' => false,
                'overtime_approved' => false,
                'is_absent' => false,
                'absence_minutes' => 0,
            ])->saveQuietly();
        });

        $representative->forceFill([
            'schedule_start' => $aggregate['schedule_start'],
            'schedule_end' => $aggregate['schedule_end'],
            'day_part' => $aggregate['day_part'],
            'late' => $aggregate['late'],
            'undertime' => $aggregate['undertime'],
            'early_clock_in' => $aggregate['early_clock_in'],
            'overtime' => $aggregate['overtime'],
            'credited_early_clock_in' => $approvedEarlyMinutes,
            'credited_overtime' => $totalCreditedOvertime,
            'work_hrs' => $aggregate['credited_work_minutes'] + $aggregate['early_clock_in'] + $aggregate['overtime'],
            'credited_work_hrs' => $aggregate['credited_work_minutes']
                + $totalCreditedOvertime,
            'overtime_status' => $hasEligibleOvertime
                ? ($allEligibleOvertimeApproved ? 'Approved' : ($overtimeRejected ? 'Rejected' : 'Pending'))
                : 'n/a',
            'early_clock_in_approved' => $earlyApproved,
            'overtime_approved' => $overtimeApproved,
            'is_absent' => false,
            'absence_minutes' => 0,
        ])->saveQuietly();
    }

    /**
     * Resolve full-day regular schedule bounds [startSeconds, endSeconds] from completed records and branch metadata.
     *
     * @param  Collection<int, Dtr>  $completed
     * @return array{0:int, 1:int}|null
     */
    protected function resolveRegularScheduleBounds(Collection $completed): ?array
    {
        $scheduleStarts = $completed
            ->map(fn (Dtr $record): ?int => $this->timeToSeconds($record->schedule_start))
            ->filter(fn (?int $seconds): bool => $seconds !== null);
        $scheduleEnds = $completed
            ->map(fn (Dtr $record): ?int => $this->timeToSeconds($record->schedule_end))
            ->filter(fn (?int $seconds): bool => $seconds !== null);

        if ($scheduleStarts->isEmpty() || $scheduleEnds->isEmpty()) {
            return null;
        }

        $scheduleStart = (int) $scheduleStarts->min();
        $scheduleEnd = (int) $scheduleEnds->max();

        $first = $completed->first();
        $date = Carbon::parse($first->date_in);

        if (! $date->isSaturday() && ($scheduleEnd <= 12 * 3600 || $scheduleStart >= 13 * 3600)) {
            $branchStart = null;
            $branchEnd = null;

            if ($first->relationLoaded('branch') && $first->branch) {
                $branchStart = $this->timeToSeconds($first->branch->reg_sched_start);
                $branchEnd = $this->timeToSeconds($first->branch->reg_sched_end);
            } elseif (filled($first->branch_id) && Schema::hasTable('branches')) {
                $branch = Branch::query()->find($first->branch_id);
                if ($branch) {
                    $branchStart = $this->timeToSeconds($branch->reg_sched_start);
                    $branchEnd = $this->timeToSeconds($branch->reg_sched_end);
                }
            }

            if ($scheduleEnd <= 12 * 3600) {
                $scheduleEnd = ($branchEnd !== null && $branchEnd > 13 * 3600) ? $branchEnd : 17 * 3600;
            }

            if ($scheduleStart >= 13 * 3600) {
                $scheduleStart = ($branchStart !== null && $branchStart < 12 * 3600) ? $branchStart : 8 * 3600;
            }
        }

        return $scheduleEnd > $scheduleStart ? [$scheduleStart, $scheduleEnd] : null;
    }

    /**
     * Partition completed regular records into morning, afternoon, or cross-noon (whole_day) buckets.
     *
     * @param  Collection<int, Dtr>  $completed
     * @return array{morning: Collection<int, Dtr>, afternoon: Collection<int, Dtr>, has_whole_day: bool}
     */
    protected function partitionRegularRecords(
        Collection $completed,
        string $date,
        int $scheduleStart,
        int $scheduleEnd,
        bool $isSaturday,
    ): array {
        if ($isSaturday) {
            return [
                'morning' => collect(),
                'afternoon' => collect(),
                'has_whole_day' => true,
            ];
        }

        $fullStartStr = $this->secondsToTime($scheduleStart);
        $fullEndStr = $this->secondsToTime($scheduleEnd);
        $morning = collect();
        $afternoon = collect();
        $hasWholeDay = false;

        foreach ($completed as $record) {
            $part = $this->dayPartService->classifyRegularPunch(
                dateIn: $date,
                timeIn: (string) $record->time_in,
                dateOut: Carbon::parse($record->date_out)->toDateString(),
                timeOut: (string) $record->time_out,
                scheduleStart: $fullStartStr,
                scheduleEnd: $fullEndStr,
                scheduleType: (string) $record->schedule_type,
            );

            if ($part === DtrDayPartService::MORNING) {
                $morning->push($record);
            } elseif ($part === DtrDayPartService::AFTERNOON) {
                $afternoon->push($record);
            } elseif ($part === DtrDayPartService::WHOLE_DAY) {
                $hasWholeDay = true;
            }
        }

        return [
            'morning' => $morning,
            'afternoon' => $afternoon,
            'has_whole_day' => $hasWholeDay || ($morning->isEmpty() && $afternoon->isEmpty()),
        ];
    }

    /**
     * Calculate aggregated attendance metrics for a single half-day window (Morning 08:00-12:00 or Afternoon 13:00-end).
     *
     * @param  Collection<int, Dtr>  $partRecords
     * @return array<string, mixed>|null
     */
    protected function calculateHalfDayWindow(
        Collection $partRecords,
        string $dayPart,
        string $date,
        int $windowStart,
        int $windowEnd,
    ): ?array {
        if ($partRecords->isEmpty() || $windowEnd <= $windowStart) {
            return null;
        }

        $intervals = $partRecords
            ->map(function (Dtr $record): ?array {
                $start = $this->timeToSeconds($record->time_in);
                $end = $this->timeToSeconds($record->time_out);

                return $start !== null && $end !== null && $end > $start
                    ? [$start, $end]
                    : null;
            })
            ->filter()
            ->values();

        if ($intervals->isEmpty()) {
            return null;
        }

        $capacitySeconds = $windowEnd - $windowStart;
        $requiredMinutes = (int) floor($capacitySeconds / 60);
        $workedSeconds = $this->mergedWindowSeconds($intervals, $windowStart, $windowEnd);
        $workedMinutes = (int) floor($workedSeconds / 60);
        $unworkedSeconds = max(0, $capacitySeconds - $workedSeconds);
        $earliest = (int) $intervals->min(fn (array $interval): int => $interval[0]);
        $latest = (int) $intervals->max(fn (array $interval): int => $interval[1]);

        $lateSeconds = $earliest > $windowStart
            ? max(0, min($earliest, $windowEnd) - $windowStart)
            : 0;
        $late = (int) floor($lateSeconds / 60);
        $undertimeSeconds = max(0, $unworkedSeconds - $lateSeconds);
        $undertime = (int) floor($undertimeSeconds / 60);
        $creditedWorkMinutes = max(0, $requiredMinutes - $late - $undertime);

        $earlyClockIn = $dayPart === DtrDayPartService::AFTERNOON
            ? 0
            : (int) floor(max(0, $windowStart - $earliest) / 60);
        $overtime = $dayPart === DtrDayPartService::MORNING
            ? 0
            : (int) floor(max(0, $latest - $windowEnd) / 60);

        $representative = $partRecords
            ->sortBy(fn (Dtr $record): string => sprintf('%s %s', $record->date_out, $record->time_out))
            ->last();

        return [
            'date' => $date,
            'day_part' => $dayPart,
            'day_count' => 0.5,
            'schedule_start' => $this->secondsToTime($windowStart),
            'schedule_end' => $this->secondsToTime($windowEnd),
            'first_time_in' => $this->secondsToTime($earliest),
            'last_time_out' => $this->secondsToTime($latest),
            'required_minutes' => $requiredMinutes,
            'worked_minutes' => $workedMinutes,
            'credited_work_minutes' => $creditedWorkMinutes,
            'late' => $late,
            'undertime' => $undertime,
            'early_clock_in' => $earlyClockIn,
            'overtime' => $overtime,
            'overtime_status' => ($overtime >= OvertimeApprovalService::MINIMUM_MINUTES || $earlyClockIn >= OvertimeApprovalService::MINIMUM_MINUTES) ? 'Pending' : 'n/a',
            'representative' => $representative,
            'completed_records' => $partRecords,
        ];
    }

    /**
     * @param  Collection<int, Dtr>  $records
     * @return Collection<int, Dtr>
     */
    protected function completedRegularRecords(Collection $records): Collection
    {
        return $records
            ->reject(fn (Dtr $record): bool => (bool) $record->is_absent && ! $this->isForgotToPunch($record))
            ->reject(fn (Dtr $record): bool => $record->day_part === DtrDayPartService::UNCLASSIFIED)
            ->filter(fn (Dtr $record): bool => $this->dayPartService->isRegularScheduleType($record->schedule_type))
            ->filter(fn (Dtr $record): bool => filled($record->date_in)
                && filled($record->time_in)
                && filled($record->date_out)
                && filled($record->time_out)
                && Carbon::parse($record->date_in)->isSameDay(Carbon::parse($record->date_out)))
            ->values();
    }

    protected function isForgotToPunch(Dtr $record): bool
    {
        return str($record->schedule_type ?? '')->lower()->contains('forgot');
    }

    /**
     * @param  Collection<int, array{0:int, 1:int}>  $intervals
     */
    protected function payableSeconds(Collection $intervals, int $start, int $end, bool $skipLunchDeduction): int
    {
        if ($end <= $start) {
            return 0;
        }

        if ($skipLunchDeduction) {
            return $this->mergedWindowSeconds($intervals, $start, $end);
        }

        return $this->mergedWindowSeconds($intervals, $start, min($end, 12 * 3600))
            + $this->mergedWindowSeconds($intervals, max($start, 13 * 3600), $end);
    }

    protected function partCapacitySeconds(string $dayPart, int $start, int $end, bool $isSaturday): int
    {
        $intervals = collect([[$start, $end]]);

        return match ($dayPart) {
            DtrDayPartService::MORNING => $this->mergedWindowSeconds($intervals, $start, min($end, 12 * 3600)),
            DtrDayPartService::AFTERNOON => $this->mergedWindowSeconds($intervals, max($start, 13 * 3600), $end),
            DtrDayPartService::WHOLE_DAY => $this->payableSeconds($intervals, $start, $end, $isSaturday),
            default => 0,
        };
    }

    /**
     * @param  Collection<int, array{0:int, 1:int}>  $intervals
     */
    protected function mergedWindowSeconds(Collection $intervals, int $windowStart, int $windowEnd): int
    {
        if ($windowEnd <= $windowStart) {
            return 0;
        }

        $clipped = $intervals
            ->map(fn (array $interval): array => [
                max($interval[0], $windowStart),
                min($interval[1], $windowEnd),
            ])
            ->filter(fn (array $interval): bool => $interval[1] > $interval[0])
            ->sortBy(fn (array $interval): string => sprintf('%010d-%010d', $interval[0], $interval[1]))
            ->values();

        if ($clipped->isEmpty()) {
            return 0;
        }

        [$currentStart, $currentEnd] = $clipped->first();
        $total = 0;

        foreach ($clipped->slice(1) as [$start, $end]) {
            if ($start <= $currentEnd) {
                $currentEnd = max($currentEnd, $end);

                continue;
            }

            $total += $currentEnd - $currentStart;
            $currentStart = $start;
            $currentEnd = $end;
        }

        return $total + $currentEnd - $currentStart;
    }

    protected function timeToSeconds(mixed $time): ?int
    {
        if (blank($time)) {
            return null;
        }

        $parts = array_map('intval', explode(':', (string) $time));

        if (count($parts) < 2) {
            return null;
        }

        return $parts[0] * 3600 + $parts[1] * 60 + ($parts[2] ?? 0);
    }

    protected function secondsToTime(int $seconds): string
    {
        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    protected function isScheduledSegment(Dtr $record): bool
    {
        $type = preg_replace('/[^a-z0-9]/', '', strtolower((string) $record->schedule_type));

        return (bool) preg_match('/^(shift[123]|brkn[12]|brokenshift[12]|saturday|wfh)$/', $type)
            && filled($record->schedule_start) && filled($record->schedule_end);
    }

    protected function scheduledGroupKey(Dtr $record): string
    {
        $type = preg_replace('/[^a-z0-9]/', '', strtolower((string) $record->schedule_type));

        return implode('|', [$type, (string) $record->schedule_start, (string) $record->schedule_end]);
    }

    protected function dutyDate(Dtr $record): ?string
    {
        return $this->dutyDateFromFields($record->getAttributes());
    }

    /** @param array<string, mixed> $row */
    protected function dutyDateFromFields(array $row): ?string
    {
        if (blank($row['date_in'] ?? null)) {
            return null;
        }

        $date = Carbon::parse($row['date_in'])->startOfDay();
        $type = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($row['schedule_type'] ?? $row['sched'] ?? '')));
        $start = $this->timeToSeconds($row['schedule_start'] ?? $row['sched_start'] ?? null);
        $end = $this->timeToSeconds($row['schedule_end'] ?? $row['sched_end'] ?? null);
        $in = $this->timeToSeconds($row['time_in'] ?? null);

        if (str_starts_with($type, 'shift') && $start !== null && $end !== null
            && $end < $start && $in !== null && $in < $end) {
            $date->subDay();
        }

        return $date->toDateString();
    }

    /**
     * @return array<string, mixed>
     */
    protected function recordKey(Dtr $record, bool $original = false): array
    {
        $value = fn (string $key): mixed => $original ? $record->getOriginal($key) : $record->{$key};

        return [
            'payroll_period_id' => $value('payroll_period_id'),
            'branch_id' => $value('branch_id'),
            'fingerprint_id' => $value('fingerprint_id'),
            'date_in' => $this->dutyDateFromFields([
                'date_in' => $value('date_in'),
                'time_in' => $value('time_in'),
                'schedule_type' => $value('schedule_type'),
                'schedule_start' => $value('schedule_start'),
                'schedule_end' => $value('schedule_end'),
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $key
     */
    protected function validKey(array $key): bool
    {
        return filled($key['payroll_period_id'] ?? null)
            && filled($key['branch_id'] ?? null)
            && filled($key['fingerprint_id'] ?? null)
            && filled($key['date_in'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $key
     */
    protected function keyString(array $key): string
    {
        return implode('|', [
            $key['payroll_period_id'] ?? '',
            $key['branch_id'] ?? '',
            $key['fingerprint_id'] ?? '',
            filled($key['date_in'] ?? null) ? Carbon::parse($key['date_in'])->toDateString() : '',
        ]);
    }
}
