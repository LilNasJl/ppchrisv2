<?php

namespace Tests\Feature;

use App\Filament\Pages\DtrManage;
use App\Filament\Widgets\DtrManageTable;
use App\Models\Branch;
use App\Models\Dtr;
use App\Models\Employee;
use App\Models\EmployeeVisibleDtr;
use App\Models\PayrollPeriod;
use App\Models\User;
use App\Services\AutomaticAbsenceService;
use App\Services\DtrAttendanceUnitService;
use App\Services\Imports\DtrImportService;
use App\Services\PayrollCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

class HalfDayCounterpartAbsenceAndMultiEntryTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private Employee $employee;

    private PayrollPeriod $period;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-10-26 10:00:00', 'Asia/Manila'));

        $this->branch = Branch::query()->create([
            'branch_name' => 'MAIN OFFICE',
            'branch_address' => 'Test Address',
            'mobile_no' => '09123456789',
            'employee_id' => 0,
            'no_of_shifts' => 3,
            'reg_sched_start' => '08:00:00',
            'reg_sched_end' => '18:00:00',
            'shift3_start' => '22:00:00',
            'shift3_end' => '06:00:00',
            'is_24hrs' => true,
            'has_broken_time' => false,
        ]);

        $this->employee = Employee::query()->create([
            'uid' => '0091',
            'firstname' => 'Junna',
            'lastname' => 'Martinez',
            'branch_id' => $this->branch->id,
            'fingerprint_id' => '723352',
            'hired_date' => '2025-01-01',
            'employment_type' => 'Permanent',
            'schedule_type' => 'regular',
            'rate_type' => 'monthly',
            'monthly_rate' => 16500.00,
            'daily_rate' => 634.62,
        ]);

        $this->period = PayrollPeriod::query()->create([
            'title' => 'Oct 11 - 25, 2026',
            'date_start' => '2026-10-11',
            'date_end' => '2026-10-25',
            'date_payout' => '2026-10-30',
            'is_locked' => false,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_morning_half_day_marks_afternoon_absent_with_zero_false_undertime(): void
    {
        app(DtrImportService::class)->importRows([[
            'batch_id' => 'OCT23-AM',
            'payroll_period_id' => $this->period->id,
            'branch_id' => $this->branch->id,
            'fingerprint_id' => '723352',
            'date_in' => '2026-10-23',
            'date_out' => '2026-10-23',
            'time_in' => '07:58:42',
            'time_out' => '12:32:41',
            'schedule_type' => 'Regular',
            'schedule_start' => '08:00:00',
            'schedule_end' => '18:00:00',
        ]], 'Oct 23 Morning');

        $rows = Dtr::query()->whereDate('date_in', '2026-10-23')->orderBy('id')->get();
        $this->assertCount(2, $rows);

        $morning = $rows->firstWhere('is_absent', false);
        $afternoonAbsent = $rows->firstWhere('is_absent', true);

        $this->assertSame('morning', $morning->day_part);
        $this->assertSame('08:00:00', $morning->schedule_start);
        $this->assertSame('12:00:00', $morning->schedule_end);
        $this->assertSame(0, (int) $morning->late);
        $this->assertSame(0, (int) $morning->undertime);
        $this->assertSame(240, (int) $morning->credited_work_hrs);

        $this->assertSame('Absent', $afternoonAbsent->schedule_type);
        $this->assertSame('afternoon', $afternoonAbsent->day_part);
        $this->assertSame('13:00:00', $afternoonAbsent->schedule_start);
        $this->assertSame('18:00:00', $afternoonAbsent->schedule_end);
        $this->assertSame(240, (int) $afternoonAbsent->absence_minutes);
        $this->assertSame(AutomaticAbsenceService::SOURCE, $afternoonAbsent->entry_source);

        $page = new DtrManage;
        $page->employeeId = $this->employee->id;
        $page->branchId = $this->branch->id;
        $page->periodId = $this->period->id;
        $summary = $page->getSummaryMetrics();

        $this->assertSame(0.5, $summary['total_days_work']);
        $this->assertSame(0.5, $summary['absent_days']);
        $this->assertSame(0, $summary['late']);
        $this->assertSame(0, $summary['undertime']);

        $payroll = app(PayrollCalculator::class)->row($this->employee->fresh(), $this->period);
        $this->assertEquals(0, $payroll['undertime_minutes']);
        $this->assertEquals(0, $payroll['undertime_amount']);
        $this->assertEquals(0, $payroll['late']);
        $this->assertEqualsWithDelta($payroll['rate_per_day'] * 0.5, $payroll['halfday'], 0.02);
    }

    public function test_afternoon_half_day_marks_morning_absent_and_keeps_only_own_afternoon_late(): void
    {
        app(DtrImportService::class)->importRows([[
            'batch_id' => 'OCT23-PM',
            'payroll_period_id' => $this->period->id,
            'branch_id' => $this->branch->id,
            'fingerprint_id' => '723352',
            'date_in' => '2026-10-23',
            'date_out' => '2026-10-23',
            'time_in' => '14:05:00',
            'time_out' => '18:00:00',
            'schedule_type' => 'Regular',
            'schedule_start' => '08:00:00',
            'schedule_end' => '18:00:00',
        ]], 'Oct 23 Afternoon');

        $morningAbsent = Dtr::query()->whereDate('date_in', '2026-10-23')->where('is_absent', true)->sole();
        $afternoonWorked = Dtr::query()->whereDate('date_in', '2026-10-23')->where('is_absent', false)->sole();

        $this->assertSame('morning', $morningAbsent->day_part);
        $this->assertSame('08:00:00', $morningAbsent->schedule_start);
        $this->assertSame('12:00:00', $morningAbsent->schedule_end);
        $this->assertSame(240, (int) $morningAbsent->absence_minutes);

        $this->assertSame('afternoon', $afternoonWorked->day_part);
        $this->assertSame(65, (int) $afternoonWorked->late);
        $this->assertSame(0, (int) $afternoonWorked->undertime);

        $page = new DtrManage;
        $page->employeeId = $this->employee->id;
        $page->branchId = $this->branch->id;
        $page->periodId = $this->period->id;
        $summary = $page->getSummaryMetrics();

        $this->assertSame(0.5, $summary['absent_days']);
        $this->assertSame(65, $summary['late']);
        $this->assertSame(0, $summary['undertime']);
    }

    public function test_multiple_entries_in_single_day_8_to_9_and_10_to_5_merge_cleanly_without_duplicate_days(): void
    {
        $this->branch->update(['reg_sched_start' => '08:00:00', 'reg_sched_end' => '17:00:00']);

        app(DtrImportService::class)->importRows([
            [
                'batch_id' => 'SPLIT-1',
                'payroll_period_id' => $this->period->id,
                'branch_id' => $this->branch->id,
                'fingerprint_id' => '723352',
                'date_in' => '2026-10-22',
                'date_out' => '2026-10-22',
                'time_in' => '08:00:00',
                'time_out' => '09:00:00',
                'schedule_type' => 'Regular',
                'schedule_start' => '08:00:00',
                'schedule_end' => '17:00:00',
            ],
            [
                'batch_id' => 'SPLIT-1',
                'payroll_period_id' => $this->period->id,
                'branch_id' => $this->branch->id,
                'fingerprint_id' => '723352',
                'date_in' => '2026-10-22',
                'date_out' => '2026-10-22',
                'time_in' => '10:00:00',
                'time_out' => '17:00:00',
                'schedule_type' => 'Regular',
                'schedule_start' => '08:00:00',
                'schedule_end' => '17:00:00',
            ],
        ], 'Split Day');

        $rows = Dtr::query()->whereDate('date_in', '2026-10-22')->orderBy('time_in')->get();
        $this->assertCount(2, $rows);
        $this->assertSame(0, Dtr::query()->where('is_absent', true)->count());

        $firstSegment = $rows[0];
        $representative = $rows[1];

        $this->assertSame('morning', $firstSegment->day_part);
        $this->assertTrue(app(DtrAttendanceUnitService::class)->isMergedContinuationSegment($firstSegment, $rows));
        $this->assertFalse(app(DtrAttendanceUnitService::class)->isMergedContinuationSegment($representative, $rows));

        $this->assertSame('whole_day', $representative->day_part);
        $this->assertSame(0, (int) $representative->late);
        $this->assertSame(60, (int) $representative->undertime);
        $this->assertSame(420, (int) $representative->credited_work_hrs);

        $page = new DtrManage;
        $page->employeeId = $this->employee->id;
        $page->branchId = $this->branch->id;
        $page->periodId = $this->period->id;
        $summary = $page->getSummaryMetrics();

        $this->assertSame(1.0, $summary['total_days_work']);
        $this->assertSame(0.0, $summary['absent_days']);
        $this->assertSame(60, $summary['undertime']);
    }

    public function test_shift3_24hr_overnight_entries_are_never_split_into_half_day_absences(): void
    {
        $shiftEmployee = Employee::query()->create([
            'uid' => '0099',
            'firstname' => 'Night',
            'lastname' => 'Attendant',
            'branch_id' => $this->branch->id,
            'fingerprint_id' => '990099',
            'hired_date' => '2025-01-01',
            'employment_type' => 'Permanent',
            'schedule_type' => 'shift',
            'rate_type' => 'daily',
            'daily_rate' => 525.00,
        ]);

        app(DtrImportService::class)->importRows([
            [
                'batch_id' => 'SHIFT3-SPLIT',
                'payroll_period_id' => $this->period->id,
                'branch_id' => $this->branch->id,
                'fingerprint_id' => '990099',
                'date_in' => '2026-10-22',
                'date_out' => '2026-10-22',
                'time_in' => '22:00:00',
                'time_out' => '23:30:00',
                'schedule_type' => 'Shift3',
                'schedule_start' => '22:00:00',
                'schedule_end' => '06:00:00',
            ],
            [
                'batch_id' => 'SHIFT3-SPLIT',
                'payroll_period_id' => $this->period->id,
                'branch_id' => $this->branch->id,
                'fingerprint_id' => '990099',
                'date_in' => '2026-10-23',
                'date_out' => '2026-10-23',
                'time_in' => '00:30:00',
                'time_out' => '06:00:00',
                'schedule_type' => 'Shift3',
                'schedule_start' => '22:00:00',
                'schedule_end' => '06:00:00',
            ],
        ], 'Shift 3 Split');

        $rows = Dtr::query()->where('fingerprint_id', '990099')->orderBy('date_in')->orderBy('time_in')->get();
        $this->assertCount(2, $rows);
        $this->assertSame(0, Dtr::query()->where('fingerprint_id', '990099')->where('is_absent', true)->count());
        $this->assertSame(1.0, app(DtrAttendanceUnitService::class)->attendanceDays($rows));
        $this->assertTrue(app(DtrAttendanceUnitService::class)->isMergedContinuationSegment($rows[0], $rows));
        $this->assertSame(420, (int) $rows[1]->credited_work_hrs);
        $this->assertSame(60, (int) $rows[1]->undertime);

        $payroll = app(PayrollCalculator::class)->row($shiftEmployee->fresh(), $this->period);
        $this->assertGreaterThan(0, $payroll['shift3_premium']);
    }

    public function test_compact_table_renders_and_cli_backfills_locked_period(): void
    {
        $dtr = Dtr::query()->create([
            'payroll_period_id' => $this->period->id,
            'branch_id' => $this->branch->id,
            'employee_id' => $this->employee->id,
            'fingerprint_id' => '723352',
            'date_in' => '2026-10-23',
            'date_out' => '2026-10-23',
            'time_in' => '07:58:42',
            'time_out' => '12:32:41',
            'schedule_type' => 'Regular',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'day_part' => 'morning',
            'work_hrs' => 241,
            'credited_work_hrs' => 240,
            'entry_source' => 'imported',
        ]);
        $this->assertNotNull($dtr->id);

        $this->period->update(['is_locked' => true]);

        // Even when the branch is listed in payroll_period_branch_exclusions (roster printing filter),
        // existing half-day DTR rows must still materialize their counterpart half-day Absent row.
        \App\Models\PayrollPeriodBranchExclusion::query()->create([
            'payroll_period_id' => $this->period->id,
            'branch_id' => $this->branch->id,
        ]);

        // Without --include-locked, locked periods are skipped
        Artisan::call('dtr:reconcile-halfday-absences', ['--period' => $this->period->id]);
        $this->assertSame(0, Dtr::query()->where('is_absent', true)->count());

        // With --include-locked, missing counterpart half-day Absent row is materialized
        Artisan::call('dtr:reconcile-halfday-absences', [
            '--period' => $this->period->publicKey(),
            '--include-locked' => true,
        ]);
        $this->assertSame(1, Dtr::query()->where('is_absent', true)->where('day_part', 'afternoon')->count());
        $this->assertSame(1, EmployeeVisibleDtr::query()->where('is_absent', true)->where('day_part', 'afternoon')->count());

        $admin = User::factory()->create(['role' => 'admin', 'is_disabled' => false]);
        Livewire::actingAs($admin)->test(DtrManageTable::class, [
            'employeeId' => $this->employee->id,
            'branchId' => $this->branch->id,
            'periodId' => $this->period->id,
        ])
            ->assertSee('Absent • Afternoon')
            ->assertSee('0.5 d Absent')
            ->assertSee('07:58 AM – 12:32 PM');
    }
}
