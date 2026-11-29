<?php

namespace Tests\Feature;

use App\Filament\Pages\ClearUploadedFiles;
use App\Models\Branch;
use App\Models\DtrChangeRequest;
use App\Models\DtrSubmission;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Memo;
use App\Models\MemoType;
use App\Models\PayrollPeriod;
use App\Models\Ticket;
use App\Models\User;
use App\Services\UploadedFileCleanupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ClearUploadedFilesTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private PayrollPeriod $period;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->branch = Branch::query()->create([
            'branch_name' => 'Tagum Station',
            'branch_address' => 'Tagum City',
            'mobile_no' => '09123456789',
            'employee_id' => 0,
            'no_of_shifts' => 1,
        ]);

        $this->period = PayrollPeriod::query()->create([
            'title' => 'November 1-15, 2026',
            'date_start' => '2026-11-01',
            'date_end' => '2026-11-15',
            'date_payout' => '2026-11-20',
            'is_locked' => false,
        ]);

        $this->employee = Employee::query()->create([
            'branch_id' => $this->branch->id,
            'uid' => '0101',
            'firstname' => 'Junna',
            'lastname' => 'Martinez',
            'rate_type' => 'monthly',
            'monthly_rate' => 16500,
        ]);
    }

    /**
     * @return array{leave: Leave, changeRequest: DtrChangeRequest, proofSubmission: DtrSubmission, stationSubmission: DtrSubmission, memo: Memo, ticket: Ticket}
     */
    private function seedUploadedFilesAndRecords(): array
    {
        // Protected assets that must NEVER be deleted
        Storage::disk('public')->put('profile-photos/avatar1.png', 'avatar-bytes');
        Storage::disk('local')->put('dtr-submissions/tagum_payroll.bin', 'station-bin-bytes');

        // 1. Leave attachment (+ 1 orphaned file)
        Storage::disk('local')->put('leave-attachments/leave1.pdf', '%PDF-1.4 leave attachment');
        Storage::disk('local')->put('leave-attachments/orphan_leave.png', 'orphan-leave-image');
        $leave = new Leave([
            'employee_id' => $this->employee->id,
            'leave_type' => 'Sick Leave',
            'reason' => 'Medical checkup with doctor certificate',
            'hr_comment' => 'Verified by HR',
            'leave_from' => '2026-11-10',
            'leave_to' => '2026-11-10',
            'is_half_day' => false,
            'status' => 'Approved',
            'attachment_path' => 'leave-attachments/leave1.pdf',
            'attachment_original_name' => 'medical_cert.pdf',
        ]);
        $leave->save();

        // 2. DTR Change Request attachment
        Storage::disk('local')->put('dtr-change-requests/dcr1.jpg', 'dcr-image-bytes');
        $changeRequest = DtrChangeRequest::query()->create([
            'employee_id' => $this->employee->id,
            'branch_id' => $this->branch->id,
            'payroll_period_id' => $this->period->id,
            'employee_name_snapshot' => 'Martinez, Junna',
            'employee_company_id_snapshot' => 'PF-0101',
            'branch_name_snapshot' => 'Tagum Station',
            'payroll_period_title_snapshot' => 'November 1-15, 2026',
            'date_from' => '2026-11-10',
            'date_to' => '2026-11-10',
            'request_type' => DtrChangeRequest::TYPE_MISSING_DTR_ENTRIES,
            'description' => 'Forgot to punch during field audit',
            'status' => DtrChangeRequest::STATUS_APPROVED,
            'attachment_path' => 'dtr-change-requests/dcr1.jpg',
            'attachment_original_name' => 'logbook_photo.jpg',
            'proposed_values' => ['entries' => [['date_in' => '2026-11-10', 'time_in' => '08:00:00']]],
            'approvals_history' => [['level' => 1, 'action' => 'approved', 'actor_name' => 'HR']],
        ]);

        // 3. On-Field DTR Proof submission (+ Station DTR submission that must be untouched)
        Storage::disk('local')->put('dtr-proof-submissions/proof1.png', 'on-field-proof-bytes');
        $proofSubmission = DtrSubmission::query()->create([
            'submission_type' => DtrSubmission::TYPE_PROOF,
            'employee_id' => $this->employee->id,
            'submitted_by_employee_id' => $this->employee->id,
            'payroll_period_id' => $this->period->id,
            'branch_id' => $this->branch->id,
            'date_in' => '2026-11-11',
            'time_in' => '08:00:00',
            'date_out' => '2026-11-11',
            'time_out' => '17:00:00',
            'description' => 'Field inspection at Maco station',
            'reviewer_remarks' => 'Approved by HR',
            'file_path' => 'dtr-proof-submissions/proof1.png',
            'file_name' => 'proof1.png',
            'file_size' => 20,
            'mime_type' => 'image/png',
            'file_hash' => hash('sha256', 'on-field-proof-bytes'),
            'status' => DtrSubmission::STATUS_APPROVED,
        ]);

        $stationSubmission = DtrSubmission::query()->create([
            'submission_type' => DtrSubmission::TYPE_DTR,
            'submitted_by_employee_id' => $this->employee->id,
            'payroll_period_id' => $this->period->id,
            'branch_id' => $this->branch->id,
            'file_path' => 'dtr-submissions/tagum_payroll.bin',
            'file_name' => 'tagum_payroll.bin',
            'file_size' => 17,
            'status' => DtrSubmission::STATUS_PENDING,
        ]);

        // 4. Memo attachment
        Storage::disk('local')->put('memos/memo1.pdf', '%PDF-1.4 memo attachment');
        $memoType = MemoType::query()->first() ?: MemoType::query()->create(['title' => 'Policy Notice']);
        $memo = Memo::query()->create([
            'employee_id' => $this->employee->id,
            'memo_type_id' => $memoType->id,
            'title' => 'Attendance Compliance Notice',
            'description' => 'Please observe biometric punch schedules.',
            'attachment_path' => 'memos/memo1.pdf',
            'attachment_original_name' => 'compliance_notice.pdf',
        ]);

        // 5 & 6. Ticket attachments (Employee & HR)
        Storage::disk('local')->put('tickets/employee/emp_ticket1.png', 'emp-ticket-bytes');
        Storage::disk('local')->put('tickets/hr/hr_ticket1.pdf', 'hr-ticket-bytes');
        $ticket = Ticket::query()->create([
            'employee_id' => $this->employee->id,
            'title' => 'Payslip Inquiry',
            'description' => 'Requesting breakdown of overtime hours.',
            'status' => Ticket::STATUS_DONE,
            'hr_comment' => 'Attached the computation sheet.',
            'employee_attachment_path' => 'tickets/employee/emp_ticket1.png',
            'employee_attachment_original_name' => 'screenshot.png',
            'hr_attachment_path' => 'tickets/hr/hr_ticket1.pdf',
            'hr_attachment_original_name' => 'computation.pdf',
        ]);

        return compact('leave', 'changeRequest', 'proofSubmission', 'stationSubmission', 'memo', 'ticket');
    }

    public function test_page_renders_table_with_manage_category_and_hides_confirm_modal_until_clear_selection_clicked(): void
    {
        $this->seedUploadedFilesAndRecords();
        $admin = User::query()->where('username', 'masteradmin')->firstOrFail();

        $this->actingAs($admin)->get(ClearUploadedFiles::getUrl())
            ->assertOk()
            ->assertSee('Clear Uploaded Files')
            ->assertSee('Manage Category')
            ->assertSee('Clear Selection')
            ->assertDontSee('Non-Destructive to History')
            ->assertDontSee('Confirm Permanent File Cleanup')
            ->assertSee('Leave Attachments')
            ->assertSee('D.T.R Change Request Attachments')
            ->assertSee('On-Field D.T.R Proof Files')
            ->assertSee('Employee Memo / Notice Attachments')
            ->assertSee('Ticket Attachments (Employee Submitted)')
            ->assertSee('Ticket Attachments (HR Replies)');
    }

    public function test_manage_category_modal_filters_table_rows_to_selected_categories(): void
    {
        $this->seedUploadedFilesAndRecords();
        $admin = User::query()->where('username', 'masteradmin')->firstOrFail();

        Livewire::actingAs($admin)->test(ClearUploadedFiles::class)
            ->assertSet('showManageCategoryModal', false)
            ->call('openManageCategoryModal')
            ->assertSet('showManageCategoryModal', true)
            ->call('applyManageCategories', [
                UploadedFileCleanupService::CATEGORY_LEAVE_ATTACHMENTS,
                UploadedFileCleanupService::CATEGORY_MEMO_ATTACHMENTS,
            ])
            ->assertSet('showManageCategoryModal', false)
            ->assertSet('selectedCategories', [
                UploadedFileCleanupService::CATEGORY_LEAVE_ATTACHMENTS,
                UploadedFileCleanupService::CATEGORY_MEMO_ATTACHMENTS,
            ])
            ->assertSee('Leave Attachments')
            ->assertSee('Employee Memo / Notice Attachments')
            ->assertDontSee('D.T.R Change Request Attachments')
            ->assertDontSee('On-Field D.T.R Proof Files');

        // Verify selection persists across a brand new page load / mount()
        Livewire::actingAs($admin)->test(ClearUploadedFiles::class)
            ->assertSet('selectedCategories', [
                UploadedFileCleanupService::CATEGORY_LEAVE_ATTACHMENTS,
                UploadedFileCleanupService::CATEGORY_MEMO_ATTACHMENTS,
            ])
            ->assertSee('Leave Attachments')
            ->assertSee('Employee Memo / Notice Attachments')
            ->assertDontSee('D.T.R Change Request Attachments');
    }

    public function test_clearing_all_categories_requires_only_current_password_and_preserves_history_and_text_data(): void
    {
        $records = $this->seedUploadedFilesAndRecords();
        $admin = User::query()->where('username', 'masteradmin')->firstOrFail();

        $page = Livewire::actingAs($admin)->test(ClearUploadedFiles::class)
            ->assertSet('showClearConfirmModal', false)
            ->call('openClearConfirmModal')
            ->assertSet('showClearConfirmModal', true)
            ->assertSee('Confirm Permanent File Cleanup')
            ->set('currentPassword', (string) (config('auth.master_admin.password') ?: 'masteradmin'))
            ->call('clearUploadedFiles')
            ->assertHasNoErrors()
            ->assertSet('showClearConfirmModal', false)
            ->assertSet('currentPassword', '');

        // Physical target files and orphaned files must be permanently deleted
        Storage::disk('local')->assertMissing('leave-attachments/leave1.pdf');
        Storage::disk('local')->assertMissing('leave-attachments/orphan_leave.png');
        Storage::disk('local')->assertMissing('dtr-change-requests/dcr1.jpg');
        Storage::disk('local')->assertMissing('dtr-proof-submissions/proof1.png');
        Storage::disk('local')->assertMissing('memos/memo1.pdf');
        Storage::disk('local')->assertMissing('tickets/employee/emp_ticket1.png');
        Storage::disk('local')->assertMissing('tickets/hr/hr_ticket1.pdf');

        // Protected files (Profile Photos & Station DTR .bin submissions) must remain untouched
        Storage::disk('public')->assertExists('profile-photos/avatar1.png');
        Storage::disk('local')->assertExists('dtr-submissions/tagum_payroll.bin');

        // Verify database rows, text fields, and history are 100% preserved while file pointers are cleared
        $leave = $records['leave']->fresh();
        $this->assertNull($leave->attachment_path);
        $this->assertNull($leave->attachment_original_name);
        $this->assertSame('Medical checkup with doctor certificate', $leave->reason);
        $this->assertSame('Verified by HR', $leave->hr_comment);
        $this->assertSame('Approved', $leave->status);

        $dcr = $records['changeRequest']->fresh();
        $this->assertNull($dcr->attachment_path);
        $this->assertNull($dcr->attachment_original_name);
        $this->assertSame('Forgot to punch during field audit', $dcr->description);
        $this->assertSame(DtrChangeRequest::STATUS_APPROVED, $dcr->status);
        $this->assertNotEmpty($dcr->proposed_values);
        $this->assertNotEmpty($dcr->approvals_history);

        $proof = $records['proofSubmission']->fresh();
        $this->assertSame('', $proof->file_path);
        $this->assertSame('', $proof->file_name);
        $this->assertSame(0, $proof->file_size);
        $this->assertNull($proof->mime_type);
        $this->assertNull($proof->file_hash);
        $this->assertSame('Field inspection at Maco station', $proof->description);
        $this->assertSame('Approved by HR', $proof->reviewer_remarks);
        $this->assertSame(DtrSubmission::STATUS_APPROVED, $proof->status);

        $station = $records['stationSubmission']->fresh();
        $this->assertSame('dtr-submissions/tagum_payroll.bin', $station->file_path);
        $this->assertSame('tagum_payroll.bin', $station->file_name);

        $memo = $records['memo']->fresh();
        $this->assertNull($memo->attachment_path);
        $this->assertNull($memo->attachment_original_name);
        $this->assertSame('Attendance Compliance Notice', $memo->title);
        $this->assertSame('Please observe biometric punch schedules.', $memo->description);

        $ticket = $records['ticket']->fresh();
        $this->assertNull($ticket->employee_attachment_path);
        $this->assertNull($ticket->employee_attachment_original_name);
        $this->assertNull($ticket->hr_attachment_path);
        $this->assertNull($ticket->hr_attachment_original_name);
        $this->assertSame('Payslip Inquiry', $ticket->title);
        $this->assertSame('Requesting breakdown of overtime hours.', $ticket->description);
        $this->assertSame('Attached the computation sheet.', $ticket->hr_comment);

        $this->assertDatabaseHas('action_histories', [
            'action' => 'uploaded_files_cleared',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_selective_category_clearing_via_manage_category_clears_only_selected_parts(): void
    {
        $records = $this->seedUploadedFilesAndRecords();
        $admin = User::query()->where('username', 'masteradmin')->firstOrFail();

        Livewire::actingAs($admin)->test(ClearUploadedFiles::class)
            ->call('openManageCategoryModal')
            ->set('draftCategories', [
                UploadedFileCleanupService::CATEGORY_LEAVE_ATTACHMENTS,
                UploadedFileCleanupService::CATEGORY_TICKET_EMPLOYEE_ATTACHMENTS,
            ])
            ->call('applyManageCategories')
            ->call('openClearConfirmModal')
            ->set('currentPassword', (string) (config('auth.master_admin.password') ?: 'masteradmin'))
            ->call('clearUploadedFiles')
            ->assertHasNoErrors();

        // Only Leave attachments and Employee Ticket attachments should be deleted
        Storage::disk('local')->assertMissing('leave-attachments/leave1.pdf');
        Storage::disk('local')->assertMissing('tickets/employee/emp_ticket1.png');
        $this->assertNull($records['leave']->fresh()->attachment_path);
        $this->assertNull($records['ticket']->fresh()->employee_attachment_path);

        // Unselected categories (DTR Change Requests, On-Field Proofs, Memos, HR Ticket replies) must remain intact
        Storage::disk('local')->assertExists('dtr-change-requests/dcr1.jpg');
        Storage::disk('local')->assertExists('dtr-proof-submissions/proof1.png');
        Storage::disk('local')->assertExists('memos/memo1.pdf');
        Storage::disk('local')->assertExists('tickets/hr/hr_ticket1.pdf');

        $this->assertSame('dtr-change-requests/dcr1.jpg', $records['changeRequest']->fresh()->attachment_path);
        $this->assertSame('dtr-proof-submissions/proof1.png', $records['proofSubmission']->fresh()->file_path);
        $this->assertSame('memos/memo1.pdf', $records['memo']->fresh()->attachment_path);
        $this->assertSame('tickets/hr/hr_ticket1.pdf', $records['ticket']->fresh()->hr_attachment_path);
    }

    public function test_wrong_password_or_non_hr_account_is_blocked(): void
    {
        $records = $this->seedUploadedFilesAndRecords();
        $admin = User::query()->where('username', 'masteradmin')->firstOrFail();

        // 1. Wrong password
        Livewire::actingAs($admin)->test(ClearUploadedFiles::class)
            ->call('openClearConfirmModal')
            ->set('currentPassword', 'invalid-password')
            ->call('clearUploadedFiles')
            ->assertHasErrors(['currentPassword']);

        Storage::disk('local')->assertExists('leave-attachments/leave1.pdf');
        $this->assertNotNull($records['leave']->fresh()->attachment_path);

        // 2. Employee account cannot access the page
        $employeeUser = User::query()->create([
            'name' => 'Junna Martinez',
            'username' => 'PF-0101',
            'email' => 'junna@example.com',
            'password' => Hash::make('password123'),
            'role' => 'employee',
            'employee_id' => $this->employee->id,
        ]);

        $this->actingAs($employeeUser)->get(ClearUploadedFiles::getUrl())
            ->assertForbidden();
    }
}
