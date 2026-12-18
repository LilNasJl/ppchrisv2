<?php

namespace App\Services;

use App\Models\ActionHistory;
use App\Models\Branch;
use App\Models\Dtr;
use App\Models\DtrChangeRequest;
use App\Models\Employee;
use App\Models\EmployeeVisibleDtr;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\PayrollPeriod;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Firmware supplies candidates, not authority to deduct leave or holiday pay. */
class AutomaticAbsenceService
{
    public const SOURCE = 'auto_absence';

    public function calculation(array $data, ?Employee $employee = null): array
    {
        $resolvedHoliday = filled($data['date_in'] ?? null)
            ? app(HolidayEntitlementService::class)->resolveForEmployeeDate(
                $employee,
                (string) $data['date_in'],
                isset($data['branch_id']) ? (int) $data['branch_id'] : ($employee?->branch_id ? (int) $employee->branch_id : null),
            )
            : ['holiday' => null, 'excluded' => false];

        $isApplicableHoliday = $resolvedHoliday['holiday'] !== null && ! $resolvedHoliday['excluded'];

        return [
            'schedule_type' => $isApplicableHoliday ? 'Holiday' : 'Absent',
            'entry_source' => self::SOURCE,
            'day_part' => $data['day_part'],
            'is_absent' => ! $isApplicableHoliday,
            'absence_minutes' => $isApplicableHoliday
                ? 0
                : app(DtrDayPartService::class)->absenceMinutes($data['date_in'], $data['day_part']),
            'work_hrs' => 0, 'credited_work_hrs' => 0,
            'late' => 0, 'undertime' => 0, 'overtime' => 0, 'early_clock_in' => 0,
            'credited_overtime' => 0, 'credited_early_clock_in' => 0,
            'early_clock_in_approved' => false, 'overtime_approved' => false,
        ];
    }

    public function assessCandidate(array $data, ?Employee $employee): array
    {
        $leaves = $employee && $data['day_part'] === 'whole_day'
            ? $this->leavesForDate($employee, $data['date_in']) : collect();

        return [$data, $this->exclusionReason($data, $employee, $leaves)];
    }

    public function exclusionReason(array $data, ?Employee $employee, ?Collection $leaves = null): ?string
    {
        if ($data['day_part'] !== 'whole_day') {
            return 'Legacy half-day absence ignored. Actual half-day duty already determines the missing-half deduction.';
        }
        $period = PayrollPeriod::query()->lockForUpdate()->find($data['payroll_period_id']);
        if (! $period || $period->is_locked) {
            throw new \DomainException('Automatic absence cannot change a locked payroll period.');
        }
        $employee = $employee ? Employee::query()->lockForUpdate()->find($employee->id) : null;
        if (! $employee || $employee->hasEndedEmployment() || (int) $employee->branch_id !== (int) $data['branch_id']) {
            return 'No unique active employee in this branch.';
        }
        if ($employee->schedule_type !== 'regular') {
            return 'Employee is not on the HRIS regular schedule.';
        }
        if (app(PayrollCalculator::class)->isEmployeePayrollExcluded($period, $employee)) {
            return 'Employee or branch is excluded from this payroll period.';
        }
        $date = Carbon::parse($data['date_in']);
        if ($date->isSunday()) {
            return 'Sunday/rest day is excluded from automatic absence.';
        }
        if ($date->isSaturday() && ($data['schedule_start'] !== '08:00:00' || $data['schedule_end'] !== '11:00:00')) {
            return 'Saturday absence requires the regular 08:00-11:00 workday.';
        }
        if ($date->isSaturday() && app(SaturdayWfhPolicyService::class)->isApprovedWfh($employee, $data['date_in'])) {
            return 'Saturday WFH is assigned to this employee; a biometric punch is not required.';
        }
        if (! $employee->hired_date || $date->lt($employee->hired_date->startOfDay())) {
            return 'Employment coverage is not confirmed for this date.';
        }
        if (now('Asia/Manila')->lte(Carbon::parse($data['date_in'].' '.$data['schedule_end'], 'Asia/Manila'))) {
            return 'Scheduled workday has not finished.';
        }
        $leaves ??= $this->leavesForDate($employee, $data['date_in']);
        // Keep the original whole-day source when only part is approved leave.
        // Payroll overlays that leave without creating a second absence row.
        if ($leaves->contains(fn (Leave $leave): bool => $leave->status === 'Pending')) {
            return 'Pending leave requires review before automatic absence.';
        }
        $approved = $leaves->where('status', 'Approved');
        if ($approved->contains(fn (Leave $leave): bool => ! $leave->is_half_day)
            || $approved->pluck('half_day_period')->intersect(['morning', 'afternoon'])->unique()->count() === 2) {
            return 'Approved leave covers the workday.';
        }
        if (DtrChangeRequest::query()->where('employee_id', $employee->id)->where('status', 'Pending')
            ->where(fn ($q) => $q->whereDate('dtr_date', $data['date_in'])
                ->orWhere(fn ($q) => $q->whereDate('date_from', '<=', $data['date_in'])->whereDate('date_to', '>=', $data['date_in'])))->exists()) {
            return 'Attendance correction is awaiting approval.';
        }
        $records = $this->records($data, $employee);
        foreach ($records as $record) {
            if ($record->leave_id) {
                continue; // approved coverage was resolved above
            }
            if ($record->entry_source === self::SOURCE) {
                return 'Automatic absence already exists; review legacy records before reimport.';
            }
            if ($record->is_absent) {
                return 'An existing absence condition already covers this date.';
            }

            return 'Attendance exists on this date. Half-day duty or incomplete punches must not create an absence row.';
        }

        return null;
    }

    protected function records(array $data, Employee $employee): Collection
    {
        $ids = array_unique(array_filter([(string) $data['fingerprint_id'], (string) $employee->fingerprint_id,
            (string) (int) ($employee->fingerprint_id ?: $employee->uid)]));
        $official = Dtr::query()->where('branch_id', $data['branch_id'])->whereIn('fingerprint_id', $ids)
            ->where('date_in', $data['date_in'])->lockForUpdate()->get();
        $visible = EmployeeVisibleDtr::query()->where('branch_id', $data['branch_id'])
            ->where(fn ($q) => $q->where('employee_id', $employee->id)->orWhereIn('fingerprint_id', $ids))
            ->where('date_in', $data['date_in'])->lockForUpdate()->get();

        return $official->concat($visible);
    }

    protected function leavesForDate(Employee $employee, string $date): Collection
    {
        return Leave::query()->where('employee_id', $employee->id)->whereIn('status', ['Pending', 'Approved'])
            ->where('leave_from', '<', Carbon::parse($date)->addDay()->toDateString())
            ->where(fn ($q) => $q->where('leave_to', '>=', $date)->orWhereNull('leave_to'))->get();
    }

    /** Actual scans replace automatic absence; final approved leave and manual absence can reconcile automatic absence too. */
    public function supersede(Dtr $attendance): void
    {
        $isManualAbsence = (bool) $attendance->is_absent && $attendance->entry_source === DtrDayPartService::SOURCE_ABSENCE;
        if ((! $attendance->is_absent && $attendance->entry_source !== self::SOURCE) || $isManualAbsence) {
            $approvedLeave = $attendance->leave_id && $attendance->leave?->status === 'Approved';
            $variants = app(SaturdayWfhDtrService::class)->fingerprintVariants($attendance->fingerprint_id);
            if ($variants === [] && filled($attendance->fingerprint_id)) {
                $variants = [(string) $attendance->fingerprint_id];
            }
            $exists = false;
            foreach ([Dtr::class, EmployeeVisibleDtr::class] as $model) {
                $table = (new $model)->getTable();
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $exists |= $model::query()
                    ->where('branch_id', $attendance->branch_id)
                    ->where('payroll_period_id', $attendance->payroll_period_id)
                    ->when($attendance->getTable() === $table && $attendance->exists, fn ($q) => $q->whereKeyNot($attendance->getKey()))
                    ->where(function ($q) use ($variants, $attendance, $table): void {
                        if ($variants !== []) {
                            $q->whereIn('fingerprint_id', $variants);
                        }
                        if (filled($attendance->employee_id ?? null) && Schema::hasColumn($table, 'employee_id')) {
                            $q->orWhere('employee_id', $attendance->employee_id);
                        }
                    })
                    ->whereDate('date_in', Carbon::parse($attendance->date_in)->toDateString())
                    ->when(! $approvedLeave, fn ($q) => $q->where('entry_source', self::SOURCE))
                    ->where(fn ($q) => $q->where('is_absent', true)->orWhere('entry_source', self::SOURCE))
                    ->exists();
            }
            if (! $exists) {
                return;
            }
            DB::transaction(fn () => $this->supersedeLocked($attendance));
        }
    }

    protected function supersedeLocked(Dtr $attendance): void
    {
        $isManualAbsence = (bool) $attendance->is_absent && $attendance->entry_source === DtrDayPartService::SOURCE_ABSENCE;
        if (($attendance->is_absent && ! $isManualAbsence) || $attendance->entry_source === self::SOURCE) {
            return;
        }
        $period = PayrollPeriod::query()->lockForUpdate()->find($attendance->payroll_period_id);
        if (! $period || $period->is_locked) {
            throw new \DomainException('Attendance correction cannot change a locked payroll period.');
        }

        $dateStr = Carbon::parse($attendance->date_in)->toDateString();
        $part = $this->resolveSupersedingDayPart($attendance, $dateStr);
        $variants = app(SaturdayWfhDtrService::class)->fingerprintVariants($attendance->fingerprint_id);
        if ($variants === [] && filled($attendance->fingerprint_id)) {
            $variants = [(string) $attendance->fingerprint_id];
        }

        [$fullStart, $fullEnd] = $this->resolveRegularBranchWindow((int) $attendance->branch_id);

        foreach ([Dtr::class, EmployeeVisibleDtr::class] as $model) {
            $table = (new $model)->getTable();
            if (! Schema::hasTable($table)) {
                continue;
            }
            $approvedLeave = $attendance->leave_id && $attendance->leave?->status === 'Approved';
            $records = $model::query()
                ->where('branch_id', $attendance->branch_id)
                ->where('payroll_period_id', $attendance->payroll_period_id)
                ->when($attendance->getTable() === $table && $attendance->exists, fn ($q) => $q->whereKeyNot($attendance->getKey()))
                ->where(function ($q) use ($variants, $attendance, $table): void {
                    if ($variants !== []) {
                        $q->whereIn('fingerprint_id', $variants);
                    }
                    if (filled($attendance->employee_id ?? null) && Schema::hasColumn($table, 'employee_id')) {
                        $q->orWhere('employee_id', $attendance->employee_id);
                    }
                })
                ->whereDate('date_in', $dateStr)
                ->when(! $approvedLeave, fn ($q) => $q->where('entry_source', self::SOURCE))
                ->where(fn ($q) => $q->where('is_absent', true)->orWhere('entry_source', self::SOURCE))
                ->lockForUpdate()
                ->get();

            foreach ($records as $record) {
                if ($part !== 'whole_day' && $record->day_part !== 'whole_day' && $record->day_part !== $part) {
                    continue;
                }
                if ($approvedLeave && $record->entry_source === self::SOURCE
                    && $record->day_part === 'whole_day' && $part !== 'whole_day') {
                    continue; // preserve imported whole-day source when only partial leave exists without attendance
                }
                $before = $record->getAttributes();
                if ($part !== 'whole_day' && $record->day_part === 'whole_day') {
                    $remaining = $part === 'morning' ? 'afternoon' : 'morning';
                    [$remStart, $remEnd] = app(DtrDayPartService::class)->scheduleWindow($dateStr, $fullStart, $fullEnd, $remaining);
                    $narrowPayload = [
                        'day_part' => $remaining,
                        'schedule_start' => $remStart,
                        'schedule_end' => $remEnd,
                        'absence_minutes' => app(DtrDayPartService::class)->absenceMinutes($dateStr, $remaining),
                    ];
                    $record->forceFill($narrowPayload)->save();
                } else {
                    $record->delete(); // recoverable soft-delete; never delete the source scan
                }
                ActionHistory::query()->create([
                    'actor_name' => auth()->user()?->name ?: 'DTR import',
                    'action' => $approvedLeave ? 'absence_reconciled_with_leave' : 'automatic_absence_superseded',
                    'model_type' => $model, 'model_id' => $record->id,
                    'summary' => $approvedLeave
                        ? 'Absence covered by approved leave #'.$attendance->leave_id
                        : ($isManualAbsence ? 'Automatic absence superseded by manual absence.' : 'Automatic absence superseded by attendance.'),
                    'before_data' => $before, 'after_data' => $record->getAttributes(),
                ]);
            }
        }
    }

    protected function resolveSupersedingDayPart(Dtr $attendance, string $dateStr): string
    {
        if ($attendance->leave_id || (bool) $attendance->is_absent) {
            $part = app(DtrDayPartService::class)->normalize($attendance->day_part);

            return in_array($part, ['morning', 'afternoon', 'whole_day'], true) ? $part : 'whole_day';
        }

        if (
            str($attendance->schedule_type ?? '')->lower()->contains('forgot')
            || (filled($attendance->time_in) && blank($attendance->time_out))
            || $attendance->requiresAttendanceApproval()
            || $attendance->day_part === DtrDayPartService::UNCLASSIFIED
            || Carbon::parse($dateStr)->isWeekend()
        ) {
            return 'whole_day';
        }

        [$fullStart, $fullEnd] = $this->resolveRegularBranchWindow((int) $attendance->branch_id);
        if (now('Asia/Manila')->lte(Carbon::parse("{$dateStr} {$fullEnd}", 'Asia/Manila'))) {
            return 'whole_day';
        }

        $part = app(DtrAttendanceUnitService::class)->dayPartForRecord($attendance);

        return in_array($part, ['morning', 'afternoon'], true) ? $part : 'whole_day';
    }

    /**
     * Reconcile existing unlocked auto_absence DTRs when a holiday is added or updated.
     */
    public function reconcileForHoliday(Holiday $holiday): int
    {
        if (! Schema::hasTable('dtrs') || ! Schema::hasTable('payroll_periods') || ! Schema::hasTable('employees')) {
            return 0;
        }

        $dateStr = $holiday->date ? Carbon::parse($holiday->date)->toDateString() : null;
        $monthDay = $holiday->month_day ?: ($dateStr ? Carbon::parse($dateStr)->format('m-d') : null);
        if (! $dateStr && ! $monthDay) {
            return 0;
        }

        $unlockedPeriodIds = PayrollPeriod::query()
            ->where('is_locked', false)
            ->pluck('id')
            ->all();
        if ($unlockedPeriodIds === []) {
            return 0;
        }

        $entitlement = app(HolidayEntitlementService::class);
        $reconciled = 0;

        foreach ([Dtr::class, EmployeeVisibleDtr::class] as $model) {
            $table = (new $model)->getTable();
            if (! Schema::hasTable($table)) {
                continue;
            }

            $recordsOnDate = $model::query()
                ->whereIn('payroll_period_id', $unlockedPeriodIds)
                ->where('is_locked', false)
                ->when(filled($holiday->branch_id), fn ($q) => $q->where('branch_id', $holiday->branch_id))
                ->get()
                ->filter(function ($record) use ($holiday, $dateStr, $monthDay): bool {
                    if (blank($record->date_in)) {
                        return false;
                    }
                    $recDate = Carbon::parse($record->date_in);

                    return ($dateStr && $recDate->toDateString() === $dateStr)
                        || ((bool) $holiday->is_recurring && $monthDay && $recDate->format('m-d') === $monthDay);
                });

            foreach ($recordsOnDate as $record) {
                $employee = $this->resolveRecordEmployee($record);
                $resolved = $entitlement->resolveForEmployeeDate(
                    $employee,
                    (string) $record->date_in,
                    (int) $record->branch_id,
                );

                $matchedHoliday = $resolved['holiday'];
                $excluded = (bool) $resolved['excluded'];

                if (! $matchedHoliday) {
                    if (
                        ! $record->is_absent
                        && ((bool) $record->is_holiday || (int) ($record->holiday_id ?? 0) === (int) $holiday->id)
                        && $this->reconcileWorkedRecordForHolidayState($record, $employee, null, false, $table, $model)
                    ) {
                        $reconciled++;
                    }

                    continue;
                }

                if ($this->isAutomaticOrImportedAbsenceRecord($record)) {
                    if ($excluded) {
                        if (strcasecmp((string) $record->schedule_type, 'Holiday') === 0) {
                            $before = $record->getAttributes();
                            $dayPart = $record->day_part ?: DtrDayPartService::WHOLE_DAY;
                            $attributes = array_filter([
                                'entry_source' => $record->entry_source ?: self::SOURCE,
                                'schedule_type' => 'Absent',
                                'is_absent' => true,
                                'absence_minutes' => app(DtrDayPartService::class)->absenceMinutes((string) $record->date_in, $dayPart),
                                'is_holiday' => false,
                                'holiday_id' => null,
                                'holiday_type' => null,
                                'holiday_rate' => null,
                                'holiday_excluded' => true,
                            ], fn ($val, $col) => Schema::hasColumn($table, $col), ARRAY_FILTER_USE_BOTH);

                            $record->forceFill($attributes)->saveQuietly();

                            if (Schema::hasTable('action_histories')) {
                                ActionHistory::query()->create([
                                    'actor_name' => auth()->user()?->name ?: 'Holiday calendar',
                                    'action' => 'holiday_reconciled_dtr',
                                    'model_type' => $model,
                                    'model_id' => $record->id,
                                    'summary' => 'Holiday exclusion restored automatic absence entry.',
                                    'before_data' => $before,
                                    'after_data' => $record->getAttributes(),
                                ]);
                            }
                            $reconciled++;
                        }

                        continue;
                    }

                    $dateObj = Carbon::parse($record->date_in);
                    if ($dateObj->isSaturday() && $employee && app(SaturdayWfhPolicyService::class)->isApprovedWfh($employee, $dateObj->toDateString())) {
                        $record->delete();

                        continue;
                    }

                    if ($record->is_absent || strcasecmp((string) $record->schedule_type, 'Holiday') !== 0 || ! (bool) $record->is_holiday) {
                        $before = $record->getAttributes();
                        $attributes = array_filter([
                            'entry_source' => $record->entry_source ?: self::SOURCE,
                            'schedule_type' => 'Holiday',
                            'is_absent' => false,
                            'absence_minutes' => 0,
                            'work_hrs' => 0,
                            'credited_work_hrs' => 0,
                            'is_holiday' => true,
                            'holiday_id' => $matchedHoliday->id,
                            'holiday_type' => $matchedHoliday->type?->type,
                            'holiday_rate' => $matchedHoliday->type?->rate !== null ? (float) $matchedHoliday->type->rate : null,
                            'holiday_excluded' => false,
                        ], fn ($val, $col) => Schema::hasColumn($table, $col), ARRAY_FILTER_USE_BOTH);

                        $record->forceFill($attributes)->saveQuietly();

                        if (Schema::hasTable('action_histories')) {
                            ActionHistory::query()->create([
                                'actor_name' => auth()->user()?->name ?: 'Holiday calendar',
                                'action' => 'holiday_reconciled_dtr',
                                'model_type' => $model,
                                'model_id' => $record->id,
                                'summary' => 'Automatic absence entry overridden and marked as Holiday.',
                                'before_data' => $before,
                                'after_data' => $record->getAttributes(),
                            ]);
                        }
                        $reconciled++;
                    }

                    continue;
                }

                if (! $record->is_absent) {
                    if ($this->reconcileWorkedRecordForHolidayState($record, $employee, $matchedHoliday, $excluded, $table, $model)) {
                        $reconciled++;
                    }
                }
            }
        }

        $reconciled += $this->reconcileCounterpartHalfDayAbsences(
            null,
            filled($holiday->branch_id) ? (int) $holiday->branch_id : null,
        );

        return $reconciled;
    }

    public function reconcileForScope(?int $payrollPeriodId = null, ?int $branchId = null, ?int $employeeId = null): int
    {
        if (! Schema::hasTable('holidays') || ! Schema::hasTable('payroll_periods')) {
            return 0;
        }

        $unlockedPeriods = PayrollPeriod::query()
            ->where('is_locked', false)
            ->when($payrollPeriodId, fn ($q) => $q->whereKey($payrollPeriodId))
            ->get();
        if ($unlockedPeriods->isEmpty()) {
            return 0;
        }

        if (! app()->runningUnitTests() && Schema::hasTable('holiday_types')) {
            $years = $unlockedPeriods
                ->flatMap(fn (PayrollPeriod $p): array => array_filter([
                    $p->date_start ? Carbon::parse($p->date_start)->year : null,
                    $p->date_end ? Carbon::parse($p->date_end)->year : null,
                    now('Asia/Manila')->year,
                ]))
                ->unique()
                ->values();

            foreach ($years as $yr) {
                $officialDates = array_keys(app(PhilippineHolidayService::class)->getOfficialHolidays((int) $yr));
                $foundDates = Holiday::query()
                    ->whereNull('branch_id')
                    ->whereIn('date', $officialDates)
                    ->pluck('date')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->all();

                if (count(array_diff($officialDates, $foundDates)) > 0) {
                    app(PhilippineHolidayService::class)->syncHolidaysForYear((int) $yr);
                }
            }
        }

        $unlockedPeriodIds = $unlockedPeriods->pluck('id')->all();
        $targetEmployee = $employeeId ? Employee::query()->find($employeeId) : null;
        $targetVariants = $targetEmployee
            ? app(SaturdayWfhDtrService::class)->fingerprintVariants($targetEmployee->fingerprint_id ?: $targetEmployee->uid)
            : [];

        $entitlement = app(HolidayEntitlementService::class);
        $holidayResolver = app(HolidayResolver::class);
        $reconciled = 0;

        $employeeCache = [];
        $holidayCache = [];

        foreach ([Dtr::class, EmployeeVisibleDtr::class] as $model) {
            $table = (new $model)->getTable();
            if (! Schema::hasTable($table)) {
                continue;
            }

            $records = $model::query()
                ->whereIn('payroll_period_id', $unlockedPeriodIds)
                ->where('is_locked', false)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->when($employeeId, function ($q) use ($table, $employeeId, $targetVariants): void {
                    $q->where(function ($sub) use ($table, $employeeId, $targetVariants): void {
                        if (Schema::hasColumn($table, 'employee_id')) {
                            $sub->where('employee_id', $employeeId);
                        }
                        if ($targetVariants !== [] && Schema::hasColumn($table, 'fingerprint_id')) {
                            $sub->orWhereIn('fingerprint_id', $targetVariants);
                        }
                    });
                })
                ->get();

            $empIds = $records->pluck('employee_id')->filter()->unique()->all();
            if (! empty($empIds)) {
                $missingEmpIds = array_diff($empIds, array_keys($employeeCache));
                if (! empty($missingEmpIds)) {
                    $loaded = Employee::query()->whereIn('id', $missingEmpIds)->get()->keyBy('id');
                    foreach ($loaded as $id => $emp) {
                        $employeeCache[$id] = $emp;
                    }
                }
            }

            foreach ($records as $record) {
                if (blank($record->date_in)) {
                    continue;
                }

                $dateStr = (string) $record->date_in;
                $bId = (int) $record->branch_id;
                $holidayKey = $dateStr.'_'.$bId;

                if (! array_key_exists($holidayKey, $holidayCache)) {
                    $holidayCache[$holidayKey] = $holidayResolver->resolveForDate($dateStr, $bId);
                }

                $matchedHoliday = $holidayCache[$holidayKey];
                if (! $matchedHoliday) {
                    continue;
                }

                $employee = null;
                if (filled($record->employee_id ?? null) && isset($employeeCache[$record->employee_id])) {
                    $employee = $employeeCache[$record->employee_id];
                } else {
                    $employee = $this->resolveRecordEmployee($record);
                    if ($employee) {
                        $employeeCache[$employee->id] = $employee;
                    }
                }

                $excluded = $employee ? $entitlement->isExcluded($matchedHoliday, $employee, $dateStr) : false;

                if ($this->isAutomaticOrImportedAbsenceRecord($record)) {
                    if ($excluded) {
                        continue;
                    }

                    $dateObj = Carbon::parse($record->date_in);
                    if ($dateObj->isSaturday() && $employee && app(SaturdayWfhPolicyService::class)->isApprovedWfh($employee, $dateObj->toDateString())) {
                        $record->delete();

                        continue;
                    }

                    if ($record->is_absent || strcasecmp((string) $record->schedule_type, 'Holiday') !== 0 || ! (bool) $record->is_holiday) {
                        $before = $record->getAttributes();
                        $attributes = array_filter([
                            'entry_source' => $record->entry_source ?: self::SOURCE,
                            'schedule_type' => 'Holiday',
                            'is_absent' => false,
                            'absence_minutes' => 0,
                            'work_hrs' => 0,
                            'credited_work_hrs' => 0,
                            'is_holiday' => true,
                            'holiday_id' => $matchedHoliday->id,
                            'holiday_type' => $matchedHoliday->type?->type,
                            'holiday_rate' => $matchedHoliday->type?->rate !== null ? (float) $matchedHoliday->type->rate : null,
                            'holiday_excluded' => false,
                        ], fn ($val, $col) => Schema::hasColumn($table, $col), ARRAY_FILTER_USE_BOTH);

                        $record->forceFill($attributes)->saveQuietly();

                        if (Schema::hasTable('action_histories')) {
                            ActionHistory::query()->create([
                                'actor_name' => auth()->user()?->name ?: 'Holiday calendar',
                                'action' => 'holiday_reconciled_dtr',
                                'model_type' => $model,
                                'model_id' => $record->id,
                                'summary' => 'Automatic absence entry overridden and marked as Holiday.',
                                'before_data' => $before,
                                'after_data' => $record->getAttributes(),
                            ]);
                        }
                        $reconciled++;
                    }

                    continue;
                }

                if (! $record->is_absent) {
                    if ($this->reconcileWorkedRecordForHolidayState($record, $employee, $matchedHoliday, $excluded, $table, $model)) {
                        $reconciled++;
                    }
                }
            }
        }

        $reconciled += $this->reconcileCounterpartHalfDayAbsences($payrollPeriodId, $branchId, $employeeId);

        return $reconciled;
    }

    /**
     * Ensure completed weekday single-half-day attendance for regular-schedule monthly employees
     * has an explicit counterpart half-day Absent DTR entry (Morning -> Absent Afternoon; Afternoon -> Absent Morning),
     * and clean up stale counterpart auto_absence rows once both halves are covered.
     */
    public function reconcileCounterpartHalfDayAbsences(
        ?int $payrollPeriodId = null,
        ?int $branchId = null,
        ?int $employeeId = null,
        bool $includeLocked = false,
    ): int {
        if (! Schema::hasTable('dtrs') || ! Schema::hasTable('payroll_periods') || ! Schema::hasTable('employees')) {
            return 0;
        }

        $periods = PayrollPeriod::query()
            ->when(! $includeLocked, fn ($q) => $q->where('is_locked', false))
            ->when($payrollPeriodId, fn ($q) => $q->whereKey($payrollPeriodId))
            ->get()
            ->keyBy('id');

        if ($periods->isEmpty()) {
            return 0;
        }

        $periodIds = $periods->keys()->all();
        $targetEmployee = $employeeId ? Employee::query()->find($employeeId) : null;
        $targetVariants = $targetEmployee
            ? app(SaturdayWfhDtrService::class)->fingerprintVariants($targetEmployee->fingerprint_id ?: $targetEmployee->uid)
            : [];

        $records = Dtr::query()
            ->whereIn('payroll_period_id', $periodIds)
            ->when(! $includeLocked, fn ($q) => $q->where('is_locked', false))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($employeeId, function ($q) use ($employeeId, $targetVariants): void {
                $q->where(function ($sub) use ($employeeId, $targetVariants): void {
                    if (Schema::hasColumn('dtrs', 'employee_id')) {
                        $sub->where('employee_id', $employeeId);
                    }
                    if ($targetVariants !== []) {
                        $sub->orWhereIn('fingerprint_id', $targetVariants);
                    }
                });
            })
            ->whereNotNull('date_in')
            ->get();

        if ($records->isEmpty()) {
            return 0;
        }

        $dayPartService = app(DtrDayPartService::class);
        $unitService = app(DtrAttendanceUnitService::class);
        $entitlement = app(HolidayEntitlementService::class);
        $syncService = app(DtrSynchronizationService::class);

        $employeeCache = [];
        $branchWindowCache = [];
        $changed = 0;

        $grouped = $records->groupBy(function (Dtr $record): string {
            $fp = trim((string) $record->fingerprint_id);
            $canonFp = ctype_digit($fp) ? (ltrim($fp, '0') ?: '0') : mb_strtolower($fp);

            return implode('|', [
                (int) $record->payroll_period_id,
                (int) $record->branch_id,
                $canonFp,
                Carbon::parse($record->date_in)->toDateString(),
            ]);
        });

        foreach ($grouped as $dateRecords) {
            /** @var Dtr $sample */
            $sample = $dateRecords->first();
            $period = $periods->get((int) $sample->payroll_period_id);
            if (! $period) {
                continue;
            }

            $dateStr = Carbon::parse($sample->date_in)->toDateString();
            $dateObj = Carbon::parse($dateStr);
            if ($dateObj->isWeekend()) {
                continue;
            }

            $bId = (int) $sample->branch_id;
            $empCacheKey = filled($sample->employee_id)
                ? 'id:'.$sample->employee_id
                : 'fp:'.$bId.':'.$sample->fingerprint_id;

            if (! array_key_exists($empCacheKey, $employeeCache)) {
                $employeeCache[$empCacheKey] = $this->resolveRecordEmployee($sample);
            }
            /** @var Employee|null $employee */
            $employee = $employeeCache[$empCacheKey];

            $autoAbsenceRows = $dateRecords
                ->filter(fn (Dtr $r): bool => $r->entry_source === self::SOURCE && (bool) $r->is_absent)
                ->values();
            $otherRows = $dateRecords
                ->reject(fn (Dtr $r): bool => $r->entry_source === self::SOURCE && (bool) $r->is_absent)
                ->values();

            if ($otherRows->isEmpty()) {
                continue;
            }

            if (! isset($branchWindowCache[$bId])) {
                $branchWindowCache[$bId] = $this->resolveRegularBranchWindow($bId);
            }
            [$fullStart, $fullEnd] = $branchWindowCache[$bId];

            $eligibleProfile = $employee
                && ! $employee->hasEndedEmployment($dateStr)
                && $employee->hired_date
                && ! $dateObj->lt($employee->hired_date->copy()->startOfDay())
                && $dayPartService->isRegularScheduleType($employee->schedule_type ?: 'regular')
                && ! $dayPartService->isDailyRateEmployee($employee)
                && $fullStart < '12:00:00'
                && $fullEnd > '13:00:00';

            if (! $eligibleProfile) {
                continue;
            }

            $workdayFinished = now('Asia/Manila')->gt(Carbon::parse("{$dateStr} {$fullEnd}", 'Asia/Manila'));
            $resolvedHoliday = $entitlement->resolveForEmployeeDate($employee, $dateStr, $bId);
            $isEffectiveHoliday = $resolvedHoliday['holiday'] !== null && ! $resolvedHoliday['excluded'];

            $hasBlockingAttendance = $otherRows->contains(function (Dtr $r) use ($dayPartService): bool {
                $schedLower = strtolower(trim((string) $r->schedule_type));
                if (str_contains($schedLower, 'forgot')) {
                    return true;
                }
                if (filled($r->time_in) && blank($r->time_out)) {
                    return true;
                }
                if ($r->requiresAttendanceApproval() || $r->day_part === DtrDayPartService::UNCLASSIFIED) {
                    return true;
                }
                if (! (bool) $r->is_absent
                    && blank($r->leave_id)
                    && $r->entry_source !== DtrDayPartService::SOURCE_LEAVE
                    && ! in_array($schedLower, ['leave', 'absent', 'overtime', 'holiday'], true)
                    && ! $dayPartService->isRegularScheduleType($r->schedule_type)) {
                    return true;
                }

                return false;
            });

            $leavesOnDate = $this->leavesForDate($employee, $dateStr);
            $hasPendingLeave = $leavesOnDate->contains(fn (Leave $l): bool => $l->status === 'Pending');
            $hasPendingChangeRequest = Schema::hasTable('dtr_change_requests')
                && DtrChangeRequest::query()
                    ->where('employee_id', $employee->id)
                    ->where('status', 'Pending')
                    ->where(fn ($q) => $q->whereDate('dtr_date', $dateStr)
                        ->orWhere(fn ($sub) => $sub->whereDate('date_from', '<=', $dateStr)->whereDate('date_to', '>=', $dateStr)))
                    ->exists();

            if (! $workdayFinished || $isEffectiveHoliday || $hasBlockingAttendance || $hasPendingLeave || $hasPendingChangeRequest) {
                if (! $period->is_locked && $autoAbsenceRows->isNotEmpty()) {
                    $changed += $this->deleteAutoAbsenceRowsWithCounterparts($autoAbsenceRows, $employee);
                }

                continue;
            }

            $workedMask = 0;
            $otherCoveredMask = 0;

            foreach ($otherRows as $r) {
                $schedLower = strtolower(trim((string) $r->schedule_type));
                if ((bool) $r->is_absent) {
                    $otherCoveredMask |= $this->dayPartBitmask($r->day_part);
                } elseif (filled($r->leave_id) || $r->entry_source === DtrDayPartService::SOURCE_LEAVE || $schedLower === 'leave') {
                    $otherCoveredMask |= $this->dayPartBitmask($r->day_part);
                } elseif (in_array($schedLower, ['overtime', 'holiday'], true)) {
                    continue;
                } elseif ($dayPartService->isRegularScheduleType($r->schedule_type) && filled($r->time_in) && filled($r->time_out)) {
                    $workedMask |= $this->dayPartBitmask($unitService->dayPartForRecord($r));
                }
            }

            foreach ($leavesOnDate->where('status', 'Approved') as $approvedLeave) {
                $leavePart = $approvedLeave->is_half_day
                    ? $dayPartService->normalize($approvedLeave->half_day_period)
                    : DtrDayPartService::WHOLE_DAY;
                $otherCoveredMask |= $this->dayPartBitmask($leavePart);
            }

            $totalCoveredMask = $workedMask | $otherCoveredMask;

            if (in_array($workedMask, [1, 2], true) && ($totalCoveredMask & 3) !== 3) {
                $missingPart = ($totalCoveredMask & 1) === 0
                    ? DtrDayPartService::MORNING
                    : DtrDayPartService::AFTERNOON;

                [$partStart, $partEnd] = $dayPartService->scheduleWindow($dateStr, $fullStart, $fullEnd, $missingPart);
                $absMinutes = $dayPartService->absenceMinutes($dateStr, $missingPart);
                $fingerprintId = (string) ($sample->fingerprint_id ?: ($employee->fingerprint_id ?: $employee->uid));

                $matchingExisting = $autoAbsenceRows->first(
                    fn (Dtr $r): bool => $dayPartService->normalize($r->day_part) === $missingPart,
                );

                if ($matchingExisting) {
                    $extras = $autoAbsenceRows->reject(fn (Dtr $r): bool => (int) $r->id === (int) $matchingExisting->id);
                    if (! $period->is_locked && $extras->isNotEmpty()) {
                        $this->deleteAutoAbsenceRowsWithCounterparts($extras, $employee);
                    }
                    if (! $period->is_locked) {
                        $syncService->syncOfficialToVisible($matchingExisting, 'auto_half_day_absence');
                    }

                    continue;
                }

                if (! $period->is_locked && $autoAbsenceRows->isNotEmpty()) {
                    /** @var Dtr $toConvert */
                    $toConvert = $autoAbsenceRows->first();
                    $toConvert->forceFill([
                        'day_part' => $missingPart,
                        'schedule_start' => $partStart,
                        'schedule_end' => $partEnd,
                        'absence_minutes' => $absMinutes,
                        'is_absent' => true,
                        'schedule_type' => 'Absent',
                    ])->saveQuietly();
                    $syncService->syncOfficialToVisible($toConvert->refresh(), 'auto_half_day_absence');

                    $extras = $autoAbsenceRows->slice(1);
                    if ($extras->isNotEmpty()) {
                        $this->deleteAutoAbsenceRowsWithCounterparts($extras, $employee);
                    }
                    $changed++;

                    continue;
                }

                $changed += $this->createCounterpartHalfDayAbsence(
                    period: $period,
                    employee: $employee,
                    branchId: $bId,
                    fingerprintId: $fingerprintId,
                    dateStr: $dateStr,
                    missingPart: $missingPart,
                    scheduleStart: $partStart,
                    scheduleEnd: $partEnd,
                    absenceMinutes: $absMinutes,
                    holidayExcluded: (bool) $resolvedHoliday['excluded'],
                    includeLocked: $includeLocked,
                );
            } elseif ($workedMask !== 0 && ($totalCoveredMask & 3) === 3 && ! $period->is_locked && $autoAbsenceRows->isNotEmpty()) {
                $changed += $this->deleteAutoAbsenceRowsWithCounterparts($autoAbsenceRows, $employee);
            }
        }

        return $changed;
    }

    /**
     * @return array{0:string, 1:string}
     */
    protected function resolveRegularBranchWindow(int $branchId): array
    {
        $branch = $branchId > 0 && Schema::hasTable('branches') ? Branch::query()->find($branchId) : null;
        $start = filled($branch?->reg_sched_start) ? Carbon::parse($branch->reg_sched_start)->format('H:i:s') : '08:00:00';
        $end = filled($branch?->reg_sched_end) ? Carbon::parse($branch->reg_sched_end)->format('H:i:s') : '18:00:00';

        if ($start === '00:00:00' && $end === '00:00:00') {
            return ['08:00:00', '18:00:00'];
        }

        return [$start, $end];
    }

    protected function dayPartBitmask(?string $dayPart): int
    {
        return match (app(DtrDayPartService::class)->normalize($dayPart)) {
            DtrDayPartService::MORNING => 1,
            DtrDayPartService::AFTERNOON => 2,
            DtrDayPartService::UNCLASSIFIED => 0,
            default => 3,
        };
    }

    /**
     * @param  Collection<int, Dtr>  $autoAbsenceRows
     */
    protected function deleteAutoAbsenceRowsWithCounterparts(Collection $autoAbsenceRows, Employee $employee): int
    {
        $deleted = 0;
        $variants = app(SaturdayWfhDtrService::class)->fingerprintVariants($employee->fingerprint_id ?: $employee->uid);

        foreach ($autoAbsenceRows as $absRow) {
            $dateStr = Carbon::parse($absRow->date_in)->toDateString();
            $part = $absRow->day_part;
            $absRow->delete();
            $deleted++;

            if (Schema::hasTable('employee_visible_dtrs')) {
                EmployeeVisibleDtr::query()
                    ->where('payroll_period_id', $absRow->payroll_period_id)
                    ->where('branch_id', $absRow->branch_id)
                    ->whereDate('date_in', $dateStr)
                    ->where('entry_source', self::SOURCE)
                    ->where('day_part', $part)
                    ->where(function ($q) use ($employee, $variants): void {
                        $q->where('employee_id', $employee->id);
                        if ($variants !== []) {
                            $q->orWhereIn('fingerprint_id', $variants);
                        }
                    })
                    ->delete();
            }
        }

        return $deleted;
    }

    protected function createCounterpartHalfDayAbsence(
        PayrollPeriod $period,
        Employee $employee,
        int $branchId,
        string $fingerprintId,
        string $dateStr,
        string $missingPart,
        string $scheduleStart,
        string $scheduleEnd,
        int $absenceMinutes,
        bool $holidayExcluded,
        bool $includeLocked = false,
    ): int {
        $sessionId = "AUTO-HALF-ABS-{$employee->id}-{$dateStr}-{$missingPart}";
        $payload = [
            'payroll_period_id' => $period->id,
            'branch_id' => $branchId,
            'employee_id' => $employee->id,
            'fingerprint_id' => $fingerprintId,
            'source_session_id' => $sessionId,
            'date_in' => $dateStr,
            'date_out' => $dateStr,
            'time_in' => null,
            'time_out' => null,
            'schedule_type' => 'Absent',
            'day_part' => $missingPart,
            'entry_source' => self::SOURCE,
            'schedule_start' => $scheduleStart,
            'schedule_end' => $scheduleEnd,
            'late' => 0,
            'undertime' => 0,
            'overtime' => 0,
            'early_clock_in' => 0,
            'credited_early_clock_in' => 0,
            'credited_overtime' => 0,
            'work_hrs' => 0,
            'credited_work_hrs' => 0,
            'overtime_status' => 'n/a',
            'early_clock_in_approved' => false,
            'overtime_approved' => false,
            'is_holiday' => false,
            'holiday_id' => null,
            'holiday_type' => null,
            'holiday_rate' => null,
            'holiday_excluded' => $holidayExcluded,
            'daily_rate' => filled($employee->daily_rate) ? (float) $employee->daily_rate : null,
            'is_absent' => true,
            'absence_minutes' => $absenceMinutes,
            'is_imported' => false,
            'is_locked' => (bool) $period->is_locked,
        ];

        $dtrColumns = array_flip(Schema::getColumnListing('dtrs'));
        $dtrData = array_intersect_key($payload, $dtrColumns);

        if ($period->is_locked && $includeLocked) {
            $now = now();
            $officialId = DB::table('dtrs')->insertGetId([
                ...$dtrData,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if (Schema::hasTable('employee_visible_dtrs')) {
                $visColumns = array_flip(Schema::getColumnListing('employee_visible_dtrs'));
                $visData = array_intersect_key([
                    ...$payload,
                    'dtr_source' => 'auto_half_day_absence',
                    'dtr_source_id' => $officialId,
                    'needs_review' => false,
                ], $visColumns);

                $existsVisible = DB::table('employee_visible_dtrs')
                    ->where('payroll_period_id', $period->id)
                    ->where('employee_id', $employee->id)
                    ->whereDate('date_in', $dateStr)
                    ->where('entry_source', self::SOURCE)
                    ->where('day_part', $missingPart)
                    ->whereNull('deleted_at')
                    ->exists();

                if (! $existsVisible) {
                    DB::table('employee_visible_dtrs')->insert([
                        ...$visData,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            return 1;
        }

        $trashed = Dtr::onlyTrashed()
            ->where('payroll_period_id', $period->id)
            ->where('branch_id', $branchId)
            ->where('source_session_id', $sessionId)
            ->first();

        $official = app(DtrDailyAggregationService::class)->withoutAutomaticRecalculation(function () use ($trashed, $dtrData): Dtr {
            if ($trashed) {
                $trashed->restore();
                $trashed->forceFill($dtrData)->saveQuietly();

                return $trashed;
            }

            $record = new Dtr;
            $record->forceFill($dtrData)->saveQuietly();

            return $record;
        });

        app(DtrSynchronizationService::class)->syncOfficialToVisible($official, 'auto_half_day_absence');

        return 1;
    }

    protected function reconcileWorkedRecordForHolidayState(
        Dtr $record,
        ?Employee $employee,
        ?Holiday $matchedHoliday,
        bool $excluded,
        string $table,
        string $model,
    ): bool {
        if ($record->is_absent || (bool) $record->is_locked) {
            return false;
        }

        $isEffectiveHoliday = $matchedHoliday !== null && ! $excluded;
        $holidayAttributes = [
            'is_holiday' => $isEffectiveHoliday,
            'holiday_id' => $isEffectiveHoliday ? $matchedHoliday->id : null,
            'holiday_type' => $isEffectiveHoliday ? $matchedHoliday->type?->type : null,
            'holiday_rate' => $isEffectiveHoliday
                ? ($matchedHoliday->type?->rate !== null ? (float) $matchedHoliday->type->rate : null)
                : null,
            'holiday_excluded' => $matchedHoliday !== null ? $excluded : false,
        ];

        $holidayStateChanged = (bool) $record->is_holiday !== $isEffectiveHoliday
            || (int) ($record->holiday_id ?? 0) !== (int) ($holidayAttributes['holiday_id'] ?? 0)
            || (bool) ($record->holiday_excluded ?? false) !== (bool) $holidayAttributes['holiday_excluded']
            || (string) ($record->holiday_type ?? '') !== (string) ($holidayAttributes['holiday_type'] ?? '')
            || (float) ($record->holiday_rate ?? 0) !== (float) ($holidayAttributes['holiday_rate'] ?? 0);

        if ($record->entry_source === SaturdayWfhDtrService::SOURCE) {
            if ($holidayStateChanged) {
                $filtered = array_filter(
                    $holidayAttributes,
                    fn ($val, $col) => Schema::hasColumn($table, $col),
                    ARRAY_FILTER_USE_BOTH,
                );
                $record->forceFill($filtered)->saveQuietly();
            }

            return false;
        }

        $hasCompletedPunches = filled($record->date_in)
            && filled($record->time_in)
            && filled($record->date_out)
            && filled($record->time_out);
        $isRegularEmployee = $employee
            && app(DtrDayPartService::class)->isRegularScheduleType($employee->schedule_type ?: 'regular');
        $hasProtectedManualOrApprovedState = $record->isControlledOnFieldDtr()
            || filled($record->leave_id)
            || $record->entry_source === DtrDayPartService::SOURCE_LEAVE
            || strcasecmp((string) $record->schedule_type, 'Leave') === 0
            || in_array($record->overtime_status, ['Approved', 'Rejected'], true)
            || (bool) $record->overtime_approved
            || (bool) $record->early_clock_in_approved
            || (bool) ($record->is_manually_edited ?? false);

        if (
            $isEffectiveHoliday
            && $hasCompletedPunches
            && $isRegularEmployee
            && ! $hasProtectedManualOrApprovedState
            && (
                app(DtrDayPartService::class)->isRegularScheduleType($record->schedule_type)
                || strcasecmp((string) $record->schedule_type, 'Saturday') === 0
            )
        ) {
            $before = $record->getAttributes();
            $dateIn = Carbon::parse($record->date_in)->toDateString();
            $dateOut = Carbon::parse($record->date_out)->toDateString();
            $timeIn = Carbon::parse($record->time_in)->format('H:i:s');
            $timeOut = Carbon::parse($record->time_out)->format('H:i:s');

            $calc = app(DtrCalculator::class)->calculate(
                dateIn: $dateIn,
                timeIn: $timeIn,
                dateOut: $dateOut,
                timeOut: $timeOut,
                scheduleStart: null,
                scheduleEnd: null,
                scheduleType: 'Overtime',
                overtimeOnly: true,
            );

            $conversionAttributes = [
                ...$holidayAttributes,
                'schedule_type' => 'Overtime',
                'day_part' => DtrDayPartService::WHOLE_DAY,
                'schedule_start' => '00:00:00',
                'schedule_end' => '00:00:00',
                'absence_minutes' => 0,
                ...$calc,
            ];

            if ((bool) ($record->is_imported ?? false) && filled($record->source_row_hash ?? null)) {
                $hashBranchId = $model === Dtr::class
                    ? (string) $record->branch_id
                    : (string) ($employee->branch_id ?: $record->branch_id);
                $conversionAttributes['source_row_hash'] = hash('sha256', implode('|', [
                    (string) ($record->payroll_period_id ?? ''),
                    $hashBranchId,
                    (string) ($record->fingerprint_id ?? ''),
                    $dateIn,
                    $timeIn,
                    $dateOut,
                    $timeOut,
                    'Overtime',
                    '00:00:00',
                    '00:00:00',
                ]));
            }

            $filtered = array_filter(
                $conversionAttributes,
                fn ($val, $col) => Schema::hasColumn($table, $col),
                ARRAY_FILTER_USE_BOTH,
            );
            $record->forceFill($filtered)->saveQuietly();

            if ($dateIn && Carbon::parse($dateIn)->isSaturday()) {
                app(SaturdayWfhDtrService::class)->supersedeForActualImport([
                    'payroll_period_id' => $record->payroll_period_id,
                    'branch_id' => $record->branch_id,
                    'employee_id' => $employee->id,
                    'fingerprint_id' => $record->fingerprint_id,
                    'date_in' => $dateIn,
                ]);
            }

            if (Schema::hasTable('action_histories')) {
                ActionHistory::query()->create([
                    'actor_name' => auth()->user()?->name ?: 'Holiday calendar',
                    'action' => 'holiday_reconciled_dtr',
                    'model_type' => $model,
                    'model_id' => $record->id,
                    'summary' => 'Regular schedule punch on effective holiday converted to Overtime.',
                    'before_data' => $before,
                    'after_data' => $record->getAttributes(),
                ]);
            }

            return true;
        }

        if (
            ! $isEffectiveHoliday
            && $hasCompletedPunches
            && $isRegularEmployee
            && ! $hasProtectedManualOrApprovedState
            && strcasecmp((string) $record->schedule_type, 'Overtime') === 0
            && ((bool) $record->is_holiday || filled($record->holiday_id))
        ) {
            $restored = $this->restoreHolidayOvertimeToRegularSchedule($record, $employee, $holidayAttributes, $table, $model);
            if ($restored) {
                return true;
            }
        }

        if ($holidayStateChanged) {
            $filtered = array_filter(
                $holidayAttributes,
                fn ($val, $col) => Schema::hasColumn($table, $col),
                ARRAY_FILTER_USE_BOTH,
            );
            $record->forceFill($filtered)->saveQuietly();
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $holidayAttributes
     */
    protected function restoreHolidayOvertimeToRegularSchedule(
        Dtr $record,
        Employee $employee,
        array $holidayAttributes,
        string $table,
        string $model,
    ): bool {
        $dateIn = Carbon::parse($record->date_in)->toDateString();
        $dateOut = Carbon::parse($record->date_out)->toDateString();
        $dateObj = Carbon::parse($dateIn);

        if ($dateObj->isSunday()) {
            return false;
        }

        $usesSaturday = str($employee->rate_type ?? '')->lower()->contains('month');
        if ($dateObj->isSaturday() && ! $usesSaturday) {
            return false;
        }

        $branch = $employee->branch ?: ($record->branch_id ? Branch::query()->find($record->branch_id) : null);
        $windowStart = $dateObj->isSaturday()
            ? '08:00:00'
            : (filled($branch?->reg_sched_start) ? Carbon::parse($branch->reg_sched_start)->format('H:i:s') : '08:00:00');
        $windowEnd = $dateObj->isSaturday()
            ? '11:00:00'
            : (filled($branch?->reg_sched_end) ? Carbon::parse($branch->reg_sched_end)->format('H:i:s') : '18:00:00');

        if ($windowStart === '00:00:00' && $windowEnd === '00:00:00') {
            $windowStart = '08:00:00';
            $windowEnd = '18:00:00';
        }

        $timeIn = Carbon::parse($record->time_in)->format('H:i:s');
        $timeOut = Carbon::parse($record->time_out)->format('H:i:s');
        $actualIn = Carbon::parse("{$dateIn} {$timeIn}");
        $actualOut = Carbon::parse("{$dateOut} {$timeOut}");
        if ($actualOut->lessThanOrEqualTo($actualIn)) {
            $actualOut->addDay();
        }

        $scheduledStart = Carbon::parse("{$dateIn} {$windowStart}");
        $scheduledEnd = Carbon::parse("{$dateIn} {$windowEnd}");
        if ($scheduledEnd->lessThanOrEqualTo($scheduledStart)) {
            $scheduledEnd->addDay();
        }

        $overlapStart = $actualIn->greaterThan($scheduledStart) ? $actualIn : $scheduledStart;
        $overlapEnd = $actualOut->lessThan($scheduledEnd) ? $actualOut : $scheduledEnd;
        if (! $overlapEnd->greaterThan($overlapStart)) {
            return false;
        }

        $before = $record->getAttributes();
        $targetScheduleType = $dateObj->isSaturday() ? 'Saturday' : 'Regular';
        $dayPart = $targetScheduleType === 'Regular'
            ? app(DtrDayPartService::class)->classifyRegularPunch(
                dateIn: $dateIn,
                timeIn: $timeIn,
                dateOut: $dateOut,
                timeOut: $timeOut,
                scheduleStart: $windowStart,
                scheduleEnd: $windowEnd,
                scheduleType: $targetScheduleType,
            )
            : DtrDayPartService::WHOLE_DAY;

        [$effectiveStart, $effectiveEnd] = $dayPart === DtrDayPartService::UNCLASSIFIED
            ? [$windowStart, $windowEnd]
            : app(DtrDayPartService::class)->scheduleWindow($dateIn, $windowStart, $windowEnd, $dayPart);

        $calc = $dayPart === DtrDayPartService::UNCLASSIFIED
            ? app(DtrCalculator::class)->emptyCalculationData()
            : app(DtrCalculator::class)->calculate(
                dateIn: $dateIn,
                timeIn: $timeIn,
                dateOut: $dateOut,
                timeOut: $timeOut,
                scheduleStart: $effectiveStart,
                scheduleEnd: $effectiveEnd,
                scheduleStartColumn: 'reg_sched_start',
                scheduleType: $targetScheduleType,
                dayPart: $dayPart,
            );

        $restoreAttributes = [
            ...$holidayAttributes,
            'schedule_type' => $targetScheduleType,
            'day_part' => $dayPart,
            'schedule_start' => $effectiveStart,
            'schedule_end' => $effectiveEnd,
            'absence_minutes' => 0,
            ...$calc,
            'is_absent' => false,
        ];

        if ((bool) ($record->is_imported ?? false) && filled($record->source_row_hash ?? null)) {
            $hashBranchId = $model === Dtr::class
                ? (string) $record->branch_id
                : (string) ($employee->branch_id ?: $record->branch_id);
            $restoreAttributes['source_row_hash'] = hash('sha256', implode('|', [
                (string) ($record->payroll_period_id ?? ''),
                $hashBranchId,
                (string) ($record->fingerprint_id ?? ''),
                $dateIn,
                $timeIn,
                $dateOut,
                $timeOut,
                $targetScheduleType,
                $windowStart,
                $windowEnd,
            ]));
        }

        $filtered = array_filter(
            $restoreAttributes,
            fn ($val, $col) => Schema::hasColumn($table, $col),
            ARRAY_FILTER_USE_BOTH,
        );
        $record->forceFill($filtered)->saveQuietly();

        if ($model === Dtr::class) {
            app(DtrDailyAggregationService::class)->recalculateRecord($record->refresh());
        }

        if (Schema::hasTable('action_histories')) {
            ActionHistory::query()->create([
                'actor_name' => auth()->user()?->name ?: 'Holiday calendar',
                'action' => 'holiday_reconciled_dtr',
                'model_type' => $model,
                'model_id' => $record->id,
                'summary' => 'Holiday exclusion or removal restored Overtime punch to Regular schedule.',
                'before_data' => $before,
                'after_data' => $record->getAttributes(),
            ]);
        }

        return true;
    }

    protected function isAutomaticOrImportedAbsenceRecord(Dtr $record): bool
    {
        if ($record->entry_source === self::SOURCE) {
            return true;
        }

        if (in_array((string) $record->entry_source, ['manual', 'absence'], true)) {
            return false;
        }

        return blank($record->time_in)
            && blank($record->time_out)
            && ! $record->leave_id
            && ((bool) $record->is_absent || in_array(strtolower((string) $record->schedule_type), ['absent', 'holiday'], true));
    }

    protected function resolveRecordEmployee(Dtr $record): ?Employee
    {
        $employee = filled($record->employee_id ?? null)
            ? Employee::query()->find($record->employee_id)
            : null;

        if (! $employee && filled($record->fingerprint_id ?? null)) {
            $variants = app(SaturdayWfhDtrService::class)->fingerprintVariants($record->fingerprint_id);
            $employee = Employee::query()
                ->where('branch_id', $record->branch_id)
                ->where(function ($q) use ($variants): void {
                    $q->whereIn('fingerprint_id', $variants)->orWhereIn('uid', $variants);
                })
                ->first();
        }

        return $employee;
    }
}
