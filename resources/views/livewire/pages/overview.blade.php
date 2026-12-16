<div class="page-heading">
    <div>
        <p class="eyebrow">YOUR CLUB, AT A GLANCE</p>
        <h1>Overview</h1>
        <p class="muted">A clear view of today's accounts and stock.</p>
    </div>
    <a class="button button-primary" href="{{ route('sales') }}">Open point of sale <span>→</span></a>
</div>
<div class="stat-grid">
    <article class="stat-card">
        <span>Active members</span><strong>{{ number_format($stats['member_count']) }}</strong
        ><small>Current membership</small>
    </article>
    <article class="stat-card">
        <span>Member balances</span><strong>${{ number_format((float) $stats['outstanding'], 2) }}</strong
        ><small>Total outstanding</small>
    </article>
    <article class="stat-card">
        <span>Active products</span><strong>{{ number_format($stats['product_count']) }}</strong
        ><small>Available for sale</small>
    </article>
    <article class="stat-card accent">
        <span>Shout balance</span><strong>${{ number_format((float) $stats['shout_balance'], 2) }}</strong
        ><small>Money over the bar</small>
    </article>
</div>
<div class="overview-grid">
    <section class="panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">LATEST ACTIVITY</p>
                <h2>Journal</h2>
            </div>
            <a class="text-button" href="{{ route('reports') }}">View reports →</a>
        </div>
        @forelse ($journal->take(8) as $entry)
            <div class="activity-row" wire:key="journal-{{ $entry->event_id }}">
                <span class="activity-icon">{{ str_pad((string) $entry->event_type, 3, '0', STR_PAD_LEFT) }}</span>
                <div class="activity-text">
                    <strong>{{ $entry->event_description ?? 'Ledger entry' }}</strong
                    ><small
                        >{{ trim(($entry->first_name ?? '').' '.($entry->last_name ?? '')) ?: ($entry->product_name ?? $entry->comment) }} · {{ $entry->actor_username ?? 'Legacy entry' }}</small
                    >
                </div>
                <time>{{ \Illuminate\Support\Carbon::parse($entry->timestamp)->format('g:i a') }}</time>
            </div>
        @empty
            <p class="empty-state">No activity recorded yet.</p>
        @endforelse
    </section>
    <section class="panel summary-panel">
        <p class="eyebrow">INVENTORY SNAPSHOT</p>
        <h2>Stock value</h2>
        <strong class="big-number">${{ number_format((float) $stats['stock_value'], 2) }}</strong>
        <p class="muted">Current sale value of stock on hand.</p>
        <a class="button button-secondary full-width" href="{{ route('inventory') }}">Manage inventory</a>
    </section>
</div>
