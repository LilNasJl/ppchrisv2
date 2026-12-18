<?php

namespace Tests\Feature;

use App\Filament\Widgets\DtrManageTable;
use App\Models\Branch;
use App\Models\Dtr;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DtrManageRowActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_row_actions_render_and_are_callable(): void
    {
        $branch = Branch::query()->create(['branch_name' => 'B', 'branch_address' => 'x', 'mobile_no' => '09123456789',
            'employee_id' => 0, 'no_of_shifts' => 1, 'reg_sched_start' => '08:00:00', 'reg_sched_end' => '18:00:00',
            'is_24hrs' => false, 'has_broken_time' => false]);
        $employee = Employee::query()->create(['uid' => '0001', 'firstname' => 'A', 'lastname' => 'B', 'branch_id' => $branch->id,
            'fingerprint_id' => '555', 'hired_date' => '2025-01-01', 'employment_type' => 'Permanent',
            'schedule_type' => 'regular', 'rate_type' => 'monthly', 'monthly_rate' => 20000]);
        $period = PayrollPeriod::query()->create(['title' => 'P', 'date_start' => '2026-12-01', 'date_end' => '2026-12-15',
            'date_payout' => '2026-12-20', 'is_locked' => false]);
        $dtr = Dtr::query()->create(['payroll_period_id' => $period->id, 'branch_id' => $branch->id, 'employee_id' => $employee->id,
            'fingerprint_id' => '555', 'date_in' => '2026-12-02', 'date_out' => '2026-12-02', 'time_in' => '08:00:00',
            'time_out' => '18:00:00', 'schedule_type' => 'Regular', 'schedule_start' => '08:00:00', 'schedule_end' => '18:00:00',
            'day_part' => 'whole_day', 'entry_source' => 'imported', 'work_hrs' => 540, 'credited_work_hrs' => 540]);

        $admin = User::query()->where('username', 'masteradmin')->firstOrFail();
        $table = Livewire::actingAs($admin)->test(DtrManageTable::class, [
            'employeeId' => $employee->id, 'branchId' => $branch->id, 'periodId' => $period->id,
        ]);

        $this->assertCount(1, $table->instance()->getTableRecords());
        $table->assertTableActionExists('editDtr', null, $dtr);
        $table->assertTableActionVisible('editDtr', $dtr);
        $table->assertTableActionExists('deleteDtr', null, $dtr);
        $table->assertTableActionVisible('deleteDtr', $dtr);

        $table->callTableAction('editDtr', $dtr, [
            'dtr_type' => 'regular', 'date_in' => '2026-12-02', 'time_in' => '08:10:00',
            'date_out' => '2026-12-02', 'time_out' => '18:00:00',
            'schedule_start' => 'reg_sched_start', 'schedule_end' => 'reg_sched_end',
        ])->assertHasNoTableActionErrors();
        $this->assertSame('08:10:00', $dtr->fresh()->time_in);

        $table->callTableAction('deleteDtr', $dtr);
        $this->assertSame(0, Dtr::query()->count());
    }
}
