<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait SubscriptionActions
{
    public function addSubscriptions(): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $amount = (float) ($this->settings['subs_amount'] ?? 0);
        if ($amount <= 0) {
            $this->addError('settings.subs_amount', 'Set a subscription amount greater than zero first.');

            return;
        }

        DB::transaction(function () use ($amount): void {
            $members = DB::table('members')
                ->where('active', true)
                ->where('pays_subs', true)
                ->orderBy('m_id')
                ->lockForUpdate()
                ->get();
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

    public function generateBills(): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        DB::transaction(function (): void {
            $this->journal(700, null, null, 'Bill balances recorded');
            foreach (DB::table('members')->orderBy('m_id')->lockForUpdate()->get() as $member) {
                $this->journal(701, (int) $member->m_id, null, 'Balance at bill: '.$member->balance);
            }
        });

        session()->flash('notice', 'Bill-cycle balance snapshots recorded in the journal.');
    }
}
