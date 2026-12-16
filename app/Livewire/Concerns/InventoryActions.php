<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;

trait InventoryActions
{
    public function saveCategory(): void
    {
        $this->authorizeInventoryManagement();
        $validated = $this->validate([
            'categoryName' => ['required', 'string', 'max:32'],
            'categoryPrice' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'editingCategoryId' => ['nullable', 'integer', 'exists:category,cat_id'],
        ]);

        $category = [
            'cat_name' => $validated['categoryName'],
            'default_price' => $validated['categoryPrice'],
        ];

        if ($this->editingCategoryId) {
            DB::table('category')->where('cat_id', $this->editingCategoryId)->update($category);
            $this->journal(301, null, null, 'Category modified: '.$validated['categoryName']);
            session()->flash('notice', 'Category updated.');
            $this->resetCategoryForm();
        } else {
            $categoryId = (int) DB::table('category')->insertGetId($category, 'cat_id');
            $this->journal(300, null, null, 'Category created: '.$validated['categoryName']);
            session()->flash('notice', 'Category created.');
            $this->categoryId = $categoryId;
            $this->categoryName = '';
            $this->categoryPrice = '';
        }
    }

    public function editCategory(int $categoryId): void
    {
        $this->authorizeInventoryManagement();
        $category = DB::table('category')->where('cat_id', $categoryId)->firstOrFail();
        $this->editingCategoryId = $categoryId;
        $this->categoryName = $category->cat_name;
        $this->categoryPrice = (string) $category->default_price;
    }

    public function resetCategoryForm(): void
    {
        $this->authorizeInventoryManagement();
        $this->reset(['editingCategoryId', 'categoryName', 'categoryPrice']);
        $this->resetValidation();
    }

    public function saveProduct(): void
    {
        $this->authorizeInventoryManagement();
        $validated = $this->validate([
            'productName' => ['required', 'string', 'max:32'],
            'categoryId' => ['required', 'integer', 'exists:category,cat_id'],
            'productPrice' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'productActive' => ['boolean'],
            'stockTaken' => ['boolean'],
            'editingProductId' => ['nullable', 'integer', 'exists:item,prod_id'],
        ]);

        $duplicate = DB::table('item')->where('name', $validated['productName'])
            ->when($this->editingProductId, fn ($query) => $query->where('prod_id', '!=', $this->editingProductId))
            ->exists();
        if ($duplicate) {
            $this->addError('productName', 'A product with this name already exists.');

            return;
        }

        $data = [
            'name' => $validated['productName'],
            'category' => $validated['categoryId'],
            'price' => $validated['productPrice'],
            'active' => $validated['productActive'],
            'stocktaken' => $validated['stockTaken'],
        ];

        if ($this->editingProductId) {
            DB::table('item')->where('prod_id', $this->editingProductId)->update($data);
            $this->journal(201, null, $this->editingProductId, 'Product modified');
            session()->flash('notice', 'Product updated.');
        } else {
            $data['stock'] = 0;
            $productId = (int) DB::table('item')->insertGetId($data, 'prod_id');
            $this->journal(200, null, $productId, 'Product created');
            session()->flash('notice', 'Product created.');
        }

        $this->resetProductForm();
    }

    public function editProduct(int $productId): void
    {
        $this->authorizeInventoryManagement();
        $product = DB::table('item')->where('prod_id', $productId)->firstOrFail();
        $this->editingProductId = $productId;
        $this->productName = $product->name;
        $this->categoryId = (int) $product->category;
        $this->productPrice = (string) $product->price;
        $this->productActive = (bool) $product->active;
        $this->stockTaken = (bool) $product->stocktaken;
    }

    public function resetProductForm(): void
    {
        $this->authorizeInventoryManagement();
        $this->reset(['editingProductId', 'productName', 'categoryId', 'productPrice']);
        $this->productActive = true;
        $this->stockTaken = true;
        $this->resetValidation();
    }

    public function adjustStock(): void
    {
        $this->authorizeInventoryManagement();
        $validated = $this->validate([
            'stockProductId' => ['required', 'integer', 'exists:item,prod_id'],
            'stockQuantity' => ['required', 'integer', 'gt:0', 'max:99999'],
            'stockCost' => ['required', 'numeric', 'min:0', 'max:999.99'],
        ]);

        DB::transaction(function () use ($validated): void {
            $product = DB::table('item')->where('prod_id', $validated['stockProductId'])->lockForUpdate()->firstOrFail();
            DB::table('item')->where('prod_id', $product->prod_id)->increment('stock', (int) $validated['stockQuantity']);
            DB::table('restock')->insert([
                'prod_id' => $product->prod_id,
                'price' => $validated['stockCost'],
                'qty' => $validated['stockQuantity'],
                'dtg' => $this->nextTimestamp('restock', ['prod_id' => $product->prod_id]),
                'actor_member_id' => auth()->id(),
            ]);
            $this->journal(402, null, (int) $product->prod_id, 'Restocked '.$validated['stockQuantity']);
        });

        $this->reset(['stockQuantity', 'stockCost']);
        session()->flash('notice', 'Stock received.');
    }

    public function writeOffStock(): void
    {
        $this->authorizeInventoryManagement();
        $validated = $this->validate([
            'stockProductId' => ['required', 'integer', 'exists:item,prod_id'],
            'writeOffQuantity' => ['required', 'integer', 'gt:0', 'max:99999'],
            'stockComment' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated): void {
            $product = DB::table('item')->where('prod_id', $validated['stockProductId'])->lockForUpdate()->firstOrFail();
            if ($product->stock < $validated['writeOffQuantity']) {
                $this->addError('writeOffQuantity', 'Write-off quantity cannot exceed current stock.');

                return;
            }
            DB::table('item')->where('prod_id', $product->prod_id)->decrement('stock', (int) $validated['writeOffQuantity']);
            $this->journal(401, null, (int) $product->prod_id, $validated['writeOffQuantity'].' written off: '.$validated['stockComment']);
        });

        if (! $this->getErrorBag()->has('writeOffQuantity')) {
            $this->reset(['writeOffQuantity', 'stockComment']);
            session()->flash('notice', 'Stock written off.');
        }
    }

    public function recordStockCount(): void
    {
        $this->authorizeInventoryManagement();
        $validated = $this->validate([
            'stockProductId' => ['required', 'integer', 'exists:item,prod_id'],
            'countedStock' => ['required', 'integer', 'min:0', 'max:99999'],
        ]);

        DB::transaction(function () use ($validated): void {
            $product = DB::table('item')->where('prod_id', $validated['stockProductId'])->lockForUpdate()->firstOrFail();
            $counted = (int) $validated['countedStock'];
            $difference = $counted - (int) $product->stock;
            if ($difference === 0) {
                return;
            }

            DB::table('item')->where('prod_id', $product->prod_id)->update(['stock' => $counted]);
            $event = $difference > 0 ? 403 : 404;
            $direction = $difference > 0 ? 'up' : 'down';
            $this->journal($event, null, (int) $product->prod_id, 'Stock count adjusted '.$direction.' by '.abs($difference).'; new count '.$counted);
        });

        $this->reset('countedStock');
        session()->flash('notice', 'Stock count recorded.');
    }

    private function authorizeInventoryManagement(): void
    {
        abort_unless(auth()->user()->is_admin, 403);
    }
}
