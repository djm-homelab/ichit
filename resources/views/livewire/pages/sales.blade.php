<div
    class="flash"
    role="status"
    aria-live="polite"
    x-data="{ visible: false, message: '', timeout: null }"
    x-show="visible"
    style="display: none"
    x-on:sale-recorded.window="message = $event.detail.message; visible = true; clearTimeout(timeout); timeout = setTimeout(() => visible = false, 2500)"
    x-text="message"
></div>
<div class="page-heading">
    <div><p class="eyebrow">POINT OF SALE</p><h1>Make a sale</h1><p class="muted">{{ auth()->user()->is_admin ? 'Choose a member account, cash sale, or shout.' : 'Your purchases are charged to your member account.' }}</p></div>
    <div class="balance-chip">
        <span>{{ auth()->user()->is_admin ? 'Shout balance' : 'Your member balance' }}</span>
        <strong>${{ number_format((float) (auth()->user()->is_admin ? $stats['shout_balance'] : $stats['member_balance']), 2) }}
    </strong></div>
</div>
<section class="panel sale-controls">
    @if (auth()->user()->is_admin)
                    <div class="mode-switch">
                        <button class="{{ $saleMode === 'member' ? 'active' : '' }}" wire:click="$set('saleMode', 'member')">Charge a member</button>
                        <button class="{{ $saleMode === 'cash' ? 'active' : '' }}" wire:click="$set('saleMode', 'cash')">Cash sale</button>
                        <button class="{{ $saleMode === 'shout' ? 'active' : '' }}" wire:click="$set('saleMode', 'shout')">Shout</button>
                    </div>
    @else
                    <p class="muted">Purchases are automatically assigned to {{ auth()->user()->display_name }}.</p>
    @endif
    @if ($saleMode === 'member')
                    @if (auth()->user()->is_admin)
                        <label class="field compact-field">Member
                            <select wire:model="memberId">
                                <option value="">Select a member</option>
                                @foreach ($activeMembers as $member)
                                    <option value="{{ $member->m_id }}">{{ $member->title_name }} {{ $member->first_name }} {{ $member->last_name }} · ${{ number_format((float) $member->balance, 2) }}</option>
                                @endforeach
                            </select>
                            @error('memberId') <small class="field-error">{{ $message }}</small> @enderror
                        </label>
                    @endif
    @endif
    @error('memberId') <small class="field-error">{{ $message }}</small> @enderror
</section>
@if (auth()->user()->is_admin && $saleMode === 'cash')
    <section class="panel table-panel" style="margin-bottom: 15px">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">CASH SALE</p>
                <h2>Current sale</h2>
            </div>
            <div class="balance-chip"><span>Running total</span><strong>${{ number_format($cashSaleTotal, 2) }}</strong></div>
        </div>
        @error ('cashSaleCart')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
        @if ($cashSaleCartItems->isEmpty())
            <p class="empty-state">Choose products below to build the sale.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Product</th><th class="align-right">Unit price</th><th class="align-right">Quantity</th><th class="align-right">Line total</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($cashSaleCartItems as $cartItem)
                            <tr wire:key="cash-cart-{{ $cartItem->prod_id }}">
                                <td>{{ $cartItem->name }}</td>
                                <td class="align-right">${{ number_format((float) $cartItem->price, 2) }}</td>
                                <td class="align-right">{{ $cartItem->quantity }}</td>
                                <td class="align-right">${{ number_format($cartItem->line_total, 2) }}</td>
                                <td><button class="text-button" type="button" wire:click="removeCashSaleItem({{ $cartItem->prod_id }})">Remove</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="form-actions" style="padding: 14px 16px">
            <button
                class="button button-primary"
                type="button"
                wire:click="completeCashSale"
                wire:loading.attr="disabled"
                wire:target="completeCashSale"
                @disabled($cashSaleCartItems->isEmpty())
            >
                Complete cash sale
            </button>
        </div>
    </section>
@endif
@if ($products->where('active', 1)->isEmpty())
    <p class="empty-state">No products are currently available for sale.</p>
@else
    @foreach ($categories as $category)
        @php($categoryProducts = $products->where('category', $category->cat_id)->where('active', 1))
        @if ($categoryProducts->isNotEmpty())
            <section class="product-section">
                <div class="section-title"><h2>{{ $category->cat_name }}</h2><span>{{ $categoryProducts->count() }} items</span></div>
                <div class="product-grid">
                    @foreach ($categoryProducts as $product)
                        <button class="product-tile" wire:click="sell({{ $product->prod_id }})" wire:loading.attr="disabled" wire:target="sell">
                            <span class="product-name">{{ $product->name }}</span>
                            <span class="product-price">${{ number_format((float) $product->price, 2) }}</span>
                            <small>
                                @if (auth()->user()->is_admin && $saleMode === 'cash')
                                    {{ $cashSaleCart[$product->prod_id] ?? 0 }} in sale · click to add
                                @else
                                    {{ $product->stocktaken ? $product->stock.' in stock' : 'Not stock tracked' }}
                                @endif
                            </small>
                        </button>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
@endif
<section class="panel shout-panel">
    <div><p class="eyebrow">ADD TO THE SHOUT</p><h2>Money over the bar</h2><p class="muted">Record a member contribution to the shared shout balance.</p></div>
    <form wire:submit="addMoneyToShout" class="inline-form">
        @if (auth()->user()->is_admin)
            <select wire:model="memberId" aria-label="Member">
                <option value="">Select member</option>
                @foreach ($activeMembers as $member)<option value="{{ $member->m_id }}">{{ $member->first_name }} {{ $member->last_name }}</option>@endforeach
            </select>
        @else
            <span class="muted">Contribution from {{ auth()->user()->display_name }}</span>
        @endif
        <input type="number" min="0.01" max="999.99" step="0.01" placeholder="Amount" wire:model="shoutAmount">
        <button class="button button-primary">Add funds</button>
    </form>
    @error('shoutAmount') <small class="field-error">{{ $message }}</small> @enderror
</section>
