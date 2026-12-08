<div class="app-shell">
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">i</span>
            <span><strong>Social</strong><small>{{ $unitName }} ledger</small></span>
        </a>
        <div class="topbar-right">
            <span class="live-indicator">ADMIN</span>
            <span class="user-greeting">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</span>
            <a class="logout-button" href="{{ route('home') }}">Back to ledger</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form>
        </div>
    </header>

    <main class="admin-content">
        @if (session()->has('notice'))<div class="flash" role="status">{{ session('notice') }}</div>@endif
        <div class="page-heading">
            <div><p class="eyebrow">ADMINISTRATION</p><h1>Users & members</h1><p class="muted">Each login account is linked to one member record.</p></div>
            <span class="pill pill-green">{{ $users->count() }} user accounts</span>
        </div>

        <div class="content-columns admin-columns">
            <section class="panel form-panel">
                <div class="panel-heading"><div><p class="eyebrow">{{ $editingUserId ? 'UPDATE ACCOUNT' : 'NEW ACCOUNT' }}</p><h2>{{ $editingUserId ? 'Edit user & member' : 'Add user & member' }}</h2></div></div>
                <form wire:submit="saveUser" class="stack-form">
                    @if (! $editingUserId)
                        <label class="field">Link existing member (optional)
                            <select wire:model.live="selectedMemberId">
                                <option value="">Create a new member</option>
                                @foreach ($unlinkedMembers as $member)
                                    <option value="{{ $member->m_id }}">{{ $member->title_name }} {{ $member->last_name }}, {{ $member->first_name }}</option>
                                @endforeach
                            </select>
                            @error('selectedMemberId')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    @endif
                    <label class="field">First name<input type="text" maxlength="255" wire:model="firstName" autocomplete="given-name">@error('firstName')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Last name<input type="text" maxlength="255" wire:model="lastName" autocomplete="family-name">@error('lastName')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Email address<input type="email" maxlength="255" wire:model="email" autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Username<input type="text" maxlength="32" wire:model="username" autocomplete="username">@error('username')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Member title<select wire:model="titleId"><option value="">Select title</option>@foreach ($titles as $title)<option value="{{ $title->title_id }}">{{ $title->title_name }}</option>@endforeach</select>@error('titleId')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <div class="check-row"><label><input type="checkbox" wire:model="paysSubs"> Pays subscriptions</label><label><input type="checkbox" wire:model="memberActive"> Active member</label><label><input type="checkbox" wire:model="isAdmin"> Administrator</label></div>
                    @if (! $editingUserId)
                        <label class="field">Initial password<input type="password" minlength="12" wire:model="password" autocomplete="new-password"><small class="field-hint">At least 12 characters.</small>@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="field">Confirm password<input type="password" minlength="12" wire:model="passwordConfirmation" autocomplete="new-password"></label>
                    @else
                        <p class="muted">To change this user's password, use the reset action in the user list.</p>
                        @error('isAdmin')<small class="field-error">{{ $message }}</small>@enderror
                    @endif
                    <div class="form-actions"><button class="button button-primary">{{ $editingUserId ? 'Save changes' : 'Create account' }}</button>@if ($editingUserId)<button type="button" class="button button-quiet" wire:click="resetForm">Cancel</button>@endif</div>
                </form>
            </section>

            <section class="panel table-panel">
                <div class="panel-heading"><div><p class="eyebrow">ACCOUNT DIRECTORY</p><h2>Login accounts</h2></div><input class="search-input" type="search" placeholder="Search users…" wire:model.live.debounce.300ms="search"></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>User</th><th>Member</th><th>Role</th><th>Actions</th></tr></thead>
                        <tbody>
                            @forelse ($users as $user)
                                <tr wire:key="user-{{ $user->id }}">
                                    <td><strong>{{ $user->first_name }} {{ $user->last_name }}</strong><small>{{ $user->email }} · {{ $user->username }}</small></td>
                                    <td>{{ $user->member?->title_name }} {{ $user->member?->last_name }}, {{ $user->member?->first_name }}</td>
                                    <td><span class="pill {{ $user->is_admin ? 'pill-green' : 'pill-muted' }}">{{ $user->is_admin ? 'Admin' : 'User' }}</span></td>
                                    <td class="table-actions"><button class="text-button" wire:click="editUser({{ $user->id }})">Edit</button><button class="text-button" wire:click="$set('resetUserId', {{ $user->id }})">Reset password</button></td>
                                </tr>
                                @if ($resetUserId === $user->id)
                                    <tr wire:key="reset-{{ $user->id }}"><td colspan="4">
                                        <form wire:submit="resetUserPassword({{ $user->id }})" class="inline-form reset-password-form">
                                            <span class="reset-target">Reset {{ $user->username }} password</span>
                                            <input type="password" minlength="12" placeholder="New password" wire:model="resetPasswordValue" autocomplete="new-password">
                                            <input type="password" minlength="12" placeholder="Confirm password" wire:model="resetPasswordConfirmation" autocomplete="new-password">
                                            <button class="button button-secondary">Set password</button>
                                            <button type="button" class="text-button" wire:click="$set('resetUserId', null)">Cancel</button>
                                        </form>
                                        @error('resetPasswordValue')<small class="field-error">{{ $message }}</small>@enderror
                                    </td></tr>
                                @endif
                            @empty
                                <tr><td colspan="4" class="empty-state">No users found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <footer class="footer"><span>Account passwords are stored as secure one-way hashes.</span><span>Changes to names sync to the linked member record.</span></footer>
    </main>
</div>
