<div class="app-shell">
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">i</span>
            <span><strong>Social</strong><small>{{ $unitName }} ledger</small></span>
        </a>
        <div class="topbar-right">
            <span class="live-indicator">LIVE LEDGER</span>
            <span class="user-greeting">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</span>
            <span class="today">{{ now()->format('D, j M Y') }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout-button" type="submit">Sign out</button>
            </form>
        </div>
    </header>

    <div class="workspace">
        <aside class="sidebar">
            <p class="nav-label">WORKSPACE</p>
            @foreach (['overview' => 'Overview', 'sales' => 'Sales', 'members' => 'Members', 'stock' => 'Inventory', 'reports' => 'Reports'] as $key => $label)
                <button class="nav-link {{ $section === $key ? 'selected' : '' }}" wire:click="selectSection('{{ $key }}')">
                    <span class="nav-dot"></span>{{ $label }}
                    @if ($key === 'sales') <span class="nav-shortcut">POS</span> @endif
                </button>
            @endforeach
            <button class="nav-link {{ $section === 'profile' ? 'selected' : '' }}" wire:click="selectSection('profile')"><span class="nav-dot"></span>My account</button>
            @if (auth()->user()->is_admin)
                <p class="nav-label nav-label-spaced">ADMINISTRATION</p>
                <a class="nav-link {{ request()->routeIs('admin.users') ? 'selected' : '' }}" href="{{ route('admin.users') }}"><span class="nav-dot"></span>Users & members</a>
                <button class="nav-link {{ $section === 'settings' ? 'selected' : '' }}" wire:click="selectSection('settings')"><span class="nav-dot"></span>Club settings</button>
            @endif
            <div class="sidebar-bottom">
                <span class="status-pip"></span>
                <span>MySQL connected</span>
            </div>
        </aside>

        <main class="main-content">
            @if (session()->has('notice'))
                <div class="flash" role="status">{{ session('notice') }}</div>
            @endif
            @error('sale') <div class="flash error">{{ $message }}</div> @enderror

            @if ($section === 'overview')
                <div class="page-heading">
                    <div><p class="eyebrow">YOUR CLUB, AT A GLANCE</p><h1>Overview</h1><p class="muted">A clear view of today's accounts and stock.</p></div>
                    <button class="button button-primary" wire:click="selectSection('sales')">Open point of sale <span>→</span></button>
                </div>
                <div class="stat-grid">
                    <article class="stat-card"><span>Active members</span><strong>{{ number_format($stats['member_count']) }}</strong><small>Current membership</small></article>
                    <article class="stat-card"><span>Member balances</span><strong>${{ number_format((float) $stats['outstanding'], 2) }}</strong><small>Total outstanding</small></article>
                    <article class="stat-card"><span>Active products</span><strong>{{ number_format($stats['product_count']) }}</strong><small>Available for sale</small></article>
                    <article class="stat-card accent"><span>Shout balance</span><strong>${{ number_format((float) $stats['shout_balance'], 2) }}</strong><small>Money over the bar</small></article>
                </div>
                <div class="overview-grid">
                    <section class="panel">
                        <div class="panel-heading"><div><p class="eyebrow">LATEST ACTIVITY</p><h2>Journal</h2></div><button class="text-button" wire:click="selectSection('reports')">View reports →</button></div>
                        @forelse ($journal->take(8) as $entry)
                            <div class="activity-row" wire:key="journal-{{ $entry->event_id }}">
                                <span class="activity-icon">{{ str_pad((string) $entry->event_type, 3, '0', STR_PAD_LEFT) }}</span>
                                <div class="activity-text"><strong>{{ $entry->event_description ?? 'Ledger entry' }}</strong><small>{{ trim(($entry->first_name ?? '').' '.($entry->last_name ?? '')) ?: ($entry->product_name ?? $entry->comment) }} · {{ $entry->actor_username ?? 'Legacy entry' }}</small></div>
                                <time>{{ \Illuminate\Support\Carbon::parse($entry->timestamp)->format('g:i a') }}</time>
                            </div>
                        @empty
                            <p class="empty-state">No activity recorded yet.</p>
                        @endforelse
                    </section>
                    <section class="panel summary-panel">
                        <p class="eyebrow">INVENTORY SNAPSHOT</p><h2>Stock value</h2>
                        <strong class="big-number">${{ number_format((float) $stats['stock_value'], 2) }}</strong>
                        <p class="muted">Current sale value of stock on hand.</p>
                        <button class="button button-secondary full-width" wire:click="selectSection('stock')">Manage inventory</button>
                    </section>
                </div>
            @elseif ($section === 'sales')
                <div class="page-heading">
                    <div><p class="eyebrow">POINT OF SALE</p><h1>Make a sale</h1><p class="muted">Choose a member account, cash sale, or shout.</p></div>
                    <div class="balance-chip"><span>Shout balance</span><strong>${{ number_format((float) $stats['shout_balance'], 2) }}</strong></div>
                </div>
                <section class="panel sale-controls">
                    <div class="mode-switch">
                        <button class="{{ $saleMode === 'member' ? 'active' : '' }}" wire:click="$set('saleMode', 'member')">Charge a member</button>
                        <button class="{{ $saleMode === 'cash' ? 'active' : '' }}" wire:click="$set('saleMode', 'cash')">Cash sale</button>
                        <button class="{{ $saleMode === 'shout' ? 'active' : '' }}" wire:click="$set('saleMode', 'shout')">Shout</button>
                    </div>
                    @if ($saleMode === 'member')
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
                        <select wire:model="memberId" aria-label="Member">
                            <option value="">Select member</option>
                            @foreach ($activeMembers as $member)<option value="{{ $member->m_id }}">{{ $member->first_name }} {{ $member->last_name }}</option>@endforeach
                        </select>
                        <input type="number" min="0.01" max="999.99" step="0.01" placeholder="Amount" wire:model="shoutAmount">
                        <button class="button button-primary">Add funds</button>
                    </form>
                    @error('shoutAmount') <small class="field-error">{{ $message }}</small> @enderror
                </section>
            @elseif ($section === 'members')
                <div class="page-heading"><div><p class="eyebrow">PEOPLE & ACCOUNTS</p><h1>Members</h1><p class="muted">Manage membership details and account payments.</p></div></div>
                <div class="content-columns">
                    <section class="panel form-panel">
                        <div class="panel-heading"><div><p class="eyebrow">{{ $editingMemberId ? 'UPDATE RECORD' : 'NEW RECORD' }}</p><h2>{{ $editingMemberId ? 'Edit member' : 'Add a member' }}</h2></div></div>
                        <form wire:submit="saveMember" class="stack-form">
                            <label class="field">First name<input type="text" maxlength="32" wire:model="firstName">@error('firstName') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">Last name<input type="text" maxlength="32" wire:model="lastName">@error('lastName') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">Title<select wire:model="titleId"><option value="">Select title</option>@foreach ($titles as $title)<option value="{{ $title->title_id }}">{{ $title->title_name }}</option>@endforeach</select>@error('titleId') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <div class="check-row"><label><input type="checkbox" wire:model="paysSubs"> Pays subscriptions</label><label><input type="checkbox" wire:model="active"> Active</label></div>
                            <div class="form-actions"><button class="button button-primary">{{ $editingMemberId ? 'Save changes' : 'Create member' }}</button>@if ($editingMemberId)<button type="button" class="button button-quiet" wire:click="resetMemberForm">Cancel</button>@endif</div>
                        </form>
                    </section>
                    <section class="panel table-panel">
                        <div class="panel-heading"><div><p class="eyebrow">DIRECTORY</p><h2>{{ $members->count() }} members</h2></div><input class="search-input" type="search" placeholder="Find a member…" wire:model.live.debounce.300ms="search"></div>
                        <div class="table-wrap"><table><thead><tr><th>Name</th><th>Balance</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                            @forelse ($members as $member)
                                <tr><td><strong>{{ $member->title_name }} {{ $member->last_name }}, {{ $member->first_name }}</strong><small>{{ $member->pays_subs ? 'Pays subscriptions' : 'Does not pay subscriptions' }}</small></td><td class="{{ (float) $member->balance > 100 ? 'amount-warn' : '' }}">${{ number_format((float) $member->balance, 2) }}</td><td><span class="pill {{ $member->active ? 'pill-green' : 'pill-muted' }}">{{ $member->active ? 'Active' : 'Inactive' }}</span></td><td class="table-actions"><button class="text-button" wire:click="editMember({{ $member->m_id }})">Edit</button><button class="text-button" wire:click="toggleMember({{ $member->m_id }})">{{ $member->active ? 'Deactivate' : 'Activate' }}</button></td></tr>
                            @empty<tr><td colspan="4" class="empty-state">No members found.</td></tr>@endforelse
                        </tbody></table></div>
                    </section>
                </div>
                <section class="panel payment-panel">
                    <div><p class="eyebrow">ACCOUNTING</p><h2>Record a payment</h2><p class="muted">Payments reduce the member's outstanding balance.</p></div>
                    <div class="payment-form">
                        <select wire:model="memberId"><option value="">Select member</option>@foreach ($activeMembers as $member)<option value="{{ $member->m_id }}">{{ $member->last_name }}, {{ $member->first_name }}</option>@endforeach</select>
                        <input type="number" min="0.01" max="999.99" step="0.01" placeholder="Amount" wire:model="paymentAmount">
                        <select wire:model="paymentMethod"><option>Cash</option><option>EFT</option><option value="recredit">Re-credit</option></select>
                        <input type="text" maxlength="128" placeholder="Comment (optional)" wire:model="paymentComment">
                        <button class="button button-primary" wire:click="recordPayment">Record payment</button>
                    </div>
                    @error('memberId') <small class="field-error">{{ $message }}</small> @enderror
                    @error('paymentAmount') <small class="field-error">{{ $message }}</small> @enderror
                    @error('paymentMethod') <small class="field-error">{{ $message }}</small> @enderror
                </section>
                <section class="panel payment-panel">
                    <div><p class="eyebrow">ACCOUNTING</p><h2>Add a member charge</h2><p class="muted">Add another amount to a member's bill.</p></div>
                    <form wire:submit="addCharge" class="payment-form">
                        <select wire:model="memberId"><option value="">Select member</option>@foreach ($activeMembers as $member)<option value="{{ $member->m_id }}">{{ $member->last_name }}, {{ $member->first_name }}</option>@endforeach</select>
                        <input type="number" min="0.01" max="999.99" step="0.01" placeholder="Amount" wire:model="chargeAmount">
                        <input type="text" maxlength="128" placeholder="Reason" wire:model="chargeComment">
                        <button class="button button-primary">Add charge</button>
                    </form>
                    @error('chargeAmount') <small class="field-error">{{ $message }}</small> @enderror
                    @error('chargeComment') <small class="field-error">{{ $message }}</small> @enderror
                </section>
            @elseif ($section === 'stock')
                <div class="page-heading"><div><p class="eyebrow">PRODUCTS & STOCK</p><h1>Inventory</h1><p class="muted">Manage products, categories, and stock movements.</p></div><div class="balance-chip"><span>Sale value</span><strong>${{ number_format((float) $stats['stock_value'], 2) }}</strong></div></div>
                <div class="content-columns">
                    <section class="panel form-panel">
                        <div class="panel-heading"><div><p class="eyebrow">{{ $editingProductId ? 'UPDATE PRODUCT' : 'CATALOGUE' }}</p><h2>{{ $editingProductId ? 'Edit product' : 'Add a product' }}</h2></div></div>
                        <form wire:submit="saveProduct" class="stack-form">
                            <label class="field">Product name<input type="text" maxlength="32" wire:model="productName">@error('productName') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">Category<select wire:model="categoryId"><option value="">Choose category</option>@foreach ($categories as $category)<option value="{{ $category->cat_id }}">{{ $category->cat_name }}</option>@endforeach</select>@error('categoryId') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">Sale price<input type="number" min="0" max="999.99" step="0.01" wire:model="productPrice">@error('productPrice') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <div class="check-row"><label><input type="checkbox" wire:model="productActive"> Available for sale</label><label><input type="checkbox" wire:model="stockTaken"> Track stock</label></div>
                            <div class="form-actions"><button class="button button-primary">{{ $editingProductId ? 'Save product' : 'Create product' }}</button>@if ($editingProductId)<button type="button" class="button button-quiet" wire:click="resetProductForm">Cancel</button>@endif</div>
                        </form>
                        <hr>
                        <p class="eyebrow">{{ $editingCategoryId ? 'UPDATE CATEGORY' : 'NEW CATEGORY' }}</p>
                        <form wire:submit="saveCategory" class="inline-form category-form">
                            <input type="text" maxlength="32" placeholder="Category name" wire:model="categoryName">
                            <input type="number" min="0" max="999.99" step="0.01" placeholder="Default price" wire:model="categoryPrice">
                            <button class="button button-secondary">{{ $editingCategoryId ? 'Save category' : 'Add category' }}</button>
                            @if ($editingCategoryId)<button type="button" class="button button-quiet" wire:click="resetCategoryForm">Cancel</button>@endif
                        </form>
                        @error('categoryName') <small class="field-error">{{ $message }}</small> @enderror
                        @error('categoryPrice') <small class="field-error">{{ $message }}</small> @enderror
                        <div class="category-list">
                            @foreach ($categories as $category)
                                <button type="button" class="category-edit" wire:click="editCategory({{ $category->cat_id }})"><span>{{ $category->cat_name }}</span><small>${{ number_format((float) $category->default_price, 2) }}</small></button>
                            @endforeach
                        </div>
                    </section>
                    <section class="panel form-panel">
                        <div class="panel-heading"><div><p class="eyebrow">STOCK MOVEMENT</p><h2>Receive stock</h2></div></div>
                        <form wire:submit="adjustStock" class="stack-form">
                            <label class="field">Product<select wire:model="stockProductId"><option value="">Choose product</option>@foreach ($products as $product)<option value="{{ $product->prod_id }}">{{ $product->name }}</option>@endforeach</select></label>
                            <div class="two-fields"><label class="field">Quantity<input type="number" min="1" step="1" wire:model="stockQuantity"></label><label class="field">Unit cost<input type="number" min="0" max="999.99" step="0.01" wire:model="stockCost"></label></div>
                            @error('stockProductId') <small class="field-error">{{ $message }}</small> @enderror
                            @error('stockQuantity') <small class="field-error">{{ $message }}</small> @enderror
                            @error('stockCost') <small class="field-error">{{ $message }}</small> @enderror
                            <button class="button button-primary">Receive stock</button>
                        </form>
                        <hr>
                        <div class="panel-heading compact-heading"><div><p class="eyebrow">ADJUSTMENT</p><h2>Write off stock</h2></div></div>
                        <form wire:submit="writeOffStock" class="stack-form">
                            <label class="field">Quantity<input type="number" min="1" step="1" wire:model="writeOffQuantity"></label>
                            <label class="field">Reason<input type="text" maxlength="100" wire:model="stockComment"></label>
                            @error('writeOffQuantity') <small class="field-error">{{ $message }}</small> @enderror
                            @error('stockComment') <small class="field-error">{{ $message }}</small> @enderror
                            <button class="button button-secondary">Write off</button>
                        </form>
                        <hr>
                        <div class="panel-heading compact-heading"><div><p class="eyebrow">STOCKTAKE</p><h2>Adjust to count</h2></div></div>
                        <form wire:submit="recordStockCount" class="stack-form">
                            <label class="field">Counted quantity<input type="number" min="0" step="1" wire:model="countedStock"></label>
                            @error('countedStock') <small class="field-error">{{ $message }}</small> @enderror
                            <button class="button button-secondary">Record stock count</button>
                        </form>
                    </section>
                </div>
                <section class="panel table-panel">
                    <div class="panel-heading"><div><p class="eyebrow">PRODUCT CATALOGUE</p><h2>{{ $products->count() }} products</h2></div></div>
                    <div class="table-wrap"><table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>On hand</th><th>Status</th><th></th></tr></thead><tbody>
                        @forelse ($products as $product)
                            <tr><td><strong>{{ $product->name }}</strong></td><td>{{ $product->cat_name }}</td><td>${{ number_format((float) $product->price, 2) }}</td><td>{{ $product->stocktaken ? $product->stock : '—' }}</td><td><span class="pill {{ $product->active ? 'pill-green' : 'pill-muted' }}">{{ $product->active ? 'Active' : 'Inactive' }}</span></td><td><button class="text-button" wire:click="editProduct({{ $product->prod_id }})">Edit</button></td></tr>
                        @empty<tr><td colspan="6" class="empty-state">No products in the catalogue.</td></tr>@endforelse
                    </tbody></table></div>
                </section>
            @elseif ($section === 'reports')
                <div class="page-heading"><div><p class="eyebrow">LEDGER & ACCOUNT REPORTS</p><h1>Reports</h1><p class="muted">Member balances, inventory and the journal of activity.</p></div><div class="header-actions"><button class="button button-secondary" onclick="window.print()">Print reports</button>@if (auth()->user()->is_admin)<button class="button button-secondary" wire:click="addSubscriptions" wire:confirm="Add the configured fortnightly subscription to active members marked Pays subscriptions?">Post subscriptions</button><button class="button button-primary" wire:click="generateBills" wire:confirm="Record a bill cycle and snapshot all current member balances?">Record bill cycle</button>@endif</div></div>
                <section class="panel table-panel">
                    <div class="panel-heading"><div><p class="eyebrow">MEMBER ACCOUNTS</p><h2>Outstanding balances</h2></div><span class="muted">{{ $lastBill ? 'Last bill: '.\Illuminate\Support\Carbon::parse($lastBill)->format('j M Y, g:i a') : 'No bill cycle yet' }}</span></div>
                    <div class="table-wrap"><table><thead><tr><th>Member</th><th>Status</th><th class="align-right">Balance due</th></tr></thead><tbody>
                        @forelse ($balances as $member)<tr><td><strong>{{ $member->title_name }} {{ $member->last_name }}, {{ $member->first_name }}</strong></td><td><span class="pill {{ $member->active ? 'pill-green' : 'pill-muted' }}">{{ $member->active ? 'Active' : 'Inactive' }}</span></td><td class="align-right {{ (float) $member->balance > 100 ? 'amount-warn' : '' }}">${{ number_format((float) $member->balance, 2) }}</td></tr>@empty<tr><td colspan="3" class="empty-state">No members to report.</td></tr>@endforelse
                    </tbody></table></div>
                </section>
                <div class="report-grid">
                    <section class="panel table-panel"><div class="panel-heading"><div><p class="eyebrow">INVENTORY</p><h2>Stock levels</h2></div></div><div class="table-wrap"><table><thead><tr><th>Product</th><th>Category</th><th class="align-right">On hand</th></tr></thead><tbody>@forelse ($stockLevels as $product)<tr><td>{{ $product->name }}</td><td>{{ $product->cat_name }}</td><td class="align-right {{ $product->stock <= 3 ? 'amount-warn' : '' }}">{{ $product->stocktaken ? $product->stock : 'Not tracked' }}</td></tr>@empty<tr><td colspan="3" class="empty-state">No products to report.</td></tr>@endforelse</tbody></table></div></section>
                    <section class="panel table-panel"><div class="panel-heading"><div><p class="eyebrow">AUDIT TRAIL</p><h2>Recent journal entries</h2></div></div><div class="table-wrap"><table><thead><tr><th>When</th><th>User</th><th>Event</th><th>Details</th></tr></thead><tbody>@forelse ($journal as $entry)<tr><td>{{ \Illuminate\Support\Carbon::parse($entry->timestamp)->format('j M, g:i a') }}</td><td>{{ $entry->actor_username ?? 'Legacy' }}</td><td>{{ $entry->event_description ?? 'Ledger entry' }}</td><td>{{ $entry->comment ?: trim(($entry->first_name ?? '').' '.($entry->last_name ?? '').' '.($entry->product_name ?? '')) }}</td></tr>@empty<tr><td colspan="4" class="empty-state">No journal entries yet.</td></tr>@endforelse</tbody></table></div></section>
                </div>
            @elseif ($section === 'profile')
                <div class="page-heading"><div><p class="eyebrow">YOUR ACCOUNT</p><h1>My account</h1><p class="muted">Update your contact details and sign-in credentials.</p></div></div>
                <div class="content-columns account-columns">
                    <section class="panel form-panel">
                        <div class="panel-heading"><div><p class="eyebrow">PROFILE</p><h2>Personal details</h2></div></div>
                        <form wire:submit="saveProfile" class="stack-form">
                            <label class="field">First name<input type="text" maxlength="255" wire:model="profileFirstName" autocomplete="given-name">@error('profileFirstName') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">Last name<input type="text" maxlength="255" wire:model="profileLastName" autocomplete="family-name">@error('profileLastName') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">Email address<input type="email" maxlength="255" wire:model="profileEmail" autocomplete="email">@error('profileEmail') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">Username<input type="text" maxlength="32" wire:model="profileUsername" autocomplete="username">@error('profileUsername') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <button class="button button-primary">Save details</button>
                        </form>
                    </section>
                    <section class="panel form-panel">
                        <div class="panel-heading"><div><p class="eyebrow">SECURITY</p><h2>Change password</h2></div></div>
                        <form wire:submit="changePassword" class="stack-form">
                            <label class="field">Current password<input type="password" wire:model="currentPassword" autocomplete="current-password">@error('currentPassword') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">New password<input type="password" wire:model="newPassword" minlength="12" autocomplete="new-password"><small class="field-hint">Use at least 12 characters.</small>@error('newPassword') <small class="field-error">{{ $message }}</small> @enderror</label>
                            <label class="field">Confirm new password<input type="password" wire:model="newPasswordConfirmation" minlength="12" autocomplete="new-password"></label>
                            <button class="button button-primary">Change password</button>
                        </form>
                    </section>
                </div>
            @else
                <div class="page-heading"><div><p class="eyebrow">CLUB CONFIGURATION</p><h1>Settings</h1><p class="muted">Configure the club name and balance warning levels.</p></div></div>
                <section class="panel settings-panel">
                    <form wire:submit="saveSettings" class="settings-grid">
                        <label class="field">Club or unit name<input type="text" maxlength="32" wire:model="unitName">@error('unitName') <small class="field-error">{{ $message }}</small> @enderror</label>
                        <div class="settings-group"><p class="eyebrow">MEMBER BALANCE THRESHOLDS</p>
                            @foreach (['member_green' => 'Green below', 'member_notice' => 'Notice at', 'member_warning' => 'Warning at'] as $key => $label)
                                <label class="field">{{ $label }}<span class="money-input"><span>$</span><input type="number" min="0" max="999.99" step="0.01" wire:model="settings.{{ $key }}"></span></label>
                            @endforeach
                        </div>
                        <div class="settings-group"><p class="eyebrow">STOCK THRESHOLDS</p>
                            @foreach (['stock_green' => 'Healthy above', 'stock_notice' => 'Low stock below', 'stock_warning' => 'Critical below'] as $key => $label)
                                <label class="field">{{ $label }}<input type="number" min="0" max="999.99" step="0.01" wire:model="settings.{{ $key }}"></label>
                            @endforeach
                        </div>
                        <label class="field">Fortnightly subscription amount<span class="money-input"><span>$</span><input type="number" min="0" max="999.99" step="0.01" wire:model="settings.subs_amount"></span>@error('settings.subs_amount') <small class="field-error">{{ $message }}</small> @enderror</label>
                        <div class="settings-actions"><button class="button button-primary">Save settings</button></div>
                    </form>
                </section>
                <section class="panel notice-panel"><strong>Data and access</strong><p>iChit connects directly to the configured MySQL database. Only administrators can change club-wide settings or manage user accounts.</p></section>
            @endif
            <footer class="footer"><span>iChit · club ledger</span><span></span></footer>
        </main>
    </div>
</div>
