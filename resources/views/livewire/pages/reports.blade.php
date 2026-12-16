<div class="page-heading">
    <div>
        <p class="eyebrow">LEDGER & ACCOUNT REPORTS</p>
        <h1>Reports</h1>
        <p class="muted">Member balances, inventory and the journal of activity.</p>
    </div>
    <div class="header-actions">
        <button class="button button-secondary" onclick="window.print()">Print reports</button>
        @if (auth()->user()->is_admin)
            <button
                class="button button-secondary"
                wire:click="addSubscriptions"
                wire:confirm="Add the configured fortnightly subscription to active members marked Pays subscriptions?"
            >
                Post subscriptions</button
            ><button
                class="button button-primary"
                wire:click="generateBills"
                wire:confirm="Record a bill cycle and snapshot all current member balances?"
            >
                Record bill cycle
            </button>
        @endif
    </div>
</div>
<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">MEMBER ACCOUNTS</p>
            <h2>Outstanding balances</h2>
        </div>
        <span
            class="muted"
            >{{ $lastBill ? 'Last bill: '.\Illuminate\Support\Carbon::parse($lastBill)->format('j M Y, g:i a') : 'No bill cycle yet' }}</span
        >
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Status</th>
                    <th class="align-right">Balance due</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($balances as $member)
                    <tr>
                        <td>
                            <strong
                                >{{ $member->title_name }} {{ $member->last_name }}, {{ $member->first_name }}</strong
                            >
                        </td>
                        <td>
                            <span
                                class="pill {{ $member->active ? 'pill-green' : 'pill-muted' }}"
                                >{{ $member->active ? 'Active' : 'Inactive' }}</span
                            >
                        </td>
                        <td class="align-right {{ (float) $member->balance > 100 ? 'amount-warn' : '' }}">
                            ${{ number_format((float) $member->balance, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="empty-state">No members to report.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<div class="report-grid">
    <section class="panel table-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">INVENTORY</p>
                <h2>Stock levels</h2>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="align-right">On hand</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stockLevels as $product)
                        <tr>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->cat_name }}</td>
                            <td class="align-right {{ $product->stock <= 3 ? 'amount-warn' : '' }}">
                                {{ $product->stocktaken ? $product->stock : 'Not tracked' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty-state">No products to report.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel table-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">AUDIT TRAIL</p>
                <h2>Recent journal entries</h2>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Performed by</th>
                        <th>Event</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($journal as $entry)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($entry->timestamp)->format('j M, g:i a') }}</td>
                            <td>{{ $entry->actor_username ?? 'Legacy' }}</td>
                            <td>{{ $entry->event_description ?? 'Ledger entry' }}</td>
                            <td>
                                {{ $entry->comment ?: trim(($entry->first_name ?? '').' '.($entry->last_name ?? '').' '.($entry->product_name ?? '')) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-state">No journal entries yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
