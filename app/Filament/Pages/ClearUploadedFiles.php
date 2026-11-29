<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\UploadedFileCleanupService;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Override;
use Spatie\Permission\Models\Permission;
use Throwable;
use UnitEnum;

class ClearUploadedFiles extends Page
{
    use HasPageShield {
        canAccess as protected canAccessWithShield;
    }

    protected string $view = 'filament.pages.clear-uploaded-files';

    protected static ?string $title = 'Clear Uploaded Files';

    protected static ?string $navigationLabel = 'Clear Uploaded Files';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Trash;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 5;

    /**
     * @var array<int, string>
     */
    public array $selectedCategories = [];

    /**
     * @var array<int, string>
     */
    public array $draftCategories = [];

    public bool $showManageCategoryModal = false;

    public bool $showClearConfirmModal = false;

    public string $currentPassword = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User || ! in_array($user->role, ['hr', 'admin'], true) || (bool) $user->is_disabled) {
            return false;
        }

        if ($user->role === 'admin' || $user->hasRole('super_admin')) {
            return true;
        }

        if (Schema::hasTable('permissions') && Permission::query()->whereIn('name', ['View:ClearUploadedFiles', 'page_ClearUploadedFiles'])->exists()) {
            return static::canAccessWithShield();
        }

        return DatabaseManagement::canAccess() || Dtr::canAccess();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $saved = $this->loadPersistedCategories();
        $this->selectedCategories = $saved;
        $this->draftCategories = $saved;
    }

    #[Override]
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    #[Override]
    public function getHeading(): string
    {
        return '';
    }

    #[Override]
    public function getBreadcrumbs(): array
    {
        return [];
    }

    /**
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     directory: string,
     *     table: string,
     *     sources: array<int, string>,
     *     preserved_note: string,
     *     db_records: int,
     *     disk_files: int,
     *     disk_bytes: int,
     *     formatted_size: string
     * }>
     */
    public function categoryStats(): array
    {
        return app(UploadedFileCleanupService::class)->stats();
    }

    /**
     * Return stats only for the categories currently selected via Manage Category.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     directory: string,
     *     table: string,
     *     sources: array<int, string>,
     *     preserved_note: string,
     *     db_records: int,
     *     disk_files: int,
     *     disk_bytes: int,
     *     formatted_size: string
     * }>
     */
    public function selectedCategoryStats(): array
    {
        $all = $this->categoryStats();
        $selectedMap = array_flip($this->selectedCategories);

        return array_filter(
            $all,
            static fn (string $key): bool => isset($selectedMap[$key]),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array{categories_count: int, db_records: int, disk_files: int, disk_bytes: int, formatted_size: string}
     */
    public function selectionSummary(): array
    {
        return app(UploadedFileCleanupService::class)->summaryForSelection($this->selectedCategories);
    }

    public function openManageCategoryModal(): void
    {
        $this->draftCategories = array_values($this->selectedCategories);
        $this->showManageCategoryModal = true;
        $this->resetValidation();
    }

    public function closeManageCategoryModal(): void
    {
        $this->draftCategories = array_values($this->selectedCategories);
        $this->showManageCategoryModal = false;
        $this->resetValidation();
    }

    public function toggleDraftCategory(string $key): void
    {
        $validKeys = app(UploadedFileCleanupService::class)->categoryKeys();
        if (! in_array($key, $validKeys, true)) {
            return;
        }

        if (in_array($key, $this->draftCategories, true)) {
            $this->draftCategories = array_values(array_diff($this->draftCategories, [$key]));
        } else {
            $this->draftCategories = array_values(array_intersect($validKeys, [...$this->draftCategories, $key]));
        }
    }

    public function selectAllDraftCategories(): void
    {
        $this->draftCategories = app(UploadedFileCleanupService::class)->categoryKeys();
    }

    public function deselectAllDraftCategories(): void
    {
        $this->draftCategories = [];
    }

    /**
     * @param  array<int, mixed>|null  $categories
     */
    public function applyManageCategories(?array $categories = null): void
    {
        $source = is_array($categories) ? $categories : $this->draftCategories;
        $validKeys = app(UploadedFileCleanupService::class)->categoryKeys();
        $normalized = array_values(array_intersect($validKeys, array_map('strval', $source)));

        $this->selectedCategories = $normalized;
        $this->draftCategories = $normalized;
        $this->persistCategories($normalized);
        $this->showManageCategoryModal = false;
        $this->resetValidation();

        Notification::make()
            ->title('Category selection saved')
            ->body(sprintf('Showing %d of %d uploaded file category(ies).', count($normalized), count($validKeys)))
            ->success()
            ->send();
    }

    public function openClearConfirmModal(): void
    {
        $this->updatedSelectedCategories();

        if ($this->selectedCategories === []) {
            Notification::make()
                ->title('No category selected')
                ->body('Click Manage Category and select at least one category to clear.')
                ->warning()
                ->send();

            return;
        }

        $this->currentPassword = '';
        $this->resetValidation();
        $this->showClearConfirmModal = true;
    }

    public function closeClearConfirmModal(): void
    {
        $this->showClearConfirmModal = false;
        $this->currentPassword = '';
        $this->resetValidation();
    }

    public function updatedSelectedCategories(): void
    {
        $validKeys = app(UploadedFileCleanupService::class)->categoryKeys();
        $normalized = array_values(array_intersect($validKeys, array_map('strval', $this->selectedCategories)));
        $this->selectedCategories = $normalized;
        $this->draftCategories = $normalized;
        $this->persistCategories($normalized);
        $this->resetValidation();
    }

    public function clearUploadedFiles(): void
    {
        abort_unless(static::canAccess(), 403);

        $validKeys = app(UploadedFileCleanupService::class)->categoryKeys();

        try {
            $data = $this->validate([
                'selectedCategories' => ['required', 'array', 'min:1'],
                'selectedCategories.*' => ['required', 'string', Rule::in($validKeys)],
                'currentPassword' => ['required', 'string'],
            ], [
                'selectedCategories.required' => 'Select at least one uploaded file category to clear.',
                'selectedCategories.min' => 'Select at least one uploaded file category to clear.',
            ]);

            $user = auth()->user();
            $rateLimitKey = 'uploaded-files-clear-password:'.$user->getAuthIdentifier();

            if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
                throw ValidationException::withMessages([
                    'currentPassword' => 'Too many password attempts. Try again in '.RateLimiter::availableIn($rateLimitKey).' seconds.',
                ]);
            }

            if (! Hash::check($data['currentPassword'], (string) $user->fresh()?->password)) {
                RateLimiter::hit($rateLimitKey, 300);

                throw ValidationException::withMessages([
                    'currentPassword' => 'The current password is incorrect.',
                ]);
            }

            RateLimiter::clear($rateLimitKey);

            $result = app(UploadedFileCleanupService::class)->clear(
                $data['selectedCategories'],
                $user,
            );

            $this->currentPassword = '';
            $this->showClearConfirmModal = false;
            $this->resetValidation();

            Notification::make()
                ->title('Uploaded files permanently cleared')
                ->body(sprintf(
                    'Deleted %d physical file(s) (%s freed) and cleared file attachments on %d database record(s) across %d selected category(ies). All request history and text data remain intact.',
                    $result['disk_files_deleted'],
                    $result['formatted_bytes_freed'],
                    $result['db_records_cleared'],
                    $result['categories_cleared'],
                ))
                ->success()
                ->send();
        } catch (ValidationException $exception) {
            $this->currentPassword = '';

            throw $exception;
        }
    }

    protected function persistenceCacheKey(): string
    {
        $userId = auth()->id() ?: 'default';

        return 'clear_uploaded_files_selected_categories:'.$userId;
    }

    /**
     * @return array<int, string>
     */
    protected function loadPersistedCategories(): array
    {
        $validKeys = app(UploadedFileCleanupService::class)->categoryKeys();
        $key = $this->persistenceCacheKey();

        try {
            $stored = Cache::get($key);
            if (! is_array($stored) && session()->has($key)) {
                $stored = session()->get($key);
            }

            if (is_array($stored)) {
                return array_values(array_intersect($validKeys, array_map('strval', $stored)));
            }
        } catch (Throwable) {
            // Fall back to all categories if cache is unavailable
        }

        return $validKeys;
    }

    /**
     * @param  array<int, string>  $categories
     */
    protected function persistCategories(array $categories): void
    {
        $key = $this->persistenceCacheKey();

        try {
            Cache::forever($key, $categories);
        } catch (Throwable) {
            // Ignore cache write errors
        }

        try {
            session()->put($key, $categories);
        } catch (Throwable) {
            // Ignore session write errors
        }
    }
}
