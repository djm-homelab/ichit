<div class="page-heading">
    <div>
        <p class="eyebrow">PEOPLE & ACCOUNTS</p>
        <h1>Members</h1>
        <p class="muted">Manage membership details and account payments.</p>
    </div>
</div>
<div class="content-columns">
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">{{ $editingMemberId ? 'UPDATE RECORD' : 'NEW RECORD' }}</p>
                <h2>{{ $editingMemberId ? 'Edit member' : 'Add a member' }}</h2>
            </div>
        </div>
        <form wire:submit="saveMember" class="stack-form">
            <label class="field"
                >First name<input type="text" maxlength="32" wire:model="firstName" />
                @error ('firstName')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Last name<input type="text" maxlength="32" wire:model="lastName" />
                @error ('lastName')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Email address<input type="email" maxlength="255" wire:model="memberEmail" />
                @error ('memberEmail')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Username<input type="text" maxlength="32" wire:model="memberUsername" />
                @error ('memberUsername')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Title<select wire:model="titleId">
                    <option value="">Select title</option>
                    @foreach ($titles as $title)
                        <option value="{{ $title->title_id }}">{{ $title->title_name }}</option>
                    @endforeach
                </select>
                @error ('titleId')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <div class="check-row">
                <label><input type="checkbox" wire:model="paysSubs" /> Pays subscriptions</label
                ><label><input type="checkbox" wire:model="active" /> Active</label>
            </div>
            @if (! $editingMemberId)
                <label class="field"
                    >Initial password<input
                        type="password"
                        minlength="12"
                        wire:model="memberPassword"
                        autocomplete="new-password"
                    /><small class="field-hint">At least 12 characters.</small>
                    @error ('memberPassword')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
                <label class="field"
                    >Confirm password<input
                        type="password"
                        minlength="12"
                        wire:model="memberPasswordConfirmation"
                        autocomplete="new-password"
                    />
                </label>
            @endif
            <div class="form-actions">
                <button class="button button-primary">{{ $editingMemberId ? 'Save changes' : 'Create member' }}</button>
                @if ($editingMemberId)
                    <button type="button" class="button button-quiet" wire:click="resetMemberForm">Cancel</button>
                @endif
            </div>
        </form>
    </section>
    <section class="panel table-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">DIRECTORY</p>
                <h2>{{ $members->count() }} members</h2>
            </div>
            <input
                class="search-input"
                type="search"
                placeholder="Find a member…"
                wire:model.live.debounce.300ms="search"
            />
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td>
                                <strong
                                    >{{ $member->title_name }} {{ $member->last_name }}, {{ $member->first_name }}</strong
                                ><small
                                    >{{ $member->pays_subs ? 'Pays subscriptions' : 'Does not pay subscriptions' }}</small
                                >
                            </td>
                            <td class="{{ (float) $member->balance > 100 ? 'amount-warn' : '' }}">
                                ${{ number_format((float) $member->balance, 2) }}
                            </td>
                            <td>
                                <span
                                    class="pill {{ $member->active ? 'pill-green' : 'pill-muted' }}"
                                    >{{ $member->active ? 'Active' : 'Inactive' }}</span
                                >
                            </td>
                            <td class="table-actions">
                                <button class="text-button" wire:click="editMember({{ $member->m_id }})">Edit</button
                                ><button class="text-button" wire:click="toggleMember({{ $member->m_id }})">
                                    {{ $member->active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-state">No members found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
<section class="panel payment-panel">
    <div>
        <p class="eyebrow">ACCOUNTING</p>
        <h2>Record a payment</h2>
        <p class="muted">Payments reduce the member's outstanding balance.</p>
    </div>
    <div class="payment-form">
        <select wire:model="memberId">
            <option value="">Select member</option>
            @foreach ($activeMembers as $member)
                <option value="{{ $member->m_id }}">{{ $member->last_name }}, {{ $member->first_name }}</option>
            @endforeach
        </select>
        <input type="number" min="0.01" max="999.99" step="0.01" placeholder="Amount" wire:model="paymentAmount" />
        <select wire:model="paymentMethod">
            <option>Cash</option>
            <option>EFT</option>
            <option value="recredit">Re-credit</option>
        </select>
        <input type="text" maxlength="128" placeholder="Comment (optional)" wire:model="paymentComment" />
        <button class="button button-primary" wire:click="recordPayment">Record payment</button>
    </div>
    @error ('memberId')
        <small class="field-error">{{ $message }}</small>
    @enderror
    @error ('paymentAmount')
        <small class="field-error">{{ $message }}</small>
    @enderror
    @error ('paymentMethod')
        <small class="field-error">{{ $message }}</small>
    @enderror
</section>
<section class="panel payment-panel">
    <div>
        <p class="eyebrow">ACCOUNTING</p>
        <h2>Add a member charge</h2>
        <p class="muted">Add another amount to a member's bill.</p>
    </div>
    <form wire:submit="addCharge" class="payment-form">
        <select wire:model="memberId">
            <option value="">Select member</option>
            @foreach ($activeMembers as $member)
                <option value="{{ $member->m_id }}">{{ $member->last_name }}, {{ $member->first_name }}</option>
            @endforeach
        </select>
        <input type="number" min="0.01" max="999.99" step="0.01" placeholder="Amount" wire:model="chargeAmount" />
        <input type="text" maxlength="128" placeholder="Reason" wire:model="chargeComment" />
        <button class="button button-primary">Add charge</button>
    </form>
    @error ('chargeAmount')
        <small class="field-error">{{ $message }}</small>
    @enderror
    @error ('chargeComment')
        <small class="field-error">{{ $message }}</small>
    @enderror
</section>
