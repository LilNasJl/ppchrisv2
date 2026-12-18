<?php

namespace Tests\Feature;

use App\Filament\Pages\DtrManage;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class DtrManagePeriodSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dtr_manage_renders_payroll_period_selector_and_switches_period_preserving_context(): void
    {
        Gate::before(fn () => true);
        Filament::setCurrentPanel(Filament::getPanel('hr'));

        $hrUser = User::withoutEvents(fn (): User => User::query()->create([
            'name' => 'HR Admin',
            'username' => 'hr_dtr_manage_test',
            'email' => 'hr_dtr_manage_test@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]));

        $branch = Branch::query()->create([
            'branch_name' => 'MAIN OFFICE',
            'branch_address' => 'Main St',
        ]);
        $department = Department::query()->create([
            'name' => 'Accounting Department',
            'branch_id' => $branch->id,
        ]);
        $designation = Designation::query()->create([
            'title' => 'Accounting Staff',
            'rate_per_hour' => 0,
        ]);

        $employee = Employee::withoutEvents(fn (): Employee => Employee::query()->create([
            'uid' => 'PF-0001',
            'fingerprint_id' => '1',
            'firstname' => 'Junna',
            'middlename' => 'Villegas',
            'lastname' => 'Martinez',
            'branch_id' => $branch->id,
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'employment_status' => 'Regular',
            'employment_type' => 'Permanent',
        ]));

        $periodA = PayrollPeriod::query()->create([
            'title' => 'Nov 26 - Dec 10, 2026',
            'date_start' => '2026-11-26',
            'date_end' => '2026-12-10',
            'date_payout' => '2026-12-15',
            'is_locked' => true,
        ]);

        $periodB = PayrollPeriod::query()->create([
            'title' => 'Dec 11 - 25, 2026',
            'date_start' => '2026-12-11',
            'date_end' => '2026-12-25',
            'date_payout' => '2026-12-30',
            'is_locked' => false,
        ]);

        $this->actingAs($hrUser, 'web');

        $component = Livewire::withQueryParams([
            'periodId' => $periodB->publicKey(),
            'branchId' => $branch->publicKey(),
            'employeeId' => $employee->publicKey(),
            'search' => 'junna',
        ])->test(DtrManage::class)
            ->assertOk()
            ->assertSet('periodId', $periodB->id)
            ->assertSee('dtr-manage-period-select', false)
            ->assertSee('Nov 26 - Dec 10, 2026')
            ->assertSee('Dec 11 - 25, 2026')
            ->assertSee('Days Worked')
            ->assertSee('Work Hours')
            ->assertSee('Overtime')
            ->assertSee('Late / Undertime')
            ->assertSee('Absences')
            ->assertDontSee('no biometric punches required');

        $expectedUrl = $component->instance()->getPeriodSwitchUrl($periodA);
        $this->assertStringContainsString('periodId='.$periodA->publicKey(), $expectedUrl);
        $this->assertStringContainsString('branchId='.$branch->publicKey(), $expectedUrl);
        $this->assertStringContainsString('employeeId='.$employee->publicKey(), $expectedUrl);
        $this->assertStringContainsString('search=junna', $expectedUrl);

        $component
            ->call('changePayrollPeriod', $periodA->publicKey())
            ->assertSet('periodId', $periodA->id)
            ->assertRedirect($expectedUrl);
    }
}
