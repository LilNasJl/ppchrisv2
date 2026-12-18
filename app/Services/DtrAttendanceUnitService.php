<?php

namespace App\Services;

use App\Models\Dtr;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DtrAttendanceUnitService
{
    /**
     * Keep Saturday's three-hour absence separate from full weekday absence days.
     * Multiple rows for one date/day-part are counted only once.
     *
     * @param  Collection<int, Dtr>  $records
     * @return array{weekday_days:float,saturday_hours:int}
     */
    public function absenceBreakdown(Collection $records): array
    {
        $absenceRecords = $records
            ->filter(fn (Dtr $record): bool => (bool) $record->is_absent
                || strcasecmp(trim((string) $record->schedule_type), 'Absent') === 0)
            ->reject(fn (Dtr $record): bool => filled($record->leave_id)
                || $record->entry_source === DtrDayPartService::SOURCE_LEAVE
                || $this->isEffectiveHoliday($record))
            ->filter(fn (Dtr $record): bool => filled($record->date_in));

        $weekdayDays = 0.0;
        $saturdayHours = 0;
        foreach ($absenceRecords->groupBy(fn (Dtr $record): string => $this->dutyDate($record)) as $date => $dateRecords) {
            if (Carbon::parse($date)->isSaturday()) {
                $saturdayHours += 3;

                continue;
            }

            $parts = $dateRecords
                ->map(fn (Dtr $record): string => app(DtrDayPartService::class)->normalize($record->day_part))
                ->unique();
            $weekdayDays += $parts->contains(DtrDayPartService::WHOLE_DAY)
                ? 1.0
                : min(1.0, $parts->count() * 0.5);
        }

        return ['weekday_days' => $weekdayDays, 'saturday_hours' => $saturdayHours];
    }

    public function recordAbsenceMinutes(Dtr $record): int
    {
        if (! ((bool) $record->is_absent || strcasecmp(trim((string) $record->schedule_type), 'Absent') === 0)
            || filled($record->leave_id)
            || $record->entry_source === DtrDayPartService::SOURCE_LEAVE
            || $this->isEffectiveHoliday($record)
            || blank($record->date_in)) {
            return 0;
        }

        if (Carbon::parse($record->date_in)->isSaturday()) {
            return 180;
        }

        return max(0, (int) ($record->absence_minutes
            ?: app(DtrDayPartService::class)->absenceMinutes(
                (string) $record->date_in,
                $record->day_part,
            )));
    }

    /**
     * Distinct dates with an effective absence, excluding leave-covered rows.
     *
     * @param  Collection<int, Dtr>  $records
     */
    public function absenceDays(Collection $records): int
    {
        return $records
            ->filter(fn (Dtr $record): bool => (bool) $record->is_absent
                || strcasecmp(trim((string) $record->schedule_type), 'Absent') === 0)
            ->reject(fn (Dtr $record): bool => filled($record->leave_id)
                || $record->entry_source === DtrDayPartService::SOURCE_LEAVE
                || $this->isEffectiveHoliday($record))
            ->filter(fn (Dtr $record): bool => filled($record->date_in))
            ->unique(fn (Dtr $record): string => $this->dutyDate($record))
            ->count();
    }

    protected function isEffectiveHoliday(Dtr $record): bool
    {
        return (bool) $record->is_holiday && ! (bool) $record->holiday_excluded;
    }

    /**
     * Calendar attendance days, capped at one workday per date.
     *
     * @param  Collection<int, Dtr>  $records
     */
    public function attendanceDays(Collection $records): float
    {
        return (float) $this->payableRecords($records)
            ->groupBy(fn (Dtr $record): string => $this->dutyDate($record))
            ->sum(function (Collection $dateRecords): float {
                $regularUnits = $this->regularUnits($dateRecords);
                $brokenUnits = $this->brokenUnits($dateRecords);
                $saturdayUnits = $this->saturdayUnits($dateRecords);

                $shiftUnits = $dateRecords
                    ->filter(fn (Dtr $record): bool => $this->isShift($record))
                    ->groupBy(fn (Dtr $record): string => $this->shiftKey($record))
                    ->sum(fn (Collection $shiftRecords): float => $this->evaluateShiftRecords($shiftRecords));

                $otherUnits = $dateRecords
                    ->reject(fn (Dtr $record): bool => $this->isShift($record))
                    ->reject(fn (Dtr $record): bool => $this->isRegular($record))
                    ->reject(fn (Dtr $record): bool => $this->isSaturday($record))
                    ->reject(fn (Dtr $record): bool => $this->brokenSegment($record) !== null)
                    ->sum(fn (Dtr $record): float => $this->recordAttendanceUnits($record));

                return min(1.0, $regularUnits + $brokenUnits + $saturdayUnits + $shiftUnits + $otherUnits);
            });
    }

    /**
     * Pay units for daily-rate employees. A split shift is one payable shift;
     * distinct assigned shifts and broken-time segments retain their units.
     *
     * @param  Collection<int, Dtr>  $records
     */
    public function dailyRatePayUnits(Collection $records): float
    {
        return (float) $this->payableRecords($records)
            ->groupBy(fn (Dtr $record): string => $this->dutyDate($record))
            ->sum(function (Collection $dateRecords): float {
                $regularUnits = $this->regularUnits($dateRecords);
                $brokenUnits = $this->brokenUnits($dateRecords);
                $saturdayUnits = $this->saturdayUnits($dateRecords);

                $shiftUnits = $dateRecords
                    ->filter(fn (Dtr $record): bool => $this->isShift($record))
                    ->groupBy(fn (Dtr $record): string => $this->shiftKey($record))
                    ->sum(fn (Collection $shiftRecords): float => $this->evaluateShiftRecords($shiftRecords));

                $otherUnits = $dateRecords
                    ->reject(fn (Dtr $record): bool => $this->isShift($record))
                    ->reject(fn (Dtr $record): bool => $this->isRegular($record))
                    ->reject(fn (Dtr $record): bool => $this->isSaturday($record))
                    ->reject(fn (Dtr $record): bool => $this->brokenSegment($record) !== null)
                    ->sum(fn (Dtr $record): float => $this->recordAttendanceUnits($record));

                return $regularUnits + $brokenUnits + $saturdayUnits + $shiftUnits + $otherUnits;
            });
    }

    public function dayPartForRecord(Dtr $record): string
    {
        if (! $this->isRegular($record)) {
            return app(DtrDayPartService::class)->normalize($record->day_part);
        }

        if (filled($record->date_in) && filled($record->time_in) && filled($record->date_out) && filled($record->time_out)) {
            $normalizedStored = app(DtrDayPartService::class)->normalize($record->day_part);

            if ($normalizedStored === DtrDayPartService::WHOLE_DAY && $record->credited_work_hrs !== null) {
                $actualIn = Carbon::parse("{$record->date_in} {$record->time_in}");
                $actualOut = Carbon::parse("{$record->date_out} {$record->time_out}");
                $rawSpanMinutes = $actualOut->greaterThan($actualIn) ? (int) $actualIn->diffInMinutes($actualOut) : 0;

                if ((int) $record->credited_work_hrs > $rawSpanMinutes + 60) {
                    return DtrDayPartService::WHOLE_DAY;
                }
            }

            return app(DtrDayPartService::class)->classifyRegularPunch(
                dateIn: (string) $record->date_in,
                timeIn: (string) $record->time_in,
                dateOut: (string) $record->date_out,
                timeOut: (string) $record->time_out,
                scheduleStart: (string) $record->schedule_start,
                scheduleEnd: (string) $record->schedule_end,
                scheduleType: (string) $record->schedule_type,
            );
        }

        return app(DtrDayPartService::class)->normalize($record->day_part);
    }

    public function recordAttendanceUnits(Dtr $record): float
    {
        if (filled($record->leave_id)
            || $record->entry_source === DtrDayPartService::SOURCE_LEAVE
            || strcasecmp(trim((string) $record->schedule_type), 'Leave') === 0) {
            $dayPart = app(DtrDayPartService::class)->normalize($record->day_part);

            return in_array($dayPart, [DtrDayPartService::MORNING, DtrDayPartService::AFTERNOON], true) ? 0.5 : 1.0;
        }

        if ($this->payableRecords(collect([$record]))->isEmpty()) {
            return 0.0;
        }

        $dutyWeight = $this->scheduledDutyWeight($record);

        if (filled($record->time_in) && filled($record->time_out) && $record->credited_work_hrs !== null) {
            $creditedMinutes = (int) $record->credited_work_hrs;

            if ($dutyWeight >= 1.0) {
                if ($creditedMinutes >= 360) {
                    return 1.0;
                }
                if ($creditedMinutes >= 180) {
                    return 0.5;
                }

                return 0.0;
            }

            return $creditedMinutes >= 100 ? 0.5 : 0.0;
        }

        return $dutyWeight;
    }

    public function scheduledDutyWeight(Dtr $record): float
    {
        if ($this->isSaturday($record)) {
            return 0.5;
        }

        if ($this->brokenSegment($record) !== null) {
            return 0.5;
        }

        if ($this->isRegular($record)) {
            return match ($this->dayPartForRecord($record)) {
                DtrDayPartService::MORNING, DtrDayPartService::AFTERNOON => 0.5,
                DtrDayPartService::UNCLASSIFIED => 0.0,
                default => 1.0,
            };
        }

        if (filled($record->schedule_start) && filled($record->schedule_end)) {
            $date = $record->date_in ?: '2026-01-01';
            $start = Carbon::parse("{$date} {$record->schedule_start}");
            $end = Carbon::parse("{$date} {$record->schedule_end}");
            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();
            }
            if ($start->diffInMinutes($end) <= 270) {
                return 0.5;
            }
        }

        return 1.0;
    }

    /**
     * Determine whether a completed split-punch segment has already been merged into a sibling
     * representative row on the same duty date / shift window so UI tables do not double-display day counts.
     *
     * @param  Collection<int, Dtr>  $contextRecords
     */
    public function isMergedContinuationSegment(Dtr $record, Collection $contextRecords): bool
    {
        if (
            (bool) $record->is_absent
            || filled($record->leave_id)
            || blank($record->date_in)
            || blank($record->time_in)
            || blank($record->date_out)
            || blank($record->time_out)
            || (int) ($record->work_hrs ?? 0) > 0
            || (int) ($record->credited_work_hrs ?? 0) > 0
            || $this->payableRecords(collect([$record]))->isEmpty()
        ) {
            return false;
        }

        $targetDutyDate = $this->dutyDate($record);
        $recordPart = $this->dayPartForRecord($record);
        $recordBroken = $this->brokenSegment($record);
        $recordIsRegular = $this->isRegular($record);
        $recordIsShift = $this->isShift($record);
        $recordIsSaturday = $this->isSaturday($record);

        return $this->payableRecords($contextRecords)
            ->contains(function (Dtr $other) use (
                $record,
                $targetDutyDate,
                $recordPart,
                $recordBroken,
                $recordIsRegular,
                $recordIsShift,
                $recordIsSaturday,
            ): bool {
                if ($other === $record || ($record->exists && $other->exists && (int) $other->getKey() === (int) $record->getKey())) {
                    return false;
                }

                if ($this->dutyDate($other) !== $targetDutyDate) {
                    return false;
                }

                $otherHasAggregatedHours = (int) ($other->work_hrs ?? 0) > 0
                    || (int) ($other->credited_work_hrs ?? 0) > 0;
                if (! $otherHasAggregatedHours) {
                    return false;
                }

                if ($recordIsRegular && $this->isRegular($other)) {
                    $otherPart = $this->dayPartForRecord($other);

                    return $otherPart === DtrDayPartService::WHOLE_DAY || $otherPart === $recordPart;
                }

                if ($recordIsShift && $this->isShift($other)) {
                    return $this->shiftKey($other) === $this->shiftKey($record);
                }

                if ($recordBroken !== null && $this->brokenSegment($other) !== null) {
                    return $this->brokenSegment($other) === $recordBroken;
                }

                if ($recordIsSaturday && $this->isSaturday($other)) {
                    return true;
                }

                return false;
            });
    }

    public function rawPunchSpanMinutes(Dtr $record): int
    {
        if (blank($record->date_in) || blank($record->time_in) || blank($record->date_out) || blank($record->time_out)) {
            return 0;
        }

        $start = Carbon::parse("{$record->date_in} {$record->time_in}");
        $end = Carbon::parse("{$record->date_out} {$record->time_out}");
        if ($end->lessThan($start)) {
            $end->addDay();
        }

        return max(0, (int) $start->diffInMinutes($end));
    }

    protected function evaluateShiftRecords(Collection $shiftRecords): float
    {
        $hasPunches = $shiftRecords->contains(
            fn (Dtr $record): bool => filled($record->time_in) && filled($record->time_out) && $record->credited_work_hrs !== null,
        );

        if (! $hasPunches) {
            return 1.0;
        }

        $totalCredited = (int) $shiftRecords->sum('credited_work_hrs');
        if ($totalCredited >= 360) {
            return 1.0;
        }
        if ($totalCredited >= 180) {
            return 0.5;
        }

        return 0.0;
    }

    /**
     * @param  Collection<int, Dtr>  $records
     */
    protected function payableRecords(Collection $records): Collection
    {
        return $records
            ->reject(fn (Dtr $record): bool => (bool) $record->is_absent)
            ->reject(fn (Dtr $record): bool => filled($record->leave_id))
            ->reject(fn (Dtr $record): bool => in_array($record->entry_source, [
                DtrDayPartService::SOURCE_LEAVE,
                DtrDayPartService::SOURCE_ABSENCE,
            ], true))
            ->reject(function (Dtr $record): bool {
                $scheduleType = Str::lower(trim((string) $record->schedule_type));

                return in_array($scheduleType, ['absent', 'leave', 'overtime', 'forgot to punch', 'holiday'], true);
            })
            ->filter(fn (Dtr $record): bool => filled($record->date_in))
            ->values();
    }

    /**
     * @param  Collection<int, Dtr>  $records
     */
    protected function brokenUnits(Collection $records): float
    {
        $segments = $records
            ->map(fn (Dtr $record): ?string => $this->brokenSegment($record))
            ->filter()
            ->unique()
            ->count();

        return min(1.0, $segments * 0.5);
    }

    /**
     * A Saturday schedule represents the company's three-hour half day.
     * Duplicate rows on the same date must not add another half day.
     *
     * @param  Collection<int, Dtr>  $records
     */
    protected function saturdayUnits(Collection $records): float
    {
        return $records->contains(fn (Dtr $record): bool => $this->isSaturday($record))
            ? 0.5
            : 0.0;
    }

    protected function regularUnits(Collection $records): float
    {
        $regularRecords = $records->filter(fn (Dtr $record): bool => $this->isRegular($record));
        if ($regularRecords->isEmpty()) {
            return 0.0;
        }

        $parts = $regularRecords
            ->map(fn (Dtr $record): string => $this->dayPartForRecord($record))
            ->values();

        if ($parts->contains(DtrDayPartService::WHOLE_DAY)) {
            $wholeRecords = $regularRecords->filter(
                fn (Dtr $record): bool => $this->dayPartForRecord($record) === DtrDayPartService::WHOLE_DAY,
            );
            $hasPunches = $wholeRecords->contains(
                fn (Dtr $record): bool => filled($record->time_in) && filled($record->time_out) && $record->credited_work_hrs !== null,
            );
            if ($hasPunches) {
                $totalCredited = (int) $wholeRecords->sum('credited_work_hrs');
                if ($totalCredited >= 360) {
                    return 1.0;
                }
                if ($totalCredited >= 180) {
                    return 0.5;
                }

                return 0.0;
            }

            return 1.0;
        }

        return min(1.0, $parts
            ->filter(fn (string $part): bool => in_array($part, [
                DtrDayPartService::MORNING,
                DtrDayPartService::AFTERNOON,
            ], true))
            ->unique()
            ->count() * 0.5);
    }

    protected function isRegular(Dtr $record): bool
    {
        return app(DtrDayPartService::class)->isRegularScheduleType($record->schedule_type);
    }

    protected function isSaturday(Dtr $record): bool
    {
        $scheduleType = Str::of((string) $record->schedule_type)
            ->lower()
            ->replace([' ', '_', '-'], '')
            ->toString();

        return in_array($scheduleType, ['saturday', 'wfh'], true);
    }

    protected function isShift(Dtr $record): bool
    {
        return (bool) preg_match('/^shift[123]$/', preg_replace('/[^a-z0-9]/', '', strtolower((string) $record->schedule_type)));
    }

    protected function shiftKey(Dtr $record): string
    {
        return implode('|', [
            (string) $record->branch_id,
            preg_replace('/[^a-z0-9]/', '', strtolower((string) $record->schedule_type)),
            (string) $record->schedule_start,
            (string) $record->schedule_end,
        ]);
    }

    protected function dutyDate(Dtr $record): string
    {
        $date = Carbon::parse($record->date_in)->startOfDay();
        if ($this->isShift($record) && filled($record->schedule_start)
            && filled($record->schedule_end) && filled($record->time_in)
            && strcmp((string) $record->schedule_end, (string) $record->schedule_start) < 0
            && strcmp((string) $record->time_in, (string) $record->schedule_end) < 0) {
            $date->subDay();
        }

        return $date->toDateString();
    }

    protected function brokenSegment(Dtr $record): ?string
    {
        $scheduleType = Str::of((string) $record->schedule_type)
            ->lower()
            ->replace([' ', '_', '-'], '')
            ->toString();

        if (! str_contains($scheduleType, 'broken') && ! str_contains($scheduleType, 'brkn')) {
            return null;
        }

        if (str_contains($scheduleType, '1')) {
            return 'broken1';
        }

        if (str_contains($scheduleType, '2')) {
            return 'broken2';
        }

        return 'broken-'.($record->getKey() ?: spl_object_id($record));
    }
}
