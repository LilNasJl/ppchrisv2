<?php

namespace Tests\Unit;

use App\Models\Dtr;
use App\Services\DtrDailyAggregationService;
use App\Services\DtrDayPartService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DtrDailyAggregationServiceTest extends TestCase
{
    public function test_rizzel_split_sessions_are_calculated_once(): void
    {
        $result = $this->calculate([
            ['08:01:57', '15:03:55'],
            ['17:01:30', '18:05:11'],
        ]);

        $this->assertSame(420, $result['worked_minutes']);
        $this->assertSame(540, $result['required_minutes']);
        $this->assertSame(1, $result['late']);
        $this->assertSame(117, $result['undertime']);
        $this->assertSame(5, $result['overtime']);
        $this->assertSame(1.0, $result['day_count']);
    }

    #[DataProvider('dailyScenarios')]
    public function test_daily_regular_scenarios(
        array $sessions,
        int $worked,
        int $required,
        int $undertime,
        float $dayCount,
    ): void {
        $result = $this->calculate($sessions);

        $this->assertSame($worked, $result['worked_minutes']);
        $this->assertSame($required, $result['required_minutes']);
        $this->assertSame($undertime, $result['undertime']);
        $this->assertSame($dayCount, $result['day_count']);
    }

    public static function dailyScenarios(): array
    {
        return [
            'emergency exit and return' => [[['08:00:00', '10:00:00'], ['10:30:00', '18:00:00']], 510, 540, 30, 1.0],
            'one-hour split-day shortage' => [[['08:00:00', '09:00:00'], ['11:00:00', '18:00:00']], 420, 540, 120, 1.0],
            'normal morning and afternoon' => [[['08:00:00', '12:00:00'], ['13:00:00', '18:00:00']], 540, 540, 0, 1.0],
            'morning half-day' => [[['08:00:00', '12:00:00']], 240, 240, 0, 0.5],
            'overlapping intervals merge once' => [[['08:00:00', '12:00:00'], ['11:00:00', '15:00:00']], 360, 540, 180, 1.0],
        ];
    }

    public function test_forgot_to_punch_is_not_used_when_completed_sessions_exist(): void
    {
        $records = collect([
            $this->record('08:00:00', '15:00:00'),
            $this->record('17:00:00', '18:00:00'),
            new Dtr([
                'date_in' => '2026-08-03',
                'time_in' => '18:30:00',
                'schedule_type' => 'Forgot to Punch',
                'is_absent' => true,
            ]),
        ]);

        $result = $this->service()->calculate($records, 8, 2);

        $this->assertSame(420, $result['worked_minutes']);
        $this->assertSame(120, $result['undertime']);
        $this->assertSame(1.0, $result['day_count']);
    }

    public function test_split_shift_charges_only_the_unworked_gap(): void
    {
        $result = $this->service()->calculateScheduled(collect([
            $this->scheduledRecord('Shift1', '04:30:00', '12:30:00', '04:30:00', '06:00:00'),
            $this->scheduledRecord('Shift1', '04:30:00', '12:30:00', '06:30:00', '12:30:00'),
        ]));

        $this->assertSame(480, $result['required_minutes']);
        $this->assertSame(450, $result['worked_minutes']);
        $this->assertSame(0, $result['late']);
        $this->assertSame(30, $result['undertime']);
        $this->assertSame(0, $result['overtime']);
    }

    public function test_return_scan_does_not_create_second_late_penalty(): void
    {
        $result = $this->service()->calculateScheduled(collect([
            $this->scheduledRecord('Shift1', '04:30:00', '12:30:00', '04:40:00', '06:00:00'),
            $this->scheduledRecord('Shift1', '04:30:00', '12:30:00', '06:30:00', '12:30:00'),
        ]));

        $this->assertSame(10, $result['late']);
        $this->assertSame(30, $result['undertime']);
        $this->assertSame(440, $result['worked_minutes']);
    }

    public function test_split_broken_segment_is_credited_once(): void
    {
        $result = $this->service()->calculateScheduled(collect([
            $this->scheduledRecord('Brkn1', '06:00:00', '10:00:00', '06:00:00', '07:00:00'),
            $this->scheduledRecord('Brkn1', '06:00:00', '10:00:00', '07:15:00', '10:00:00'),
        ]));

        $this->assertSame(240, $result['required_minutes']);
        $this->assertSame(225, $result['worked_minutes']);
        $this->assertSame(15, $result['undertime']);
    }

    public function test_overnight_shift_uses_the_original_duty_date(): void
    {
        $first = $this->scheduledRecord('Shift3', '20:30:00', '04:30:00', '20:30:00', '23:00:00');
        $second = $this->scheduledRecord('Shift3', '20:30:00', '04:30:00', '00:15:00', '04:30:00');
        $second->forceFill(['date_in' => '2026-08-04', 'date_out' => '2026-08-04']);

        $result = $this->service()->calculateScheduled(collect([$first, $second]));

        $this->assertSame('2026-08-03', $result['date']);
        $this->assertSame(405, $result['worked_minutes']);
        $this->assertSame(75, $result['undertime']);
    }

    public function test_unresolved_forgot_to_punch_is_for_approval_not_absent(): void
    {
        $record = (new InMemoryDtr)->forceFill([
            'date_in' => '2026-08-24',
            'time_in' => '08:05:00',
            'schedule_type' => 'Forgot to Punch',
            'is_absent' => true,
            'absence_minutes' => 480,
            'late' => 5,
            'undertime' => 475,
            'work_hrs' => 5,
        ]);

        (new TestableDtrDailyAggregationService(new DtrDayPartService))
            ->applyRecords(collect([$record]), 8, 2);

        $this->assertFalse($record->is_absent);
        $this->assertSame(0, $record->absence_minutes);
        $this->assertSame(0, $record->late);
        $this->assertSame(0, $record->undertime);
        $this->assertSame(0, $record->work_hrs);
        $this->assertTrue($record->requiresAttendanceApproval());
    }

    public function test_regular_and_scheduled_aggregation_enforce_sixty_minute_overtime_and_early_threshold(): void
    {
        $below = $this->calculate([['07:01:00', '18:59:00']]);
        $this->assertSame(59, $below['early_clock_in']);
        $this->assertSame(59, $below['overtime']);
        $this->assertSame('n/a', $below['overtime_status']);

        $earlyBoundary = $this->calculate([['07:00:00', '18:00:00']]);
        $this->assertSame(60, $earlyBoundary['early_clock_in']);
        $this->assertSame(0, $earlyBoundary['overtime']);
        $this->assertSame('Pending', $earlyBoundary['overtime_status']);

        $otBoundary = $this->calculate([['08:00:00', '19:00:00']]);
        $this->assertSame(0, $otBoundary['early_clock_in']);
        $this->assertSame(60, $otBoundary['overtime']);
        $this->assertSame('Pending', $otBoundary['overtime_status']);

        $scheduledBelow = $this->service()->calculateScheduled(collect([
            $this->scheduledRecord('Shift1', '04:30:00', '12:30:00', '03:31:00', '13:29:00'),
        ]));
        $this->assertSame(59, $scheduledBelow['early_clock_in']);
        $this->assertSame(59, $scheduledBelow['overtime']);
        $this->assertSame('n/a', $scheduledBelow['overtime_status']);

        $scheduledEarlyBoundary = $this->service()->calculateScheduled(collect([
            $this->scheduledRecord('Shift1', '04:30:00', '12:30:00', '03:30:00', '12:30:00'),
        ]));
        $this->assertSame(60, $scheduledEarlyBoundary['early_clock_in']);
        $this->assertSame('Pending', $scheduledEarlyBoundary['overtime_status']);

        $scheduledOtBoundary = $this->service()->calculateScheduled(collect([
            $this->scheduledRecord('Shift1', '04:30:00', '12:30:00', '04:30:00', '13:30:00'),
        ]));
        $this->assertSame(60, $scheduledOtBoundary['overtime']);
        $this->assertSame('Pending', $scheduledOtBoundary['overtime_status']);

        $overnightOut = $this->scheduledRecord('Shift3', '20:30:00', '04:30:00', '19:31:00', '05:29:00');
        $overnightOut->forceFill(['date_in' => '2026-08-03', 'date_out' => '2026-08-04']);
        $overnightBelow = $this->service()->calculateScheduled(collect([$overnightOut]));
        $this->assertSame(59, $overnightBelow['early_clock_in']);
        $this->assertSame(59, $overnightBelow['overtime']);
        $this->assertSame('n/a', $overnightBelow['overtime_status']);

        $overnightPassRecord = $this->scheduledRecord('Shift3', '20:30:00', '04:30:00', '19:30:00', '04:30:00');
        $overnightPassRecord->forceFill(['date_in' => '2026-08-03', 'date_out' => '2026-08-04']);
        $overnightPass = $this->service()->calculateScheduled(collect([$overnightPassRecord]));
        $this->assertSame(60, $overnightPass['early_clock_in']);
        $this->assertSame('Pending', $overnightPass['overtime_status']);
    }

    public function test_morning_and_afternoon_sessions_keep_separate_half_day_windows_and_count_afternoon_late_correctly(): void
    {
        $morning = (new InMemoryDtr)->forceFill([
            'date_in' => '2026-12-02',
            'time_in' => '07:54:37',
            'date_out' => '2026-12-02',
            'time_out' => '12:14:07',
            'schedule_type' => 'Regular',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'day_part' => 'morning',
        ]);
        $afternoon = (new InMemoryDtr)->forceFill([
            'date_in' => '2026-12-02',
            'time_in' => '14:05:05',
            'date_out' => '2026-12-02',
            'time_out' => '18:36:18',
            'schedule_type' => 'Regular',
            'schedule_start' => '13:00:00',
            'schedule_end' => '18:00:00',
            'day_part' => 'afternoon',
        ]);

        $service = new TestableDtrDailyAggregationService(new DtrDayPartService);
        $summary = $service->calculate(collect([$morning, $afternoon]), 8, 2);

        $this->assertSame('whole_day', $summary['day_part']);
        $this->assertSame(1.0, $summary['day_count']);
        $this->assertSame(65, $summary['late']);
        $this->assertSame(0, $summary['undertime']);
        $this->assertSame(475, $summary['credited_work_minutes']);

        $service->applyRecords(collect([$morning, $afternoon]), 8, 2);

        $this->assertSame('morning', $morning->day_part);
        $this->assertSame('08:00:00', $morning->schedule_start);
        $this->assertSame('12:00:00', $morning->schedule_end);
        $this->assertSame(0, $morning->late);
        $this->assertSame(0, $morning->undertime);
        $this->assertSame(5, $morning->early_clock_in);
        $this->assertSame(0, $morning->overtime);
        $this->assertSame(240, $morning->credited_work_hrs);
        $this->assertSame(245, $morning->work_hrs);

        $this->assertSame('afternoon', $afternoon->day_part);
        $this->assertSame('13:00:00', $afternoon->schedule_start);
        $this->assertSame('18:00:00', $afternoon->schedule_end);
        $this->assertSame(65, $afternoon->late);
        $this->assertSame(0, $afternoon->undertime);
        $this->assertSame(0, $afternoon->early_clock_in);
        $this->assertSame(36, $afternoon->overtime);
        $this->assertSame(235, $afternoon->credited_work_hrs);
        $this->assertSame(271, $afternoon->work_hrs);

        // Morning early-out + Afternoon late-in preserves each half-day's own penalty independently
        $amEarlyOut = (new InMemoryDtr)->forceFill([
            'date_in' => '2026-12-03',
            'time_in' => '07:54:00',
            'date_out' => '2026-12-03',
            'time_out' => '11:45:00',
            'schedule_type' => 'Regular',
            'schedule_start' => '08:00:00',
            'schedule_end' => '12:00:00',
            'day_part' => 'morning',
        ]);
        $pmLateIn = (new InMemoryDtr)->forceFill([
            'date_in' => '2026-12-03',
            'time_in' => '14:05:00',
            'date_out' => '2026-12-03',
            'time_out' => '18:36:00',
            'schedule_type' => 'Regular',
            'schedule_start' => '13:00:00',
            'schedule_end' => '18:00:00',
            'day_part' => 'afternoon',
        ]);

        $service->applyRecords(collect([$amEarlyOut, $pmLateIn]), 8, 2);
        $this->assertSame(0, $amEarlyOut->late);
        $this->assertSame(15, $amEarlyOut->undertime);
        $this->assertSame(225, $amEarlyOut->credited_work_hrs);
        $this->assertSame(65, $pmLateIn->late);
        $this->assertSame(0, $pmLateIn->undertime);
        $this->assertSame(235, $pmLateIn->credited_work_hrs);

        // Single Afternoon punch starting at 11:34 AM (>= 11:31 AM cutoff) stays afternoon (0.5d)
        $earlyLunchAfternoon = (new InMemoryDtr)->forceFill([
            'date_in' => '2026-11-26',
            'time_in' => '11:34:43',
            'date_out' => '2026-11-26',
            'time_out' => '18:05:40',
            'schedule_type' => 'Regular',
            'schedule_start' => '08:00:00',
            'schedule_end' => '18:00:00',
            'day_part' => 'afternoon',
        ]);
        $service->applyRecords(collect([$earlyLunchAfternoon]), 8, 2);
        $this->assertSame('afternoon', $earlyLunchAfternoon->day_part);
        $this->assertSame('13:00:00', $earlyLunchAfternoon->schedule_start);
        $this->assertSame('18:00:00', $earlyLunchAfternoon->schedule_end);
        $this->assertSame(0, $earlyLunchAfternoon->late);
        $this->assertSame(0, $earlyLunchAfternoon->undertime);
        $this->assertSame(300, $earlyLunchAfternoon->credited_work_hrs);
    }

    protected function calculate(array $sessions): array
    {
        return $this->service()->calculate(
            collect(array_map(fn (array $session): Dtr => $this->record(...$session), $sessions)),
            8,
            2,
        );
    }

    protected function service(): DtrDailyAggregationService
    {
        return new DtrDailyAggregationService(new DtrDayPartService);
    }

    protected function record(string $timeIn, string $timeOut): Dtr
    {
        return new Dtr([
            'date_in' => '2026-08-03',
            'time_in' => $timeIn,
            'date_out' => '2026-08-03',
            'time_out' => $timeOut,
            'schedule_type' => 'Regular',
            'schedule_start' => '08:00:00',
            'schedule_end' => '18:00:00',
        ]);
    }

    protected function scheduledRecord(string $type, string $start, string $end, string $timeIn, string $timeOut): Dtr
    {
        return new Dtr([
            'date_in' => '2026-08-03',
            'time_in' => $timeIn,
            'date_out' => '2026-08-03',
            'time_out' => $timeOut,
            'schedule_type' => $type,
            'schedule_start' => $start,
            'schedule_end' => $end,
        ]);
    }
}

class TestableDtrDailyAggregationService extends DtrDailyAggregationService
{
    /** @param Collection<int, Dtr> $records */
    public function applyRecords(Collection $records, float $workHoursPerDay, int $lateGraceMinutes): void
    {
        $this->apply($records, $workHoursPerDay, $lateGraceMinutes);
    }
}

class InMemoryDtr extends Dtr
{
    public function saveQuietly(array $options = [])
    {
        return true;
    }
}
