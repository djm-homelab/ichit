<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class UserManagement extends Component
{
    public string $unitName = '';

    public string $search = '';

    public ?int $editingUserId = null;

    public ?int $selectedMemberId = null;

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

    public ?int $resetUserId = null;

    public string $resetPasswordValue = '';

    public string $resetPasswordConfirmation = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->is_admin, 403);
        $this->unitName = (string) (DB::table('unit_name')->value('name') ?? 'Social Club');
        $this->titleId = (int) DB::table('titles')->where('title_name', 'Other')->value('title_id');
    }

    public function saveUser(): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $validated = $this->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users', 'email')->ignore($this->editingUserId)],
            'username' => ['required', 'string', 'lowercase', 'alpha_dash', 'min:3', 'max:32', Rule::unique('users', 'username')->ignore($this->editingUserId)],
            'titleId' => ['required', 'integer', 'exists:titles,title_id'],
            'selectedMemberId' => [
                'nullable',
                'integer',
                Rule::exists('members', 'm_id')->where(fn ($query) => $query->whereNull('user_id')),
            ],
            'paysSubs' => ['boolean'],
            'memberActive' => ['boolean'],
            'isAdmin' => ['boolean'],
            'password' => [$this->editingUserId ? 'nullable' : 'required', 'string', 'min:12', 'confirmed:passwordConfirmation'],
            'editingUserId' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $member = $this->editingUserId
            ? DB::table('members')->where('user_id', $this->editingUserId)->first()
            : ($this->selectedMemberId ? DB::table('members')->where('m_id', $this->selectedMemberId)->first() : null);

        $duplicateMember = DB::table('members')
            ->where('first_name', $validated['firstName'])
            ->where('last_name', $validated['lastName'])
            ->when($member, fn ($query) => $query->where('m_id', '!=', $member->m_id))
            ->exists();

        if ($duplicateMember) {
            $this->addError('firstName', 'A member with this name already exists.');

            return;
        }

        if ($this->editingUserId && ! $validated['isAdmin']) {
            $editingUser = User::findOrFail($this->editingUserId);
            if ($editingUser->is_admin && User::where('is_admin', true)->count() === 1) {
                $this->addError('isAdmin', 'At least one administrator account must remain active.');

                return;
            }
        }

        DB::transaction(function () use ($validated): void {
            $attributes = [
                'name' => $validated['firstName'].' '.$validated['lastName'],
                'first_name' => $validated['firstName'],
                'last_name' => $validated['lastName'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'is_admin' => $validated['isAdmin'],
            ];

            if ($this->editingUserId) {
                $user = User::findOrFail($this->editingUserId);
                $user->fill($attributes);
                if ($validated['password'] !== null && $validated['password'] !== '') {
                    $user->password = $validated['password'];
                }
                $user->save();
                $memberId = $user->member()->value('m_id');
                if (! $memberId) {
                    $memberId = $user->member()->create([
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'title_id' => $validated['titleId'],
                        'pays_subs' => $validated['paysSubs'],
                        'active' => $validated['memberActive'],
                        'balance' => 0,
                    ])->m_id;
                }
                session()->flash('notice', 'User and member details updated.');
            } else {
                if ($validated['password'] !== null) {
                    $attributes['password'] = $validated['password'];
                }

                if ($this->selectedMemberId) {
                    $user = User::withoutEvents(fn () => User::create($attributes));
                    $memberId = (int) $this->selectedMemberId;
                    DB::table('members')->where('m_id', $memberId)->update(['user_id' => $user->id]);
                } else {
                    $user = User::create($attributes);
                    $memberId = $user->member()->value('m_id');
                }
                session()->flash('notice', 'User and member account created.');
            }

            DB::table('members')->where('m_id', $memberId)->update([
                'title_id' => $validated['titleId'],
                'pays_subs' => $validated['paysSubs'],
                'active' => $validated['memberActive'],
            ]);
        });

        $this->resetForm();
    }

    public function updatedSelectedMemberId(?string $memberId): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        if (! $memberId) {
            return;
        }

        $member = DB::table('members')
            ->where('m_id', $memberId)
            ->whereNull('user_id')
            ->first();

        if (! $member) {
            return;
        }

        $this->firstName = $member->first_name;
        $this->lastName = $member->last_name;
        $this->titleId = (int) $member->title_id;
        $this->paysSubs = (bool) $member->pays_subs;
        $this->memberActive = (bool) $member->active;
    }

    public function editUser(int $userId): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $user = User::with('member')->findOrFail($userId);
        $this->editingUserId = $user->id;
        $this->firstName = $user->first_name;
        $this->lastName = $user->last_name;
        $this->email = $user->email;
        $this->username = $user->username;
        $this->titleId = $user->member?->title_id;
        $this->paysSubs = (bool) ($user->member?->pays_subs ?? true);
        $this->memberActive = (bool) ($user->member?->active ?? true);
        $this->isAdmin = $user->is_admin;
        $this->reset(['password', 'passwordConfirmation']);
        $this->resetValidation();
    }

    public function resetUserPassword(int $userId): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $validated = $this->validate([
            'resetPasswordValue' => ['required', 'string', 'min:12', 'confirmed:resetPasswordConfirmation'],
        ]);

        $user = User::findOrFail($userId);
        $user->password = $validated['resetPasswordValue'];
        $user->save();

        $this->reset(['resetUserId', 'resetPasswordValue', 'resetPasswordConfirmation']);
        session()->flash('notice', 'Password reset for '.$user->username.'.');
    }

    public function resetForm(): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $this->reset([
            'editingUserId', 'selectedMemberId', 'firstName', 'lastName', 'email',
            'username', 'password', 'passwordConfirmation',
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

        return view('livewire.admin.user-management', [
            'users' => User::with(['member' => fn ($query) => $query
                ->leftJoin('titles', 'members.title_id', '=', 'titles.title_id')
                ->select('members.*', 'titles.title_name')])
                ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                    $query->where('first_name', 'like', '%'.$this->search.'%')
                        ->orWhere('last_name', 'like', '%'.$this->search.'%')
                        ->orWhere('username', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                }))
                ->orderBy('last_name')
                ->get(),
            'unlinkedMembers' => DB::table('members')
                ->leftJoin('titles', 'members.title_id', '=', 'titles.title_id')
                ->select('members.*', 'titles.title_name')
                ->whereNull('user_id')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
            'titles' => DB::table('titles')
                ->orderByRaw("CASE title_name WHEN 'Mr' THEN 1 WHEN 'Mrs' THEN 2 WHEN 'Miss' THEN 3 WHEN 'Mx' THEN 4 WHEN 'Other' THEN 5 ELSE 6 END")
                ->get(),
        ])->layout('components.layouts.app', ['unitName' => $this->unitName]);
    }
}
