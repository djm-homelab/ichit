<div class="page-heading">
    <div>
        <p class="eyebrow">PRODUCTS & STOCK</p>
        <h1>Inventory</h1>
        <p class="muted">Manage products, categories, and stock movements.</p>
    </div>
    <div class="balance-chip">
        <span>Sale value</span><strong>${{ number_format((float) $stats['stock_value'], 2) }}</strong>
    </div>
</div>
<div class="content-columns">
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">{{ $editingProductId ? 'UPDATE PRODUCT' : 'CATALOGUE' }}</p>
                <h2>{{ $editingProductId ? 'Edit product' : 'Add a product' }}</h2>
            </div>
        </div>
        <form wire:submit="saveProduct" class="stack-form">
            <label class="field"
                >Product name<input type="text" maxlength="32" wire:model="productName" />
                @error ('productName')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Category<select wire:model="categoryId">
                    <option value="">Choose category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->cat_id }}">{{ $category->cat_name }}</option>
                    @endforeach
                </select>
                @error ('categoryId')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Sale price<input type="number" min="0" max="999.99" step="0.01" wire:model="productPrice" />
                @error ('productPrice')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <div class="check-row">
                <label><input type="checkbox" wire:model="productActive" /> Available for sale</label
                ><label><input type="checkbox" wire:model="stockTaken" /> Track stock</label>
            </div>
            <div class="form-actions">
                <button class="button button-primary">
                    {{ $editingProductId ? 'Save product' : 'Create product' }}
                </button>
                @if ($editingProductId)
                    <button type="button" class="button button-quiet" wire:click="resetProductForm">Cancel</button>
                @endif
            </div>
        </form>
        <hr />
        <p class="eyebrow">{{ $editingCategoryId ? 'UPDATE CATEGORY' : 'NEW CATEGORY' }}</p>
        <form wire:submit="saveCategory" class="inline-form category-form">
            <input type="text" maxlength="32" placeholder="Category name" wire:model="categoryName" />
            <input
                type="number"
                min="0"
                max="999.99"
                step="0.01"
                placeholder="Default price"
                wire:model="categoryPrice"
            />
            <button class="button button-secondary">{{ $editingCategoryId ? 'Save category' : 'Add category' }}</button>
            @if ($editingCategoryId)
                <button type="button" class="button button-quiet" wire:click="resetCategoryForm">Cancel</button>
            @endif
        </form>
        @error ('categoryName')
            <small class="field-error">{{ $message }}</small>
        @enderror
        @error ('categoryPrice')
            <small class="field-error">{{ $message }}</small>
        @enderror
        <div class="category-list">
            @foreach ($categories as $category)
                <button type="button" class="category-edit" wire:click="editCategory({{ $category->cat_id }})">
                    <span>{{ $category->cat_name }}</span
                    ><small>${{ number_format((float) $category->default_price, 2) }}</small>
                </button>
            @endforeach
        </div>
    </section>
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">STOCK MOVEMENT</p>
                <h2>Receive stock</h2>
            </div>
        </div>
        <form wire:submit="adjustStock" class="stack-form">
            <label class="field"
                >Product<select wire:model="stockProductId">
                    <option value="">Choose product</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->prod_id }}">{{ $product->name }}</option>
                    @endforeach</select
            ></label>
            <div class="two-fields">
                <label class="field">Quantity<input type="number" min="1" step="1" wire:model="stockQuantity" /></label
                ><label class="field"
                    >Unit cost<input type="number" min="0" max="999.99" step="0.01" wire:model="stockCost"
                /></label>
            </div>
            @error ('stockProductId')
                <small class="field-error">{{ $message }}</small>
            @enderror
            @error ('stockQuantity')
                <small class="field-error">{{ $message }}</small>
            @enderror
            @error ('stockCost')
                <small class="field-error">{{ $message }}</small>
            @enderror
            <button class="button button-primary">Receive stock</button>
        </form>
        <hr />
        <div class="panel-heading compact-heading">
            <div>
                <p class="eyebrow">ADJUSTMENT</p>
                <h2>Write off stock</h2>
            </div>
        </div>
        <form wire:submit="writeOffStock" class="stack-form">
            <label class="field">Quantity<input type="number" min="1" step="1" wire:model="writeOffQuantity" /></label>
            <label class="field">Reason<input type="text" maxlength="100" wire:model="stockComment" /></label>
            @error ('writeOffQuantity')
                <small class="field-error">{{ $message }}</small>
            @enderror
            @error ('stockComment')
                <small class="field-error">{{ $message }}</small>
            @enderror
            <button class="button button-secondary">Write off</button>
        </form>
        <hr />
        <div class="panel-heading compact-heading">
            <div>
                <p class="eyebrow">STOCKTAKE</p>
                <h2>Adjust to count</h2>
            </div>
        </div>
        <form wire:submit="recordStockCount" class="stack-form">
            <label class="field"
                >Counted quantity<input type="number" min="0" step="1" wire:model="countedStock"
            /></label>
            @error ('countedStock')
                <small class="field-error">{{ $message }}</small>
            @enderror
            <button class="button button-secondary">Record stock count</button>
        </form>
    </section>
</div>
<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">PRODUCT CATALOGUE</p>
            <h2>{{ $products->count() }} products</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>On hand</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td><strong>{{ $product->name }}</strong></td>
                        <td>{{ $product->cat_name }}</td>
                        <td>${{ number_format((float) $product->price, 2) }}</td>
                        <td>{{ $product->stocktaken ? $product->stock : '—' }}</td>
                        <td>
                            <span
                                class="pill {{ $product->active ? 'pill-green' : 'pill-muted' }}"
                                >{{ $product->active ? 'Active' : 'Inactive' }}</span
                            >
                        </td>
                        <td>
                            <button class="text-button" wire:click="editProduct({{ $product->prod_id }})">Edit</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-state">No products in the catalogue.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
