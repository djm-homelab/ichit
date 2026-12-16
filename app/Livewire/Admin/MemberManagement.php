<?php

namespace App\Livewire\Admin;

use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MemberManagement extends Component
{
    public string $unitName = '';

    public string $search = '';

    public ?int $editingMemberId = null;

    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $username = '';

    public ?int $titleId = null;

    public bool $paysSubs = true;

    public bool $memberActive = true;

    public bool $isAdmin = false;

    public string $password = '';

    public string $passwordConfirmation = '';

    public ?int $resetMemberId = null;

    public string $resetPasswordValue = '';

    public string $resetPasswordConfirmation = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->is_admin, 403);
        $this->unitName = (string) (DB::table('unit_name')->value('name') ?? 'Social Club');
        $this->titleId = (int) DB::table('titles')->where('title_name', 'Other')->value('title_id');
    }

    public function saveMember(): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $validated = $this->validate([
            'firstName' => ['required', 'string', 'max:32'],
            'lastName' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('members', 'email')->ignore($this->editingMemberId ?? 0, 'm_id')],
            'username' => ['required', 'string', 'lowercase', 'alpha_dash', 'min:3', 'max:32', Rule::unique('members', 'username')->ignore($this->editingMemberId ?? 0, 'm_id')],
            'titleId' => ['required', 'integer', 'exists:titles,title_id'],
            'paysSubs' => ['boolean'],
            'memberActive' => ['boolean'],
            'isAdmin' => ['boolean'],
            'password' => [$this->editingMemberId ? 'nullable' : 'required', 'string', 'min:12', 'confirmed:passwordConfirmation'],
            'editingMemberId' => ['nullable', 'integer', 'exists:members,m_id'],
        ]);

        $duplicateName = DB::table('members')
            ->where('first_name', $validated['firstName'])
            ->where('last_name', $validated['lastName'])
            ->when($this->editingMemberId, fn ($query) => $query->where('m_id', '!=', $this->editingMemberId))
            ->exists();
        if ($duplicateName) {
            $this->addError('firstName', 'A member with this name already exists.');

            return;
        }

        if ($this->editingMemberId && ! $validated['isAdmin']) {
            $editingMember = Member::findOrFail($this->editingMemberId);
            if ($editingMember->is_admin && Member::where('is_admin', true)->count() === 1) {
                $this->addError('isAdmin', 'At least one administrator account must remain active.');

                return;
            }
        }

        DB::transaction(function () use ($validated): void {
            $attributes = [
                'first_name' => $validated['firstName'],
                'last_name' => $validated['lastName'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'title_id' => $validated['titleId'],
                'pays_subs' => $validated['paysSubs'],
                'active' => $validated['memberActive'],
                'is_admin' => $validated['isAdmin'],
            ];

            if ($this->editingMemberId) {
                $member = Member::findOrFail($this->editingMemberId);
                $member->fill($attributes);
                if ($validated['password']) {
                    $member->password = $validated['password'];
                }
                $member->save();
                session()->flash('notice', 'Member account updated.');
            } else {
                $attributes['balance'] = 0;
                $attributes['password'] = $validated['password'];
                Member::create($attributes);
                session()->flash('notice', 'Member account created.');
            }
        });

        $this->resetForm();
    }

    public function editMember(int $memberId): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $member = Member::findOrFail($memberId);
        $this->editingMemberId = $member->m_id;
        $this->firstName = $member->first_name;
        $this->lastName = $member->last_name;
        $this->email = $member->email;
        $this->username = $member->username;
        $this->titleId = $member->title_id;
        $this->paysSubs = $member->pays_subs;
        $this->memberActive = $member->active;
        $this->isAdmin = $member->is_admin;
        $this->reset(['password', 'passwordConfirmation']);
        $this->resetValidation();
    }

    public function resetMemberPassword(int $memberId): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $validated = $this->validate([
            'resetPasswordValue' => ['required', 'string', 'min:12', 'confirmed:resetPasswordConfirmation'],
        ]);

        $member = Member::findOrFail($memberId);
        $member->password = $validated['resetPasswordValue'];
        $member->save();

        $this->reset(['resetMemberId', 'resetPasswordValue', 'resetPasswordConfirmation']);
        session()->flash('notice', 'Password reset for '.$member->username.'.');
    }

    public function resetForm(): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $this->reset([
            'editingMemberId', 'firstName', 'lastName', 'email', 'username',
            'password', 'passwordConfirmation',
        ]);
        $this->titleId = (int) DB::table('titles')->where('title_name', 'Other')->value('title_id');
        $this->paysSubs = true;
        $this->memberActive = true;
        $this->isAdmin = false;
        $this->resetValidation();
    }

    public function render()
    {
        abort_unless(auth()->user()->is_admin, 403);

        return view('livewire.admin.member-management', [
            'members' => DB::table('members')
                ->leftJoin('titles', 'members.title_id', '=', 'titles.title_id')
                ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                    $query->where('first_name', 'like', '%'.$this->search.'%')
                        ->orWhere('last_name', 'like', '%'.$this->search.'%')
                        ->orWhere('username', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                }))
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->select('members.*', 'titles.title_name')
                ->get(),
            'titles' => DB::table('titles')
                ->orderByRaw("CASE title_name WHEN 'Mr' THEN 1 WHEN 'Mrs' THEN 2 WHEN 'Miss' THEN 3 WHEN 'Mx' THEN 4 WHEN 'Other' THEN 5 ELSE 6 END")
                ->get(),
        ])->layout('components.layouts.app', ['unitName' => $this->unitName]);
    }
}
