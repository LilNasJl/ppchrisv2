<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Dtr;
use App\Models\Employee;
use App\Models\EmployeeVisibleDtr;
use App\Models\Holiday;
use App\Models\HolidayEmployeeExclusion;
use App\Models\HolidayType;
use App\Models\PayrollPeriod;
use App\Models\User;
use App\Services\AutomaticAbsenceService;
use App\Services\DtrAttendanceUnitService;
use App\Services\DtrDayPartService;
use App\Services\Imports\DtrImportService;
use App\Services\OvertimeApprovalService;
use App\Services\PayrollCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\TestCase;

#[RequiresPhpExtension('pdo_sqlite')]
class DtrImportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_import_credits_employee_home_branch_and_preserves_source_station(): void
    {
        [$station, $period] = $this->importContext();
        $home = Branch::query()->create([
            'branch_name' => 'Main Office', 'branch_address' => 'Office',
            'mobile_no' => '09123456789', 'employee_id' => 0, 'no_of_shifts' => 1,
            'reg_sched_start' => '08:00:00', 'reg_sched_end' => '18:00:00',
            'is_24hrs' => false, 'has_broken_time' => false,
        ]);
        $employee = Employee::query()->create([
            'uid' => '1001', 'firstname' => 'Cross', 'lastname' => 'Station',
            'branch_id' => $home->id, 'fingerprint_id' => '12345',
            'employment_type' => 'Permanent', 'rate_type' => 'daily', 'daily_rate' => 500,
        ]);

        $result = app(DtrImportService::class)->importRows([
            $this->row($station, $period, ['Fingerprint ID' => '12345']),
        ], 'Cross-station HR import');

        $this->assertSame(1, $result['successful']);
        $this->assertDatabaseHas('dtrs', [
            'employee_id' => $employee->id,
            'branch_id' => $home->id,
            'source_branch_id' => $station->id,
        ]);
    }

    public function test_hr_file_without_branch_ids_routes_each_fingerprint_to_its_home_branch(): void
    {
        [$firstBranch, $period] = $this->importContext();
        $secondBranch = Branch::query()->create([
            'branch_name' => 'Other Branch', 'branch_address' => 'Other',
            'mobile_no' => '09123456789', 'employee_id' => 0, 'no_of_shifts' => 1,
            'reg_sched_start' => '08:00:00', 'reg_sched_end' => '18:00:00',
            'is_24hrs' => false, 'has_broken_time' => false,
        ]);
        $firstEmployee = Employee::query()->create([
            'uid' => '1001', 'firstname' => 'First', 'lastname' => 'Employee',
            'branch_id' => $firstBranch->id, 'fingerprint_id' => '12345',
            'employment_type' => 'Permanent', 'rate_type' => 'daily', 'daily_rate' => 500,
        ]);
        $secondEmployee = Employee::query()->create([
            'uid' => '1002', 'firstname' => 'Second', 'lastname' => 'Employee',
            'branch_id' => $secondBranch->id, 'fingerprint_id' => '67890',
            'employment_type' => 'Permanent', 'rate_type' => 'daily', 'daily_rate' => 500,
        ]);
        $firstRow = $this->row($firstBranch, $period, ['Fingerprint ID' => '12345']);
        $secondRow = $this->row($secondBranch, $period, ['Fingerprint ID' => '67890']);
        unset($firstRow['Branch ID'], $secondRow['Branch ID']);

        $result = app(DtrImportService::class)->importRows([$firstRow, $secondRow], 'Branch-free HR import');

        $this->assertSame(2, $result['successful']);
        $this->assertDatabaseHas('dtrs', [
            'employee_id' => $firstEmployee->id, 'branch_id' => $firstBranch->id,
            'source_branch_id' => null,
        ]);
        $this->assertDatabaseHas('dtrs', [
            'employee_id' => $secondEmployee->id, 'branch_id' => $secondBranch->id,
            'source_branch_id' => null,
        ]);
    }

    public function test_hr_file_without_branch_rejects_unmatched_fingerprint_without_saving(): void
    {
        [$branch, $period] = $this->importContext();
        $row = $this->row($branch, $period);
        unset($row['Branch ID']);

        $result = app(DtrImportService::class)->importRows([$row], 'Unmatched branch-free import');

        $this->assertSame(0, $result['successful']);
        $this->assertSame(1, $result['failed']);
        $this->assertStringContainsString('does not match an active employee', $result['errors'][0]['message']);
        $this->assertDatabaseCount('dtrs', 0);
    }

    public function test_hr_import_endpoint_accepts_a_file_row_without_branch_id(): void
    {
        [$branch, $period] = $this->importContext();
        $employee = Employee::query()->create([
            'uid' => '1003', 'firstname' => 'Route', 'lastname' => 'Employee',
            'branch_id' => $branch->id, 'fingerprint_id' => '34567',
            'employment_type' => 'Permanent', 'rate_type' => 'daily', 'daily_rate' => 500,
        ]);
        $row = $this->row($branch, $period, ['Fingerprint ID' => '34567']);
        unset($row['Branch ID']);
        $this->actingAs(User::factory()->create(['role' => 'hr']));

        $this->postJson(route('hr_tools.import.dtr'), [
            'import_name' => 'HR route branch-free file', 'rows' => [$row],
        ])->assertSuccessful()->assertJsonPath('successful', 1);
        $this->assertDatabaseHas('dtrs', [
            'employee_id' => $employee->id,
            'branch_id' => $branch->id,
            'source_branch_id' => null,
        ]);
    }

    public function test_forgot_to_punch_accepts_its_four_naturally_empty_fields(): void
    {
        [$branch, $period] = $this->importContext();
        $row = $this->row($branch, $period, [
            'Schedule Type' => 'Forgot to Punch',
            'Date Out' => '',
            'Time Out' => '',
            'Schedule Start' => '',
            'Schedule End' => '',
        ]);

        $result = app(DtrImportService::class)->importRows([$row], 'Forgot punch import');

        $this->assertSame(1, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseHas('dtrs', [
            'fingerprint_id' => '999999',
            'schedule_type' => 'Forgot to Punch',
            'date_out' => null,
            'time_out' => null,
            'schedule_start' => null,
            'schedule_end' => null,
            'is_absent' => 0,
            'is_imported' => 1,
        ]);
    }

    public function test_missing_timeout_is_inferred_as_forgot_to_punch_even_when_source_label_is_regular(): void
    {
        [$branch, $period] = $this->importContext();
        $row = $this->row($branch, $period, [
            'Date Out' => '',
            'Time Out' => '',
        ]);

        $result = app(DtrImportService::class)->importRows([$row], 'Inferred forgot punch');

        $this->assertSame(1, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseHas('dtrs', [
            'fingerprint_id' => '999999',
            'schedule_type' => 'Forgot to Punch',
            'date_out' => null,
            'time_out' => null,
            'schedule_start' => null,
            'schedule_end' => null,
        ]);
    }

    public function test_date_in_must_belong_to_the_selected_open_period(): void
    {
        [$branch, $period] = $this->importContext();
        $row = $this->row($branch, $period, [
            'Date In' => '2026-08-01',
            'Date Out' => '2026-08-01',
        ]);

        $result = app(DtrImportService::class)->importRows([$row], 'Wrong period');

        $this->assertSame(0, $result['successful']);
        $this->assertSame(1, $result['failed']);
        $this->assertStringContainsString('within the selected payroll period', $result['errors'][0]['message']);
        $this->assertDatabaseCount('dtrs', 0);
    }

    public function test_locked_period_rejects_imports(): void
    {
        [$branch, $period] = $this->importContext(locked: true);

        $result = app(DtrImportService::class)->importRows([
            $this->row($branch, $period),
        ], 'Locked period');

        $this->assertSame(0, $result['successful']);
        $this->assertSame(1, $result['failed']);
        $this->assertStringContainsString('locked', $result['errors'][0]['message']);
        $this->assertDatabaseCount('dtrs', 0);
    }

    public function test_non_overlapping_same_day_shifts_are_both_imported(): void
    {
        [$branch, $period] = $this->importContext();
        $morning = $this->row($branch, $period, [
            'Time In' => '08:00:00',
            'Time Out' => '12:00:00',
        ]);
        $afternoon = $this->row($branch, $period, [
            'Time In' => '13:00:00',
            'Time Out' => '17:00:00',
            'Schedule Type' => 'Shift2',
            'Schedule Start' => '13:00:00',
            'Schedule End' => '18:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$morning, $afternoon], 'Split shifts');

        $this->assertSame(2, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseCount('dtrs', 2);
    }

    public function test_two_sessions_of_one_shift_are_imported_but_calculated_once(): void
    {
        [$branch, $period] = $this->importContext();
        $first = $this->row($branch, $period, [
            'Time In' => '04:30:00', 'Time Out' => '06:00:00',
            'Schedule Type' => 'Shift1', 'Schedule Start' => '04:30:00', 'Schedule End' => '12:30:00',
        ]);
        $second = $this->row($branch, $period, [
            'Time In' => '06:30:00', 'Time Out' => '12:30:00',
            'Schedule Type' => 'Shift1', 'Schedule Start' => '04:30:00', 'Schedule End' => '12:30:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$first, $second], 'Split Shift1');
        $rows = Dtr::query()->where('fingerprint_id', '999999')->get();

        $this->assertSame(2, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertCount(2, $rows);
        $this->assertSame(0, (int) $rows->sum('late'));
        $this->assertSame(30, (int) $rows->sum('undertime'));
        $this->assertSame(450, (int) $rows->sum('credited_work_hrs'));
        $this->assertSame(1.0, app(DtrAttendanceUnitService::class)->dailyRatePayUnits($rows));
    }

    public function test_regular_emergency_exit_and_return_are_one_workday(): void
    {
        [$branch, $period] = $this->importContext();
        $first = $this->row($branch, $period, [
            'Time In' => '08:00:00', 'Time Out' => '10:00:00',
        ]);
        $second = $this->row($branch, $period, [
            'Time In' => '10:30:00', 'Time Out' => '18:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$first, $second], 'Emergency exit and return');
        $rows = Dtr::query()->where('fingerprint_id', '999999')->get();

        $this->assertSame(2, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertCount(2, $rows);
        $this->assertSame(0, (int) $rows->sum('late'));
        $this->assertSame(30, (int) $rows->sum('undertime'));
        $this->assertSame(510, (int) $rows->sum('credited_work_hrs'));
        $this->assertSame(1.0, app(DtrAttendanceUnitService::class)->dailyRatePayUnits($rows));
    }

    public function test_split_broken_segment_does_not_create_an_extra_half_day(): void
    {
        [$branch, $period] = $this->importContext();
        $first = $this->row($branch, $period, [
            'Time In' => '06:00:00', 'Time Out' => '07:00:00',
            'Schedule Type' => 'Brkn1', 'Schedule Start' => '06:00:00', 'Schedule End' => '10:00:00',
        ]);
        $second = $this->row($branch, $period, [
            'Time In' => '07:15:00', 'Time Out' => '10:00:00',
            'Schedule Type' => 'Brkn1', 'Schedule Start' => '06:00:00', 'Schedule End' => '10:00:00',
        ]);
        $afternoon = $this->row($branch, $period, [
            'Time In' => '14:00:00', 'Time Out' => '18:00:00',
            'Schedule Type' => 'Brkn2', 'Schedule Start' => '14:00:00', 'Schedule End' => '18:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$first, $second, $afternoon], 'Split broken segment');
        $rows = Dtr::query()->where('fingerprint_id', '999999')->get();

        $this->assertSame(3, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertCount(3, $rows);
        $this->assertSame(15, (int) $rows->sum('undertime'));
        $this->assertSame(1.0, app(DtrAttendanceUnitService::class)->dailyRatePayUnits($rows));
    }

    public function test_split_overnight_shift_is_one_duty_date_and_one_pay_unit(): void
    {
        [$branch, $period] = $this->importContext();
        $first = $this->row($branch, $period, [
            'Time In' => '20:30:00', 'Time Out' => '23:00:00',
            'Schedule Type' => 'Shift3', 'Schedule Start' => '20:30:00', 'Schedule End' => '04:30:00',
        ]);
        $second = $this->row($branch, $period, [
            'Date In' => '2026-07-22', 'Date Out' => '2026-07-22',
            'Time In' => '00:15:00', 'Time Out' => '04:30:00',
            'Schedule Type' => 'Shift3', 'Schedule Start' => '20:30:00', 'Schedule End' => '04:30:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$first, $second], 'Split Shift3');
        $rows = Dtr::query()->where('fingerprint_id', '999999')->get();

        $this->assertSame(2, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertCount(2, $rows);
        $this->assertSame(75, (int) $rows->sum('undertime'));
        $this->assertSame(1.0, app(DtrAttendanceUnitService::class)->dailyRatePayUnits($rows));
    }

    public function test_completed_session_followed_by_later_forgot_to_punch_is_imported(): void
    {
        [$branch, $period] = $this->importContext();
        $period->update(['date_end' => '2026-08-15']);

        $completed = $this->row($branch, $period, [
            'Fingerprint ID' => '970824',
            'Name' => 'RIZZEL',
            'Date In' => '2026-08-03',
            'Time In' => '08:01:57',
            'Date Out' => '2026-08-03',
            'Time Out' => '15:03:55',
        ]);
        $forgot = $this->row($branch, $period, [
            'Fingerprint ID' => '970824',
            'Name' => 'RIZZEL',
            'Date In' => '2026-08-03',
            'Time In' => '18:01:30',
            'Date Out' => '',
            'Time Out' => '',
            'Schedule Type' => 'Forgot to Punch',
            'Schedule Start' => '',
            'Schedule End' => '',
        ]);

        $result = app(DtrImportService::class)->importRows([$completed, $forgot], 'Multiple daily sessions');

        $this->assertSame(2, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseHas('dtrs', [
            'fingerprint_id' => '970824',
            'date_in' => '2026-08-03',
            'time_in' => '08:01:57',
            'time_out' => '15:03:55',
        ]);
        $this->assertDatabaseHas('dtrs', [
            'fingerprint_id' => '970824',
            'date_in' => '2026-08-03',
            'time_in' => '18:01:30',
            'time_out' => null,
            'schedule_type' => 'Forgot to Punch',
        ]);
    }

    public function test_forgot_to_punch_starting_inside_completed_session_is_rejected(): void
    {
        [$branch, $period] = $this->importContext();
        $completed = $this->row($branch, $period, [
            'Time In' => '08:00:00',
            'Time Out' => '15:00:00',
        ]);
        $overlappingForgot = $this->row($branch, $period, [
            'Time In' => '14:30:00',
            'Date Out' => '',
            'Time Out' => '',
            'Schedule Type' => 'Forgot to Punch',
            'Schedule Start' => '',
            'Schedule End' => '',
        ]);

        $result = app(DtrImportService::class)->importRows([$completed, $overlappingForgot], 'Overlapping open punch');

        $this->assertSame(0, $result['successful']);
        $this->assertSame(1, $result['failed']);
        $this->assertSame(2, $result['errors'][0]['row']);
        $this->assertStringContainsString('overlaps', $result['errors'][0]['message']);
        $this->assertDatabaseCount('dtrs', 0);
    }

    public function test_completed_session_after_an_unresolved_punch_is_rejected(): void
    {
        [$branch, $period] = $this->importContext();
        $open = $this->row($branch, $period, [
            'Time In' => '08:00:00',
            'Date Out' => '',
            'Time Out' => '',
            'Schedule Type' => 'Forgot to Punch',
            'Schedule Start' => '',
            'Schedule End' => '',
        ]);
        $laterCompleted = $this->row($branch, $period, [
            'Time In' => '13:00:00',
            'Time Out' => '18:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$open, $laterCompleted], 'Unresolved earlier punch');

        $this->assertSame(0, $result['successful']);
        $this->assertSame(1, $result['failed']);
        $this->assertSame(2, $result['errors'][0]['row']);
        $this->assertStringContainsString('earlier punch remains open', $result['errors'][0]['message']);
        $this->assertDatabaseCount('dtrs', 0);
    }

    public function test_forgot_to_punch_does_not_block_a_completed_session_on_the_next_day(): void
    {
        [$branch, $period] = $this->importContext();
        $period->update([
            'date_start' => '2026-07-28',
            'date_end' => '2026-08-15',
        ]);

        $forgot = $this->row($branch, $period, [
            'Fingerprint ID' => '830729',
            'Name' => 'EFREN',
            'Date In' => '2026-07-28',
            'Time In' => '18:00:49',
            'Date Out' => '',
            'Time Out' => '',
            'Schedule Type' => 'Forgot to Punch',
            'Schedule Start' => '',
            'Schedule End' => '',
        ]);
        $nextDay = $this->row($branch, $period, [
            'Fingerprint ID' => '830729',
            'Name' => 'EFREN',
            'Date In' => '2026-07-29',
            'Time In' => '07:49:36',
            'Date Out' => '2026-07-29',
            'Time Out' => '18:00:04',
        ]);

        $result = app(DtrImportService::class)->importRows([$forgot, $nextDay], 'Calendar cutoff');

        $this->assertSame(2, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseCount('dtrs', 2);
    }

    public function test_forgot_to_punch_still_blocks_a_later_completed_session_on_the_same_day(): void
    {
        [$branch, $period] = $this->importContext();
        $forgot = $this->row($branch, $period, [
            'Time In' => '08:00:00',
            'Date Out' => '',
            'Time Out' => '',
            'Schedule Type' => 'Forgot to Punch',
            'Schedule Start' => '',
            'Schedule End' => '',
        ]);
        $laterCompleted = $this->row($branch, $period, [
            'Time In' => '13:00:00',
            'Time Out' => '18:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$forgot, $laterCompleted], 'Same-day conflict');

        $this->assertSame(0, $result['successful']);
        $this->assertSame(1, $result['failed']);
        $this->assertSame(2, $result['errors'][0]['row']);
        $this->assertDatabaseCount('dtrs', 0);
    }

    public function test_broken_shifts_are_imported_as_distinct_half_day_segments(): void
    {
        [$branch, $period] = $this->importContext();
        $firstSegment = $this->row($branch, $period, [
            'Time In' => '08:00:00',
            'Time Out' => '12:00:00',
            'Schedule Type' => 'Broken Shift 1',
            'Schedule Start' => '08:00:00',
            'Schedule End' => '12:00:00',
        ]);
        $secondSegment = $this->row($branch, $period, [
            'Time In' => '13:00:00',
            'Time Out' => '17:00:00',
            'Schedule Type' => 'Broken Shift 2',
            'Schedule Start' => '13:00:00',
            'Schedule End' => '17:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$firstSegment, $secondSegment], 'Broken shifts');

        $this->assertSame(2, $result['successful']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseHas('dtrs', [
            'schedule_type' => 'Brkn1',
            'day_part' => 'morning',
        ]);
        $this->assertDatabaseHas('dtrs', [
            'schedule_type' => 'Brkn2',
            'day_part' => 'afternoon',
        ]);
    }

    public function test_overlapping_same_day_punches_cancel_the_entire_batch(): void
    {
        [$branch, $period] = $this->importContext();
        $first = $this->row($branch, $period, [
            'Time In' => '08:00:00',
            'Time Out' => '12:00:00',
        ]);
        $overlap = $this->row($branch, $period, [
            'Time In' => '11:30:00',
            'Time Out' => '15:00:00',
            'Schedule Type' => 'Shift2',
            'Schedule Start' => '11:00:00',
            'Schedule End' => '18:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$first, $overlap], 'Overlap');

        $this->assertSame(0, $result['successful']);
        $this->assertSame(1, $result['failed']);
        $this->assertSame(2, $result['errors'][0]['row']);
        $this->assertDatabaseCount('dtrs', 0);
    }

    public function test_regular_morning_half_day_is_imported_without_missing_afternoon_undertime(): void
    {
        [$branch, $period] = $this->importContext();

        $result = app(DtrImportService::class)->importRows([
            $this->row($branch, $period, [
                'Time In' => '08:15:00',
                'Time Out' => '12:00:00',
            ]),
        ], 'Morning half day');

        $this->assertSame(1, $result['successful']);
        $this->assertDatabaseHas('dtrs', [
            'day_part' => 'morning',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'late' => 15,
            'undertime' => 0,
        ]);
    }

    public function test_regular_afternoon_half_day_is_imported_without_missing_morning_late(): void
    {
        [$branch, $period] = $this->importContext();

        $result = app(DtrImportService::class)->importRows([
            $this->row($branch, $period, [
                'Time In' => '13:00:00',
                'Time Out' => '17:30:00',
            ]),
        ], 'Afternoon half day');

        $this->assertSame(1, $result['successful']);
        $this->assertDatabaseHas('dtrs', [
            'day_part' => 'afternoon',
            'schedule_start' => '13:00:00',
            'schedule_end' => '18:00:00',
            'late' => 0,
            'undertime' => 30,
        ]);
    }

    public function test_regular_employee_weekday_afternoon_punch_labeled_overtime_by_device_is_normalized_to_regular_half_day(): void
    {
        [$branch, $period] = $this->importContext();
        $employee = Employee::query()->create([
            'uid' => 'PF-0091',
            'firstname' => 'Junna',
            'lastname' => 'Martinez',
            'branch_id' => $branch->id,
            'fingerprint_id' => '723352',
            'employment_type' => 'Permanent',
            'schedule_type' => 'regular',
            'rate_type' => 'monthly',
            'monthly_rate' => 15000,
        ]);

        $result = app(DtrImportService::class)->importRows([
            $this->row($branch, $period, [
                'Fingerprint ID' => '723352',
                'Name' => 'JUNNA',
                'Date In' => '2026-07-22', // Wednesday
                'Time In' => '12:54:53',
                'Date Out' => '2026-07-22',
                'Time Out' => '18:03:11',
                'Schedule Type' => 'Overtime',
                'Schedule Start' => '00:00:00',
                'Schedule End' => '00:00:00',
                'day_part' => 'whole_day',
            ]),
        ], 'Biometrics Payroll: ADMIN');

        $this->assertSame(1, $result['successful']);
        $record = Dtr::query()->where('employee_id', $employee->id)->sole();
        $this->assertSame('Regular', $record->schedule_type);
        $this->assertSame('afternoon', $record->day_part);
        $this->assertSame('13:00:00', $record->schedule_start);
        $this->assertSame('18:00:00', $record->schedule_end);
        $this->assertSame(300, (int) $record->credited_work_hrs);
        $this->assertSame(0, (int) $record->late);
        $this->assertSame(0, (int) $record->undertime);
        $this->assertSame(3, (int) $record->overtime);
        $this->assertSame('n/a', $record->overtime_status);
        $this->assertSame(0.5, app(DtrAttendanceUnitService::class)->recordAttendanceUnits($record));

        // Simulate a legacy/live row that was previously saved as Overtime before the fix,
        // and verify that re-syncing / re-importing the same session repairs it in-place.
        $record->forceFill([
            'schedule_type' => 'Overtime',
            'schedule_start' => '00:00:00',
            'schedule_end' => '00:00:00',
            'day_part' => 'whole_day',
            'work_hrs' => 308,
            'credited_work_hrs' => 0,
            'overtime' => 308,
            'overtime_status' => 'Pending',
            'source_session_id' => 'AA0DDB460D',
            'source_row_hash' => hash('sha256', 'legacy-overtime-hash'),
        ])->save();

        $resync = app(DtrImportService::class)->importRows([
            $this->row($branch, $period, [
                'Fingerprint ID' => '723352',
                'Name' => 'JUNNA',
                'Date In' => '2026-07-22',
                'Time In' => '12:54:53',
                'Date Out' => '2026-07-22',
                'Time Out' => '18:03:11',
                'Schedule Type' => 'Overtime',
                'Schedule Start' => '00:00:00',
                'Schedule End' => '00:00:00',
                'day_part' => 'whole_day',
                'Source Session ID' => 'AA0DDB460D',
            ]),
        ], 'Biometrics Payroll: ADMIN');

        $this->assertSame(1, $resync['successful']);
        $this->assertSame(0, $resync['skipped']);
        $this->assertDatabaseCount('dtrs', 1);
        $repaired = $record->fresh();
        $this->assertSame('Regular', $repaired->schedule_type);
        $this->assertSame('afternoon', $repaired->day_part);
        $this->assertSame('13:00:00', $repaired->schedule_start);
        $this->assertSame('18:00:00', $repaired->schedule_end);
        $this->assertSame(300, (int) $repaired->credited_work_hrs);
        $this->assertSame('n/a', $repaired->overtime_status);
    }

    public function test_regular_employee_sunday_or_after_hours_overtime_remains_overtime(): void
    {
        [$branch, $period] = $this->importContext();
        $employee = Employee::query()->create([
            'uid' => 'PF-0092',
            'firstname' => 'Sunday',
            'lastname' => 'Worker',
            'branch_id' => $branch->id,
            'fingerprint_id' => '723353',
            'employment_type' => 'Permanent',
            'schedule_type' => 'regular',
            'rate_type' => 'monthly',
            'monthly_rate' => 15000,
        ]);

        $sundayRow = $this->row($branch, $period, [
            'Fingerprint ID' => '723353',
            'Date In' => '2026-07-26', // Sunday
            'Time In' => '09:00:00',
            'Date Out' => '2026-07-26',
            'Time Out' => '15:00:00',
            'Schedule Type' => 'Overtime',
            'Schedule Start' => '00:00:00',
            'Schedule End' => '00:00:00',
        ]);

        $afterHoursRow = $this->row($branch, $period, [
            'Fingerprint ID' => '723353',
            'Date In' => '2026-07-22', // Wednesday
            'Time In' => '18:30:00',
            'Date Out' => '2026-07-22',
            'Time Out' => '21:00:00',
            'Schedule Type' => 'Overtime',
            'Schedule Start' => '00:00:00',
            'Schedule End' => '00:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$sundayRow, $afterHoursRow], 'Biometrics Payroll: ADMIN');

        $this->assertSame(2, $result['successful']);
        $records = Dtr::query()->where('employee_id', $employee->id)->orderBy('date_in')->get();
        $this->assertCount(2, $records);
        $this->assertSame('Overtime', $records[0]->schedule_type);
        $this->assertSame(150, (int) $records[0]->overtime);
        $this->assertSame('Overtime', $records[1]->schedule_type);
        $this->assertSame(360, (int) $records[1]->overtime);
    }

    public function test_regular_morning_and_afternoon_rows_import_in_the_same_batch(): void
    {
        [$branch, $period] = $this->importContext();
        $morning = $this->row($branch, $period, [
            'Time In' => '08:00:00',
            'Time Out' => '12:00:00',
        ]);
        $afternoon = $this->row($branch, $period, [
            'Time In' => '13:00:00',
            'Time Out' => '18:00:00',
        ]);

        $result = app(DtrImportService::class)->importRows([$morning, $afternoon], 'Complete split day');

        $this->assertSame(2, $result['successful']);
        $this->assertDatabaseHas('dtrs', ['day_part' => 'morning']);
        $this->assertDatabaseHas('dtrs', ['day_part' => 'afternoon']);
    }

    public function test_break_only_regular_record_is_marked_for_review_and_not_calculated(): void
    {
        [$branch, $period] = $this->importContext();

        $result = app(DtrImportService::class)->importRows([
            $this->row($branch, $period, [
                'Time In' => '12:01:00',
                'Time Out' => '12:59:00',
            ]),
        ], 'Break-only record');

        $this->assertSame(1, $result['successful']);
        $this->assertDatabaseHas('dtrs', [
            'day_part' => 'unclassified',
            'late' => 0,
            'undertime' => 0,
            'work_hrs' => 0,
        ]);
    }

    public function test_unmapped_fingerprint_id_is_kept_as_an_import_identifier(): void
    {
        [$branch, $period] = $this->importContext();

        $result = app(DtrImportService::class)->importRows([
            $this->row($branch, $period, ['Fingerprint ID' => '765432']),
        ], 'Unmapped fingerprint');

        $this->assertSame(1, $result['successful']);
        $this->assertDatabaseHas('dtrs', ['fingerprint_id' => '765432']);
    }

    public function test_exact_duplicate_rows_in_one_backup_are_imported_once(): void
    {
        [$branch, $period] = $this->importContext();
        $row = $this->row($branch, $period);

        $result = app(DtrImportService::class)->importRows([$row, $row], 'Duplicate backup rows');

        $this->assertSame(1, $result['successful']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseCount('dtrs', 1);
    }

    public function test_reimporting_an_exact_row_skips_it_without_creating_a_second_record(): void
    {
        [$branch, $period] = $this->importContext();
        $row = $this->row($branch, $period);

        $first = app(DtrImportService::class)->importRows([$row], 'First backup');
        $second = app(DtrImportService::class)->importRows([$row], 'Repeated backup');

        $this->assertSame(1, $first['successful']);
        $this->assertSame(0, $second['successful']);
        $this->assertSame(1, $second['skipped']);
        $this->assertSame(0, $second['failed']);
        $this->assertDatabaseCount('dtrs', 1);
    }

    public function test_direct_bin_import_stores_source_audit_metadata(): void
    {
        [$branch, $period] = $this->importContext();
        $fileHash = str_repeat('a', 64);

        $result = app(DtrImportService::class)->importRows([
            $this->row($branch, $period, [
                'Source Session ID' => 'session-20260721',
                'Source Filename' => 'payroll.bin',
                'Source File Hash' => $fileHash,
            ]),
        ], 'Direct BIN import');

        $this->assertSame(1, $result['successful']);
        $this->assertDatabaseHas('dtrs', [
            'source_session_id' => 'session-20260721',
            'source_filename' => 'payroll.bin',
            'source_file_hash' => $fileHash,
        ]);
    }

    public function test_sicrc_bin_transfer_preserves_approved_early_and_after_overtime(): void
    {
        [$branch, $period] = $this->importContext();
        $row = $this->row($branch, $period, [
            'Time In' => '06:45:00',
            'Time Out' => '19:30:00',
            'hris_transfer_format' => 'ppchris-sicrc-dtr',
            'hris_transfer_version' => 1,
            'early_overtime_minutes' => 75,
            'overtime_minutes' => 90,
            'early_overtime_status' => 'Approved',
            'after_overtime_status' => 'Approved',
            'credited_early_overtime_minutes' => 60,
            'credited_overtime_minutes' => 75,
        ]);

        $first = app(DtrImportService::class)->importRows([$row], 'SIC/RC approved overtime');
        $second = app(DtrImportService::class)->importRows([$row], 'Repeated SIC/RC transfer');

        $this->assertSame(1, $first['successful']);
        $this->assertSame(0, $first['failed']);
        $this->assertSame(0, $second['successful']);
        $this->assertSame(1, $second['skipped']);
        $this->assertDatabaseHas('dtrs', [
            'fingerprint_id' => '999999',
            'early_clock_in' => 75,
            'overtime' => 90,
            'early_clock_in_approved' => 1,
            'overtime_approved' => 1,
            'credited_early_clock_in' => 60,
            'credited_overtime' => 135,
            'overtime_status' => 'Approved',
        ]);
        $this->assertDatabaseCount('dtrs', 1);
    }

    public function test_invalid_sicrc_approval_metadata_cancels_the_import(): void
    {
        [$branch, $period] = $this->importContext();
        $row = $this->row($branch, $period, [
            'Time In' => '06:45:00',
            'Time Out' => '19:30:00',
            'hris_transfer_format' => 'ppchris-sicrc-dtr',
            'hris_transfer_version' => 1,
            'early_overtime_minutes' => 75,
            'overtime_minutes' => 90,
            'early_overtime_status' => 'Approved',
            'after_overtime_status' => 'Confirmed',
            'credited_early_overtime_minutes' => 60,
            'credited_overtime_minutes' => 75,
        ]);

        $result = app(DtrImportService::class)->importRows([$row], 'Invalid SIC/RC approval');

        $this->assertSame(0, $result['successful']);
        $this->assertSame(1, $result['failed']);
        $this->assertStringContainsString('status is invalid', $result['errors'][0]['message']);
        $this->assertDatabaseCount('dtrs', 0);
    }

    public function test_regular_schedule_employee_punch_on_holiday_is_recorded_as_pending_overtime_and_repaired_on_resync(): void
    {
        [$branch, $period] = $this->importContext();
        $period->update([
            'date_start' => '2026-11-26',
            'date_end' => '2026-12-10',
            'date_payout' => '2026-12-15',
        ]);

        $regularEmployee = Employee::query()->create([
            'uid' => 'PF-0097',
            'firstname' => 'Gleir',
            'lastname' => 'Ligapi',
            'branch_id' => $branch->id,
            'fingerprint_id' => '992759',
            'employment_type' => 'Permanent',
            'schedule_type' => 'regular',
            'rate_type' => 'monthly',
            'monthly_rate' => 15500,
            'daily_rate' => 596.15,
        ]);

        $shiftEmployee = Employee::query()->create([
            'uid' => 'PF-0200',
            'firstname' => 'Shift',
            'lastname' => 'Worker',
            'branch_id' => $branch->id,
            'fingerprint_id' => '888111',
            'employment_type' => 'Permanent',
            'schedule_type' => 'daily',
            'rate_type' => 'daily',
            'daily_rate' => 500,
        ]);

        $regHolidayType = HolidayType::query()->firstOrCreate(
            ['type' => 'Regular Holiday'],
            ['rate' => 200],
        );
        $holiday = Holiday::query()->create([
            'branch_id' => null,
            'holiday_type_id' => $regHolidayType->id,
            'date' => '2026-11-30',
            'month_day' => '11-30',
            'title' => 'Bonifacio Day',
            'is_recurring' => true,
        ]);

        // 1. Regular-schedule employee punching Regular Sched 1 on Monday Nov 30, 2026 -> Overtime (Pending)
        $gleirRow = $this->row($branch, $period, [
            'Fingerprint ID' => '992759',
            'Name' => 'GLEIR',
            'Date In' => '2026-11-30',
            'Time In' => '08:01:44',
            'Date Out' => '2026-11-30',
            'Time Out' => '10:11:29',
            'Schedule Type' => 'Regular Sched 1',
            'Schedule Start' => '08:00:00',
            'Schedule End' => '18:00:00',
            'Source Session ID' => 'B52D139910',
        ]);

        // 2. Shift employee punching Shift1 on same holiday -> remains Shift1
        $shiftRow = $this->row($branch, $period, [
            'Fingerprint ID' => '888111',
            'Name' => 'SHIFT',
            'Date In' => '2026-11-30',
            'Time In' => '06:00:00',
            'Date Out' => '2026-11-30',
            'Time Out' => '14:00:00',
            'Schedule Type' => 'Shift1',
            'Schedule Start' => '06:00:00',
            'Schedule End' => '14:00:00',
            'Source Session ID' => 'SHFT1130',
        ]);

        // 3. Second non-overlapping holiday session for the Regular employee -> also Overtime (no conflict)
        $gleirAfternoonRow = $this->row($branch, $period, [
            'Fingerprint ID' => '992759',
            'Name' => 'GLEIR',
            'Date In' => '2026-11-30',
            'Time In' => '13:00:00',
            'Date Out' => '2026-11-30',
            'Time Out' => '15:00:00',
            'Schedule Type' => 'Regular Sched 1',
            'Schedule Start' => '08:00:00',
            'Schedule End' => '18:00:00',
            'Source Session ID' => 'B52D139911',
        ]);

        $result = app(DtrImportService::class)->importRows([$gleirRow, $shiftRow, $gleirAfternoonRow], 'Biometrics Payroll: ADMIN');

        $this->assertSame(3, $result['successful'], json_encode($result));
        $this->assertSame(0, $result['failed']);

        $gleirMorning = Dtr::query()->where('source_session_id', 'B52D139910')->sole();
        $this->assertSame('Overtime', $gleirMorning->schedule_type);
        $this->assertSame('whole_day', $gleirMorning->day_part);
        $this->assertSame('00:00:00', $gleirMorning->schedule_start);
        $this->assertSame('00:00:00', $gleirMorning->schedule_end);
        $this->assertSame(0, (int) $gleirMorning->late);
        $this->assertSame(0, (int) $gleirMorning->undertime);
        $this->assertSame(129, (int) $gleirMorning->overtime);
        $this->assertSame(129, (int) $gleirMorning->work_hrs);
        $this->assertSame(0, (int) $gleirMorning->credited_overtime);
        $this->assertSame(0, (int) $gleirMorning->credited_work_hrs);
        $this->assertSame('Pending', $gleirMorning->overtime_status);
        $this->assertTrue((bool) $gleirMorning->is_holiday);
        $this->assertSame('Regular Holiday', $gleirMorning->holiday_type);
        $this->assertSame(0, app(DtrDayPartService::class)->effectiveLate($gleirMorning));
        $this->assertSame(0, app(DtrDayPartService::class)->effectiveUndertime($gleirMorning));

        $gleirAfternoon = Dtr::query()->where('source_session_id', 'B52D139911')->sole();
        $this->assertSame('Overtime', $gleirAfternoon->schedule_type);
        $this->assertSame(120, (int) $gleirAfternoon->overtime);
        $this->assertSame('Pending', $gleirAfternoon->overtime_status);

        $shiftRecord = Dtr::query()->where('source_session_id', 'SHFT1130')->sole();
        $this->assertSame('Shift1', $shiftRecord->schedule_type);
        $this->assertSame(480, (int) $shiftRecord->credited_work_hrs);

        // Verify payroll once the morning 129m holiday overtime is approved
        $gleirAfternoon->forceDelete();
        EmployeeVisibleDtr::query()->where('source_session_id', 'B52D139911')->forceDelete();
        app(OvertimeApprovalService::class)->approve($gleirMorning, 129, null);
        $pay = app(PayrollCalculator::class)->row($regularEmployee->fresh(), $period);
        $this->assertEquals(160.22, $pay['overtime_amount']);
        $this->assertEquals(256.35, $pay['regular_holiday']);
        $this->assertEquals(0, $pay['late']);
        $this->assertEquals(0, $pay['undertime_amount']);
        $this->assertEquals(0, $pay['halfday']);

        // Undo approval and simulate legacy pre-patch Regular morning record, then test in-place repair on re-sync
        app(OvertimeApprovalService::class)->undo($gleirMorning->fresh());
        $gleirMorning->forceFill([
            'schedule_type' => 'Regular',
            'day_part' => 'morning',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'late' => 1,
            'undertime' => 108,
            'overtime' => 0,
            'work_hrs' => 131,
            'credited_work_hrs' => 131,
            'overtime_status' => 'n/a',
            'source_row_hash' => hash('sha256', 'legacy-regular-holiday-hash'),
        ])->saveQuietly();

        $resync = app(DtrImportService::class)->importRows([$gleirRow], 'Biometrics Payroll: ADMIN');
        $this->assertSame(1, $resync['successful'], json_encode($resync));
        $repaired = $gleirMorning->fresh();
        $this->assertSame('Overtime', $repaired->schedule_type);
        $this->assertSame('whole_day', $repaired->day_part);
        $this->assertSame('00:00:00', $repaired->schedule_start);
        $this->assertSame('00:00:00', $repaired->schedule_end);
        $this->assertSame(0, (int) $repaired->late);
        $this->assertSame(0, (int) $repaired->undertime);
        $this->assertSame(129, (int) $repaired->overtime);
        $this->assertSame('Pending', $repaired->overtime_status);

        // Verify holiday exclusion restores the record back to Regular morning when reconciled
        HolidayEmployeeExclusion::query()->create([
            'holiday_id' => $holiday->id,
            'employee_id' => $regularEmployee->id,
            'occurrence_date' => '2026-11-30',
            'applies_every_year' => false,
        ]);
        app(AutomaticAbsenceService::class)->reconcileForHoliday($holiday);

        $excludedRecord = $gleirMorning->fresh();
        $this->assertSame('Regular', $excludedRecord->schedule_type);
        $this->assertSame('morning', $excludedRecord->day_part);
        $this->assertFalse((bool) $excludedRecord->is_holiday);
        $this->assertTrue((bool) $excludedRecord->holiday_excluded);

        // Removing the exclusion converts it back to Holiday Overtime
        HolidayEmployeeExclusion::query()->delete();
        app(AutomaticAbsenceService::class)->reconcileForHoliday($holiday);

        $reincludedRecord = $gleirMorning->fresh();
        $this->assertSame('Overtime', $reincludedRecord->schedule_type);
        $this->assertSame('whole_day', $reincludedRecord->day_part);
        $this->assertSame('Pending', $reincludedRecord->overtime_status);
        $this->assertTrue((bool) $reincludedRecord->is_holiday);
    }

    public function test_sequential_morning_then_afternoon_biometric_import_transitions_undertime_and_preserves_both_half_days(): void
    {
        [$branch, $period] = $this->importContext();

        $employee = Employee::query()->create([
            'uid' => 52,
            'fingerprint_id' => 426731,
            'branch_id' => $branch->id,
            'firstname' => 'Marial Meshel',
            'lastname' => 'Cabitay',
            'schedule_type' => 'regular',
            'rate_type' => 'monthly',
            'monthly_rate' => 18500.00,
        ]);

        $importService = app(DtrImportService::class);
        $dayPartService = app(DtrDayPartService::class);
        $attendanceUnits = app(DtrAttendanceUnitService::class);

        // Step 1: Import Morning-only punch (07:54:37 - 12:14:07 on Wed 2026-07-22)
        $morningImport = $importService->importRows([
            $this->row($branch, $period, [
                'Batch ID' => 'DEC2-AM',
                'Fingerprint ID' => '426731',
                'Name' => 'Cabitay, Marial. Meshel',
                'Date In' => '2026-07-22',
                'Time In' => '07:54:37',
                'Date Out' => '2026-07-22',
                'Time Out' => '12:14:07',
                'Schedule Type' => 'Regular',
                'Schedule Start' => '08:00:00',
                'Schedule End' => '12:00:00',
            ]),
        ], 'Meshel Morning Batch');

        $this->assertSame(1, $morningImport['successful']);

        $amOfficial = Dtr::query()->where('fingerprint_id', '426731')->whereDate('date_in', '2026-07-22')->firstOrFail();
        $this->assertSame('morning', $amOfficial->day_part);
        $this->assertSame('08:00:00', $amOfficial->schedule_start);
        $this->assertSame('12:00:00', $amOfficial->schedule_end);
        $this->assertSame(240, (int) $amOfficial->credited_work_hrs);
        $this->assertSame(0.5, $attendanceUnits->recordAttendanceUnits($amOfficial));
        // Before Afternoon arrives, Monthly-rate Morning-only carries 240m unworked-afternoon undertime
        $this->assertSame(0, $dayPartService->effectiveLate($amOfficial));
        $this->assertSame(240, $dayPartService->effectiveUndertime($amOfficial));

        // Step 2: Import Afternoon punch (14:05:05 - 18:36:18 on Wed 2026-07-22)
        $afternoonImport = $importService->importRows([
            $this->row($branch, $period, [
                'Batch ID' => 'DEC2-PM',
                'Fingerprint ID' => '426731',
                'Name' => 'Cabitay, Marial. Meshel',
                'Date In' => '2026-07-22',
                'Time In' => '14:05:05',
                'Date Out' => '2026-07-22',
                'Time Out' => '18:36:18',
                'Schedule Type' => 'Regular',
                'Schedule Start' => '13:00:00',
                'Schedule End' => '18:00:00',
            ]),
        ], 'Meshel Afternoon Batch');

        $this->assertSame(1, $afternoonImport['successful']);

        $dayRecords = Dtr::query()
            ->where('fingerprint_id', '426731')
            ->whereDate('date_in', '2026-07-22')
            ->orderBy('time_in')
            ->get();

        $this->assertCount(2, $dayRecords);
        [$morningRow, $afternoonRow] = [$dayRecords[0], $dayRecords[1]];

        // Morning row retains its 0.5d, 240m credited work, and drops the temporary 240m undertime to 0m!
        $this->assertSame('morning', $morningRow->day_part);
        $this->assertSame('08:00:00', $morningRow->schedule_start);
        $this->assertSame('12:00:00', $morningRow->schedule_end);
        $this->assertSame(0, (int) $morningRow->late);
        $this->assertSame(0, (int) $morningRow->undertime);
        $this->assertSame(240, (int) $morningRow->credited_work_hrs);
        $this->assertSame(0.5, $attendanceUnits->recordAttendanceUnits($morningRow));
        $this->assertSame(0, $dayPartService->effectiveLate($morningRow, $dayRecords));
        $this->assertSame(0, $dayPartService->effectiveUndertime($morningRow, $dayRecords));

        // Afternoon row retains its 0.5d, 13:00-18:00 schedule, 65m late, 0m undertime, 235m credited work!
        $this->assertSame('afternoon', $afternoonRow->day_part);
        $this->assertSame('13:00:00', $afternoonRow->schedule_start);
        $this->assertSame('18:00:00', $afternoonRow->schedule_end);
        $this->assertSame(65, (int) $afternoonRow->late);
        $this->assertSame(0, (int) $afternoonRow->undertime);
        $this->assertSame(36, (int) $afternoonRow->overtime);
        $this->assertSame(235, (int) $afternoonRow->credited_work_hrs);
        $this->assertSame(0.5, $attendanceUnits->recordAttendanceUnits($afternoonRow));
        $this->assertSame(65, $dayPartService->effectiveLate($afternoonRow, $dayRecords));
        $this->assertSame(0, $dayPartService->effectiveUndertime($afternoonRow, $dayRecords));

        // Combined day totals: 1.0 day, 475m credited work, 65m late, 0m undertime
        $this->assertSame(1.0, $attendanceUnits->attendanceDays($dayRecords));
    }

    /**
     * @return array{0: Branch, 1: PayrollPeriod}
     */
    private function importContext(bool $locked = false): array
    {
        $branch = Branch::query()->create([
            'branch_name' => 'Test Branch',
            'branch_address' => 'Test Address',
            'mobile_no' => '09123456789',
            'employee_id' => 0,
            'no_of_shifts' => 1,
            'reg_sched_start' => '08:00:00',
            'reg_sched_end' => '18:00:00',
            'is_24hrs' => false,
            'has_broken_time' => false,
        ]);

        $period = PayrollPeriod::query()->create([
            'title' => 'Jul 20 - 31, 2026',
            'date_start' => '2026-07-20',
            'date_end' => '2026-07-31',
            'date_payout' => '2026-08-05',
            'description' => 'Import test period',
            'is_locked' => $locked,
        ]);

        return [$branch, $period];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function row(Branch $branch, PayrollPeriod $period, array $overrides = []): array
    {
        return array_replace([
            'Batch ID' => 'TEST-BATCH',
            'Period ID' => $period->id,
            'Branch ID' => $branch->id,
            'Fingerprint ID' => '999999',
            'Name' => 'Unmapped Employee',
            'Date In' => '2026-07-21',
            'Time In' => '08:00:00',
            'Date Out' => '2026-07-21',
            'Time Out' => '18:00:00',
            'Schedule Type' => 'Regular',
            'Schedule Start' => '08:00:00',
            'Schedule End' => '18:00:00',
        ], $overrides);
    }
}
