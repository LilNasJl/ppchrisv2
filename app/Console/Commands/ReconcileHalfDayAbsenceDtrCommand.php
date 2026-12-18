<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Services\AutomaticAbsenceService;
use Illuminate\Console\Command;

class ReconcileHalfDayAbsenceDtrCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dtr:reconcile-halfday-absences
        {--period= : Specific payroll period ID or UUID}
        {--branch= : Specific branch ID or UUID}
        {--employee= : Specific employee ID or UUID}
        {--include-locked : Also backfill missing counterpart half-day Absent DTR rows on locked periods (does not alter payroll snapshots)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Materialize and reconcile counterpart half-day Absent D.T.R entries for single half-day regular attendance';

    public function handle(AutomaticAbsenceService $absenceService): int
    {
        $periodOption = $this->option('period');
        $branchOption = $this->option('branch');
        $employeeOption = $this->option('employee');
        $includeLocked = (bool) $this->option('include-locked');

        $periodId = filled($periodOption)
            ? (PayrollPeriod::resolvePublicId($periodOption) ?: (is_numeric($periodOption) ? (int) $periodOption : null))
            : null;
        $branchId = filled($branchOption)
            ? (Branch::resolvePublicId($branchOption) ?: (is_numeric($branchOption) ? (int) $branchOption : null))
            : null;
        $employeeId = filled($employeeOption)
            ? (Employee::resolvePublicId($employeeOption) ?: (is_numeric($employeeOption) ? (int) $employeeOption : null))
            : null;

        if (filled($periodOption) && ! $periodId) {
            $this->error("Payroll period '{$periodOption}' was not found.");

            return self::FAILURE;
        }

        $changed = $absenceService->reconcileCounterpartHalfDayAbsences(
            payrollPeriodId: $periodId,
            branchId: $branchId,
            employeeId: $employeeId,
            includeLocked: $includeLocked,
        );

        $this->info("Reconciled {$changed} counterpart half-day Absent D.T.R record(s).");

        return self::SUCCESS;
    }
}
