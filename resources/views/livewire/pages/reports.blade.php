<div class="page-heading">
    <div>
        <p class="eyebrow">LEDGER & ACCOUNT REPORTS</p>
        <h1>Reports</h1>
        <p class="muted">Generate filtered journal, balance, stock, and product margin reports.</p>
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
<section class="panel form-panel" style="margin-bottom: 15px">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">REPORT OPTIONS</p>
            <h2>{{ $reportTitle }}</h2>
        </div>
        <span class="muted">{{ $reportType === 'balances' ? ($lastBill ? 'Last bill: '.\Illuminate\Support\Carbon::parse($lastBill)->format('j M Y, g:i a') : 'No bill cycle yet') : '' }}</span>
    </div>
    <form wire:submit="applyReportFilters" class="stack-form">
        <div class="two-fields">
            <label class="field"
                >Report type
                <select wire:model.live="reportType">
                    <option value="journal">Journal activity</option>
                    <option value="balances">Outstanding member balances</option>
                    <option value="stock">Stock levels</option>
                    <option value="margins">Product profit margins</option>
                </select>
                @error ('reportType')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            @if ($reportType === 'journal')
                <label class="field"
                    >Product
                    <select wire:model.live="reportProductId">
                        <option value="">All products</option>
                        @foreach ($reportProducts as $product)
                            <option value="{{ $product->prod_id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                    @error ('reportProductId')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
            @endif
        </div>
        @if ($reportType === 'journal')
            <div class="two-fields">
                <label class="field"
                    >Performed by
                    <select wire:model.live="reportActorId">
                        <option value="">All users</option>
                        @foreach ($reportMembers as $actor)
                            <option value="{{ $actor->m_id }}">{{ trim($actor->first_name.' '.$actor->last_name) }} ({{ $actor->username }})</option>
                        @endforeach
                    </select>
                    @error ('reportActorId')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
                <label class="field"
                    >Applies to member
                    <select wire:model.live="reportMemberId">
                        <option value="">All members</option>
                        @foreach ($reportMembers as $member)
                            <option value="{{ $member->m_id }}">{{ trim($member->first_name.' '.$member->last_name) }} ({{ $member->username }})</option>
                        @endforeach
                    </select>
                    @error ('reportMemberId')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
            </div>
            <div class="two-fields">
                <div class="two-fields">
                    <label class="field"
                        >From
                        <input type="date" wire:model.live="reportFrom" />
                        @error ('reportFrom')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label class="field"
                        >To
                        <input type="date" wire:model.live="reportTo" />
                        @error ('reportTo')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                </div>
            </div>
        @endif
        <div class="form-actions">
            <button class="button button-secondary" type="submit">Generate report</button>
            <button class="button button-primary" type="button" wire:click="exportReport" wire:loading.attr="disabled" wire:target="exportReport">Export PDF</button>
        </div>
    </form>
</section>

@if ($reportType === 'margins')
    <section class="report-grid" style="margin-bottom: 15px">
        <article class="panel stat-card">
            <p class="eyebrow">COSTED INVENTORY</p>
            <strong class="big-number">${{ number_format($reportTotals['inventory_cost'], 2) }}</strong>
            <p class="muted">{{ $reportTotals['valued_products'] }} of {{ $reportTotals['products'] }} products have recorded stock costs.</p>
        </article>
        <article class="panel stat-card">
            <p class="eyebrow">SALE VALUE</p>
            <strong class="big-number">${{ number_format($reportTotals['sale_value'], 2) }}</strong>
            <p class="muted">Value of on-hand stock for products with known costs.</p>
        </article>
        <article class="panel stat-card">
            <p class="eyebrow">GROSS PROFIT / MARGIN</p>
            <strong class="big-number">${{ number_format($reportTotals['gross_profit'], 2) }}</strong>
            <p class="muted">{{ $reportTotals['margin_percent'] === null ? 'Margin unavailable' : number_format($reportTotals['margin_percent'], 1).'% of sale value' }}</p>
        </article>
    </section>
@endif

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">{{ strtoupper($reportType) }} REPORT</p>
            <h2>{{ $reportTitle }}</h2>
        </div>
        <span class="muted">{{ $reportRows->count() }} rows</span>
    </div>
    <div class="table-wrap">
        <table>
            @if ($reportType === 'journal')
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Performed by</th>
                        <th>Event</th>
                        <th>Member</th>
                        <th>Product</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportRows as $entry)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($entry->timestamp)->format('j M Y, g:i a') }}</td>
                            <td>{{ $entry->actor_username ?? 'Legacy' }}</td>
                            <td>{{ $entry->event_description ?? 'Ledger entry' }}</td>
                            <td>{{ trim(($entry->subject_first_name ?? '').' '.($entry->subject_last_name ?? '')) ?: '—' }}</td>
                            <td>{{ $entry->product_name ?? '—' }}</td>
                            <td>{{ $entry->comment ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">No journal entries match these filters.</td></tr>
                    @endforelse
                </tbody>
            @elseif ($reportType === 'balances')
                <thead>
                    <tr><th>Member</th><th>Status</th><th class="align-right">Balance due</th></tr>
                </thead>
                <tbody>
                    @forelse ($reportRows as $member)
                        <tr>
                            <td><strong>{{ $member->title_name }} {{ $member->last_name }}, {{ $member->first_name }}</strong></td>
                            <td>{{ $member->active ? 'Active' : 'Inactive' }}</td>
                            <td class="align-right">${{ number_format((float) $member->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">No members to report.</td></tr>
                    @endforelse
                </tbody>
            @elseif ($reportType === 'stock')
                <thead>
                    <tr><th>Product</th><th>Category</th><th class="align-right">Sale price</th><th class="align-right">On hand</th><th class="align-right">Sale value</th></tr>
                </thead>
                <tbody>
                    @forelse ($reportRows as $product)
                        <tr>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->cat_name }}</td>
                            <td class="align-right">${{ number_format((float) $product->price, 2) }}</td>
                            <td class="align-right">{{ $product->stocktaken ? $product->stock : 'Not tracked' }}</td>
                            <td class="align-right">{{ $product->stocktaken ? '$'.number_format((float) $product->stock * (float) $product->price, 2) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">No products to report.</td></tr>
                    @endforelse
                </tbody>
            @else
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="align-right">Sale price</th>
                        <th class="align-right">Avg unit cost</th>
                        <th class="align-right">Unit margin</th>
                        <th class="align-right">Gross margin</th>
                        <th class="align-right">On hand</th>
                        <th class="align-right">Cost value</th>
                        <th class="align-right">Sale value</th>
                        <th class="align-right">Potential profit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportRows as $product)
                        <tr>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->cat_name }}</td>
                            <td class="align-right">${{ number_format($product->sale_price, 2) }}</td>
                            <td class="align-right">{{ $product->average_unit_cost === null ? 'No cost data' : '$'.number_format($product->average_unit_cost, 2) }}</td>
                            <td class="align-right">{{ $product->unit_margin === null ? '—' : '$'.number_format($product->unit_margin, 2) }}</td>
                            <td class="align-right">{{ $product->margin_percent === null ? '—' : number_format($product->margin_percent, 1).'%' }}</td>
                            <td class="align-right">{{ $product->stocktaken ? $product->stock : 'Not tracked' }}</td>
                            <td class="align-right">{{ $product->inventory_cost === null ? '—' : '$'.number_format($product->inventory_cost, 2) }}</td>
                            <td class="align-right">{{ $product->inventory_sale_value === null ? '—' : '$'.number_format($product->inventory_sale_value, 2) }}</td>
                            <td class="align-right">{{ $product->inventory_profit === null ? '—' : '$'.number_format($product->inventory_profit, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="empty-state">No products to report.</td></tr>
                    @endforelse
                </tbody>
            @endif
        </table>
    </div>
    @if ($reportType === 'margins')
        <p class="muted" style="padding: 12px 16px 0">
            Costs use the quantity-weighted average of recorded stock receipts. Products without receipt cost data, and products with untracked stock, are excluded from inventory value and profit totals.
        </p>
    @endif
</section>
