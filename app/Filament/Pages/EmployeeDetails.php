<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\Branch as BranchModel;
use App\Models\Employee;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Override;
use UnitEnum;

class EmployeeDetails extends Page
{
    use HasPageShield;

    protected string $view = 'filament.pages.employee-details';

    protected static ?string $title = 'Accounts & Records';

    protected static ?string $navigationLabel = 'Master Data';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Identification;

    protected static string|UnitEnum|null $navigationGroup = 'Employees Relation & Performance Mngt';

    protected static ?int $navigationSort = 1;

    public ?int $branchId = null;

    public ?BranchModel $branch = null;

    #[Url(as: 'view', except: 'all')]
    public string $viewMode = 'all';

    public function mount(): void
    {
        if (! in_array($this->viewMode, ['all', 'branches'], true)) {
            $this->viewMode = 'all';
        }

        $branchKey = request()->query('branchId');

        if (blank($branchKey)) {
            return;
        }

        $this->branchId = BranchModel::resolvePublicId($branchKey);
        abort_if(blank($this->branchId), 404);

        $this->branch = BranchModel::query()->findOrFail($this->branchId);
        $this->viewMode = 'branches';
    }

    #[Override]
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getTitle(): string
    {
        return $this->branch
            ? 'Accounts & Records - '.$this->branch->branch_name
            : 'Accounts & Records';
    }

    public function getHeader(): ?View
    {
        return view('filament.pages.partials.employee-details-header', [
            'branch' => $this->branch,
            'viewMode' => $this->viewMode,
            'headerActions' => $this->getCachedHeaderActions(),
        ]);
    }

    /**
     * @return array{active: int, regular: int, probationary: int, inactive: int, inactive_url: string}
     */
    public function getSummaryMetrics(): array
    {
        $baseQuery = Employee::query()
            ->whereHas('user', fn (Builder $query): Builder => $query->where('role', 'employee'))
            ->when(filled($this->branchId), fn (Builder $query): Builder => $query->where('branch_id', $this->branchId));

        $activeQuery = (clone $baseQuery)->activeEmployment();
        $employmentType = DB::raw('UPPER(TRIM(COALESCE(employment_type, "")))');

        return [
            'active' => (clone $activeQuery)->count(),
            'regular' => (clone $activeQuery)->whereIn($employmentType, ['REGULAR', 'PERMANENT'])->count(),
            'probationary' => (clone $activeQuery)->where($employmentType, 'PROBATIONARY')->count(),
            'inactive' => (clone $baseQuery)->inactiveEmployment()->count(),
            'inactive_url' => InactiveEmployeeDetails::getUrl(),
        ];
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        $actions = [];

        if ($this->branch) {
            $actions[] = Action::make('returnToBranches')
                ->label('Branches')
                ->icon(Heroicon::ArrowLeft)
                ->color('gray')
                ->url(static::getUrl(['view' => 'branches']));
        }

        $actions[] = Action::make('quickNewEmployee')
            ->label('New Account')
            ->icon(Heroicon::Plus)
            ->color('primary')
            ->url(UserResource::getUrl('create', [
                'returnUrl' => $this->recordsReturnUrl(),
            ]));

        $actions[] =
            ActionGroup::make([
                Action::make('inactiveEmployees')
                    ->label('Inactive Employees')
                    ->icon(Heroicon::UserMinus)
                    ->url(InactiveEmployeeDetails::getUrl()),

                Action::make('importEmployee')
                    ->label('Import Employees')
                    ->icon(Heroicon::ArrowDownTray)
                    ->url(EmployeeImport::getUrl([
                        'returnUrl' => $this->recordsReturnUrl(),
                    ])),

                Action::make('importHistory')
                    ->label('Import History')
                    ->icon(Heroicon::QueueList)
                    ->url(UserResource::getUrl('import-history', [
                        'returnUrl' => $this->recordsReturnUrl(),
                    ])),

                Action::make('newEmployeeAccount')
                    ->label('New Employee Account')
                    ->icon(Heroicon::Plus)
                    ->url(UserResource::getUrl('create', [
                        'returnUrl' => $this->recordsReturnUrl(),
                    ])),
            ])
                ->label('More')
                ->icon(Heroicon::EllipsisHorizontal)
                ->color('gray')
                ->button()
                ->tooltip('More Record Actions');

        return $actions;
    }

    protected function recordsReturnUrl(): string
    {
        return $this->branch
            ? static::getUrl(['branchId' => $this->branch->publicKey()])
            : static::getUrl($this->viewMode === 'branches' ? ['view' => 'branches'] : []);
    }

    // protected ?string $subheading = 'Manage and view employee profiles and employement data';

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         Action::make('add')
    //             ->label('Add')
    //     ];
    // }

}
