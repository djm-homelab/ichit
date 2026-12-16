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
            <div><p class="eyebrow">ADMINISTRATION</p><h1>Members & access</h1><p class="muted">Every member has one account and signs in with their own credentials.</p></div>
            <span class="pill pill-green">{{ $members->count() }} member accounts</span>
        </div>
        <div class="content-columns admin-columns">
            <section class="panel form-panel">
                <div class="panel-heading"><div><p class="eyebrow">{{ $editingMemberId ? 'UPDATE MEMBER' : 'NEW MEMBER' }}</p><h2>{{ $editingMemberId ? 'Edit member account' : 'Add member account' }}</h2></div></div>
                <form wire:submit="saveMember" class="stack-form">
                    <label class="field">First name<input type="text" maxlength="32" wire:model="firstName" autocomplete="given-name">@error('firstName')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Last name<input type="text" maxlength="32" wire:model="lastName" autocomplete="family-name">@error('lastName')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Email address<input type="email" maxlength="255" wire:model="email" autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Username<input type="text" maxlength="32" wire:model="username" autocomplete="username">@error('username')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Member title<select wire:model="titleId"><option value="">Select title</option>@foreach ($titles as $title)<option value="{{ $title->title_id }}">{{ $title->title_name }}</option>@endforeach</select>@error('titleId')<small class="field-error">{{ $message }}</small>@enderror</label>
                    <div class="check-row"><label><input type="checkbox" wire:model="paysSubs"> Pays subscriptions</label><label><input type="checkbox" wire:model="memberActive"> Active member</label><label><input type="checkbox" wire:model="isAdmin"> Administrator</label></div>
                    @if (! $editingMemberId)
                        <label class="field">Initial password<input type="password" minlength="12" wire:model="password" autocomplete="new-password"><small class="field-hint">At least 12 characters.</small>@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="field">Confirm password<input type="password" minlength="12" wire:model="passwordConfirmation" autocomplete="new-password"></label>
                    @else
                        <p class="muted">Use the password reset action in the directory to set a new password.</p>
                        @error('isAdmin')<small class="field-error">{{ $message }}</small>@enderror
                    @endif
                    <div class="form-actions"><button class="button button-primary">{{ $editingMemberId ? 'Save changes' : 'Create member account' }}</button>@if ($editingMemberId)<button type="button" class="button button-quiet" wire:click="resetForm">Cancel</button>@endif</div>
                </form>
            </section>
            <section class="panel table-panel">
                <div class="panel-heading"><div><p class="eyebrow">MEMBER DIRECTORY</p><h2>Member accounts</h2></div><input class="search-input" type="search" placeholder="Search members…" wire:model.live.debounce.300ms="search"></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Member</th><th>Title</th><th>Role</th><th>Actions</th></tr></thead>
                        <tbody>
                            @forelse ($members as $member)
                                <tr wire:key="member-{{ $member->m_id }}">
                                    <td><strong>{{ $member->first_name }} {{ $member->last_name }}</strong><small>{{ $member->email }} · {{ $member->username }}</small></td>
                                    <td>{{ $member->title_name }}</td>
                                    <td><span class="pill {{ $member->is_admin ? 'pill-green' : 'pill-muted' }}">{{ $member->is_admin ? 'Admin' : 'Member' }}</span></td>
                                    <td class="table-actions"><button class="text-button" wire:click="editMember({{ $member->m_id }})">Edit</button><button class="text-button" wire:click="$set('resetMemberId', {{ $member->m_id }})">Reset password</button></td>
                                </tr>
                                @if ($resetMemberId === $member->m_id)
                                    <tr wire:key="reset-{{ $member->m_id }}"><td colspan="4">
                                        <form wire:submit="resetMemberPassword({{ $member->m_id }})" class="inline-form reset-password-form">
                                            <span class="reset-target">Reset {{ $member->username }} password</span>
                                            <input type="password" minlength="12" placeholder="New password" wire:model="resetPasswordValue" autocomplete="new-password">
                                            <input type="password" minlength="12" placeholder="Confirm password" wire:model="resetPasswordConfirmation" autocomplete="new-password">
                                            <button class="button button-secondary">Set password</button>
                                            <button type="button" class="text-button" wire:click="$set('resetMemberId', null)">Cancel</button>
                                        </form>
                                        @error('resetPasswordValue')<small class="field-error">{{ $message }}</small>@enderror
                                    </td></tr>
                                @endif
                            @empty
                                <tr><td colspan="4" class="empty-state">No members found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <footer class="footer"><span>Passwords are stored as secure one-way hashes.</span><span>Login credentials belong to the member record.</span></footer>
    </main>
</div>
