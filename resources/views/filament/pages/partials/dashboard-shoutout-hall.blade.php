@php
    $shoutOutSamples = [
        ['name' => 'Lorem Ipsum', 'role' => 'Sample employee', 'initials' => 'LI', 'message' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 'sent_at' => now()->copy()->subMinutes(18)],
        ['name' => 'Dolor Sit', 'role' => 'Sample employee', 'initials' => 'DS', 'message' => 'Sed do eiusmod tempor incididunt ut labore.', 'sent_at' => now()->copy()->subMinutes(42)],
        ['name' => 'Amet Consectetur', 'role' => 'Sample employee', 'initials' => 'AC', 'message' => 'Ut enim ad minim veniam, quis nostrud exercitation.', 'sent_at' => now()->copy()->subHours(3)],
        ['name' => 'Adipiscing Elit', 'role' => 'Sample employee', 'initials' => 'AE', 'message' => 'Duis aute irure dolor in reprehenderit.', 'sent_at' => now()->copy()->subDay()],
        ['name' => 'Tempor Incididunt', 'role' => 'Sample employee', 'initials' => 'TI', 'message' => 'Excepteur sint occaecat cupidatat non proident.', 'sent_at' => now()->copy()->subDays(2)],
    ];
@endphp

<style>
    .ppc-dashboard-shoutout {
        background: #0f172a !important;
        border: 1px solid #1e293b !important;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .ppc-dashboard-shoutout-header {
        align-items: center;
        background: linear-gradient(110deg, #1257b8 0%, #173c70 65%, #0f172a 100%) !important;
        border-bottom: 1px solid rgba(59, 130, 246, 0.35) !important;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 8px;
        padding: 0.85rem 1rem;
        flex: 0 0 auto;
    }

    .ppc-dashboard-shoutout-header-title {
        align-items: center;
        display: flex;
        gap: 0.45rem;
    }

    .ppc-dashboard-shoutout-header-title > svg {
        color: #bfdbfe;
        height: 17px;
        width: 17px;
    }

    .ppc-dashboard-shoutout-header h2 {
        color: #ffffff !important;
        font-size: 0.9rem;
        font-weight: 750;
        letter-spacing: -0.01em;
        margin: 0;
    }

    .ppc-dashboard-shoutout-tag {
        align-items: center;
        background: rgba(15, 23, 42, 0.5) !important;
        border: 1px solid rgba(147, 197, 253, 0.35);
        color: #dbeafe !important;
        display: inline-flex;
        gap: 4px;
        font-size: 0.6rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 9999px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .ppc-dashboard-shoutout-tag::before {
        background: #22c55e;
        border-radius: 50%;
        content: '';
        height: 5px;
        width: 5px;
    }

    .ppc-dashboard-shoutout-action {
        align-items: center;
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(147, 197, 253, 0.35);
        border-radius: 7px;
        color: #f8fafc;
        display: inline-flex;
        font-size: 0.7rem;
        font-weight: 650;
        gap: 5px;
        height: 28px;
        padding: 0 10px;
        transition: background-color 150ms ease;
    }

    .ppc-dashboard-shoutout-action:disabled {
        cursor: not-allowed;
        opacity: 0.8;
    }

    .ppc-dashboard-shoutout-action svg {
        color: #93c5fd;
        height: 12px;
        width: 12px;
    }

    .ppc-dashboard-shoutout-feed {
        display: flex;
        flex-direction: column;
        overflow-y: auto;
    }

    @media (min-width: 1280px) {
        .ppc-dashboard-shoutout-feed {
            max-height: calc(100vh - 11rem);
        }
    }

    @media (max-width: 1279px) {
        .ppc-dashboard-shoutout-feed {
            max-height: 360px;
        }
    }

    .ppc-dashboard-shoutout-feed::-webkit-scrollbar {
        width: 5px;
    }

    .ppc-dashboard-shoutout-feed::-webkit-scrollbar-track {
        background: transparent;
    }

    .ppc-dashboard-shoutout-feed::-webkit-scrollbar-thumb {
        background: rgba(100, 116, 139, 0.45);
        border-radius: 9999px;
    }

    .ppc-dashboard-shoutout-item {
        background: #0f172a !important;
        border-bottom: 1px solid #1e293b !important;
        padding: 0.85rem 1rem;
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        transition: background-color 150ms ease;
    }

    .ppc-dashboard-shoutout-item:last-child {
        border-bottom: none !important;
    }

    .ppc-dashboard-shoutout-item:hover {
        background: #132038 !important;
    }

    .ppc-dashboard-shoutout-avatar {
        align-items: center;
        background: rgba(37, 99, 235, 0.22);
        border: 1px solid rgba(96, 165, 250, 0.4);
        border-radius: 50%;
        color: #93c5fd;
        display: inline-flex;
        flex: 0 0 32px;
        font-size: 0.6875rem;
        font-weight: 800;
        height: 32px;
        width: 32px;
        justify-content: center;
        margin-top: 1px;
    }

    .ppc-dashboard-shoutout-body {
        flex: 1 1 auto;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .ppc-dashboard-shoutout-top {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .ppc-dashboard-shoutout-name {
        color: #f8fafc !important;
        font-size: 0.8rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ppc-dashboard-shoutout-sent-at {
        color: #94a3b8 !important;
        font-size: 0.675rem;
        font-weight: 500;
        white-space: nowrap;
        flex: 0 0 auto;
    }

    .ppc-dashboard-shoutout-message {
        color: #cbd5e1 !important;
        font-size: 0.775rem;
        line-height: 1.45;
        margin: 0;
    }

    .ppc-dashboard-shoutout-footer {
        align-items: center;
        border-top: 1px solid #1e293b !important;
        background: #0b1324 !important;
        color: #94a3b8 !important;
        display: flex;
        font-size: 0.7rem;
        gap: 6px;
        padding: 0.6rem 1rem;
        flex: 0 0 auto;
    }

    .ppc-dashboard-shoutout-dot {
        background: #3b82f6;
        border-radius: 50%;
        display: inline-block;
        height: 6px;
        width: 6px;
    }
</style>

<section class="ppc-dashboard-shoutout" aria-labelledby="ppc-shoutout-title">
    <header class="ppc-dashboard-shoutout-header">
        <div class="ppc-dashboard-shoutout-header-title">
            <x-filament::icon icon="heroicon-o-chat-bubble-left-right" />
            <h2 id="ppc-shoutout-title">Shout Out Hall</h2>
            <span class="ppc-dashboard-shoutout-tag">Live</span>
        </div>
        <button type="button" class="ppc-dashboard-shoutout-action" disabled title="Coming soon">
            <x-filament::icon icon="heroicon-o-paper-airplane" />
            <span>Post</span>
        </button>
    </header>
    <div class="ppc-dashboard-shoutout-feed" role="feed" aria-label="Recent Shout Out posts">
        @foreach ($shoutOutSamples as $shoutOut)
            <article class="ppc-dashboard-shoutout-item">
                <span class="ppc-dashboard-shoutout-avatar" aria-hidden="true">{{ $shoutOut['initials'] }}</span>
                <div class="ppc-dashboard-shoutout-body">
                    <div class="ppc-dashboard-shoutout-top">
                        <strong class="ppc-dashboard-shoutout-name">{{ $shoutOut['name'] }}</strong>
                        <time class="ppc-dashboard-shoutout-sent-at" datetime="{{ $shoutOut['sent_at']->toIso8601String() }}">
                            {{ $shoutOut['sent_at']->format('M d, g:i A') }}
                        </time>
                    </div>
                    <p class="ppc-dashboard-shoutout-message">{{ $shoutOut['message'] }}</p>
                </div>
            </article>
        @endforeach
    </div>
    <footer class="ppc-dashboard-shoutout-footer">
        <span class="ppc-dashboard-shoutout-dot" aria-hidden="true"></span>
        <span>Team recognitions &amp; announcements</span>
    </footer>
</section>
