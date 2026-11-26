<?php

namespace App\Livewire;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ClubApp extends Component
{
    public string $section = 'overview';

    public string $search = '';

    public string $saleMode = 'member';

    public ?int $memberId = null;

    public ?int $editingMemberId = null;

    public ?int $editingProductId = null;

    public string $firstName = '';

    public string $lastName = '';

    public ?int $rankId = null;

    public bool $ara = true;

    public bool $active = true;

    public string $paymentAmount = '';

    public string $paymentMethod = 'Cash';

    public string $paymentComment = '';

    public string $chargeAmount = '';

    public string $chargeComment = '';

    public string $categoryName = '';

    public string $categoryPrice = '';

    public ?int $editingCategoryId = null;

    public string $productName = '';

    public ?int $categoryId = null;

    public string $productPrice = '';

    public bool $productActive = true;

    public bool $stockTaken = true;

    public ?int $stockProductId = null;

    public string $stockQuantity = '';

    public string $stockCost = '';

    public string $stockComment = '';

    public string $writeOffQuantity = '';

    public string $countedStock = '';

    public string $shoutAmount = '';

    public string $unitName = '';

    public array $settings = [];

    public function mount(): void
    {
        $this->unitName = (string) (DB::table('unit_name')->value('name') ?? 'Social Club');
        $this->settings = DB::table('settings')->pluck('value', 'title')->all();
    }

    public function selectSection(string $section): void
    {
        if (in_array($section, ['overview', 'sales', 'members', 'stock', 'reports', 'settings'], true)) {
            $this->section = $section;
            $this->resetValidation();
        }
    }

    public function sell(int $productId): void
    {
        $this->validate([
            'saleMode' => ['required', Rule::in(['member', 'cash', 'shout'])],
            'memberId' => ['required_if:saleMode,member', 'nullable', 'integer', 'exists:members,m_id'],
        ]);

        $product = DB::transaction(function () use ($productId) {
            $product = DB::table('item')->where('prod_id', $productId)->lockForUpdate()->first();

            if (! $product || ! $product->active) {
                throw ValidationException::withMessages([
                    'sale' => 'That product is no longer available.',
                ]);
            }

            if ($product->stocktaken && $product->stock < 1) {
                throw ValidationException::withMessages([
                    'sale' => 'There is not enough stock to sell this product.',
                ]);
            }

            if ($this->saleMode === 'member') {
                $member = DB::table('members')->where('m_id', $this->memberId)->lockForUpdate()->first();
                if (! $member || ! $member->active) {
                    throw ValidationException::withMessages([
                        'sale' => 'Choose an active member before charging a sale.',
                    ]);
                }
                if ((float) $member->balance + (float) $product->price > 999.99) {
                    throw ValidationException::withMessages([
                        'sale' => 'This purchase would exceed the member account limit of $999.99.',
                    ]);
                }

                DB::table('members')->where('m_id', $member->m_id)->update([
                    'balance' => DB::raw('COALESCE(balance, 0) + '.(float) $product->price),
                ]);
                DB::table('purchase')->insert([
                    'prod_id' => $product->prod_id,
                    'm_id' => $member->m_id,
                    'dtg' => $this->nextTimestamp('purchase', [
                        'prod_id' => $product->prod_id,
                        'm_id' => $member->m_id,
                    ]),
                ]);
                $this->journal(400, (int) $member->m_id, (int) $product->prod_id, 'Member purchase');
            } elseif ($this->saleMode === 'shout') {
                $balance = (float) DB::table('settings')->where('title', 'shout')->lockForUpdate()->value('value');
                if ($balance < (float) $product->price) {
                    throw ValidationException::withMessages([
                        'sale' => 'The shout balance is too low for this product.',
                    ]);
                }
                DB::table('settings')->where('title', 'shout')->update([
                    'value' => DB::raw('value - '.(float) $product->price),
                ]);
                $this->journal(502, null, (int) $product->prod_id, 'Sold as part of shout');
            } else {
                $this->journal(501, null, (int) $product->prod_id, 'Cash sale');
            }

            if ($product->stocktaken) {
                DB::table('item')->where('prod_id', $product->prod_id)->decrement('stock');
            }

            return $product;
        });

        $this->dispatch('sale-recorded');
        session()->flash('notice', "{$product->name} sale recorded.");
    }

    public function addMoneyToShout(): void
    {
        $this->validate([
            'memberId' => ['required', 'integer', 'exists:members,m_id'],
            'shoutAmount' => ['required', 'numeric', 'gt:0', 'max:999.99'],
        ]);

        DB::transaction(function (): void {
            $member = DB::table('members')->where('m_id', $this->memberId)->lockForUpdate()->first();
            if (! $member || ! $member->active) {
                throw ValidationException::withMessages([
                    'shoutAmount' => 'Only active members can put money over.',
                ]);
            }
            if ((float) $member->balance + (float) $this->shoutAmount > 999.99) {
                throw ValidationException::withMessages([
                    'shoutAmount' => 'This amount would exceed the member account limit of $999.99.',
                ]);
            }
            $shoutBalance = (float) DB::table('settings')->where('title', 'shout')->lockForUpdate()->value('value');
            if ($shoutBalance + (float) $this->shoutAmount > 999.99) {
                throw ValidationException::withMessages([
                    'shoutAmount' => 'The shout balance cannot exceed $999.99.',
                ]);
            }

            DB::table('members')->where('m_id', $member->m_id)->update([
                'balance' => DB::raw('COALESCE(balance, 0) + '.(float) $this->shoutAmount),
            ]);
            DB::table('settings')->where('title', 'shout')->update([
                'value' => DB::raw('value + '.(float) $this->shoutAmount),
            ]);
            $this->journal(602, (int) $member->m_id, null, '$'.number_format((float) $this->shoutAmount, 2).' over the bar');
        });

        $this->shoutAmount = '';
        session()->flash('notice', 'Shout contribution recorded.');
    }

    public function saveMember(): void
    {
        $validated = $this->validate([
            'firstName' => ['required', 'string', 'max:32'],
            'lastName' => ['required', 'string', 'max:32'],
            'rankId' => ['required', 'integer', 'exists:rank,rank_id'],
            'editingMemberId' => ['nullable', 'integer', 'exists:members,m_id'],
            'ara' => ['boolean'],
            'active' => ['boolean'],
        ]);

        $duplicate = DB::table('members')
            ->where('first_name', $validated['firstName'])
            ->where('last_name', $validated['lastName'])
            ->when($this->editingMemberId, fn ($query) => $query->where('m_id', '!=', $this->editingMemberId))
            ->exists();

        if ($duplicate) {
            $this->addError('firstName', 'A member with this name already exists.');

            return;
        }

        $data = [
            'first_name' => $validated['firstName'],
            'last_name' => $validated['lastName'],
            'rank_id' => $validated['rankId'],
            'ara' => $validated['ara'],
            'active' => $validated['active'],
        ];

        if ($this->editingMemberId) {
            DB::table('members')->where('m_id', $this->editingMemberId)->update($data);
            $this->journal(101, $this->editingMemberId, null, 'Member details updated');
            session()->flash('notice', 'Member details updated.');
        } else {
            $data['balance'] = 0;
            $memberId = (int) DB::table('members')->insertGetId($data, 'm_id');
            $this->journal(100, $memberId, null, 'Member created');
            session()->flash('notice', 'Member created.');
        }

        $this->resetMemberForm();
    }

    public function editMember(int $memberId): void
    {
        $member = DB::table('members')->where('m_id', $memberId)->firstOrFail();
        $this->editingMemberId = $memberId;
        $this->firstName = $member->first_name;
        $this->lastName = $member->last_name;
        $this->rankId = (int) $member->rank_id;
        $this->ara = (bool) $member->ara;
        $this->active = (bool) $member->active;
    }

    public function resetMemberForm(): void
    {
        $this->reset(['editingMemberId', 'firstName', 'lastName', 'rankId']);
        $this->ara = true;
        $this->active = true;
        $this->resetValidation();
    }

    public function toggleMember(int $memberId): void
    {
        $member = DB::table('members')->where('m_id', $memberId)->firstOrFail();
        DB::table('members')->where('m_id', $memberId)->update(['active' => ! $member->active]);
        $this->journal(101, $memberId, null, $member->active ? 'Member deactivated' : 'Member activated');
        session()->flash('notice', $member->active ? 'Member deactivated.' : 'Member activated.');
    }

    public function recordPayment(): void
    {
        $this->validate([
            'memberId' => ['required', 'integer', 'exists:members,m_id'],
            'paymentAmount' => ['required', 'numeric', 'gt:0', 'max:999.99'],
            'paymentMethod' => ['required', Rule::in(['Cash', 'EFT', 'recredit'])],
            'paymentComment' => ['nullable', 'string', 'max:128'],
        ]);
        $memberId = (int) $this->memberId;

        DB::transaction(function () use ($memberId): void {
            $member = DB::table('members')->where('m_id', $memberId)->lockForUpdate()->firstOrFail();
            if ((float) $member->balance - (float) $this->paymentAmount < -999.99) {
                throw ValidationException::withMessages([
                    'paymentAmount' => 'The payment would exceed the account credit limit of $999.99.',
                ]);
            }
            DB::table('members')->where('m_id', $memberId)->update([
                'balance' => DB::raw('COALESCE(balance, 0) - '.(float) $this->paymentAmount),
            ]);

            DB::table('payment')->insert([
                'm_id' => $memberId,
                'dtg' => $this->nextTimestamp('payment', ['m_id' => $memberId]),
                'amount' => $this->paymentAmount,
                'method' => $this->paymentMethod,
            ]);
            $this->journal(500, $memberId, null, $this->paymentComment ?: 'Member payment recorded');
        });

        $this->reset(['paymentAmount', 'paymentComment']);
        session()->flash('notice', 'Payment recorded.');
    }

    public function addCharge(): void
    {
        $this->validate([
            'memberId' => ['required', 'integer', 'exists:members,m_id'],
            'chargeAmount' => ['required', 'numeric', 'gt:0', 'max:999.99'],
            'chargeComment' => ['required', 'string', 'max:128'],
        ]);
        $memberId = (int) $this->memberId;

        DB::transaction(function () use ($memberId): void {
            $member = DB::table('members')->where('m_id', $memberId)->lockForUpdate()->firstOrFail();
            if ((float) $member->balance + (float) $this->chargeAmount > 999.99) {
                throw ValidationException::withMessages([
                    'chargeAmount' => 'This charge would exceed the member account limit of $999.99.',
                ]);
            }
            DB::table('members')->where('m_id', $memberId)->update([
                'balance' => DB::raw('COALESCE(balance, 0) + '.(float) $this->chargeAmount),
            ]);
            $this->journal(601, $memberId, null, $this->chargeComment);
        });

        $this->reset(['chargeAmount', 'chargeComment']);
        session()->flash('notice', 'Account charge recorded.');
    }

    public function addSubscriptions(): void
    {
        $amount = (float) ($this->settings['subs_amount'] ?? 0);
        if ($amount <= 0) {
            $this->addError('settings.subs_amount', 'Set a subscription amount greater than zero first.');

            return;
        }

        DB::transaction(function () use ($amount): void {
            $members = DB::table('members')->where('active', true)->orderBy('m_id')->lockForUpdate()->get();
            foreach ($members as $member) {
                if ((float) $member->balance + $amount > 999.99) {
                    throw ValidationException::withMessages([
                        'settings.subs_amount' => 'The subscription would exceed the account limit for '.$member->first_name.' '.$member->last_name.'.',
                    ]);
                }
            }

            foreach ($members as $member) {
                DB::table('members')->where('m_id', $member->m_id)->update([
                    'balance' => DB::raw('COALESCE(balance, 0) + '.$amount),
                ]);
                $this->journal(600, (int) $member->m_id, null, 'Fortnightly subscription: $'.number_format($amount, 2));
            }
        });

        session()->flash('notice', 'Fortnightly subscriptions added to active members.');
    }

    public function saveCategory(): void
    {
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
        $category = DB::table('category')->where('cat_id', $categoryId)->firstOrFail();
        $this->editingCategoryId = $categoryId;
        $this->categoryName = $category->cat_name;
        $this->categoryPrice = (string) $category->default_price;
    }

    public function resetCategoryForm(): void
    {
        $this->reset(['editingCategoryId', 'categoryName', 'categoryPrice']);
        $this->resetValidation();
    }

    public function saveProduct(): void
    {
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
        $this->reset(['editingProductId', 'productName', 'categoryId', 'productPrice']);
        $this->productActive = true;
        $this->stockTaken = true;
        $this->resetValidation();
    }

    public function adjustStock(): void
    {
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
            ]);
            $this->journal(402, null, (int) $product->prod_id, 'Restocked '.$validated['stockQuantity']);
        });

        $this->reset(['stockQuantity', 'stockCost']);
        session()->flash('notice', 'Stock received.');
    }

    public function writeOffStock(): void
    {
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

    public function saveSettings(): void
    {
        $this->validate([
            'unitName' => ['required', 'string', 'max:32'],
            'settings.member_green' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.member_notice' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.member_warning' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.stock_green' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.stock_notice' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.stock_warning' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.subs_amount' => ['required', 'numeric', 'min:0', 'max:999.99'],
        ]);

        foreach ([
            'member_green', 'member_notice', 'member_warning',
            'stock_green', 'stock_notice', 'stock_warning', 'subs_amount',
        ] as $key) {
            if (array_key_exists($key, $this->settings)) {
                $value = $this->settings[$key];
                DB::table('settings')->where('title', $key)->update(['value' => $value]);
            }
        }

        if (DB::table('unit_name')->exists()) {
            DB::table('unit_name')->limit(1)->update(['name' => $this->unitName]);
        } else {
            DB::table('unit_name')->insert(['name' => $this->unitName]);
        }

        session()->flash('notice', 'Settings saved.');
    }

    public function generateBills(): void
    {
        DB::transaction(function (): void {
            $this->journal(700, null, null, 'Bill balances recorded');
            foreach (DB::table('members')->orderBy('m_id')->lockForUpdate()->get() as $member) {
                $this->journal(701, (int) $member->m_id, null, 'Balance at bill: '.$member->balance);
            }
        });

        session()->flash('notice', 'Bill-cycle balance snapshots recorded in the journal.');
    }

    private function journal(int $eventType, ?int $memberId, ?int $productId, ?string $comment): void
    {
        DB::table('journal')->insert([
            'event_type' => $eventType,
            'member_id' => $memberId,
            'product_id' => $productId,
            'comment' => $comment,
        ]);
    }

    private function nextTimestamp(string $table, array $where): Carbon
    {
        $databaseNow = DB::selectOne('SELECT CURRENT_TIMESTAMP AS current_time')->current_time;
        $timestamp = Carbon::parse($databaseNow);
        $latest = DB::table($table)->where($where)->max('dtg');

        if ($latest && $timestamp->format('Y-m-d H:i:s') <= $latest) {
            return Carbon::parse($latest)->addSecond();
        }

        return $timestamp;
    }

    public function render()
    {
        $members = DB::table('members')
            ->leftJoin('rank', 'members.rank_id', '=', 'rank.rank_id')
            ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                $query->where('first_name', 'like', '%'.$this->search.'%')
                    ->orWhere('last_name', 'like', '%'.$this->search.'%');
            }))
            ->orderBy('rank.rank_id')
            ->orderBy('last_name')
            ->select('members.*', 'rank.rank_abbrev', 'rank.rank_full')
            ->get();

        $products = DB::table('item')
            ->join('category', 'item.category', '=', 'category.cat_id')
            ->orderBy('category.cat_name')
            ->orderBy('item.name')
            ->select('item.*', 'category.cat_name')
            ->get();

        return view('livewire.club-app', [
            'members' => $members,
            'activeMembers' => DB::table('members')
                ->leftJoin('rank', 'members.rank_id', '=', 'rank.rank_id')
                ->where('members.active', true)
                ->orderBy('members.last_name')
                ->select('members.*', 'rank.rank_abbrev')
                ->get(),
            'ranks' => DB::table('rank')->orderBy('rank_id')->get(),
            'categories' => DB::table('category')->orderBy('cat_name')->get(),
            'products' => $products,
            'journal' => DB::table('journal')
                ->leftJoin('event_types', 'journal.event_type', '=', 'event_types.event_type')
                ->leftJoin('members', 'journal.member_id', '=', 'members.m_id')
                ->leftJoin('item', 'journal.product_id', '=', 'item.prod_id')
                ->orderByDesc('journal.timestamp')
                ->limit(40)
                ->select('journal.*', 'event_types.event_description', 'members.first_name', 'members.last_name', 'item.name as product_name')
                ->get(),
            'stats' => [
                'member_count' => DB::table('members')->where('active', true)->count(),
                'outstanding' => DB::table('members')->sum('balance'),
                'product_count' => DB::table('item')->where('active', true)->count(),
                'stock_value' => DB::table('item')->selectRaw('COALESCE(SUM(stock * price), 0) as value')->value('value'),
                'shout_balance' => DB::table('settings')->where('title', 'shout')->value('value') ?? 0,
            ],
            'balances' => DB::table('members')
                ->leftJoin('rank', 'members.rank_id', '=', 'rank.rank_id')
                ->orderByDesc('members.balance')
                ->orderBy('members.last_name')
                ->select('members.*', 'rank.rank_abbrev')
                ->get(),
            'stockLevels' => $products->sortBy('stock')->values(),
            'lastBill' => DB::table('journal')->where('event_type', 700)->max('timestamp'),
        ])->layout('components.layouts.app', ['unitName' => $this->unitName]);
    }
}
