@php
    $record = $getRecord();
    $incompleteCount = app(\App\Services\EmployeeProfileCompletionService::class)->total($record->employee);
@endphp

<div style="position: relative; display: block; width: 36px; height: 36px; margin: 0 auto;" title="{{ $incompleteCount > 0 ? $incompleteCount . ' incomplete required profile fields' : 'Profile complete' }}">
    <img src="{{ $record->profile_photo_url ?: asset('image/ppc-circle-white.png') }}" alt="{{ $record->employee?->full_name ?? 'Employee' }} profile" style="display: block; width: 36px; height: 36px; max-width: none; border-radius: 50%; object-fit: cover; border: 1.5px solid rgba(96, 165, 250, 0.35); background: #1e293b;">
    @if ($incompleteCount > 0)
        <span style="position: absolute; top: -5px; right: -7px; display: inline-flex; min-width: 18px; height: 18px; padding: 0 4px; align-items: center; justify-content: center; border: 2px solid #0f172a; border-radius: 9999px; background: #f59e0b; color: #0f172a; font-size: 10px; font-weight: 800; line-height: 1; box-sizing: border-box; z-index: 1;">{{ $incompleteCount }}</span>
    @endif
</div>
