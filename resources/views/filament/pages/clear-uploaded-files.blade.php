<x-filament-panels::page>
    @php
        $allCategories = $this->categoryStats();
        $selectedRows = $this->selectedCategoryStats();
        $summary = $this->selectionSummary();
        $allCategoryKeys = array_keys($allCategories);
        $hasSelection = $summary['categories_count'] > 0;
        $allDraftSelected = count($this->draftCategories) === count($allCategoryKeys) && count($allCategoryKeys) > 0;
    @endphp

    <style>
        .fi-page-header-main-ctn > header.fi-header {
            display: none !important;
        }

        .ufc-page {
            display: grid;
            gap: 1.25rem;
            width: 100%;
        }

        .ufc-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem 1.5rem;
            padding: 1.25rem 1.5rem;
            border: 1px solid #3b82f6;
            border-radius: 0.75rem;
            background: linear-gradient(110deg, #1257b8, #173c70 68%, #102a50);
            color: #ffffff;
            box-shadow: 0 4px 14px -2px rgba(18, 87, 184, 0.25);
        }

        .ufc-header-copy {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 0.25rem;
        }

        .ufc-eyebrow {
            margin: 0;
            color: #d9f722;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .ufc-title {
            margin: 0;
            color: #ffffff;
            font-size: 1.55rem;
            font-weight: 800;
            line-height: 1.2;
        }

        .ufc-subtitle {
            margin: 0;
            color: #bfdbfe;
            font-size: 0.875rem;
            line-height: 1.45;
        }

        .ufc-header-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.65rem;
        }

        .ufc-header-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            min-height: 2.4rem;
            padding: 0.5rem 0.95rem;
            border: 1px solid rgba(191, 219, 254, 0.55);
            border-radius: 0.45rem;
            color: #ffffff;
            background: rgba(255, 255, 255, 0.14);
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }

        .ufc-header-btn:hover:not(:disabled) {
            background: rgba(255, 255, 255, 0.25);
        }

        .ufc-header-btn--danger {
            border-color: #f87171;
            background: #b91c1c;
        }

        .ufc-header-btn--danger:hover:not(:disabled) {
            background: #dc2626;
        }

        .ufc-header-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .ufc-header-btn svg {
            width: 1rem;
            height: 1rem;
        }

        /* Table Container */
        .ufc-table-card {
            border-radius: 0.75rem;
            border: 1px solid rgba(226, 232, 240, 0.95);
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        }

        .dark .ufc-table-card {
            background: rgb(24, 24, 27);
            border-color: rgba(63, 63, 70, 0.75);
        }

        .ufc-table-header-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem 1.25rem;
            padding: 0.95rem 1.25rem;
            border-bottom: 1px solid rgba(226, 232, 240, 0.9);
            background: rgba(248, 250, 252, 0.8);
        }

        .dark .ufc-table-header-bar {
            background: rgba(9, 9, 11, 0.55);
            border-bottom-color: rgba(63, 63, 70, 0.75);
        }

        .ufc-table-heading {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 700;
            color: rgb(15, 23, 42);
        }

        .dark .ufc-table-heading {
            color: rgb(244, 244, 245);
        }

        .ufc-table-summary-pills {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }

        .ufc-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            color: rgb(51, 65, 85);
            background: rgba(226, 232, 240, 0.7);
        }

        .dark .ufc-pill {
            color: rgb(212, 212, 216);
            background: rgba(39, 39, 42, 0.9);
        }

        .ufc-pill strong {
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: rgb(15, 23, 42);
        }

        .dark .ufc-pill strong {
            color: #ffffff;
        }

        .ufc-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .ufc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.84rem;
        }

        .ufc-table thead th {
            padding: 0.75rem 1.1rem;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: rgb(100, 116, 139);
            background: rgba(241, 245, 249, 0.7);
            border-bottom: 1px solid rgba(226, 232, 240, 0.9);
            white-space: nowrap;
        }

        .dark .ufc-table thead th {
            color: rgb(161, 161, 170);
            background: rgba(9, 9, 11, 0.75);
            border-bottom-color: rgba(63, 63, 70, 0.75);
        }

        .ufc-table tbody td {
            padding: 0.95rem 1.1rem;
            border-bottom: 1px solid rgba(226, 232, 240, 0.75);
            vertical-align: top;
            color: rgb(30, 41, 59);
        }

        .dark .ufc-table tbody td {
            color: rgb(228, 228, 231);
            border-bottom-color: rgba(63, 63, 70, 0.55);
        }

        .ufc-table tbody tr:last-child td {
            border-bottom: none;
        }

        .ufc-table tbody tr:hover td {
            background: rgba(59, 130, 246, 0.03);
        }

        .dark .ufc-table tbody tr:hover td {
            background: rgba(59, 130, 246, 0.06);
        }

        .ufc-table tfoot td {
            padding: 0.85rem 1.1rem;
            font-weight: 700;
            background: rgba(248, 250, 252, 0.9);
            border-top: 1px solid rgba(226, 232, 240, 0.95);
            color: rgb(15, 23, 42);
        }

        .dark .ufc-table tfoot td {
            background: rgba(9, 9, 11, 0.8);
            border-top-color: rgba(63, 63, 70, 0.8);
            color: #f8fafc;
        }

        .ufc-cat-name {
            font-size: 0.9rem;
            font-weight: 700;
            color: rgb(15, 23, 42);
            margin-bottom: 0.25rem;
        }

        .dark .ufc-cat-name {
            color: #f8fafc;
        }

        .ufc-cat-sources {
            margin: 0;
            padding-left: 1rem;
            font-size: 0.76rem;
            color: rgb(100, 116, 139);
            line-height: 1.45;
        }

        .dark .ufc-cat-sources {
            color: rgb(161, 161, 170);
        }

        .ufc-dir-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.55rem;
            border-radius: 0.375rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.73rem;
            font-weight: 600;
            color: #2563eb;
            background: rgba(37, 99, 235, 0.1);
            border: 1px solid rgba(37, 99, 235, 0.25);
            white-space: nowrap;
        }

        .dark .ufc-dir-badge {
            color: #93c5fd;
            background: rgba(37, 99, 235, 0.2);
            border-color: rgba(96, 165, 250, 0.35);
        }

        .ufc-num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            white-space: nowrap;
        }

        .ufc-empty-state {
            padding: 2.75rem 1.5rem;
            text-align: center;
            color: rgb(100, 116, 139);
        }

        .dark .ufc-empty-state {
            color: rgb(161, 161, 170);
        }

        /* Modal Backdrop & Dialog */
        .ufc-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(2px);
        }

        .ufc-modal {
            width: 100%;
            max-width: 640px;
            border-radius: 0.75rem;
            border: 1px solid rgba(63, 63, 70, 0.85);
            background: #18181b;
            color: #f8fafc;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
            overflow: hidden;
        }

        .ufc-modal--sm {
            max-width: 480px;
        }

        .ufc-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #27272a;
            background: #09090b;
        }

        .ufc-modal-header h3 {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 700;
            color: #f8fafc;
        }

        .ufc-modal-close {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 1.25rem;
            line-height: 1;
            cursor: pointer;
            padding: 0.25rem;
        }

        .ufc-modal-close:hover {
            color: #ffffff;
        }

        .ufc-modal-body {
            padding: 1.25rem;
            max-height: 70vh;
            overflow-y: auto;
            display: grid;
            gap: 0.9rem;
        }

        .ufc-modal-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding-bottom: 0.65rem;
            border-bottom: 1px solid #27272a;
        }

        .ufc-modal-toolbar span {
            font-size: 0.78rem;
            color: #94a3b8;
        }

        .ufc-modal-toolbar-btns {
            display: flex;
            gap: 0.5rem;
        }

        .ufc-mini-btn {
            padding: 0.3rem 0.65rem;
            border-radius: 0.375rem;
            border: 1px solid #3f3f46;
            background: #27272a;
            color: #e2e8f0;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
        }

        .ufc-mini-btn:hover:not(:disabled) {
            background: #3f3f46;
        }

        .ufc-mini-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .ufc-check-list {
            display: grid;
            gap: 0.6rem;
        }

        .ufc-check-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.85rem;
            padding: 0.75rem 0.9rem;
            border-radius: 0.5rem;
            border: 1px solid #27272a;
            background: #09090b;
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease;
        }

        .ufc-check-item:hover {
            border-color: #3b82f6;
        }

        .ufc-check-item.is-checked {
            border-color: #3b82f6;
            background: rgba(37, 99, 235, 0.12);
        }

        .ufc-check-item-left {
            display: flex;
            align-items: flex-start;
            gap: 0.7rem;
            min-width: 0;
        }

        .ufc-check-item-left input[type="checkbox"] {
            width: 1.05rem;
            height: 1.05rem;
            margin-top: 0.15rem;
            accent-color: #3b82f6;
            cursor: pointer;
            flex-shrink: 0;
        }

        .ufc-check-item-title {
            font-size: 0.86rem;
            font-weight: 700;
            color: #f8fafc;
        }

        .ufc-check-item-meta {
            font-size: 0.74rem;
            color: #94a3b8;
            margin-top: 0.15rem;
        }

        .ufc-modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.65rem;
            padding: 0.9rem 1.25rem;
            border-top: 1px solid #27272a;
            background: #09090b;
        }

        .ufc-btn-cancel {
            padding: 0.5rem 0.95rem;
            border-radius: 0.45rem;
            border: 1px solid #3f3f46;
            background: transparent;
            color: #e2e8f0;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
        }

        .ufc-btn-cancel:hover {
            background: #27272a;
        }

        .ufc-btn-primary {
            padding: 0.5rem 1rem;
            border-radius: 0.45rem;
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #ffffff;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
        }

        .ufc-btn-primary:hover {
            background: #1d4ed8;
        }

        .ufc-btn-danger {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.5rem 1rem;
            border-radius: 0.45rem;
            border: 1px solid #ef4444;
            background: #b91c1c;
            color: #ffffff;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
        }

        .ufc-btn-danger:hover:not(:disabled) {
            background: #dc2626;
        }

        .ufc-btn-danger:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .ufc-field {
            display: grid;
            gap: 0.4rem;
        }

        .ufc-field label {
            color: #e2e8f0;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .ufc-field input {
            width: 100%;
            min-height: 2.65rem;
            padding: 0.5rem 0.75rem;
            border: 1px solid #3f3f46;
            border-radius: 0.45rem;
            outline: none;
            color: #f8fafc;
            background: #09090b;
        }

        .ufc-field input:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
        }

        .ufc-error {
            color: #fda4af;
            font-size: 0.75rem;
        }

        .ufc-confirm-summary-box {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.65rem;
            padding: 0.8rem;
            border-radius: 0.5rem;
            border: 1px solid #27272a;
            background: #09090b;
            text-align: center;
        }

        .ufc-confirm-summary-box strong {
            display: block;
            font-size: 1.05rem;
            font-weight: 800;
            color: #f8fafc;
            font-variant-numeric: tabular-nums;
        }

        .ufc-confirm-summary-box span {
            font-size: 0.7rem;
            color: #94a3b8;
        }
    </style>

    <div class="ufc-page">
        <header class="ufc-header">
            <div class="ufc-header-copy">
                <p class="ufc-eyebrow">SYSTEM STORAGE &amp; MAINTENANCE</p>
                <h1 class="ufc-title">Clear Uploaded Files</h1>
                <p class="ufc-subtitle">
                    Permanently delete uploaded attachment files, images, and documents while keeping 100% of request history, text records, approvals, and D.T.R data intact.
                </p>
            </div>
            <div class="ufc-header-actions">
                <button
                    type="button"
                    wire:click="openManageCategoryModal"
                    class="ufc-header-btn"
                >
                    <x-filament::icon icon="heroicon-o-adjustments-horizontal" />
                    <span>Manage Category ({{ number_format($summary['categories_count']) }})</span>
                </button>
                <button
                    type="button"
                    wire:click="openClearConfirmModal"
                    class="ufc-header-btn ufc-header-btn--danger"
                    @disabled(! $hasSelection)
                >
                    <x-filament::icon icon="heroicon-o-trash" />
                    <span>Clear Selection</span>
                </button>
            </div>
        </header>

        @error('selectedCategories')
            <div class="ufc-error">{{ $message }}</div>
        @enderror

        <section class="ufc-table-card" aria-labelledby="ufc-table-title">
            <div class="ufc-table-header-bar">
                <h2 id="ufc-table-title" class="ufc-table-heading">
                    Selected Categories ({{ number_format($summary['categories_count']) }} of {{ count($allCategoryKeys) }})
                </h2>
                <div class="ufc-table-summary-pills">
                    <span class="ufc-pill">
                        DB Records: <strong>{{ number_format($summary['db_records']) }}</strong>
                    </span>
                    <span class="ufc-pill">
                        Disk Files: <strong>{{ number_format($summary['disk_files']) }}</strong>
                    </span>
                    <span class="ufc-pill">
                        Total Storage: <strong>{{ $summary['formatted_size'] }}</strong>
                    </span>
                </div>
            </div>

            @if (count($selectedRows) > 0)
                <div class="ufc-table-wrap">
                    <table class="ufc-table">
                        <thead>
                            <tr>
                                <th style="width: 3rem;">#</th>
                                <th>Category &amp; Upload Sources</th>
                                <th>Storage Directory</th>
                                <th style="text-align: right;">DB Records</th>
                                <th style="text-align: right;">Disk Files</th>
                                <th style="text-align: right;">Storage Size</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (array_values($selectedRows) as $index => $cat)
                                <tr wire:key="ufc-row-{{ $cat['key'] }}">
                                    <td style="font-weight: 700; color: #64748b;">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="ufc-cat-name">{{ $cat['label'] }}</div>
                                        <ul class="ufc-cat-sources">
                                            @foreach ($cat['sources'] as $sourceLabel)
                                                <li>{{ $sourceLabel }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>
                                        <span class="ufc-dir-badge">local/{{ $cat['directory'] }}</span>
                                    </td>
                                    <td class="ufc-num">
                                        {{ number_format($cat['db_records']) }}
                                    </td>
                                    <td class="ufc-num">
                                        {{ number_format($cat['disk_files']) }}
                                    </td>
                                    <td class="ufc-num">
                                        {{ $cat['formatted_size'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3">Total Selected ({{ number_format($summary['categories_count']) }} {{ \Illuminate\Support\Str::plural('Category', $summary['categories_count']) }})</td>
                                <td class="ufc-num">{{ number_format($summary['db_records']) }}</td>
                                <td class="ufc-num">{{ number_format($summary['disk_files']) }}</td>
                                <td class="ufc-num">{{ $summary['formatted_size'] }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @else
                <div class="ufc-empty-state">
                    <p style="margin: 0 0 0.75rem 0; font-weight: 600;">No categories are currently selected.</p>
                    <button
                        type="button"
                        wire:click="openManageCategoryModal"
                        class="ufc-btn-primary"
                    >
                        Manage Category
                    </button>
                </div>
            @endif
        </section>

        {{-- MODAL 1: Manage Category --}}
        @if ($this->showManageCategoryModal)
            <div
                class="ufc-modal-backdrop"
                role="dialog"
                aria-modal="true"
                aria-labelledby="ufc-manage-modal-title"
                x-data="{
                    draft: @js(array_values($this->draftCategories)),
                    allKeys: @js(array_values($allCategoryKeys)),
                    isSelected(key) {
                        return this.draft.includes(key);
                    },
                    toggle(key) {
                        if (this.draft.includes(key)) {
                            this.draft = this.draft.filter(k => k !== key);
                        } else {
                            this.draft = this.allKeys.filter(k => this.draft.includes(k) || k === key);
                        }
                    },
                    selectAll() {
                        this.draft = [...this.allKeys];
                    },
                    clearAll() {
                        this.draft = [];
                    }
                }"
            >
                <div class="ufc-modal">
                    <div class="ufc-modal-header">
                        <h3 id="ufc-manage-modal-title">Manage Category</h3>
                        <button type="button" wire:click="closeManageCategoryModal" class="ufc-modal-close" aria-label="Close">&times;</button>
                    </div>

                    <div class="ufc-modal-body">
                        <div class="ufc-modal-toolbar">
                            <span>
                                Select the categories to display and target for file cleanup
                                (<strong x-text="draft.length">{{ count($this->draftCategories) }}</strong> of {{ count($allCategoryKeys) }} selected)
                            </span>
                            <div class="ufc-modal-toolbar-btns">
                                <button
                                    type="button"
                                    x-on:click="selectAll()"
                                    class="ufc-mini-btn"
                                    x-bind:disabled="draft.length === allKeys.length"
                                >
                                    Select All
                                </button>
                                <button
                                    type="button"
                                    x-on:click="clearAll()"
                                    class="ufc-mini-btn"
                                    x-bind:disabled="draft.length === 0"
                                >
                                    Clear All
                                </button>
                            </div>
                        </div>

                        <div class="ufc-check-list">
                            @foreach ($allCategories as $key => $cat)
                                <label
                                    for="ufc-draft-{{ $key }}"
                                    class="ufc-check-item"
                                    x-bind:class="{ 'is-checked': isSelected('{{ $key }}') }"
                                    wire:key="ufc-draft-item-{{ $key }}"
                                >
                                    <div class="ufc-check-item-left">
                                        <input
                                            id="ufc-draft-{{ $key }}"
                                            type="checkbox"
                                            value="{{ $key }}"
                                            x-bind:checked="isSelected('{{ $key }}')"
                                            x-on:change="toggle('{{ $key }}')"
                                            @checked(in_array($key, $this->draftCategories, true))
                                        />
                                        <div>
                                            <div class="ufc-check-item-title">{{ $cat['label'] }}</div>
                                            <div class="ufc-check-item-meta">
                                                {{ number_format($cat['db_records']) }} DB {{ \Illuminate\Support\Str::plural('record', $cat['db_records']) }}
                                                &bull; {{ number_format($cat['disk_files']) }} disk {{ \Illuminate\Support\Str::plural('file', $cat['disk_files']) }}
                                                &bull; {{ $cat['formatted_size'] }}
                                            </div>
                                        </div>
                                    </div>
                                    <span class="ufc-dir-badge">local/{{ $cat['directory'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="ufc-modal-footer">
                        <button type="button" wire:click="closeManageCategoryModal" class="ufc-btn-cancel">
                            Cancel
                        </button>
                        <button
                            type="button"
                            x-on:click="$wire.applyManageCategories(draft)"
                            wire:loading.attr="disabled"
                            class="ufc-btn-primary"
                        >
                            Save Selection
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- MODAL 2: Confirm Permanent File Cleanup (Shown only when Clear Selection is clicked) --}}
        @if ($this->showClearConfirmModal)
            <div class="ufc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="ufc-clear-modal-title">
                <div class="ufc-modal ufc-modal--sm">
                    <div class="ufc-modal-header">
                        <h3 id="ufc-clear-modal-title">Confirm Permanent File Cleanup</h3>
                        <button type="button" wire:click="closeClearConfirmModal" class="ufc-modal-close" aria-label="Close">&times;</button>
                    </div>

                    <form wire:submit="clearUploadedFiles">
                        <div class="ufc-modal-body">
                            <p style="margin: 0; font-size: 0.83rem; color: #cbd5e1; line-height: 1.5;">
                                You are about to permanently delete all uploaded files for the
                                <strong>{{ number_format($summary['categories_count']) }}</strong> selected {{ \Illuminate\Support\Str::plural('category', $summary['categories_count']) }}.
                                Request history and text data will not be affected.
                            </p>

                            <div class="ufc-confirm-summary-box">
                                <div>
                                    <strong>{{ number_format($summary['db_records']) }}</strong>
                                    <span>DB Records</span>
                                </div>
                                <div>
                                    <strong>{{ number_format($summary['disk_files']) }}</strong>
                                    <span>Disk Files</span>
                                </div>
                                <div>
                                    <strong>{{ $summary['formatted_size'] }}</strong>
                                    <span>Storage Size</span>
                                </div>
                            </div>

                            <div class="ufc-field">
                                <label for="ufc-current-password">Current password</label>
                                <input
                                    id="ufc-current-password"
                                    type="password"
                                    wire:model="currentPassword"
                                    autocomplete="current-password"
                                    placeholder="Enter your current account password"
                                    required
                                    autofocus
                                />
                                @error('currentPassword') <span class="ufc-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="ufc-modal-footer">
                            <button type="button" wire:click="closeClearConfirmModal" class="ufc-btn-cancel">
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="ufc-btn-danger"
                                @disabled(! $hasSelection)
                                wire:loading.attr="disabled"
                                wire:target="clearUploadedFiles"
                            >
                                <x-filament::icon icon="heroicon-o-trash" />
                                <span>Permanently Clear Files</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
