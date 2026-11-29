<?php

namespace App\Services;

use App\Models\ActionHistory;
use App\Models\DtrSubmission;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class UploadedFileCleanupService
{
    public const CATEGORY_LEAVE_ATTACHMENTS = 'leave_attachments';

    public const CATEGORY_DTR_CHANGE_REQUESTS = 'dtr_change_requests';

    public const CATEGORY_ON_FIELD_DTR_PROOFS = 'on_field_dtr_proofs';

    public const CATEGORY_MEMO_ATTACHMENTS = 'memo_attachments';

    public const CATEGORY_TICKET_EMPLOYEE_ATTACHMENTS = 'ticket_employee_attachments';

    public const CATEGORY_TICKET_HR_ATTACHMENTS = 'ticket_hr_attachments';

    /**
     * Return metadata definitions for all 6 selectable upload cleanup categories
     * covering the 10 file upload features across Employee, HR, and Admin panels.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     directory: string,
     *     table: string,
     *     sources: array<int, string>,
     *     preserved_note: string
     * }>
     */
    public function categories(): array
    {
        return [
            self::CATEGORY_LEAVE_ATTACHMENTS => [
                'key' => self::CATEGORY_LEAVE_ATTACHMENTS,
                'label' => 'Leave Attachments',
                'directory' => 'leave-attachments',
                'table' => 'leaves',
                'sources' => [
                    'Leave Requests — File a Leave Modal (Attached File)',
                    'Leave Resource — Create / Edit Leave (Attached File)',
                    'Employee Leave History — Add / Edit Historical Leave Modal (Attached File)',
                ],
                'preserved_note' => 'Leave dates, types, reasons, HR comments, approval steps, and leave credit history remain intact.',
            ],
            self::CATEGORY_DTR_CHANGE_REQUESTS => [
                'key' => self::CATEGORY_DTR_CHANGE_REQUESTS,
                'label' => 'D.T.R Change Request Attachments',
                'directory' => 'dtr-change-requests',
                'table' => 'dtr_change_requests',
                'sources' => [
                    'Employee Daily Time Record — Request D.T.R Change Modal (Attached File)',
                    'Employee D.T.R Change Requests — Missing D.T.R Entries Modal (Supporting Document)',
                ],
                'preserved_note' => 'Explanations, request types, proposed/original punches, and multi-level approval history remain intact.',
            ],
            self::CATEGORY_ON_FIELD_DTR_PROOFS => [
                'key' => self::CATEGORY_ON_FIELD_DTR_PROOFS,
                'label' => 'On-Field D.T.R Proof Files',
                'directory' => 'dtr-proof-submissions',
                'table' => 'dtr_submissions',
                'sources' => [
                    'On-Field D.T.R Submissions — Submit On-Field D.T.R Modal (Proof File)',
                    'On-Field D.T.R Submissions (HR Table & Review Page) — Edit Modal (Replace Proof File)',
                ],
                'preserved_note' => 'Submitted attendance entries, descriptions, reviewer remarks, approval status, and generated D.T.R records remain intact.',
            ],
            self::CATEGORY_MEMO_ATTACHMENTS => [
                'key' => self::CATEGORY_MEMO_ATTACHMENTS,
                'label' => 'Employee Memo / Notice Attachments',
                'directory' => 'memos',
                'table' => 'memos',
                'sources' => [
                    'Employee Memo / Notice Management — Add Notice Modal (Attached File)',
                ],
                'preserved_note' => 'Memo titles, notice types, descriptions, and employee notice history remain intact.',
            ],
            self::CATEGORY_TICKET_EMPLOYEE_ATTACHMENTS => [
                'key' => self::CATEGORY_TICKET_EMPLOYEE_ATTACHMENTS,
                'label' => 'Ticket Attachments (Employee Submitted)',
                'directory' => 'tickets/employee',
                'table' => 'tickets',
                'sources' => [
                    'Send Ticket / HR Helpdesk — Submit Ticket Modal (Supporting Attachment)',
                ],
                'preserved_note' => 'Ticket subjects, inquiry descriptions, statuses, and HR feedback remain intact.',
            ],
            self::CATEGORY_TICKET_HR_ATTACHMENTS => [
                'key' => self::CATEGORY_TICKET_HR_ATTACHMENTS,
                'label' => 'Ticket Attachments (HR Replies)',
                'directory' => 'tickets/hr',
                'table' => 'tickets',
                'sources' => [
                    'Manage Tickets — Update Ticket Status Modal (HR Attached File)',
                ],
                'preserved_note' => 'HR comments, resolution timestamps, handled-by audit, and ticket records remain intact.',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function categoryKeys(): array
    {
        return array_keys($this->categories());
    }

    /**
     * Compute live database attachment counts, physical disk file counts, and disk bytes per category.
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
    public function stats(): array
    {
        $result = [];

        foreach ($this->categories() as $key => $meta) {
            $dbStats = $this->databaseStatsForCategory($key);
            $diskStats = $this->diskStatsForDirectory($meta['directory'], $dbStats['paths'], $dbStats['fallback_bytes']);

            $result[$key] = [
                ...$meta,
                'db_records' => $dbStats['count'],
                'disk_files' => $diskStats['files_count'],
                'disk_bytes' => $diskStats['bytes'],
                'formatted_size' => $this->formatBytes($diskStats['bytes']),
            ];
        }

        return $result;
    }

    /**
     * Summarize totals for a subset of selected category keys.
     *
     * @param  array<int, string>  $selectedCategories
     * @return array{categories_count: int, db_records: int, disk_files: int, disk_bytes: int, formatted_size: string}
     */
    public function summaryForSelection(array $selectedCategories): array
    {
        $allStats = $this->stats();
        $validKeys = array_intersect($this->categoryKeys(), $selectedCategories);

        $dbRecords = 0;
        $diskFiles = 0;
        $diskBytes = 0;

        foreach ($validKeys as $key) {
            $stat = $allStats[$key] ?? null;
            if (! $stat) {
                continue;
            }

            $dbRecords += $stat['db_records'];
            $diskFiles += $stat['disk_files'];
            $diskBytes += $stat['disk_bytes'];
        }

        return [
            'categories_count' => count($validKeys),
            'db_records' => $dbRecords,
            'disk_files' => $diskFiles,
            'disk_bytes' => $diskBytes,
            'formatted_size' => $this->formatBytes($diskBytes),
        ];
    }

    /**
     * Permanently delete physical files and clear database file pointers for the selected categories
     * without deleting or altering any historical rows or text data.
     *
     * @param  array<int, string>  $selectedCategories
     * @return array{
     *     categories_cleared: int,
     *     db_records_cleared: int,
     *     disk_files_deleted: int,
     *     bytes_freed: int,
     *     formatted_bytes_freed: string,
     *     per_category: array<string, array{label: string, db_records_cleared: int, disk_files_deleted: int, bytes_freed: int}>
     * }
     */
    public function clear(array $selectedCategories, User $actor): array
    {
        if (! in_array($actor->role, ['hr', 'admin'], true) || (bool) $actor->is_disabled) {
            throw new AuthorizationException('Only active HR or admin accounts can clear uploaded files.');
        }

        $categoriesMeta = $this->categories();
        $validKeys = array_values(array_intersect(array_keys($categoriesMeta), $selectedCategories));

        if ($validKeys === []) {
            throw ValidationException::withMessages([
                'selectedCategories' => 'Select at least one file upload category to clear.',
            ]);
        }

        return DB::transaction(function () use ($validKeys, $categoriesMeta, $actor): array {
            $totalDbCleared = 0;
            $totalFilesDeleted = 0;
            $totalBytesFreed = 0;
            $perCategory = [];

            foreach ($validKeys as $key) {
                $meta = $categoriesMeta[$key];
                $dbStats = $this->databaseStatsForCategory($key);
                $purgeResult = $this->purgePhysicalFilesInDirectory($meta['directory'], $dbStats['paths']);
                $clearedRows = $this->clearDatabaseColumnsForCategory($key);

                $bytesFreed = $purgeResult['bytes_freed'] > 0
                    ? $purgeResult['bytes_freed']
                    : $dbStats['fallback_bytes'];

                $totalDbCleared += $clearedRows;
                $totalFilesDeleted += $purgeResult['files_deleted'];
                $totalBytesFreed += $bytesFreed;

                $perCategory[$key] = [
                    'label' => $meta['label'],
                    'db_records_cleared' => $clearedRows,
                    'disk_files_deleted' => $purgeResult['files_deleted'],
                    'bytes_freed' => $bytesFreed,
                ];
            }

            $labels = array_map(fn (string $k): string => $categoriesMeta[$k]['label'], $validKeys);

            ActionHistory::query()->create([
                'actor_id' => $actor->getKey(),
                'actor_name' => $actor->employee?->full_name ?: ($actor->name ?: $actor->username),
                'actor_role' => $actor->role,
                'action' => 'uploaded_files_cleared',
                'model_type' => self::class,
                'model_label' => 'Uploaded Files Cleanup',
                'record_label' => implode(', ', $labels),
                'summary' => sprintf(
                    'Permanently cleared %d physical file(s) (%s) and detached file pointers from %d record(s) across %d category(ies).',
                    $totalFilesDeleted,
                    $this->formatBytes($totalBytesFreed),
                    $totalDbCleared,
                    count($validKeys),
                ),
                'before_data' => [
                    'selected_categories' => $validKeys,
                    'category_labels' => $labels,
                ],
                'after_data' => [
                    'db_records_cleared' => $totalDbCleared,
                    'disk_files_deleted' => $totalFilesDeleted,
                    'bytes_freed' => $totalBytesFreed,
                    'per_category' => $perCategory,
                ],
            ]);

            return [
                'categories_cleared' => count($validKeys),
                'db_records_cleared' => $totalDbCleared,
                'disk_files_deleted' => $totalFilesDeleted,
                'bytes_freed' => $totalBytesFreed,
                'formatted_bytes_freed' => $this->formatBytes($totalBytesFreed),
                'per_category' => $perCategory,
            ];
        }, 3);
    }

    /**
     * @return array{count: int, paths: array<int, string>, fallback_bytes: int}
     */
    protected function databaseStatsForCategory(string $categoryKey): array
    {
        return match ($categoryKey) {
            self::CATEGORY_LEAVE_ATTACHMENTS => (function (): array {
                $paths = DB::table('leaves')
                    ->whereNotNull('attachment_path')
                    ->where('attachment_path', '!=', '')
                    ->pluck('attachment_path')
                    ->map(fn ($p): string => trim((string) $p))
                    ->filter()
                    ->values()
                    ->all();

                $count = DB::table('leaves')
                    ->where(function ($q): void {
                        $q->where(fn ($sub) => $sub->whereNotNull('attachment_path')->where('attachment_path', '!=', ''))
                            ->orWhere(fn ($sub) => $sub->whereNotNull('attachment_original_name')->where('attachment_original_name', '!=', ''));
                    })
                    ->count();

                return ['count' => $count, 'paths' => $paths, 'fallback_bytes' => 0];
            })(),

            self::CATEGORY_DTR_CHANGE_REQUESTS => (function (): array {
                $paths = DB::table('dtr_change_requests')
                    ->whereNotNull('attachment_path')
                    ->where('attachment_path', '!=', '')
                    ->pluck('attachment_path')
                    ->map(fn ($p): string => trim((string) $p))
                    ->filter()
                    ->values()
                    ->all();

                $count = DB::table('dtr_change_requests')
                    ->where(function ($q): void {
                        $q->where(fn ($sub) => $sub->whereNotNull('attachment_path')->where('attachment_path', '!=', ''))
                            ->orWhere(fn ($sub) => $sub->whereNotNull('attachment_original_name')->where('attachment_original_name', '!=', ''));
                    })
                    ->count();

                return ['count' => $count, 'paths' => $paths, 'fallback_bytes' => 0];
            })(),

            self::CATEGORY_ON_FIELD_DTR_PROOFS => (function (): array {
                $rows = DB::table('dtr_submissions')
                    ->where('submission_type', DtrSubmission::TYPE_PROOF)
                    ->where(function ($q): void {
                        $q->where('file_path', '!=', '')
                            ->orWhere('file_name', '!=', '')
                            ->orWhere('file_size', '>', 0);
                    })
                    ->get(['file_path', 'file_size']);

                $paths = $rows
                    ->pluck('file_path')
                    ->map(fn ($p): string => trim((string) $p))
                    ->filter()
                    ->values()
                    ->all();

                $fallbackBytes = (int) $rows->sum(fn ($r): int => max(0, (int) ($r->file_size ?? 0)));

                return ['count' => $rows->count(), 'paths' => $paths, 'fallback_bytes' => $fallbackBytes];
            })(),

            self::CATEGORY_MEMO_ATTACHMENTS => (function (): array {
                $paths = DB::table('memos')
                    ->whereNotNull('attachment_path')
                    ->where('attachment_path', '!=', '')
                    ->pluck('attachment_path')
                    ->map(fn ($p): string => trim((string) $p))
                    ->filter()
                    ->values()
                    ->all();

                $count = DB::table('memos')
                    ->where(function ($q): void {
                        $q->where(fn ($sub) => $sub->whereNotNull('attachment_path')->where('attachment_path', '!=', ''))
                            ->orWhere(fn ($sub) => $sub->whereNotNull('attachment_original_name')->where('attachment_original_name', '!=', ''));
                    })
                    ->count();

                return ['count' => $count, 'paths' => $paths, 'fallback_bytes' => 0];
            })(),

            self::CATEGORY_TICKET_EMPLOYEE_ATTACHMENTS => (function (): array {
                $paths = DB::table('tickets')
                    ->whereNotNull('employee_attachment_path')
                    ->where('employee_attachment_path', '!=', '')
                    ->pluck('employee_attachment_path')
                    ->map(fn ($p): string => trim((string) $p))
                    ->filter()
                    ->values()
                    ->all();

                $count = DB::table('tickets')
                    ->where(function ($q): void {
                        $q->where(fn ($sub) => $sub->whereNotNull('employee_attachment_path')->where('employee_attachment_path', '!=', ''))
                            ->orWhere(fn ($sub) => $sub->whereNotNull('employee_attachment_original_name')->where('employee_attachment_original_name', '!=', ''));
                    })
                    ->count();

                return ['count' => $count, 'paths' => $paths, 'fallback_bytes' => 0];
            })(),

            self::CATEGORY_TICKET_HR_ATTACHMENTS => (function (): array {
                $paths = DB::table('tickets')
                    ->whereNotNull('hr_attachment_path')
                    ->where('hr_attachment_path', '!=', '')
                    ->pluck('hr_attachment_path')
                    ->map(fn ($p): string => trim((string) $p))
                    ->filter()
                    ->values()
                    ->all();

                $count = DB::table('tickets')
                    ->where(function ($q): void {
                        $q->where(fn ($sub) => $sub->whereNotNull('hr_attachment_path')->where('hr_attachment_path', '!=', ''))
                            ->orWhere(fn ($sub) => $sub->whereNotNull('hr_attachment_original_name')->where('hr_attachment_original_name', '!=', ''));
                    })
                    ->count();

                return ['count' => $count, 'paths' => $paths, 'fallback_bytes' => 0];
            })(),

            default => ['count' => 0, 'paths' => [], 'fallback_bytes' => 0],
        };
    }

    /**
     * @param  array<int, string>  $referencedPaths
     * @return array{files_count: int, bytes: int}
     */
    protected function diskStatsForDirectory(string $directory, array $referencedPaths, int $fallbackBytes = 0): array
    {
        $disk = Storage::disk('local');
        $files = [];

        try {
            foreach ($disk->files($directory) as $file) {
                if (basename($file) === '.gitignore') {
                    continue;
                }
                $files[$file] = true;
            }
        } catch (Throwable) {
            // Directory may not exist yet or have restricted CLI permissions
        }

        $prefix = rtrim($directory, '/').'/';
        foreach ($referencedPaths as $refPath) {
            if (str_starts_with($refPath, $prefix) && basename($refPath) !== '.gitignore') {
                try {
                    if ($disk->exists($refPath)) {
                        $files[$refPath] = true;
                    }
                } catch (Throwable) {
                    // Ignore unreadable path
                }
            }
        }

        if ($files === []) {
            $uniqueRefs = array_values(array_unique(array_filter(
                $referencedPaths,
                fn (string $p): bool => str_starts_with($p, $prefix) && basename($p) !== '.gitignore'
            )));

            return [
                'files_count' => $fallbackBytes > 0 ? count($uniqueRefs) : 0,
                'bytes' => $fallbackBytes,
            ];
        }

        $bytes = 0;
        foreach (array_keys($files) as $filePath) {
            try {
                $bytes += max(0, (int) $disk->size($filePath));
            } catch (Throwable) {
                // Skip size error
            }
        }

        return [
            'files_count' => count($files),
            'bytes' => $bytes > 0 ? $bytes : $fallbackBytes,
        ];
    }

    /**
     * Permanently delete all physical files in the target directory (including orphaned files).
     *
     * @param  array<int, string>  $referencedPaths
     * @return array{files_deleted: int, bytes_freed: int}
     */
    protected function purgePhysicalFilesInDirectory(string $directory, array $referencedPaths): array
    {
        $disk = Storage::disk('local');
        $candidates = [];

        try {
            foreach ($disk->files($directory) as $file) {
                if (basename($file) === '.gitignore') {
                    continue;
                }
                $candidates[$file] = true;
            }
        } catch (Throwable) {
            // Directory may not exist yet or not be listable
        }

        $prefix = rtrim($directory, '/').'/';
        foreach ($referencedPaths as $refPath) {
            if (str_starts_with($refPath, $prefix) && basename($refPath) !== '.gitignore') {
                $candidates[$refPath] = true;
            }
        }

        $deletedCount = 0;
        $bytesFreed = 0;

        foreach (array_keys($candidates) as $relPath) {
            try {
                if (! $disk->exists($relPath)) {
                    continue;
                }

                $size = 0;
                try {
                    $size = max(0, (int) $disk->size($relPath));
                } catch (Throwable) {
                    $size = 0;
                }

                if ($disk->delete($relPath)) {
                    $deletedCount++;
                    $bytesFreed += $size;
                }
            } catch (Throwable) {
                // Continue purging remaining files
            }
        }

        return [
            'files_deleted' => $deletedCount,
            'bytes_freed' => $bytesFreed,
        ];
    }

    /**
     * Clear only the file pointer columns in the target database table without deleting rows or modifying timestamps.
     */
    protected function clearDatabaseColumnsForCategory(string $categoryKey): int
    {
        return match ($categoryKey) {
            self::CATEGORY_LEAVE_ATTACHMENTS => DB::table('leaves')
                ->where(function ($q): void {
                    $q->where(fn ($sub) => $sub->whereNotNull('attachment_path')->where('attachment_path', '!=', ''))
                        ->orWhere(fn ($sub) => $sub->whereNotNull('attachment_original_name')->where('attachment_original_name', '!=', ''));
                })
                ->update([
                    'attachment_path' => null,
                    'attachment_original_name' => null,
                ]),

            self::CATEGORY_DTR_CHANGE_REQUESTS => DB::table('dtr_change_requests')
                ->where(function ($q): void {
                    $q->where(fn ($sub) => $sub->whereNotNull('attachment_path')->where('attachment_path', '!=', ''))
                        ->orWhere(fn ($sub) => $sub->whereNotNull('attachment_original_name')->where('attachment_original_name', '!=', ''));
                })
                ->update([
                    'attachment_path' => null,
                    'attachment_original_name' => null,
                ]),

            self::CATEGORY_ON_FIELD_DTR_PROOFS => DB::table('dtr_submissions')
                ->where('submission_type', DtrSubmission::TYPE_PROOF)
                ->where(function ($q): void {
                    $q->where('file_path', '!=', '')
                        ->orWhere('file_name', '!=', '')
                        ->orWhere('file_size', '>', 0)
                        ->orWhereNotNull('file_hash')
                        ->orWhereNotNull('mime_type');
                })
                ->update([
                    'file_path' => '',
                    'file_name' => '',
                    'file_size' => 0,
                    'mime_type' => null,
                    'file_hash' => null,
                ]),

            self::CATEGORY_MEMO_ATTACHMENTS => DB::table('memos')
                ->where(function ($q): void {
                    $q->where(fn ($sub) => $sub->whereNotNull('attachment_path')->where('attachment_path', '!=', ''))
                        ->orWhere(fn ($sub) => $sub->whereNotNull('attachment_original_name')->where('attachment_original_name', '!=', ''));
                })
                ->update([
                    'attachment_path' => null,
                    'attachment_original_name' => null,
                ]),

            self::CATEGORY_TICKET_EMPLOYEE_ATTACHMENTS => DB::table('tickets')
                ->where(function ($q): void {
                    $q->where(fn ($sub) => $sub->whereNotNull('employee_attachment_path')->where('employee_attachment_path', '!=', ''))
                        ->orWhere(fn ($sub) => $sub->whereNotNull('employee_attachment_original_name')->where('employee_attachment_original_name', '!=', ''));
                })
                ->update([
                    'employee_attachment_path' => null,
                    'employee_attachment_original_name' => null,
                ]),

            self::CATEGORY_TICKET_HR_ATTACHMENTS => DB::table('tickets')
                ->where(function ($q): void {
                    $q->where(fn ($sub) => $sub->whereNotNull('hr_attachment_path')->where('hr_attachment_path', '!=', ''))
                        ->orWhere(fn ($sub) => $sub->whereNotNull('hr_attachment_original_name')->where('hr_attachment_original_name', '!=', ''));
                })
                ->update([
                    'hr_attachment_path' => null,
                    'hr_attachment_original_name' => null,
                ]),

            default => 0,
        };
    }

    public function formatBytes(int $bytes): string
    {
        $bytes = max(0, $bytes);

        if ($bytes === 0) {
            return '0 B';
        }

        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
