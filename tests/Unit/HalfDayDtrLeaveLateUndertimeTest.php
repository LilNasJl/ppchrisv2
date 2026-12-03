<?php

namespace Tests\Unit;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeVisibleDtr;
use App\Models\Leave;
use App\Models\PayrollPeriod;
use App\Services\DtrDayPartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalfDayDtrLeaveLateUndertimeTest extends TestCase
{
    use RefreshDatabase;

    protected DtrDayPartService $service;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(DtrDayPartService::class);

        $branch = Branch::create([
            'branch_name' => 'Main Branch',
            'branch_address' => '123 Main St',
        ]);
        $this->employee = Employee::create([
            'branch_id' => $branch->id,
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'rate_type' => 'monthly',
            'monthly_rate' => 16500.00,
        ]);
    }

    public function test_afternoon_duty_without_leave_has_240m_late(): void
    {
        $dtr = new EmployeeVisibleDtr([
            'employee_id' => $this->employee->id,
            'date_in' => '2026-11-11',
            'time_in' => '12:54:53',
            'date_out' => '2026-11-11',
            'time_out' => '18:03:11',
            'schedule_start' => '13:00:00',
            'schedule_end' => '18:00:00',
            'day_part' => DtrDayPartService::AFTERNOON,
            'schedule_type' => 'Regular',
            'late' => 0,
            'undertime' => 0,
        ]);

        $this->assertSame(240, $this->service->effectiveLate($dtr));
        $this->assertSame(0, $this->service->effectiveUndertime($dtr));
        $this->assertSame('-', $this->service->leaveApprovalLabel($dtr));
    }

    public function test_afternoon_duty_with_approved_morning_leave_overrides_late(): void
    {
        $leave = Leave::create([
            'employee_id' => $this->employee->id,
            'leave_type' => 'Sick Leave',
            'reason' => 'Doctor appointment',
            'leave_from' => '2026-11-11',
            'leave_to' => '2026-11-11',
            'is_half_day' => true,
            'half_day_period' => 'morning',
            'status' => 'Approved',
        ]);

        $dtr = new EmployeeVisibleDtr([
            'employee_id' => $this->employee->id,
            'date_in' => '2026-11-11',
            'time_in' => '12:54:53',
            'date_out' => '2026-11-11',
            'time_out' => '18:03:11',
            'schedule_start' => '13:00:00',
            'schedule_end' => '18:00:00',
            'day_part' => DtrDayPartService::AFTERNOON,
            'schedule_type' => 'Regular',
            'late' => 0,
            'undertime' => 0,
        ]);

        $this->assertSame(0, $this->service->effectiveLate($dtr));
        $this->assertSame(0, $this->service->effectiveUndertime($dtr));
        $this->assertSame('Approved: Sick Leave (Morning)', $this->service->leaveApprovalLabel($dtr));
    }

    public function test_afternoon_duty_with_pending_morning_leave_does_not_override_late(): void
    {
        $leave = Leave::create([
            'employee_id' => $this->employee->id,
            'leave_type' => 'Sick Leave',
            'reason' => 'Doctor appointment',
            'leave_from' => '2026-11-11',
            'leave_to' => '2026-11-11',
            'is_half_day' => true,
            'half_day_period' => 'morning',
            'status' => 'Pending',
        ]);

        $dtr = new EmployeeVisibleDtr([
            'employee_id' => $this->employee->id,
            'date_in' => '2026-11-11',
            'time_in' => '12:54:53',
            'date_out' => '2026-11-11',
            'time_out' => '18:03:11',
            'schedule_start' => '13:00:00',
            'schedule_end' => '18:00:00',
            'day_part' => DtrDayPartService::AFTERNOON,
            'schedule_type' => 'Regular',
            'late' => 0,
            'undertime' => 0,
        ]);

        $this->assertSame(240, $this->service->effectiveLate($dtr));
        $this->assertSame(0, $this->service->effectiveUndertime($dtr));
        $this->assertSame('Pending: Sick Leave (Morning)', $this->service->leaveApprovalLabel($dtr));
    }

    public function test_morning_duty_without_leave_has_240m_undertime(): void
    {
        $dtr = new EmployeeVisibleDtr([
            'employee_id' => $this->employee->id,
            'date_in' => '2026-11-25',
            'time_in' => '08:00:00',
            'date_out' => '2026-11-25',
            'time_out' => '12:00:00',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'day_part' => DtrDayPartService::MORNING,
            'schedule_type' => 'Regular',
            'late' => 0,
            'undertime' => 0,
        ]);

        $this->assertSame(0, $this->service->effectiveLate($dtr));
        $this->assertSame(240, $this->service->effectiveUndertime($dtr));
        $this->assertSame('-', $this->service->leaveApprovalLabel($dtr));
    }

    public function test_morning_duty_with_approved_afternoon_leave_overrides_undertime(): void
    {
        $leave = Leave::create([
            'employee_id' => $this->employee->id,
            'leave_type' => 'Vacation Leave',
            'reason' => 'Personal matter',
            'leave_from' => '2026-11-25',
            'leave_to' => '2026-11-25',
            'is_half_day' => true,
            'half_day_period' => 'afternoon',
            'status' => 'Approved',
        ]);

        $dtr = new EmployeeVisibleDtr([
            'employee_id' => $this->employee->id,
            'date_in' => '2026-11-25',
            'time_in' => '08:00:00',
            'date_out' => '2026-11-25',
            'time_out' => '12:00:00',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'day_part' => DtrDayPartService::MORNING,
            'schedule_type' => 'Regular',
            'late' => 0,
            'undertime' => 0,
        ]);

        $this->assertSame(0, $this->service->effectiveLate($dtr));
        $this->assertSame(0, $this->service->effectiveUndertime($dtr));
        $this->assertSame('Approved: Vacation Leave (Afternoon)', $this->service->leaveApprovalLabel($dtr));
    }

    public function test_complementary_morning_and_afternoon_entries_waive_phantom_240m_penalties_and_preserve_real_late_and_undertime(): void
    {
        $period = PayrollPeriod::create([
            'title' => 'Nov 26 - Dec 10, 2026',
            'date_start' => '2026-11-26',
            'date_end' => '2026-12-10',
            'date_payout' => '2026-12-15',
            'is_locked' => false,
        ]);

        // 1. Single Morning-only (07:58 - 12:12, no Afternoon) -> 0m Late, 240m Undertime for Monthly; 0m for Daily
        $singleAm = EmployeeVisibleDtr::create([
            'payroll_period_id' => $period->id,
            'branch_id' => $this->employee->branch_id,
            'employee_id' => $this->employee->id,
            'fingerprint_id' => '1001',
            'date_in' => '2026-12-01',
            'time_in' => '07:58:00',
            'date_out' => '2026-12-01',
            'time_out' => '12:12:00',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'day_part' => DtrDayPartService::MORNING,
            'schedule_type' => 'Regular',
            'late' => 0,
            'undertime' => 0,
            'credited_work_hrs' => 240,
        ]);

        $this->assertSame(0, $this->service->effectiveLate($singleAm));
        $this->assertSame(240, $this->service->effectiveUndertime($singleAm));
        $this->assertSame(0, $this->service->effectiveUndertime($singleAm, null, true));

        // 2. Single Afternoon-only very late (17:05 - 18:00 -> storedLate=245m on 13:00-18:00) -> 240 + 245 = 485m
        $veryLatePm = EmployeeVisibleDtr::create([
            'payroll_period_id' => $period->id,
            'branch_id' => $this->employee->branch_id,
            'employee_id' => $this->employee->id,
            'fingerprint_id' => '1001',
            'date_in' => '2026-12-04',
            'time_in' => '17:05:00',
            'date_out' => '2026-12-04',
            'time_out' => '18:00:00',
            'schedule_start' => '13:00:00',
            'schedule_end' => '18:00:00',
            'day_part' => DtrDayPartService::AFTERNOON,
            'schedule_type' => 'Regular',
            'late' => 245,
            'undertime' => 0,
            'credited_work_hrs' => 55,
        ]);

        $this->assertSame(485, $this->service->effectiveLate($veryLatePm));
        $this->assertSame(0, $this->service->effectiveUndertime($veryLatePm));

        // 3. Dec 2 Complementary Morning (07:54 - 12:14) + Afternoon (14:05 - 18:36)
        $dec2Morning = EmployeeVisibleDtr::create([
            'payroll_period_id' => $period->id,
            'branch_id' => $this->employee->branch_id,
            'employee_id' => $this->employee->id,
            'fingerprint_id' => '1001',
            'date_in' => '2026-12-02',
            'time_in' => '07:54:37',
            'date_out' => '2026-12-02',
            'time_out' => '12:14:07',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'day_part' => DtrDayPartService::MORNING,
            'schedule_type' => 'Regular',
            'late' => 0,
            'undertime' => 0,
            'credited_work_hrs' => 240,
        ]);

        $dec2Afternoon = EmployeeVisibleDtr::create([
            'payroll_period_id' => $period->id,
            'branch_id' => $this->employee->branch_id,
            'employee_id' => $this->employee->id,
            'fingerprint_id' => '1001',
            'date_in' => '2026-12-02',
            'time_in' => '14:05:05',
            'date_out' => '2026-12-02',
            'time_out' => '18:36:18',
            'schedule_start' => '13:00:00',
            'schedule_end' => '18:00:00',
            'day_part' => DtrDayPartService::AFTERNOON,
            'schedule_type' => 'Regular',
            'late' => 65,
            'undertime' => 0,
            'credited_work_hrs' => 235,
        ]);

        // Even without passing $dateRecords, DB sibling lookup waives +240m on both rows!
        $this->assertSame(0, $this->service->effectiveLate($dec2Morning));
        $this->assertSame(0, $this->service->effectiveUndertime($dec2Morning));
        $this->assertSame(65, $this->service->effectiveLate($dec2Afternoon));
        $this->assertSame(0, $this->service->effectiveUndertime($dec2Afternoon));
    }
}
