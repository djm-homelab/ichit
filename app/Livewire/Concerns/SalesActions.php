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

        $this->dispatch('sale-recorded');
        session()->flash('notice', "{$product->name} sale recorded.");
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
