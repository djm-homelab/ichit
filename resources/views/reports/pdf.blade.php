<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 9px; }
        h1 { font-size: 20px; margin: 0 0 6px; }
        p { margin: 3px 0; color: #4b5563; }
        .meta { margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #edf2f7; text-align: left; font-weight: bold; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; vertical-align: top; }
        .number { text-align: right; white-space: nowrap; }
        .summary { margin: 10px 0; }
        .summary td { background: #f8fafc; }
        .note { margin-top: 8px; font-size: 8px; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        <p>Generated {{ $generatedAt->format('j M Y, g:i a') }}</p>
        @forelse ($filters as $filter)
            <p>{{ $filter }}</p>
        @empty
            <p>No filters applied.</p>
        @endforelse
    </div>

    @if ($reportType === 'margins')
        <table class="summary">
            <tbody>
                <tr>
                    <td>Costed inventory: ${{ number_format($totals['inventory_cost'], 2) }}</td>
                    <td>Sale value: ${{ number_format($totals['sale_value'], 2) }}</td>
                    <td>Gross profit: ${{ number_format($totals['gross_profit'], 2) }}</td>
                    <td>Gross margin: {{ $totals['margin_percent'] === null ? 'N/A' : number_format($totals['margin_percent'], 1).'%' }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <table>
        @if ($reportType === 'journal')
            <thead><tr><th>When</th><th>Performed by</th><th>Event</th><th>Member</th><th>Product</th><th>Details</th></tr></thead>
            <tbody>
                @forelse ($rows as $entry)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($entry->timestamp)->format('j M Y, g:i a') }}</td>
                        <td>{{ $entry->actor_username ?? 'Legacy' }}</td>
                        <td>{{ $entry->event_description ?? 'Ledger entry' }}</td>
                        <td>{{ trim(($entry->subject_first_name ?? '').' '.($entry->subject_last_name ?? '')) ?: '—' }}</td>
                        <td>{{ $entry->product_name ?? '—' }}</td>
                        <td>{{ $entry->comment ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No journal entries match these filters.</td></tr>
                @endforelse
            </tbody>
        @elseif ($reportType === 'balances')
            <thead><tr><th>Member</th><th>Status</th><th class="number">Balance due</th></tr></thead>
            <tbody>
                @forelse ($rows as $member)
                    <tr>
                        <td>{{ $member->title_name }} {{ $member->last_name }}, {{ $member->first_name }}</td>
                        <td>{{ $member->active ? 'Active' : 'Inactive' }}</td>
                        <td class="number">${{ number_format((float) $member->balance, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">No members to report.</td></tr>
                @endforelse
            </tbody>
        @elseif ($reportType === 'stock')
            <thead><tr><th>Product</th><th>Category</th><th class="number">Sale price</th><th class="number">On hand</th><th class="number">Sale value</th></tr></thead>
            <tbody>
                @forelse ($rows as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->cat_name }}</td>
                        <td class="number">${{ number_format((float) $product->price, 2) }}</td>
                        <td class="number">{{ $product->stocktaken ? $product->stock : 'Not tracked' }}</td>
                        <td class="number">{{ $product->stocktaken ? '$'.number_format((float) $product->stock * (float) $product->price, 2) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No products to report.</td></tr>
                @endforelse
            </tbody>
        @else
            <thead>
                <tr>
                    <th>Product</th><th>Category</th><th class="number">Sale price</th>
                    <th class="number">Avg unit cost</th><th class="number">Unit margin</th>
                    <th class="number">Gross margin</th><th class="number">On hand</th>
                    <th class="number">Cost value</th><th class="number">Sale value</th>
                    <th class="number">Potential profit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->cat_name }}</td>
                        <td class="number">${{ number_format($product->sale_price, 2) }}</td>
                        <td class="number">{{ $product->average_unit_cost === null ? 'No cost data' : '$'.number_format($product->average_unit_cost, 2) }}</td>
                        <td class="number">{{ $product->unit_margin === null ? '—' : '$'.number_format($product->unit_margin, 2) }}</td>
                        <td class="number">{{ $product->margin_percent === null ? '—' : number_format($product->margin_percent, 1).'%' }}</td>
                        <td class="number">{{ $product->stocktaken ? $product->stock : 'Not tracked' }}</td>
                        <td class="number">{{ $product->inventory_cost === null ? '—' : '$'.number_format($product->inventory_cost, 2) }}</td>
                        <td class="number">{{ $product->inventory_sale_value === null ? '—' : '$'.number_format($product->inventory_sale_value, 2) }}</td>
                        <td class="number">{{ $product->inventory_profit === null ? '—' : '$'.number_format($product->inventory_profit, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10">No products to report.</td></tr>
                @endforelse
            </tbody>
        @endif
    </table>
    @if ($reportType === 'margins')
        <p class="note">Costs use the quantity-weighted average of recorded stock receipts. Products without receipt cost data, and products with untracked stock, are excluded from inventory value and profit totals.</p>
    @endif
</body>
</html>
