<x-filament-panels::page>
    <style>
        .fi-page-header-main-ctn > header.fi-header {
            display: none !important;
        }

        .db-mgmt-container {
            display: grid;
            gap: 0.85rem;
            width: 100%;
        }

        .db-mgmt-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem 1.25rem;
            padding: 0.95rem 1.25rem;
            border: 1px solid rgba(59, 130, 246, 0.45);
            border-radius: 12px;
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%);
            color: #ffffff;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        }

        .db-mgmt-header-copy {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 0.18rem;
        }

        .db-mgmt-eyebrow {
            margin: 0;
            color: #93c5fd;
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .db-mgmt-title {
            margin: 0;
            color: #ffffff;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.015em;
            line-height: 1.2;
        }

        .db-mgmt-subtitle {
            margin: 0;
            color: #cbd5e1;
            font-size: 0.78rem;
            line-height: 1.35;
        }

        .db-mgmt-header-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .db-mgmt-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.85rem;
        }

        .db-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            border: 1px solid #1e293b;
            border-top: 3px solid #2563eb;
            border-radius: 12px;
            padding: 1.25rem;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
            transition: all 0.2s ease;
        }

        .db-card:hover {
            border-color: rgba(59, 130, 246, 0.5);
        }

        .db-card-header {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            margin-bottom: 1rem;
        }

        .db-card-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 10px;
            flex-shrink: 0;
        }

        .db-card-icon svg {
            width: 1.35rem;
            height: 1.35rem;
        }

        .db-card-icon.blue {
            background: rgba(37, 99, 235, 0.22);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }

        .db-card-icon.emerald {
            background: rgba(16, 185, 129, 0.2);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .db-card-title-group {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .db-card-title {
            font-size: 1.05rem;
            font-weight: 750;
            color: #f8fafc;
            margin: 0;
        }

        .db-card-desc {
            font-size: 0.8rem;
            color: #94a3b8;
            margin: 0;
            line-height: 1.4;
        }

        .db-card-features {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            margin-bottom: 1.15rem;
            padding: 0.8rem 0.9rem;
            background: #132038;
            border-radius: 8px;
            border: 1px solid #233554;
        }

        .db-feature-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.78rem;
            color: #cbd5e1;
        }

        .db-feature-item svg {
            width: 1rem;
            height: 1rem;
            flex-shrink: 0;
            color: #34d399;
        }

        .db-card-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            align-items: center;
            padding-top: 0.9rem;
            border-top: 1px solid #1e293b;
        }

        @media (max-width: 840px) {
            .db-mgmt-grid {
                grid-template-columns: minmax(0, 1fr);
            }

            .db-card-actions > * {
                flex: 1 1 100%;
            }
        }
    </style>

    <div class="db-mgmt-container">
        <!-- Gradient Top Header -->
        <header class="db-mgmt-header">
            <div class="db-mgmt-copy">
                <p class="db-mgmt-eyebrow">SETTINGS</p>
                <h1 class="db-mgmt-title">Database Management</h1>
                <p class="db-mgmt-subtitle">Manage snapshots, exports, and system backup archives securely.</p>
            </div>

            <div class="db-mgmt-header-actions">
                <x-filament::actions :actions="$this->getCachedHeaderActions()" />
            </div>
        </header>

        <!-- Main Content Cards -->
        <div class="db-mgmt-grid">
            <!-- Database Backup Card -->
            <div class="db-card">
                <div>
                    <div class="db-card-header">
                        <div class="db-card-icon blue">
                            <x-heroicon-o-circle-stack />
                        </div>
                        <div class="db-card-title-group">
                            <h2 class="db-card-title">Database SQL Backup</h2>
                            <p class="db-card-desc">Exports SQL dumps of all current tables, schemas, and relational records.</p>
                        </div>
                    </div>

                    <div class="db-card-features">
                        <div class="db-feature-item">
                            <x-heroicon-s-check-circle />
                            <span>Includes complete table schemas and row contents</span>
                        </div>
                        <div class="db-feature-item">
                            <x-heroicon-s-check-circle />
                            <span>Available in raw SQL format (.sql) or gzip compression (.sql.gz)</span>
                        </div>
                    </div>
                </div>

                <div class="db-card-actions">
                    <x-filament::button
                        tag="a"
                        href="{{ $sqlDownloadUrl }}"
                        target="_blank"
                        download
                        data-navigate-ignore="true"
                        color="primary"
                        icon="heroicon-o-document-text"
                    >
                        Download SQL
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        href="{{ $sqlGzDownloadUrl }}"
                        target="_blank"
                        download
                        data-navigate-ignore="true"
                        color="gray"
                        icon="heroicon-o-archive-box"
                    >
                        Download Compressed (.gz)
                    </x-filament::button>
                </div>
            </div>

            <!-- Full System Backup Card -->
            <div class="db-card">
                <div>
                    <div class="db-card-header">
                        <div class="db-card-icon emerald">
                            <x-heroicon-o-server-stack />
                        </div>
                        <div class="db-card-title-group">
                            <h2 class="db-card-title">Full System Backup</h2>
                            <p class="db-card-desc">Comprehensive archive containing both database dumps and uploaded media assets.</p>
                        </div>
                    </div>

                    <div class="db-card-features">
                        <div class="db-feature-item">
                            <x-heroicon-s-check-circle />
                            <span>Full database snapshot bundled with application uploads</span>
                        </div>
                        <div class="db-feature-item">
                            <x-heroicon-s-check-circle />
                            <span>ZIP archive compatible with Full System Restore</span>
                        </div>
                    </div>
                </div>

                <div class="db-card-actions">
                    <x-filament::button
                        tag="a"
                        href="{{ $fullDownloadUrl }}"
                        target="_blank"
                        download
                        data-navigate-ignore="true"
                        color="success"
                        icon="heroicon-o-arrow-down-tray"
                    >
                        Download Full Backup (.zip)
                    </x-filament::button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
