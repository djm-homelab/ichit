<?php

namespace App\Livewire\Concerns;

use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait MemberActions
{
    public function saveMember(): void
    {
        $this->authorizeMemberAdministration();
        $validated = $this->validate([
            'firstName' => ['required', 'string', 'max:32'],
            'lastName' => ['required', 'string', 'max:32'],
            'memberEmail' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('members', 'email')->ignore($this->editingMemberId ?? 0, 'm_id')],
            'memberUsername' => ['required', 'lowercase', 'alpha_dash', 'min:3', 'max:32', Rule::unique('members', 'username')->ignore($this->editingMemberId ?? 0, 'm_id')],
            'titleId' => ['required', 'integer', 'exists:titles,title_id'],
            'editingMemberId' => ['nullable', 'integer', 'exists:members,m_id'],
            'paysSubs' => ['boolean'],
            'active' => ['boolean'],
            'memberPassword' => [$this->editingMemberId ? 'nullable' : 'required', 'string', 'min:12', 'confirmed:memberPasswordConfirmation'],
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
            'email' => $validated['memberEmail'],
            'username' => $validated['memberUsername'],
            'title_id' => $validated['titleId'],
            'pays_subs' => $validated['paysSubs'],
            'active' => $validated['active'],
        ];

        if ($this->editingMemberId) {
            DB::table('members')->where('m_id', $this->editingMemberId)->update($data);
            $this->journal(101, $this->editingMemberId, null, 'Member details updated');
            session()->flash('notice', 'Member details updated.');
        } else {
            $data['balance'] = 0;
            $data['password'] = $validated['memberPassword'];
            $memberId = Member::create($data)->m_id;
            $this->journal(100, $memberId, null, 'Member created');
            session()->flash('notice', 'Member created.');
        }

        $this->reset(['memberPassword', 'memberPasswordConfirmation']);
        $this->resetMemberForm();
    }

    public function editMember(int $memberId): void
    {
        $this->authorizeMemberAdministration();
        $member = DB::table('members')->where('m_id', $memberId)->firstOrFail();
        $this->editingMemberId = $memberId;
        $this->firstName = $member->first_name;
        $this->lastName = $member->last_name;
        $this->memberEmail = $member->email;
        $this->memberUsername = $member->username;
        $this->titleId = (int) $member->title_id;
        $this->paysSubs = (bool) $member->pays_subs;
        $this->active = (bool) $member->active;
    }

    public function resetMemberForm(): void
    {
        $this->authorizeMemberAdministration();
        $this->reset(['editingMemberId', 'firstName', 'lastName', 'memberEmail', 'memberUsername', 'titleId']);
        $this->paysSubs = true;
        $this->active = true;
        $this->resetValidation();
    }

    public function toggleMember(int $memberId): void
    {
        $this->authorizeMemberAdministration();
        $member = DB::table('members')->where('m_id', $memberId)->firstOrFail();
        DB::table('members')->where('m_id', $memberId)->update(['active' => ! $member->active]);
        $this->journal(101, $memberId, null, $member->active ? 'Member deactivated' : 'Member activated');
        session()->flash('notice', $member->active ? 'Member deactivated.' : 'Member activated.');
    }

    public function recordPayment(): void
    {
        $this->authorizeMemberAdministration();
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
                'actor_member_id' => auth()->id(),
            ]);
            $this->journal(500, $memberId, null, $this->paymentComment ?: 'Member payment recorded');
        });

        $this->reset(['paymentAmount', 'paymentComment']);
        session()->flash('notice', 'Payment recorded.');
    }

    public function addCharge(): void
    {
        $this->authorizeMemberAdministration();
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

    private function authorizeMemberAdministration(): void
    {
        abort_unless(auth()->user()->is_admin, 403);
    }
}
