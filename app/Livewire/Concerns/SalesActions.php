<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait SalesActions
{
    public function sell(int $productId): void
    {
        if (! auth()->user()->is_admin) {
            $this->saleMode = 'member';
            $this->memberId = auth()->id();
        }

        if (auth()->user()->is_admin && $this->saleMode === 'cash') {
            $this->addCashSaleItem($productId);

            return;
        }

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
                    'actor_member_id' => auth()->id(),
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

        $this->dispatch('sale-recorded', message: "{$product->name} sale recorded.");
    }

    public function addCashSaleItem(int $productId): void
    {
        $this->authorizeCashSale();
        $product = DB::table('item')->where('prod_id', $productId)->first();

        if (! $product || ! $product->active) {
            $this->addError('sale', 'That product is no longer available.');

            return;
        }

        $quantity = (int) ($this->cashSaleCart[$productId] ?? 0);
        if ($product->stocktaken && $quantity >= (int) $product->stock) {
            $this->addError('sale', 'There is not enough stock to add another '.$product->name.'.');

            return;
        }

        $this->resetValidation('sale');
        $this->resetValidation('cashSaleCart');
        $this->cashSaleCart[$productId] = $quantity + 1;
    }

    public function removeCashSaleItem(int $productId): void
    {
        $this->authorizeCashSale();
        unset($this->cashSaleCart[$productId]);
        $this->resetValidation('cashSaleCart');
    }

    public function completeCashSale(): void
    {
        $this->authorizeCashSale();
        $validated = $this->validate([
            'cashSaleCart' => ['required', 'array', 'min:1'],
            'cashSaleCart.*' => ['required', 'integer', 'min:1', 'max:99999'],
        ]);

        $quantities = [];
        foreach ($validated['cashSaleCart'] as $productId => $quantity) {
            if (filter_var($productId, FILTER_VALIDATE_INT) === false || (int) $productId < 1) {
                throw ValidationException::withMessages([
                    'cashSaleCart' => 'The cash sale contains an invalid product.',
                ]);
            }
            $quantities[(int) $productId] = (int) $quantity;
        }
        ksort($quantities);

        $total = DB::transaction(function () use ($quantities): float {
            $products = DB::table('item')
                ->whereIn('prod_id', array_keys($quantities))
                ->orderBy('prod_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('prod_id');

            if ($products->count() !== count($quantities)) {
                throw ValidationException::withMessages([
                    'cashSaleCart' => 'A product in this sale is no longer available.',
                ]);
            }

            $total = 0.0;
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                if (! $product->active) {
                    throw ValidationException::withMessages([
                        'cashSaleCart' => $product->name.' is no longer available.',
                    ]);
                }
                if ($product->stocktaken && (int) $product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'cashSaleCart' => 'Not enough stock remains for '.$product->name.'.',
                    ]);
                }

                $total += $quantity * (float) $product->price;
            }

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $lineTotal = $quantity * (float) $product->price;
                if ($product->stocktaken) {
                    DB::table('item')->where('prod_id', $productId)->decrement('stock', $quantity);
                }
                $this->journal(
                    501,
                    null,
                    $productId,
                    'Cash sale: '.$quantity.' x $'.number_format((float) $product->price, 2).' = $'.number_format($lineTotal, 2),
                );
            }

            return round($total, 2);
        });

        $this->cashSaleCart = [];
        $this->resetValidation('cashSaleCart');
        $this->dispatch('sale-recorded', message: 'Cash sale completed: $'.number_format($total, 2).'.');
    }

    private function cashSaleCartData(): array
    {
        if ($this->cashSaleCart === []) {
            return ['items' => collect(), 'total' => 0.0];
        }

        $items = DB::table('item')
            ->whereIn('prod_id', array_keys($this->cashSaleCart))
            ->orderBy('name')
            ->get()
            ->map(function (object $product): object {
                $product->quantity = max(0, (int) ($this->cashSaleCart[$product->prod_id] ?? 0));
                $product->line_total = round($product->quantity * (float) $product->price, 2);

                return $product;
            })
            ->filter(fn (object $product): bool => $product->quantity > 0)
            ->values();

        return [
            'items' => $items,
            'total' => round((float) $items->sum('line_total'), 2),
        ];
    }

    private function authorizeCashSale(): void
    {
        abort_unless(auth()->user()->is_admin && $this->saleMode === 'cash', 403);
    }

    public function addMoneyToShout(): void
    {
        if (! auth()->user()->is_admin) {
            $this->memberId = auth()->id();
        }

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
}
