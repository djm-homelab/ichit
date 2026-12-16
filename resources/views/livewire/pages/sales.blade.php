<div class="page-heading">
    <div><p class="eyebrow">POINT OF SALE</p><h1>Make a sale</h1><p class="muted">{{ auth()->user()->is_admin ? 'Choose a member account, cash sale, or shout.' : 'Your purchases are charged to your member account.' }}</p></div>
    <div class="balance-chip"><span>Shout balance</span><strong>${{ number_format((float) $stats['shout_balance'], 2) }}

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
@forelse ($categories as $category)
    @php($categoryProducts = $products->where('category', $category->cat_id)->where('active', 1))
    @if ($categoryProducts->isNotEmpty())
        <section class="product-section">
            <div class="section-title"><h2>{{ $category->cat_name }}</h2><span>{{ $categoryProducts->count() }} items</span></div>
            <div class="product-grid">
                @foreach ($categoryProducts as $product)
                    <button class="product-tile" wire:click="sell({{ $product->prod_id }})" wire:loading.attr="disabled" wire:target="sell">
                        <span class="product-name">{{ $product->name }}</span>
                        <span class="product-price">${{ number_format((float) $product->price, 2) }}</span>
                        <small>{{ $product->stocktaken ? $product->stock.' in stock' : 'Not stock tracked' }}</small>
                    </button>
                @endforeach
            </div>
        </section>
    @endif
@empty
    <p class="empty-state">Add categories and products in Inventory to start selling.</p>
@endforelse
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
